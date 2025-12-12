<?php
$page_title = 'Request Tambah Makanan Baru';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

$db = Database::getInstance()->getConnection();
$success = '';
$error = '';

// Get food sources
$stmt = $db->query("SELECT * FROM food_sources ORDER BY name");
$food_sources = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $food_code = sanitize($_POST['food_code'] ?? '');
    $name_id = sanitize($_POST['name_id'] ?? '');
    $name_en = sanitize($_POST['name_en'] ?? '');
    $format_type = sanitize($_POST['format_type'] ?? 'TKPI'); // TKPI or FSANZ
    $source_type = sanitize($_POST['source_type'] ?? 'select'); // select or custom
    $food_source_id = (int)($_POST['food_source_id'] ?? 0);
    $source_custom_name = sanitize($_POST['source_custom_name'] ?? '');
    $source_link = sanitize($_POST['source_link'] ?? '');
    // Ambil source_reference dari field yang sesuai (select atau custom)
    $source_reference = sanitize($_POST['source_reference'] ?? ''); // Bisa dari source_reference_select atau source_reference
    if (empty($source_reference)) {
        $source_reference = sanitize($_POST['source_reference_select'] ?? '');
    }
    $yield_factor = (float)($_POST['yield_factor'] ?? 1.0);
    
    // Validasi
    if (empty($name_id) || empty($food_code)) {
        $error = 'Nama dan kode makanan wajib diisi!';
    } elseif (empty($source_reference)) {
        $error = 'Sumber/referensi wajib dicantumkan!';
    } elseif ($source_type === 'select' && $food_source_id == 0) {
        $error = 'Pilih sumber data atau pilih opsi ketik manual!';
    } elseif ($source_type === 'custom' && empty($source_custom_name)) {
        $error = 'Nama sumber wajib diisi jika memilih ketik manual!';
    } else {
        // Check if food_code already exists
        $checkStmt = $db->prepare("SELECT id FROM foods WHERE food_code = ?");
        $checkStmt->execute([$food_code]);
        if ($checkStmt->fetch()) {
            $error = 'Kode makanan sudah ada di database!';
        } else {
            // Jika custom source, buat atau cari food_source
            if ($source_type === 'custom' && !empty($source_custom_name)) {
                // Cek apakah source sudah ada
                $checkSourceStmt = $db->prepare("SELECT id FROM food_sources WHERE name = ?");
                $checkSourceStmt->execute([$source_custom_name]);
                $existingSource = $checkSourceStmt->fetch();
                
                if ($existingSource) {
                    $food_source_id = $existingSource['id'];
                } else {
                    // Buat source baru
                    $insertSourceStmt = $db->prepare("INSERT INTO food_sources (name, code, description) VALUES (?, ?, ?)");
                    $insertSourceStmt->execute([$source_custom_name, 'CUSTOM-' . strtoupper(substr(md5($source_custom_name), 0, 6)), 'Custom source added by user']);
                    $food_source_id = $db->lastInsertId();
                }
            }
            // Prepare nutrition data
            $nutrition = [
            'energy_kcal' => (float)($_POST['energy_kcal'] ?? 0),
            'energy_kj' => (float)($_POST['energy_kj'] ?? 0),
            'moisture_g' => (float)($_POST['moisture_g'] ?? 0),
            'protein_g' => (float)($_POST['protein_g'] ?? 0),
            'fat_g' => (float)($_POST['fat_g'] ?? 0),
            'carbohydrate_g' => (float)($_POST['carbohydrate_g'] ?? 0),
            'fiber_g' => (float)($_POST['fiber_g'] ?? 0),
            'sugar_g' => (float)($_POST['sugar_g'] ?? 0),
            'ash_g' => (float)($_POST['ash_g'] ?? 0),
            'vit_a_mcg' => (float)($_POST['vit_a_mcg'] ?? 0),
            'retinol_mcg' => (float)($_POST['retinol_mcg'] ?? 0),
            'beta_carotene_mcg' => (float)($_POST['beta_carotene_mcg'] ?? 0),
            'total_carotene_mcg' => (float)($_POST['total_carotene_mcg'] ?? 0),
            'vit_b1_mg' => (float)($_POST['vit_b1_mg'] ?? 0),
            'vit_b2_mg' => (float)($_POST['vit_b2_mg'] ?? 0),
            'vit_b3_mg' => (float)($_POST['vit_b3_mg'] ?? 0),
            'vit_b5_mg' => (float)($_POST['vit_b5_mg'] ?? 0),
            'vit_b6_mg' => (float)($_POST['vit_b6_mg'] ?? 0),
            'vit_b9_mcg' => (float)($_POST['vit_b9_mcg'] ?? 0),
            'vit_b12_mcg' => (float)($_POST['vit_b12_mcg'] ?? 0),
            'vit_c_mg' => (float)($_POST['vit_c_mg'] ?? 0),
            'vit_d_mcg' => (float)($_POST['vit_d_mcg'] ?? 0),
            'vit_e_mg' => (float)($_POST['vit_e_mg'] ?? 0),
            'vit_k_mcg' => (float)($_POST['vit_k_mcg'] ?? 0),
            'iron_mg' => (float)($_POST['iron_mg'] ?? 0),
            'zinc_mg' => (float)($_POST['zinc_mg'] ?? 0),
            'calcium_mg' => (float)($_POST['calcium_mg'] ?? 0),
            'sodium_mg' => (float)($_POST['sodium_mg'] ?? 0),
            'potassium_mg' => (float)($_POST['potassium_mg'] ?? 0),
            'magnesium_mg' => (float)($_POST['magnesium_mg'] ?? 0),
            'phosphorus_mg' => (float)($_POST['phosphorus_mg'] ?? 0),
            'copper_mg' => (float)($_POST['copper_mg'] ?? 0),
            'iodine_mcg' => (float)($_POST['iodine_mcg'] ?? 0),
            'selenium_mcg' => (float)($_POST['selenium_mcg'] ?? 0),
            'omega3_g' => (float)($_POST['omega3_g'] ?? 0),
            'omega6_g' => (float)($_POST['omega6_g'] ?? 0),
            'mufa_g' => (float)($_POST['mufa_g'] ?? 0),
            'pufa_g' => (float)($_POST['pufa_g'] ?? 0),
            'trans_fat_g' => (float)($_POST['trans_fat_g'] ?? 0),
            'saturated_fat_g' => (float)($_POST['saturated_fat_g'] ?? 0)
            ];
            
            // Semua user (admin dan user biasa) langsung insert ke foods
            // Admin: is_verified = 1, User biasa: is_verified = 0
            $is_verified = ($current_user['role'] === 'admin') ? 1 : 0;
            
            // Check if foods table has source_link and source_custom_name columns
            // If not, we'll just use food_source_id
            $sql = "INSERT INTO foods (
            food_code, name_id, name_en, food_source_id, yield_factor,
            energy_kcal, energy_kj, moisture_g, protein_g, fat_g, carbohydrate_g, fiber_g, sugar_g, ash_g,
            vit_a_mcg, retinol_mcg, beta_carotene_mcg, total_carotene_mcg, vit_b1_mg, vit_b2_mg, vit_b3_mg, vit_c_mg,
            vit_b5_mg, vit_b6_mg, vit_b9_mcg, vit_b12_mcg, vit_d_mcg, vit_e_mg, vit_k_mcg,
            calcium_mg, phosphorus_mg, iron_mg, sodium_mg, potassium_mg, copper_mg, zinc_mg,
            magnesium_mg, iodine_mcg, selenium_mcg,
            omega3_g, omega6_g, mufa_g, pufa_g, trans_fat_g, saturated_fat_g,
            created_by, is_verified
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $params = [
            $food_code, $name_id, $name_en, $food_source_id, $yield_factor,
            $nutrition['energy_kcal'], $nutrition['energy_kj'], $nutrition['moisture_g'], $nutrition['protein_g'], $nutrition['fat_g'],
            $nutrition['carbohydrate_g'], $nutrition['fiber_g'], $nutrition['sugar_g'], $nutrition['ash_g'],
            $nutrition['vit_a_mcg'], $nutrition['retinol_mcg'], $nutrition['beta_carotene_mcg'], $nutrition['total_carotene_mcg'],
            $nutrition['vit_b1_mg'], $nutrition['vit_b2_mg'], $nutrition['vit_b3_mg'], $nutrition['vit_c_mg'],
            $nutrition['vit_b5_mg'], $nutrition['vit_b6_mg'], $nutrition['vit_b9_mcg'], $nutrition['vit_b12_mcg'],
            $nutrition['vit_d_mcg'], $nutrition['vit_e_mg'], $nutrition['vit_k_mcg'],
            $nutrition['calcium_mg'], $nutrition['phosphorus_mg'], $nutrition['iron_mg'],
            $nutrition['sodium_mg'], $nutrition['potassium_mg'], $nutrition['copper_mg'], $nutrition['zinc_mg'],
            $nutrition['magnesium_mg'], $nutrition['iodine_mcg'], $nutrition['selenium_mcg'],
            $nutrition['omega3_g'], $nutrition['omega6_g'], $nutrition['mufa_g'],
            $nutrition['pufa_g'], $nutrition['trans_fat_g'], $nutrition['saturated_fat_g'],
            $current_user['id'], $is_verified
            ];
            
            $stmt = $db->prepare($sql);
            if ($stmt->execute($params)) {
                $food_id = $db->lastInsertId();
                
                // Simpan source_reference dan source_link ke tabel terpisah jika ada
                // Atau bisa juga disimpan sebagai metadata
                if (!empty($source_reference) || !empty($source_link)) {
                    // Simpan ke food_metadata atau buat tabel baru jika belum ada
                    // Untuk sementara, kita skip karena perlu cek struktur database
                }
                
                if ($current_user['role'] === 'admin') {
                    $_SESSION['success'] = 'Makanan berhasil ditambahkan dan langsung terverifikasi!';
                } else {
                    $_SESSION['success'] = 'Makanan berhasil ditambahkan! Menunggu verifikasi admin sebelum dapat digunakan oleh user lain.';
                }
                // Redirect menggunakan JavaScript karena header sudah dikirim
                echo '<script>window.location.href = "index.php";</script>';
                exit;
            } else {
                $error = 'Gagal menambahkan makanan!';
            }
        }
    }
}
?>

