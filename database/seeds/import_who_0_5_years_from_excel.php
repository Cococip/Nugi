<?php
/**
 * Script untuk mengimpor data WHO 0-5 tahun dari file Excel
 * Folder: data/DATA PERCENTIL DAN Z SCORE BALITA 0-5 TAHUN
 * 
 * Format file:
 * - Berat badan menurut usia (BB/U): Weight-for-Age
 * - Panjang badan menurut usia (TB/U): Length/Height-for-Age
 * - Berat badan menurut panjang badan (BB/PB): Weight-for-Length/Height
 * 
 * Usage: php database/seeds/import_who_0_5_years_from_excel.php
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

$db = Database::getInstance()->getConnection();

// Pastikan tabel ada
$createTableSQL = "
CREATE TABLE IF NOT EXISTS growth_reference_zscore_percentile (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reference_type ENUM('WHO', 'PERMENKES') NOT NULL,
    indicator_type ENUM('BB/U', 'TB/U', 'IMT/U', 'BB/PB') NOT NULL,
    gender ENUM('male', 'female') NOT NULL,
    age_years INT DEFAULT 0,
    age_months INT DEFAULT 0,
    age_days INT DEFAULT 0,
    age_weeks INT DEFAULT 0,
    sd4neg DECIMAL(10, 2) NULL,
    sd3neg DECIMAL(10, 2) NULL,
    sd2neg DECIMAL(10, 2) NULL,
    sd1neg DECIMAL(10, 2) NULL,
    sd0 DECIMAL(10, 2) NULL,
    sd1 DECIMAL(10, 2) NULL,
    sd2 DECIMAL(10, 2) NULL,
    sd3 DECIMAL(10, 2) NULL,
    sd4 DECIMAL(10, 2) NULL,
    p01 DECIMAL(10, 2) NULL,
    p1 DECIMAL(10, 2) NULL,
    p3 DECIMAL(10, 2) NULL,
    p5 DECIMAL(10, 2) NULL,
    p10 DECIMAL(10, 2) NULL,
    p15 DECIMAL(10, 2) NULL,
    p25 DECIMAL(10, 2) NULL,
    p50 DECIMAL(10, 2) NULL,
    p75 DECIMAL(10, 2) NULL,
    p85 DECIMAL(10, 2) NULL,
    p90 DECIMAL(10, 2) NULL,
    p95 DECIMAL(10, 2) NULL,
    p97 DECIMAL(10, 2) NULL,
    p99 DECIMAL(10, 2) NULL,
    p999 DECIMAL(10, 2) NULL,
    notes TEXT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_reference (reference_type, indicator_type, gender, age_years, age_months, age_days, age_weeks),
    INDEX idx_reference_type (reference_type),
    INDEX idx_indicator (indicator_type),
    INDEX idx_gender (gender),
    INDEX idx_age (age_years, age_months, age_days, age_weeks),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";
try {
    $db->exec($createTableSQL);
    echo "✅ Tabel growth_reference_zscore_percentile sudah siap\n";
} catch (PDOException $e) {
    echo "⚠️  Tabel mungkin sudah ada: " . $e->getMessage() . "\n";
}

// Function to read Excel file
function readExcelFileForWHO($file_path) {
    $rows = [];
    
    if (!class_exists('ZipArchive')) {
        throw new Exception('Extension ZipArchive tidak tersedia.');
    }
    
    $zip = new ZipArchive();
    if ($zip->open($file_path) !== TRUE) {
        throw new Exception('Gagal membuka file: ' . basename($file_path));
    }
    
    // Read shared strings
    $sharedStrings = [];
    $sharedStringsXML = $zip->getFromName('xl/sharedStrings.xml');
    if ($sharedStringsXML) {
        // Remove namespace declarations to simplify parsing
        $sharedStringsXML = preg_replace('/xmlns[^=]*="[^"]*"/i', '', $sharedStringsXML);
        $xml = @simplexml_load_string($sharedStringsXML);
        if ($xml) {
            $stringItems = $xml->xpath('//si');
            if (is_array($stringItems)) {
                foreach ($stringItems as $si) {
                    $t = $si->xpath('.//t');
                    if (is_array($t) && !empty($t)) {
                        $sharedStrings[] = (string)($t[0]);
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }
    }
    
    // Read worksheet
    $sheetFiles = ['xl/worksheets/sheet1.xml', 'xl/worksheets/sheet.xml'];
    $worksheetXML = null;
    
    foreach ($sheetFiles as $sheetFile) {
        $worksheetXML = $zip->getFromName($sheetFile);
        if ($worksheetXML) break;
    }
    
    if (!$worksheetXML) {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $filename = $zip->getNameIndex($i);
            if (preg_match('/xl\/worksheets\/sheet\d+\.xml$/', $filename)) {
                $worksheetXML = $zip->getFromName($filename);
                break;
            }
        }
    }
    
    if ($worksheetXML) {
        // Remove namespace declarations
        $worksheetXML = preg_replace('/xmlns[^=]*="[^"]*"/i', '', $worksheetXML);
        $xml = @simplexml_load_string($worksheetXML);
        if ($xml) {
            $sheetRows = $xml->xpath('//row');
            
            if (is_array($sheetRows)) {
                foreach ($sheetRows as $row) {
                    $rowData = [];
                    $cells = $row->xpath('.//c');
                    
                    if (!is_array($cells)) continue;
                    
                    // Get max column
                    $maxCol = 0;
                    foreach ($cells as $cell) {
                        $col = (string)($cell['r'] ?? '');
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
                    
                    if ($maxCol == 0) continue;
                    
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
                            $colIndex--;
                            
                            $value = (string)($cell->v ?? '');
                            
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
    }
    
    $zip->close();
    return $rows;
}

// Mapping file Excel
$dataDir = __DIR__ . '/../../data/DATA PERCENTIL DAN Z SCORE BALITA 0-5 TAHUN/';
$files = [
    // BB/U - Boys
    [
        'file' => $dataDir . 'Persentil anak laki-laki tabel lengkap (Berat badan menurut usia).xlsx',
        'gender' => 'male',
        'indicator' => 'BB/U',
        'data_type' => 'percentile'
    ],
    [
        'file' => $dataDir . 'Skor z anak laki-laki tabel yang diperluas (Berat badan menurut usia).xlsx',
        'gender' => 'male',
        'indicator' => 'BB/U',
        'data_type' => 'zscore'
    ],
    // BB/U - Girls
    [
        'file' => $dataDir . 'Persentil anak perempuan tabel lengkap (Berat badan menurut usia).xlsx',
        'gender' => 'female',
        'indicator' => 'BB/U',
        'data_type' => 'percentile'
    ],
    [
        'file' => $dataDir . 'Skor z anak perempuan tabel lengkap (Berat badan menurut usia).xlsx',
        'gender' => 'female',
        'indicator' => 'BB/U',
        'data_type' => 'zscore'
    ],
    // TB/U - Boys
    [
        'file' => $dataDir . 'Boys percentiles expanded tables (Lengthheight-for-age).xlsx',
        'gender' => 'male',
        'indicator' => 'TB/U',
        'data_type' => 'percentile'
    ],
    [
        'file' => $dataDir . 'Boys z-scores expanded tables (Lengthheight-for-age).xlsx',
        'gender' => 'male',
        'indicator' => 'TB/U',
        'data_type' => 'zscore'
    ],
    // TB/U - Girls
    [
        'file' => $dataDir . 'Girls percentiles expanded tables (Lengthheight-for-age).xlsx',
        'gender' => 'female',
        'indicator' => 'TB/U',
        'data_type' => 'percentile'
    ],
    [
        'file' => $dataDir . 'Girls z-scores expanded tables (Lengthheight-for-age).xlsx',
        'gender' => 'female',
        'indicator' => 'TB/U',
        'data_type' => 'zscore'
    ],
    // BB/PB - Boys
    [
        'file' => $dataDir . 'Persentil anak laki-laki tabel yang diperluas (Berat badan terhadap tinggi badan).xlsx',
        'gender' => 'male',
        'indicator' => 'BB/PB',
        'data_type' => 'percentile'
    ],
    [
        'file' => $dataDir . 'Skor z anak laki-laki tabel yang diperluas (Berat badan berdasarkan tinggi badan).xlsx',
        'gender' => 'male',
        'indicator' => 'BB/PB',
        'data_type' => 'zscore'
    ],
    [
        'file' => $dataDir . 'Persentil anak laki-laki tabel-diperluas (Berat-untuk-tinggi).xlsx',
        'gender' => 'male',
        'indicator' => 'BB/PB',
        'data_type' => 'percentile'
    ],
    [
        'file' => $dataDir . 'Skor z anak laki-laki tabel yang diperluas (Bobot berdasarkan panjang).xlsx',
        'gender' => 'male',
        'indicator' => 'BB/PB',
        'data_type' => 'zscore'
    ],
    // BB/PB - Girls
    [
        'file' => $dataDir . 'Persentil Anak Perempuan Tabel Lengkap (Berat Badan Berdasarkan Tinggi Badan).xlsx',
        'gender' => 'female',
        'indicator' => 'BB/PB',
        'data_type' => 'percentile'
    ],
    [
        'file' => $dataDir . 'Persentil anak perempuan tabel yang diperluas (Berat badan terhadap tinggi badan).xlsx',
        'gender' => 'female',
        'indicator' => 'BB/PB',
        'data_type' => 'percentile'
    ],
    [
        'file' => $dataDir . 'Skor-z anak perempuan tabel yang diperluas (Berat-untuk-tinggi).xlsx',
        'gender' => 'female',
        'indicator' => 'BB/PB',
        'data_type' => 'zscore'
    ],
    [
        'file' => $dataDir . 'Skor z perempuan tabel yang diperluas (Berat-untuk-panjang).xlsx',
        'gender' => 'female',
        'indicator' => 'BB/PB',
        'data_type' => 'zscore'
    ]
];

$totalInserted = 0;
$totalUpdated = 0;
$totalErrors = 0;
$totalZScoreInserted = 0;
$totalZScoreUpdated = 0;

    foreach ($files as $fileConfig) {
        $filePath = $fileConfig['file'];
        $gender = $fileConfig['gender'];
        $indicator = $fileConfig['indicator'];
        $dataType = $fileConfig['data_type'];
        
        if (!file_exists($filePath)) {
            echo "⚠️  File tidak ditemukan: " . basename($filePath) . "\n";
            $totalErrors++;
            continue;
        }
        
        // Determine if this is expanded table (days) or monthly table (months) based on filename
        $filename = basename($filePath);
        $isExpandedTable = false;
        if (stripos($filename, 'diperluas') !== false || 
            stripos($filename, 'expanded') !== false ||
            stripos($filename, 'tabel yang diperluas') !== false) {
            $isExpandedTable = true;
        }
        
        echo "\n📄 Memproses: " . basename($filePath) . "\n";
        echo "   Gender: {$gender}, Indicator: {$indicator}, Type: {$dataType}\n";
        echo "   Table Type: " . ($isExpandedTable ? "Expanded (Days)" : "Monthly (Months)") . "\n";
    
    try {
        $rows = readExcelFileForWHO($filePath);
    } catch (Exception $e) {
        echo "   ❌ Error: " . $e->getMessage() . "\n";
        $totalErrors++;
        continue;
    }
    
    if (empty($rows)) {
        echo "   ⚠️  File kosong\n";
        $totalErrors++;
        continue;
    }
    
    // Skip header - cari baris pertama yang berisi header
    $headerRow = null;
    $headerRowIndex = 0;
    foreach ($rows as $idx => $row) {
        $rowLower = array_map('strtolower', array_map('trim', $row));
        // Cari baris yang berisi kolom L, M, S
        if (in_array('l', $rowLower) && in_array('m', $rowLower) && in_array('s', $rowLower)) {
            $headerRow = $row;
            $headerRowIndex = $idx;
            // Hapus baris header dari array rows
            unset($rows[$idx]);
            $rows = array_values($rows); // Re-index array
            break;
        }
    }
    
    if (empty($headerRow)) {
        echo "   ⚠️  Header tidak ditemukan\n";
        $totalErrors++;
        continue;
    }
    
    // Convert header to lowercase
    $headerLower = array_map('strtolower', array_map('trim', $headerRow));
    
    // Find column indices
    $ageColIndex = -1;
    $lIndex = -1;
    $mIndex = -1;
    $sIndex = -1;
    
    foreach ($headerLower as $idx => $col) {
        if (in_array($col, ['week', 'month', 'day', 'age', 'length', 'height', 'cm'])) {
            $ageColIndex = $idx;
        }
        if ($col === 'l') $lIndex = $idx;
        if ($col === 'm') $mIndex = $idx;
        if ($col === 's') $sIndex = $idx;
    }
    
    if ($ageColIndex < 0 || $lIndex < 0 || $mIndex < 0 || $sIndex < 0) {
        echo "   ⚠️  Kolom tidak ditemukan (Age: {$ageColIndex}, L: {$lIndex}, M: {$mIndex}, S: {$sIndex})\n";
        $totalErrors++;
        continue;
    }
    
    // Additional check: If file contains data with age > 60, it's likely expanded table
    // This handles cases where "tabel lengkap" actually contains expanded data
    if (!$isExpandedTable && ($indicator === 'BB/U' || $indicator === 'TB/U')) {
        // Quick scan first 100 rows to determine if it's expanded
        $maxAgeInFile = 0;
        $sampleRows = array_slice($rows, 0, min(100, count($rows)));
        foreach ($sampleRows as $sampleRow) {
            if (empty($sampleRow) || count($sampleRow) <= $ageColIndex) continue;
            $ageValueStr = trim($sampleRow[$ageColIndex] ?? '');
            if (!empty($ageValueStr) && is_numeric($ageValueStr)) {
                $ageValue = (float)$ageValueStr;
                if ($ageValue > $maxAgeInFile) $maxAgeInFile = $ageValue;
            }
        }
        // If max age > 60, it's likely expanded table (days)
        if ($maxAgeInFile > 60) {
            $isExpandedTable = true;
            echo "   ℹ️  File terdeteksi sebagai expanded table (max age dalam sample: {$maxAgeInFile})\n";
        }
    }
    
    // Detect Z-score or Percentile columns
    $zscoreColumns = [];
    $percentileColumns = [];
    
    foreach ($headerLower as $idx => $col) {
        if ($col === 'sd4neg') $zscoreColumns['sd4neg'] = $idx;
        if ($col === 'sd3neg') $zscoreColumns['sd3neg'] = $idx;
        if ($col === 'sd2neg') $zscoreColumns['sd2neg'] = $idx;
        if ($col === 'sd1neg') $zscoreColumns['sd1neg'] = $idx;
        if ($col === 'sd0') $zscoreColumns['sd0'] = $idx;
        if ($col === 'sd1') $zscoreColumns['sd1'] = $idx;
        if ($col === 'sd2') $zscoreColumns['sd2'] = $idx;
        if ($col === 'sd3') $zscoreColumns['sd3'] = $idx;
        if ($col === 'sd4') $zscoreColumns['sd4'] = $idx;
        
        if ($col === 'p01') $percentileColumns['p01'] = $idx;
        if ($col === 'p1') $percentileColumns['p1'] = $idx;
        if ($col === 'p3') $percentileColumns['p3'] = $idx;
        if ($col === 'p5') $percentileColumns['p5'] = $idx;
        if ($col === 'p10') $percentileColumns['p10'] = $idx;
        if ($col === 'p15') $percentileColumns['p15'] = $idx;
        if ($col === 'p25') $percentileColumns['p25'] = $idx;
        if ($col === 'p50') $percentileColumns['p50'] = $idx;
        if ($col === 'p75') $percentileColumns['p75'] = $idx;
        if ($col === 'p85') $percentileColumns['p85'] = $idx;
        if ($col === 'p90') $percentileColumns['p90'] = $idx;
        if ($col === 'p95') $percentileColumns['p95'] = $idx;
        if ($col === 'p97') $percentileColumns['p97'] = $idx;
        if ($col === 'p99') $percentileColumns['p99'] = $idx;
        if ($col === 'p999') $percentileColumns['p999'] = $idx;
    }
    
    $processed = 0;
    $inserted = 0;
    $updated = 0;
    $zscoreInserted = 0;
    $zscoreUpdated = 0;
    
    foreach ($rows as $rowNum => $row) {
        if (empty($row) || count($row) <= $ageColIndex) continue;
        
        // Parse age/length value
        $ageValueStr = trim($row[$ageColIndex] ?? '');
        if (empty($ageValueStr) || !is_numeric($ageValueStr)) continue;
        
        $ageValue = (float)$ageValueStr;
        
        // Validasi ageValue - untuk BB/U dan TB/U, maksimal 1825 hari atau 60 bulan
        // Untuk BB/PB, range 45-120 cm (untuk bayi dan balita)
        if ($indicator === 'BB/PB') {
            // BB/PB menggunakan length/height dalam cm
            // Range valid: 45-120 cm untuk bayi dan balita
            if ($ageValue < 45 || $ageValue > 120) {
                continue; // Skip jika length tidak valid
            }
        } else {
            // Untuk BB/U dan TB/U, skip jika ageValue terlalu besar (kemungkinan error parsing)
            if ($ageValue > 2000) {
                continue; // Skip data yang tidak masuk akal
            }
        }
        
        // Parse L, M, S
        $L = isset($row[$lIndex]) ? floatval($row[$lIndex]) : null;
        $M = isset($row[$mIndex]) ? floatval($row[$mIndex]) : null;
        $S = isset($row[$sIndex]) ? floatval($row[$sIndex]) : null;
        
        if ($L === null || $M === null || $S === null || 
            !is_finite($L) || !is_finite($M) || !is_finite($S) ||
            $M <= 0 || $S <= 0) {
            continue;
        }
        
        // Validasi M dan S untuk semua indikator
        if ($indicator === 'BB/U') {
            // M untuk BB/U harus dalam range 2.0-30.0 kg
            if ($M < 2.0 || $M > 30.0) {
                continue;
            }
        } elseif ($indicator === 'TB/U') {
            // M untuk TB/U harus dalam range 40-120 cm
            if ($M < 40 || $M > 120) {
                continue;
            }
        } elseif ($indicator === 'BB/PB') {
            // M untuk BB/PB harus dalam range 2.0-30.0 kg (berat badan)
            if ($M < 2.0 || $M > 30.0) {
                continue;
            }
        }
        
        // Determine age unit based on indicator and value
        $age_years = 0;
        $age_months = 0;
        $age_days = 0;
        $age_weeks = 0;
        $length_cm = null; // For BB/PB, age column is actually length/height
        
        if ($indicator === 'BB/PB') {
            // For BB/PB, age column is length/height in cm
            $length_cm = $ageValue;
            // We'll store this in age_days as a special marker, or use a different approach
            // Actually, for BB/PB we need to query by length, not age
            // Let's use age_days to store length in cm * 10 to preserve decimals
            $age_days = (int)($length_cm * 10);
        } else {
            // For BB/U and TB/U, determine if it's day, week, or month
            // IMPORTANT: Use $isExpandedTable variable from outer scope (set based on filename)
            // Expanded tables: "tabel yang diperluas" or "expanded tables" = days (0-1825)
            // Monthly tables: "tabel lengkap" or "complete tables" = months (0-60)
            
            if ($isExpandedTable) {
                // EXPANDED TABLES: Data dalam HARI (0-1825 days = 0-5 years)
                // File seperti: "Skor z anak laki-laki tabel yang diperluas (Berat badan menurut usia).xlsx"
                // Data dimulai dari 0 hari, 1 hari, 2 hari, ... sampai 1825 hari
                $age_days = (int)$ageValue;
                
                // Calculate derived values
                if ($ageValue >= 7) {
                    $age_weeks = (int)($ageValue / 7);
                }
                if ($ageValue >= 30.44) {
                    $age_months = (int)($ageValue / 30.4375);
                }
                if ($ageValue >= 365.25) {
                    $age_years = (int)($ageValue / 365.25);
                }
                
                // For birth (0 days), also set age_months = 0
                if ($ageValue == 0) {
                    $age_months = 0;
                }
            } else {
                // MONTHLY TABLES: Data dalam BULAN (0-60 months)
                // File seperti: "Persentil anak laki-laki tabel lengkap (Berat badan menurut usia).xlsx"
                // Data dimulai dari 0 bulan, 1 bulan, 2 bulan, ... sampai 60 bulan
                // IMPORTANT: Validasi ageValue untuk monthly tables
                if ($ageValue < 0 || $ageValue > 60) {
                    continue; // Skip jika di luar range valid
                }
                
                $age_months = (int)$ageValue;
                
                // Calculate age_days
                if ($ageValue == 0) {
                    $age_days = 0; // Birth (0 days, 0 months)
                } else {
                    // Calculate approximate days for this month
                    $age_days = (int)($ageValue * 30.4375);
                }
                
                // Calculate derived values
                if ($age_days >= 7) {
                    $age_weeks = (int)($age_days / 7);
                }
                if ($ageValue >= 12) {
                    $age_years = (int)($ageValue / 12);
                }
            }
            
            // Ensure age_days is set for all cases (including 0)
            if ($age_days == 0 && $age_months == 0 && $ageValue == 0) {
                $age_days = 0; // Birth (0 days, 0 months)
            }
        }
        
        // Import LMS data (termasuk BB/PB)
        // Untuk BB/PB, gunakan query khusus berdasarkan age_days (yang menyimpan length_cm * 10)
        if ($indicator === 'BB/PB') {
            // Untuk BB/PB, lookup berdasarkan age_days (length_cm * 10)
            $stmt = $db->prepare("
                SELECT id FROM growth_reference_lms 
                WHERE reference_type = 'WHO' 
                AND indicator_type = ? 
                AND gender = ? 
                AND age_days = ?
            ");
            $stmt->execute([$indicator, $gender, $age_days]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                $stmt = $db->prepare("
                    UPDATE growth_reference_lms 
                    SET lambda_l = ?, mu_m = ?, sigma_s = ?, is_active = 1
                    WHERE id = ?
                ");
                $stmt->execute([$L, $M, $S, $existing['id']]);
                $updated++;
            } else {
                $stmt = $db->prepare("
                    INSERT INTO growth_reference_lms 
                    (reference_type, indicator_type, gender, age_years, age_months, age_days, lambda_l, mu_m, sigma_s, is_active)
                    VALUES ('WHO', ?, ?, ?, ?, ?, ?, ?, ?, 1)
                ");
                $stmt->execute([$indicator, $gender, $age_years, $age_months, $age_days, $L, $M, $S]);
                $inserted++;
            }
        } else {
            // Untuk BB/U dan TB/U, gunakan INSERT ... ON DUPLICATE KEY UPDATE
            // IMPORTANT: Untuk expanded tables (days), prioritas age_days
            // Untuk monthly tables (months), prioritas age_months
            // Gunakan ON DUPLICATE KEY UPDATE untuk menghindari error duplicate
            try {
                $stmt = $db->prepare("
                    INSERT INTO growth_reference_lms 
                    (reference_type, indicator_type, gender, age_years, age_months, age_days, lambda_l, mu_m, sigma_s, is_active)
                    VALUES ('WHO', ?, ?, ?, ?, ?, ?, ?, ?, 1)
                    ON DUPLICATE KEY UPDATE
                        lambda_l = VALUES(lambda_l),
                        mu_m = VALUES(mu_m),
                        sigma_s = VALUES(sigma_s),
                        age_years = VALUES(age_years),
                        age_months = VALUES(age_months),
                        age_days = VALUES(age_days),
                        is_active = 1
                ");
                $stmt->execute([$indicator, $gender, $age_years, $age_months, $age_days, $L, $M, $S]);
                
                if ($stmt->rowCount() > 0) {
                    // Check if it was insert or update
                    $stmtCheck = $db->prepare("
                        SELECT id FROM growth_reference_lms 
                        WHERE reference_type = 'WHO' 
                        AND indicator_type = ? 
                        AND gender = ? 
                        AND age_years = ?
                        AND age_months = ?
                        AND age_days = ?
                    ");
                    $stmtCheck->execute([$indicator, $gender, $age_years, $age_months, $age_days]);
                    $existing = $stmtCheck->fetch();
                    
                    if ($existing) {
                        $updated++;
                    } else {
                        $inserted++;
                    }
                }
            } catch (PDOException $e) {
                // If duplicate key error, try update
                if ($e->getCode() == 23000) {
                    $stmt = $db->prepare("
                        UPDATE growth_reference_lms 
                        SET lambda_l = ?, mu_m = ?, sigma_s = ?, 
                            age_years = ?, age_months = ?, age_days = ?, is_active = 1
                        WHERE reference_type = 'WHO' 
                        AND indicator_type = ? 
                        AND gender = ? 
                        AND age_years = ?
                        AND age_months = ?
                        AND age_days = ?
                    ");
                    $stmt->execute([$L, $M, $S, $age_years, $age_months, $age_days, $indicator, $gender, $age_years, $age_months, $age_days]);
                    if ($stmt->rowCount() > 0) {
                        $updated++;
                    }
                } else {
                    throw $e;
                }
            }
        }
        
        // Import Z-score/Percentile data
        $sd4neg = null; $sd3neg = null; $sd2neg = null; $sd1neg = null; $sd0 = null;
        $sd1 = null; $sd2 = null; $sd3 = null; $sd4 = null;
        $p01 = null; $p1 = null; $p3 = null; $p5 = null; $p10 = null; $p15 = null;
        $p25 = null; $p50 = null; $p75 = null; $p85 = null; $p90 = null;
        $p95 = null; $p97 = null; $p99 = null; $p999 = null;
        
        if ($dataType === 'zscore' && !empty($zscoreColumns)) {
            foreach ($zscoreColumns as $key => $idx) {
                if (isset($row[$idx]) && $row[$idx] !== '') {
                    ${$key} = floatval($row[$idx]);
                }
            }
        }
        
        if ($dataType === 'percentile' && !empty($percentileColumns)) {
            foreach ($percentileColumns as $key => $idx) {
                if (isset($row[$idx]) && $row[$idx] !== '') {
                    ${$key} = floatval($row[$idx]);
                }
            }
        }
        
        // Check if Z-score/Percentile record exists
        $stmt = $db->prepare("
            SELECT id FROM growth_reference_zscore_percentile 
            WHERE reference_type = 'WHO' 
            AND indicator_type = ? 
            AND gender = ? 
            AND age_years = ? 
            AND age_months = ? 
            AND age_days = ? 
            AND age_weeks = ?
        ");
        $stmt->execute([$indicator, $gender, $age_years, $age_months, $age_days, $age_weeks]);
        $existingZP = $stmt->fetch();
        
        if ($existingZP) {
            $stmt = $db->prepare("
                UPDATE growth_reference_zscore_percentile 
                SET sd4neg = COALESCE(?, sd4neg), sd3neg = COALESCE(?, sd3neg), sd2neg = COALESCE(?, sd2neg), 
                    sd1neg = COALESCE(?, sd1neg), sd0 = COALESCE(?, sd0), sd1 = COALESCE(?, sd1), 
                    sd2 = COALESCE(?, sd2), sd3 = COALESCE(?, sd3), sd4 = COALESCE(?, sd4),
                    p01 = COALESCE(?, p01), p1 = COALESCE(?, p1), p3 = COALESCE(?, p3), p5 = COALESCE(?, p5),
                    p10 = COALESCE(?, p10), p15 = COALESCE(?, p15), p25 = COALESCE(?, p25), p50 = COALESCE(?, p50),
                    p75 = COALESCE(?, p75), p85 = COALESCE(?, p85), p90 = COALESCE(?, p90), p95 = COALESCE(?, p95),
                    p97 = COALESCE(?, p97), p99 = COALESCE(?, p99), p999 = COALESCE(?, p999),
                    is_active = 1
                WHERE id = ?
            ");
            $stmt->execute([
                $sd4neg, $sd3neg, $sd2neg, $sd1neg, $sd0, $sd1, $sd2, $sd3, $sd4,
                $p01, $p1, $p3, $p5, $p10, $p15, $p25, $p50,
                $p75, $p85, $p90, $p95, $p97, $p99, $p999,
                $existingZP['id']
            ]);
            $zscoreUpdated++;
        } else {
            $stmt = $db->prepare("
                INSERT INTO growth_reference_zscore_percentile 
                (reference_type, indicator_type, gender, age_years, age_months, age_days, age_weeks,
                 sd4neg, sd3neg, sd2neg, sd1neg, sd0, sd1, sd2, sd3, sd4,
                 p01, p1, p3, p5, p10, p15, p25, p50, p75, p85, p90, p95, p97, p99, p999,
                 is_active)
                VALUES ('WHO', ?, ?, ?, ?, ?, ?,
                        ?, ?, ?, ?, ?, ?, ?, ?, ?,
                        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                        1)
            ");
            $stmt->execute([
                $indicator, $gender, $age_years, $age_months, $age_days, $age_weeks,
                $sd4neg, $sd3neg, $sd2neg, $sd1neg, $sd0, $sd1, $sd2, $sd3, $sd4,
                $p01, $p1, $p3, $p5, $p10, $p15, $p25, $p50,
                $p75, $p85, $p90, $p95, $p97, $p99, $p999
            ]);
            $zscoreInserted++;
        }
        
        $processed++;
    }
    
    echo "   ✅ Diproses: {$processed} baris, LMS Inserted: {$inserted}, Updated: {$updated}\n";
    echo "   📊 Z-Score/Percentile: Inserted: {$zscoreInserted}, Updated: {$zscoreUpdated}\n";
    $totalInserted += $inserted;
    $totalUpdated += $updated;
    $totalZScoreInserted += $zscoreInserted;
    $totalZScoreUpdated += $zscoreUpdated;
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "📊 RINGKASAN:\n";
echo "   LMS Data:\n";
echo "      Total Inserted: {$totalInserted}\n";
echo "      Total Updated: {$totalUpdated}\n";
echo "   Z-Score/Percentile Data:\n";
echo "      Total Inserted: {$totalZScoreInserted}\n";
echo "      Total Updated: {$totalZScoreUpdated}\n";
echo "   Total Errors: {$totalErrors}\n";
echo str_repeat("=", 60) . "\n";
echo "✅ Import selesai!\n";

