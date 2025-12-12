<?php
$page_title = 'Import Data Makanan';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

$auth->requireAdmin();

$db = Database::getInstance()->getConnection();
$success = '';
$error = '';
$import_results = ['total' => 0, 'success' => 0, 'failed' => 0, 'skipped' => 0];

// Get food sources
$stmt = $db->query("SELECT * FROM food_sources ORDER BY name");
$food_sources = $stmt->fetchAll();

// Create food source mapping
$source_map = [];
foreach ($food_sources as $source) {
    $source_map[strtoupper($source['code'])] = $source['id'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    $source_type = sanitize($_POST['source_type'] ?? ''); // 'FSANZ' or 'TKPI'
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Error saat upload file: ' . $file['error'];
    } elseif (empty($source_type)) {
        $error = 'Pilih tipe sumber data!';
    } else {
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $is_excel = in_array($file_ext, ['xlsx', 'xls']);
        $is_csv = $file_ext === 'csv';
        
        if (!$is_csv && !$is_excel) {
            $error = 'File harus berformat CSV atau Excel (.xlsx, .xls)!';
        } else {
            try {
                $rows = [];
                
                if ($is_excel) {
                    // Process Excel file
                    $rows = readExcelFile($file['tmp_name'], $file_ext);
                } else {
                    // Process CSV file
                    $rows = readCSVFile($file['tmp_name']);
                }
                
                if (empty($rows)) {
                    $error = 'File kosong atau tidak dapat dibaca!';
                } else {
                    $header = array_shift($rows); // First row is header
                    
                    $batch_size = 100;
                    $batch = [];
                    
                    foreach ($rows as $row) {
                        if (count($row) < 2) continue; // Skip invalid rows
                        
                        $batch[] = $row;
                        
                        if (count($batch) >= $batch_size) {
                            $result = processBatch($batch, $header, $source_type, $db, $source_map, $current_user['id']);
                            $import_results['total'] += $result['total'];
                            $import_results['success'] += $result['success'];
                            $import_results['failed'] += $result['failed'];
                            $import_results['skipped'] += $result['skipped'];
                            $batch = [];
                        }
                    }
                    
                    // Process remaining
                    if (!empty($batch)) {
                        $result = processBatch($batch, $header, $source_type, $db, $source_map, $current_user['id']);
                        $import_results['total'] += $result['total'];
                        $import_results['success'] += $result['success'];
                        $import_results['failed'] += $result['failed'];
                        $import_results['skipped'] += $result['skipped'];
                    }
                    
                    $success = "Import selesai! Total: {$import_results['total']}, Berhasil: {$import_results['success']}, Gagal: {$import_results['failed']}, Dilewati: {$import_results['skipped']}";
                }
            } catch (Exception $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    }
}

// Function to read CSV file
function readCSVFile($file_path) {
    $rows = [];
    $handle = fopen($file_path, 'r');
    if ($handle !== false) {
        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = $row;
        }
        fclose($handle);
    }
    return $rows;
}

// Function to read Excel file (using ZipArchive for .xlsx)
function readExcelFile($file_path, $ext) {
    $rows = [];
    
    if ($ext === 'xlsx') {
        // Read XLSX using ZipArchive
        if (!class_exists('ZipArchive')) {
            throw new Exception('Extension ZipArchive tidak tersedia. Silakan install php-zip atau konversi ke CSV.');
        }
        
        $zip = new ZipArchive();
        if ($zip->open($file_path) !== TRUE) {
            throw new Exception('Gagal membuka file Excel. Pastikan file tidak corrupt.');
        }
        
        // Read shared strings
        $sharedStrings = [];
        $sharedStringsXML = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedStringsXML) {
            $xml = @simplexml_load_string($sharedStringsXML);
            if ($xml) {
                $xml->registerXPathNamespace('main', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                $stringItems = $xml->xpath('//main:si');
                foreach ($stringItems as $si) {
                    $t = $si->xpath('.//main:t');
                    $sharedStrings[] = (string)($t[0] ?? '');
                }
            }
        }
        
        // Read worksheet (try sheet1.xml first)
        $sheetFiles = ['xl/worksheets/sheet1.xml', 'xl/worksheets/sheet.xml'];
        $worksheetXML = null;
        
        foreach ($sheetFiles as $sheetFile) {
            $worksheetXML = $zip->getFromName($sheetFile);
            if ($worksheetXML) break;
        }
        
        if (!$worksheetXML) {
            // Try to find any sheet
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $filename = $zip->getNameIndex($i);
                if (preg_match('/xl\/worksheets\/sheet\d+\.xml$/', $filename)) {
                    $worksheetXML = $zip->getFromName($filename);
                    break;
                }
            }
        }
        
        if ($worksheetXML) {
            $xml = @simplexml_load_string($worksheetXML);
            if ($xml) {
                $xml->registerXPathNamespace('main', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                $sheetRows = $xml->xpath('//main:row');
                
                foreach ($sheetRows as $row) {
                    $rowData = [];
                    $cells = $row->xpath('.//main:c');
                    
                    // Get max column
                    $maxCol = 0;
                    foreach ($cells as $cell) {
                        $col = (string)($cell['r'] ?? '');
                        if (preg_match('/(\d+)/', $col, $matches)) {
                            // Extract column letter and convert to index
                            preg_match('/^([A-Z]+)/', $col, $colMatches);
                            if ($colMatches) {
                                $colLetter = $colMatches[1];
                                $colNum = 0;
                                for ($i = 0; $i < strlen($colLetter); $i++) {
                                    $colNum = $colNum * 26 + (ord($colLetter[$i]) - ord('A') + 1);
                                }
                                $maxCol = max($maxCol, $colNum);
                            }
                        }
                    }
                    
                    // Initialize row data
                    $rowData = array_fill(0, $maxCol, '');
                    
                    foreach ($cells as $cell) {
                        $col = (string)($cell['r'] ?? '');
                        preg_match('/^([A-Z]+)/', $col, $colMatches);
                        if ($colMatches) {
                            $colLetter = $colMatches[1];
                            $colIndex = 0;
                            for ($i = 0; $i < strlen($colLetter); $i++) {
                                $colIndex = $colIndex * 26 + (ord($colLetter[$i]) - ord('A') + 1);
                            }
                            $colIndex--; // Convert to 0-based
                            
                            $value = (string)($cell->v ?? '');
                            
                            // Check if it's a shared string
                            if (isset($cell['t']) && $cell['t'] == 's' && isset($sharedStrings[$value])) {
                                $value = $sharedStrings[$value];
                            }
                            
                            $rowData[$colIndex] = $value;
                        }
                    }
                    
                    // Remove trailing empty cells
                    while (!empty($rowData) && end($rowData) === '') {
                        array_pop($rowData);
                    }
                    
                    if (!empty($rowData)) {
                        $rows[] = $rowData;
                    }
                }
            }
        }
        
        $zip->close();
        
        if (empty($rows)) {
            throw new Exception('Tidak dapat membaca data dari file Excel. Pastikan format file benar dan ada data di sheet pertama.');
        }
        
    } elseif ($ext === 'xls') {
        throw new Exception('File .xls (Excel 97-2003) tidak didukung. Silakan konversi ke .xlsx atau .csv terlebih dahulu.');
    }
    
    return $rows;
}

function processBatch($batch, $header, $source_type, &$db, &$source_map, $admin_id) {
    $result = ['total' => 0, 'success' => 0, 'failed' => 0, 'skipped' => 0];
    
    foreach ($batch as $row) {
        $result['total']++;
        
        try {
            $data = [];
            foreach ($header as $idx => $col) {
                $data[strtolower(trim($col))] = isset($row[$idx]) ? trim($row[$idx]) : '';
            }
            
            // Map columns based on source type
                if ($source_type === 'FSANZ') {
                $food_data = mapFSANZData($data, $source_map, $db);
            } else { // TKPI
                $food_data = mapTKPIData($data, $source_map, $db);
            }
            
            if (!$food_data) {
                $result['skipped']++;
                continue;
            }
            
            // Check if food_code exists
            $checkStmt = $db->prepare("SELECT id FROM foods WHERE food_code = ?");
            $checkStmt->execute([$food_data['food_code']]);
            if ($checkStmt->fetch()) {
                $result['skipped']++;
                continue;
            }
            
            // Insert food
            $sql = "INSERT INTO foods (
                food_code, name_id, name_en, food_source_id, yield_factor,
                energy_kcal, protein_g, fat_g, carbohydrate_g, fiber_g, sugar_g,
                vit_a_mcg, vit_b1_mg, vit_b2_mg, vit_b3_mg, vit_b5_mg, vit_b6_mg,
                vit_b9_mcg, vit_b12_mcg, vit_c_mg, vit_d_mcg, vit_e_mg, vit_k_mcg,
                iron_mg, zinc_mg, calcium_mg, sodium_mg, potassium_mg, magnesium_mg,
                phosphorus_mg, iodine_mcg, selenium_mcg,
                omega3_g, omega6_g, mufa_g, pufa_g, trans_fat_g, saturated_fat_g,
                created_by, is_verified
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $params = [
                $food_data['food_code'], $food_data['name_id'], $food_data['name_en'],
                $food_data['food_source_id'], $food_data['yield_factor'],
                $food_data['energy_kcal'], $food_data['protein_g'], $food_data['fat_g'],
                $food_data['carbohydrate_g'], $food_data['fiber_g'], $food_data['sugar_g'],
                $food_data['vit_a_mcg'], $food_data['vit_b1_mg'], $food_data['vit_b2_mg'],
                $food_data['vit_b3_mg'], $food_data['vit_b5_mg'], $food_data['vit_b6_mg'],
                $food_data['vit_b9_mcg'], $food_data['vit_b12_mcg'], $food_data['vit_c_mg'],
                $food_data['vit_d_mcg'], $food_data['vit_e_mg'], $food_data['vit_k_mcg'],
                $food_data['iron_mg'], $food_data['zinc_mg'], $food_data['calcium_mg'],
                $food_data['sodium_mg'], $food_data['potassium_mg'], $food_data['magnesium_mg'],
                $food_data['phosphorus_mg'], $food_data['iodine_mcg'], $food_data['selenium_mcg'],
                $food_data['omega3_g'], $food_data['omega6_g'], $food_data['mufa_g'],
                $food_data['pufa_g'], $food_data['trans_fat_g'], $food_data['saturated_fat_g'],
                $admin_id, 1 // Auto verified untuk data resmi
            ];
            
            $stmt = $db->prepare($sql);
            if ($stmt->execute($params)) {
                $result['success']++;
            } else {
                $result['failed']++;
            }
        } catch (Exception $e) {
            $result['failed']++;
        }
    }
    
    return $result;
}

function mapFSANZData($data, &$source_map, $db) {
    // FSANZ mapping - adjust based on actual CSV structure
    // Expected columns: food_code, name_en, name_id (optional), energy_kcal, protein_g, fat_g, etc.
    
    $source_id = $source_map['FSANZ'] ?? null;
    if (!$source_id) {
        // Create FSANZ source if not exists
        try {
            $stmt = $db->prepare("INSERT INTO food_sources (name, code, description) VALUES (?, ?, ?)");
            $stmt->execute(['FSANZ', 'FSANZ', 'Food Standards Australia New Zealand']);
            $source_id = $db->lastInsertId();
        } catch (PDOException $e) {
            // Source might already exist, try to get it
            $stmt = $db->prepare("SELECT id FROM food_sources WHERE code = 'FSANZ'");
            $stmt->execute();
            $row = $stmt->fetch();
            $source_id = $row ? $row['id'] : null;
        }
        if ($source_id) {
            $source_map['FSANZ'] = $source_id;
        }
    }
    
    if (!$source_id) return null; // Can't proceed without source
    
    return [
        'food_code' => $data['food_code'] ?? 'FSANZ-' . uniqid(),
        'name_id' => $data['name_id'] ?? $data['name_en'] ?? $data['food_name'] ?? 'Unknown',
        'name_en' => $data['name_en'] ?? $data['food_name'] ?? '',
        'food_source_id' => $source_id,
        'yield_factor' => (float)($data['yield_factor'] ?? 1.0),
        'energy_kcal' => (float)($data['energy_kcal'] ?? $data['energy'] ?? 0),
        'protein_g' => (float)($data['protein_g'] ?? $data['protein'] ?? 0),
        'fat_g' => (float)($data['fat_g'] ?? $data['fat'] ?? 0),
        'carbohydrate_g' => (float)($data['carbohydrate_g'] ?? $data['carbohydrate'] ?? 0),
        'fiber_g' => (float)($data['fiber_g'] ?? $data['dietary_fiber'] ?? 0),
        'sugar_g' => (float)($data['sugar_g'] ?? $data['sugar'] ?? 0),
        'vit_a_mcg' => (float)($data['vit_a_mcg'] ?? $data['vitamin_a'] ?? 0),
        'vit_b1_mg' => (float)($data['vit_b1_mg'] ?? $data['thiamine'] ?? 0),
        'vit_b2_mg' => (float)($data['vit_b2_mg'] ?? $data['riboflavin'] ?? 0),
        'vit_b3_mg' => (float)($data['vit_b3_mg'] ?? $data['niacin'] ?? 0),
        'vit_c_mg' => (float)($data['vit_c_mg'] ?? $data['vitamin_c'] ?? 0),
        'calcium_mg' => (float)($data['calcium_mg'] ?? $data['calcium'] ?? 0),
        'iron_mg' => (float)($data['iron_mg'] ?? $data['iron'] ?? 0),
        'sodium_mg' => (float)($data['sodium_mg'] ?? $data['sodium'] ?? 0),
        'potassium_mg' => (float)($data['potassium_mg'] ?? $data['potassium'] ?? 0),
        'zinc_mg' => (float)($data['zinc_mg'] ?? $data['zinc'] ?? 0),
        'magnesium_mg' => (float)($data['magnesium_mg'] ?? $data['magnesium'] ?? 0),
        'phosphorus_mg' => (float)($data['phosphorus_mg'] ?? $data['phosphorus'] ?? 0),
        // Set defaults untuk nutrisi yang mungkin tidak ada
        'vit_b5_mg' => (float)($data['vit_b5_mg'] ?? 0),
        'vit_b6_mg' => (float)($data['vit_b6_mg'] ?? 0),
        'vit_b9_mcg' => (float)($data['vit_b9_mcg'] ?? $data['folate'] ?? 0),
        'vit_b12_mcg' => (float)($data['vit_b12_mcg'] ?? 0),
        'vit_d_mcg' => (float)($data['vit_d_mcg'] ?? 0),
        'vit_e_mg' => (float)($data['vit_e_mg'] ?? 0),
        'vit_k_mcg' => (float)($data['vit_k_mcg'] ?? 0),
        'iodine_mcg' => (float)($data['iodine_mcg'] ?? 0),
        'selenium_mcg' => (float)($data['selenium_mcg'] ?? 0),
        'omega3_g' => (float)($data['omega3_g'] ?? 0),
        'omega6_g' => (float)($data['omega6_g'] ?? 0),
        'mufa_g' => (float)($data['mufa_g'] ?? 0),
        'pufa_g' => (float)($data['pufa_g'] ?? 0),
        'trans_fat_g' => (float)($data['trans_fat_g'] ?? 0),
        'saturated_fat_g' => (float)($data['saturated_fat_g'] ?? 0),
    ];
}

function mapTKPIData($data, &$source_map, $db) {
    // TKPI mapping - adjust based on actual CSV structure
    // Expected columns: kode_makanan, nama_bahan, energi_kal, protein_gr, etc.
    
    $source_id = $source_map['DKBM'] ?? $source_map['TKPI'] ?? null;
    if (!$source_id) {
        try {
            $stmt = $db->prepare("INSERT INTO food_sources (name, code, description) VALUES (?, ?, ?)");
            $stmt->execute(['TKPI', 'TKPI', 'Tabel Komposisi Pangan Indonesia']);
            $source_id = $db->lastInsertId();
        } catch (PDOException $e) {
            // Source might already exist, try to get it
            $stmt = $db->prepare("SELECT id FROM food_sources WHERE code IN ('TKPI', 'DKBM') LIMIT 1");
            $stmt->execute();
            $row = $stmt->fetch();
            $source_id = $row ? $row['id'] : null;
        }
        if ($source_id) {
            $source_map['TKPI'] = $source_id;
        }
    }
    
    if (!$source_id) return null; // Can't proceed without source
    
    return [
        'food_code' => $data['kode_makanan'] ?? $data['food_code'] ?? 'TKPI-' . uniqid(),
        'name_id' => $data['nama_bahan'] ?? $data['name_id'] ?? $data['nama'] ?? 'Unknown',
        'name_en' => $data['name_en'] ?? $data['nama_inggris'] ?? '',
        'food_source_id' => $source_id,
        'yield_factor' => (float)($data['yield_factor'] ?? $data['faktor_olahan'] ?? 1.0),
        'energy_kcal' => (float)($data['energi_kal'] ?? $data['energy_kcal'] ?? 0),
        'protein_g' => (float)($data['protein_gr'] ?? $data['protein_g'] ?? 0),
        'fat_g' => (float)($data['lemak_gr'] ?? $data['fat_g'] ?? 0),
        'carbohydrate_g' => (float)($data['karbohidrat_gr'] ?? $data['carbohydrate_g'] ?? 0),
        'fiber_g' => (float)($data['serat_gr'] ?? $data['fiber_g'] ?? 0),
        'sugar_g' => (float)($data['gula_gr'] ?? $data['sugar_g'] ?? 0),
        'vit_a_mcg' => (float)($data['vit_a_mkg'] ?? $data['vit_a_mcg'] ?? 0),
        'vit_b1_mg' => (float)($data['vit_b1_mg'] ?? $data['tiamin_mg'] ?? 0),
        'vit_b2_mg' => (float)($data['vit_b2_mg'] ?? $data['riboflavin_mg'] ?? 0),
        'vit_b3_mg' => (float)($data['vit_b3_mg'] ?? $data['niasin_mg'] ?? 0),
        'vit_c_mg' => (float)($data['vit_c_mg'] ?? 0),
        'calcium_mg' => (float)($data['kalsium_mg'] ?? $data['calcium_mg'] ?? 0),
        'iron_mg' => (float)($data['besi_mg'] ?? $data['iron_mg'] ?? 0),
        'sodium_mg' => (float)($data['natrium_mg'] ?? $data['sodium_mg'] ?? 0),
        'potassium_mg' => (float)($data['kalium_mg'] ?? $data['potassium_mg'] ?? 0),
        'zinc_mg' => (float)($data['seng_mg'] ?? $data['zinc_mg'] ?? 0),
        'magnesium_mg' => (float)($data['magnesium_mg'] ?? 0),
        'phosphorus_mg' => (float)($data['fosfor_mg'] ?? $data['phosphorus_mg'] ?? 0),
        'vit_b5_mg' => (float)($data['vit_b5_mg'] ?? 0),
        'vit_b6_mg' => (float)($data['vit_b6_mg'] ?? 0),
        'vit_b9_mcg' => (float)($data['vit_b9_mcg'] ?? $data['folat_mkg'] ?? 0),
        'vit_b12_mcg' => (float)($data['vit_b12_mkg'] ?? $data['vit_b12_mcg'] ?? 0),
        'vit_d_mcg' => (float)($data['vit_d_mkg'] ?? $data['vit_d_mcg'] ?? 0),
        'vit_e_mg' => (float)($data['vit_e_mg'] ?? 0),
        'vit_k_mcg' => (float)($data['vit_k_mkg'] ?? $data['vit_k_mcg'] ?? 0),
        'iodine_mcg' => (float)($data['yodium_mkg'] ?? $data['iodine_mcg'] ?? 0),
        'selenium_mcg' => (float)($data['selenium_mkg'] ?? $data['selenium_mcg'] ?? 0),
        'omega3_g' => (float)($data['omega3_gr'] ?? $data['omega3_g'] ?? 0),
        'omega6_g' => (float)($data['omega6_gr'] ?? $data['omega6_g'] ?? 0),
        'mufa_g' => (float)($data['mufa_gr'] ?? $data['mufa_g'] ?? 0),
        'pufa_g' => (float)($data['pufa_gr'] ?? $data['pufa_g'] ?? 0),
        'trans_fat_g' => (float)($data['lemak_trans_gr'] ?? $data['trans_fat_g'] ?? 0),
        'saturated_fat_g' => (float)($data['lemak_jenuh_gr'] ?? $data['saturated_fat_g'] ?? 0),
    ];
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="mb-0"><i class="fas fa-file-import me-2"></i>Import Data Makanan</h2>
        <p class="text-muted">Import data makanan dari FSANZ atau TKPI dalam format CSV</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-upload me-2"></i>Upload File CSV
            </div>
            <div class="card-body">
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="source_type" class="form-label">Sumber Data <span class="text-danger">*</span></label>
                        <select class="form-select" id="source_type" name="source_type" required>
                            <option value="">Pilih Sumber Data</option>
                            <option value="FSANZ">FSANZ (Food Standards Australia New Zealand)</option>
                            <option value="TKPI">TKPI (Tabel Komposisi Pangan Indonesia)</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="csv_file" class="form-label">File CSV/Excel <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" id="csv_file" name="csv_file" accept=".csv,.xlsx,.xls" required>
                        <small class="text-muted">
                            Format: CSV atau Excel (.xlsx, .xls) dengan header row. 
                            Maksimal ukuran: <?php echo number_format(UPLOAD_MAX_SIZE / 1024 / 1024, 0); ?>MB
                            <br><strong>Catatan:</strong> File Excel .xls perlu dikonversi ke .xlsx atau .csv
                        </small>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-upload me-2"></i>Import Data
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-info-circle me-2"></i>Format CSV yang Didukung
            </div>
            <div class="card-body">
                <h6>Format File:</h6>
                <ul class="small">
                    <li><strong>CSV:</strong> .csv dengan header row</li>
                    <li><strong>Excel:</strong> .xlsx dengan header row di baris pertama</li>
                </ul>
                
                <h6 class="mt-3">FSANZ Format:</h6>
                <ul class="small">
                    <li>food_code, name_en, name_id, energy_kcal, protein_g, fat_g, carbohydrate_g, ...</li>
                </ul>
                
                <h6 class="mt-3">TKPI Format:</h6>
                <ul class="small">
                    <li>kode_makanan, nama_bahan, energi_kal, protein_gr, lemak_gr, karbohidrat_gr, ...</li>
                </ul>
                
                <div class="alert alert-info mt-3 small">
                    <strong>Catatan:</strong> 
                    <ul class="mb-0">
                        <li>Script akan otomatis mapping kolom</li>
                        <li>File Excel akan dibaca dari sheet pertama</li>
                        <li>Baris pertama harus berisi header</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