<div class="row mb-4">
    <div class="col-12">
        <a href="index.php" class="btn btn-secondary mb-3">
            <i class="fas fa-arrow-left me-2"></i>Kembali
        </a>
        <h2 class="mb-0"><i class="fas fa-plus me-2"></i><?php echo $current_user['role'] === 'admin' ? 'Tambah Makanan Baru' : 'Request Tambah Makanan Baru'; ?></h2>
        <?php if ($current_user['role'] !== 'admin'): ?>
            <p class="text-muted">Isi form di bawah untuk mengajukan penambahan makanan baru. Request Anda akan ditinjau oleh admin.</p>
        <?php endif; ?>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<form method="POST" action="">
    <div class="row">
        <!-- Basic Info -->
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-info-circle me-2"></i>Informasi Dasar
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="food_code" class="form-label">Kode Makanan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="food_code" name="food_code" required>
                        <small class="text-muted">Harus unik (contoh: DKBM-001, USDA-123)</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="name_id" class="form-label">Nama (Indonesia) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name_id" name="name_id" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="name_en" class="form-label">Nama (English)</label>
                        <input type="text" class="form-control" id="name_en" name="name_en">
                    </div>
                    
                    <input type="hidden" name="format_type" id="format_type" value="TKPI">
                    
                    <div class="mb-3">
                        <label class="form-label">Sumber Data <span class="text-danger">*</span></label>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="source_type" id="source_select" value="select" checked onchange="toggleSourceInput()">
                            <label class="form-check-label" for="source_select">
                                Pilih dari daftar
                            </label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="source_type" id="source_custom" value="custom" onchange="toggleSourceInput()">
                            <label class="form-check-label" for="source_custom">
                                Ketik manual
                            </label>
                        </div>
                        
                        <div id="source_select_div">
                            <select class="form-select" id="food_source_id" name="food_source_id" onchange="autoDetectFormat()">
                                <option value="">Pilih Sumber</option>
                                <?php foreach ($food_sources as $source): ?>
                                    <option value="<?php echo $source['id']; ?>" data-name="<?php echo htmlspecialchars($source['name']); ?>"><?php echo htmlspecialchars($source['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Form Custom Source (muncul ketika custom dipilih) -->
                    <div id="source_custom_form" style="display: none;">
                        <div class="card mb-3 border-primary">
                            <div class="card-header bg-primary text-white">
                                <i class="fas fa-edit me-2"></i>Form Sumber Data Custom
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="source_custom_name" class="form-label">Nama Sumber <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="source_custom_name" name="source_custom_name" placeholder="Masukkan nama sumber (contoh: Buku Gizi Klinik, Website USDA, dll.)" onkeyup="autoDetectFormat()" onchange="autoDetectFormat()">
                                    <small class="text-muted">Nama sumber akan otomatis ditambahkan ke daftar jika belum ada</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="source_link" class="form-label">Link Sumber (Opsional)</label>
                                    <input type="url" class="form-control" id="source_link" name="source_link" placeholder="https://example.com/source">
                                    <small class="text-muted">Link ke sumber data jika tersedia (website, publikasi online, dll.)</small>
                                </div>
                                
                                <div class="mb-0">
                                    <label for="source_reference" class="form-label">Sumber/Referensi <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="source_reference" name="source_reference" rows="2" placeholder="Cantumkan sumber lengkap: nama buku, website, publikasi, dll."></textarea>
                                    <small class="text-muted">Wajib mencantumkan sumber/referensi data nutrisi (buku, website, publikasi, dll.)</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Form Sumber/Referensi untuk pilih dari daftar -->
                    <div id="source_reference_form">
                        <div class="mb-3">
                            <label for="source_reference_select" class="form-label">Sumber/Referensi <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="source_reference_select" name="source_reference" rows="2" required placeholder="Cantumkan sumber lengkap: nama buku, website, publikasi, dll."></textarea>
                            <small class="text-muted">Wajib mencantumkan sumber/referensi data nutrisi (buku, website, publikasi, dll.)</small>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="yield_factor" class="form-label">Faktor Masak/Olahan</label>
                        <input type="number" class="form-control" id="yield_factor" name="yield_factor" value="1.00" step="0.01" min="0.1">
                        <small class="text-muted">Faktor perubahan berat saat diolah (default: 1.00)</small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Makronutrien -->
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-chart-pie me-2"></i>Makronutrien (per 100g)
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="energy_kcal" class="form-label">Energi (kcal)</label>
                            <input type="number" class="form-control" id="energy_kcal" name="energy_kcal" step="0.01" min="0" value="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="energy_kj" class="form-label">Energi (kJ)</label>
                            <input type="number" class="form-control" id="energy_kj" name="energy_kj" step="0.01" min="0" value="0">
                            <small class="text-muted">Untuk FSANZ</small>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="moisture_g" class="form-label">Air/Moisture (g)</label>
                            <input type="number" class="form-control" id="moisture_g" name="moisture_g" step="0.01" min="0" value="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="ash_g" class="form-label">Abu/Ash (g)</label>
                            <input type="number" class="form-control" id="ash_g" name="ash_g" step="0.01" min="0" value="0">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="protein_g" class="form-label">Protein (g)</label>
                            <input type="number" class="form-control" id="protein_g" name="protein_g" step="0.01" min="0" value="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="fat_g" class="form-label">Lemak (g)</label>
                            <input type="number" class="form-control" id="fat_g" name="fat_g" step="0.01" min="0" value="0">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="carbohydrate_g" class="form-label">Karbohidrat (g)</label>
                            <input type="number" class="form-control" id="carbohydrate_g" name="carbohydrate_g" step="0.01" min="0" value="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="fiber_g" class="form-label">Serat (g)</label>
                            <input type="number" class="form-control" id="fiber_g" name="fiber_g" step="0.01" min="0" value="0">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="sugar_g" class="form-label">Gula (g)</label>
                        <input type="number" class="form-control" id="sugar_g" name="sugar_g" step="0.01" min="0" value="0">
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Vitamin -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-pills me-2"></i>Vitamin (per 100g)
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label for="vit_a_mcg" class="form-label">Vitamin A (mcg RAE)</label>
                    <input type="number" class="form-control" id="vit_a_mcg" name="vit_a_mcg" step="0.01" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="retinol_mcg" class="form-label">Retinol (mcg)</label>
                    <input type="number" class="form-control" id="retinol_mcg" name="retinol_mcg" step="0.01" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="beta_carotene_mcg" class="form-label">Beta-carotene (mcg)</label>
                    <input type="number" class="form-control" id="beta_carotene_mcg" name="beta_carotene_mcg" step="0.01" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="total_carotene_mcg" class="form-label">Karoten Total (mcg)</label>
                    <input type="number" class="form-control" id="total_carotene_mcg" name="total_carotene_mcg" step="0.01" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="vit_b1_mg" class="form-label">Vitamin B1 (mg)</label>
                    <input type="number" class="form-control" id="vit_b1_mg" name="vit_b1_mg" step="0.001" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="vit_b2_mg" class="form-label">Vitamin B2 (mg)</label>
                    <input type="number" class="form-control" id="vit_b2_mg" name="vit_b2_mg" step="0.001" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="vit_b3_mg" class="form-label">Vitamin B3 (mg)</label>
                    <input type="number" class="form-control" id="vit_b3_mg" name="vit_b3_mg" step="0.001" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="vit_b5_mg" class="form-label">Vitamin B5 (mg)</label>
                    <input type="number" class="form-control" id="vit_b5_mg" name="vit_b5_mg" step="0.001" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="vit_b6_mg" class="form-label">Vitamin B6 (mg)</label>
                    <input type="number" class="form-control" id="vit_b6_mg" name="vit_b6_mg" step="0.001" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="vit_b9_mcg" class="form-label">Vitamin B9/Folate (mcg)</label>
                    <input type="number" class="form-control" id="vit_b9_mcg" name="vit_b9_mcg" step="0.01" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="vit_b12_mcg" class="form-label">Vitamin B12 (mcg)</label>
                    <input type="number" class="form-control" id="vit_b12_mcg" name="vit_b12_mcg" step="0.01" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="vit_c_mg" class="form-label">Vitamin C (mg)</label>
                    <input type="number" class="form-control" id="vit_c_mg" name="vit_c_mg" step="0.01" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="vit_d_mcg" class="form-label">Vitamin D (mcg)</label>
                    <input type="number" class="form-control" id="vit_d_mcg" name="vit_d_mcg" step="0.01" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="vit_e_mg" class="form-label">Vitamin E (mg)</label>
                    <input type="number" class="form-control" id="vit_e_mg" name="vit_e_mg" step="0.01" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="vit_k_mcg" class="form-label">Vitamin K (mcg)</label>
                    <input type="number" class="form-control" id="vit_k_mcg" name="vit_k_mcg" step="0.01" min="0" value="0">
                </div>
            </div>
        </div>
    </div>
    
    <!-- Mineral -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-gem me-2"></i>Mineral (per 100g)
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label for="calcium_mg" class="form-label">Kalsium (mg)</label>
                    <input type="number" class="form-control" id="calcium_mg" name="calcium_mg" step="0.01" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="iron_mg" class="form-label">Besi (mg)</label>
                    <input type="number" class="form-control" id="iron_mg" name="iron_mg" step="0.01" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="zinc_mg" class="form-label">Zinc (mg)</label>
                    <input type="number" class="form-control" id="zinc_mg" name="zinc_mg" step="0.01" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="sodium_mg" class="form-label">Natrium (mg)</label>
                    <input type="number" class="form-control" id="sodium_mg" name="sodium_mg" step="0.01" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="potassium_mg" class="form-label">Kalium (mg)</label>
                    <input type="number" class="form-control" id="potassium_mg" name="potassium_mg" step="0.01" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="magnesium_mg" class="form-label">Magnesium (mg)</label>
                    <input type="number" class="form-control" id="magnesium_mg" name="magnesium_mg" step="0.01" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="phosphorus_mg" class="form-label">Fosfor (mg)</label>
                    <input type="number" class="form-control" id="phosphorus_mg" name="phosphorus_mg" step="0.01" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="iodine_mcg" class="form-label">Iodium (mcg)</label>
                    <input type="number" class="form-control" id="iodine_mcg" name="iodine_mcg" step="0.01" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="selenium_mcg" class="form-label">Selenium (mcg)</label>
                    <input type="number" class="form-control" id="selenium_mcg" name="selenium_mcg" step="0.01" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="copper_mg" class="form-label">Tembaga/Copper (mg)</label>
                    <input type="number" class="form-control" id="copper_mg" name="copper_mg" step="0.01" min="0" value="0">
                </div>
            </div>
        </div>
    </div>
    
    <!-- Asam Lemak -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-oil-can me-2"></i>Asam Lemak (per 100g)
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label for="omega3_g" class="form-label">Omega-3 (g)</label>
                    <input type="number" class="form-control" id="omega3_g" name="omega3_g" step="0.001" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="omega6_g" class="form-label">Omega-6 (g)</label>
                    <input type="number" class="form-control" id="omega6_g" name="omega6_g" step="0.001" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="mufa_g" class="form-label">MUFA (g)</label>
                    <input type="number" class="form-control" id="mufa_g" name="mufa_g" step="0.001" min="0" value="0">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="pufa_g" class="form-label">PUFA (g)</label>
                    <input type="number" class="form-control" id="pufa_g" name="pufa_g" step="0.001" min="0" value="0">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="saturated_fat_g" class="form-label">Lemak Jenuh (g)</label>
                    <input type="number" class="form-control" id="saturated_fat_g" name="saturated_fat_g" step="0.001" min="0" value="0">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="trans_fat_g" class="form-label">Lemak Trans (g)</label>
                    <input type="number" class="form-control" id="trans_fat_g" name="trans_fat_g" step="0.001" min="0" value="0">
                </div>
            </div>
        </div>
    </div>
    
    <div class="text-end">
        <a href="index.php" class="btn btn-secondary">Batal</a>
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-save me-2"></i>Simpan Makanan
        </button>
    </div>
</form>

<script>
function toggleSourceInput() {
    const sourceSelect = document.getElementById('source_select');
    const sourceCustom = document.getElementById('source_custom');
    const selectDiv = document.getElementById('source_select_div');
    const customForm = document.getElementById('source_custom_form');
    const referenceForm = document.getElementById('source_reference_form');
    const foodSourceId = document.getElementById('food_source_id');
    const sourceCustomName = document.getElementById('source_custom_name');
    const sourceReferenceSelect = document.getElementById('source_reference_select');
    const sourceReference = document.getElementById('source_reference');
    
    if (sourceSelect.checked) {
        selectDiv.style.display = 'block';
        customForm.style.display = 'none';
        referenceForm.style.display = 'block';
        foodSourceId.required = true;
        sourceCustomName.required = false;
        sourceReferenceSelect.required = true;
        sourceReference.required = false;
        // Clear custom form
        sourceCustomName.value = '';
        if (sourceReference) sourceReference.value = '';
    } else {
        selectDiv.style.display = 'none';
        customForm.style.display = 'block';
        referenceForm.style.display = 'none';
        foodSourceId.required = false;
        foodSourceId.value = '';
        sourceCustomName.required = true;
        sourceReferenceSelect.required = false;
        sourceReference.required = true;
        // Clear select form
        sourceReferenceSelect.value = '';
    }
    
    // Auto detect format setelah toggle
    autoDetectFormat();
}

function autoDetectFormat() {
    const sourceSelect = document.getElementById('source_select');
    const formatType = document.getElementById('format_type');
    let sourceName = '';
    
    if (sourceSelect.checked) {
        // Ambil dari dropdown
        const foodSourceId = document.getElementById('food_source_id');
        const selectedOption = foodSourceId.options[foodSourceId.selectedIndex];
        if (selectedOption && selectedOption.value) {
            sourceName = selectedOption.getAttribute('data-name') || selectedOption.text;
        }
    } else {
        // Ambil dari input manual
        const sourceCustomName = document.getElementById('source_custom_name');
        sourceName = sourceCustomName.value;
    }
    
    // Auto detect format berdasarkan nama sumber
    sourceName = sourceName.toUpperCase();
    let format = 'TKPI';
    
    if (sourceName.includes('FSANZ') || sourceName.includes('FOOD STANDARDS AUSTRALIA')) {
        format = 'FSANZ';
    } else if (sourceName.includes('TKPI') || sourceName.includes('DKBM') || sourceName.includes('TABEL KOMPOSISI PANGAN')) {
        format = 'TKPI';
    }
    
    // Update format (hidden field)
    formatType.value = format;
}
</script>

<?php require_once '../includes/footer.php'; ?>

