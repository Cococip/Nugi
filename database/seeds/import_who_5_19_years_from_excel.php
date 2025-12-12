<?php
/**
 * Script untuk mengimpor data WHO 5-19 tahun dari file Excel
 * Folder: data/DATA PERCENTIL DAN Z SCORE 5-19 TAHUN
 * 
 * Format file:
 * - Height-for-age (TB/U): 5-19 years
 * - Weight-for-age (BB/U): 5-10 years
 * - BMI-for-age (IMT/U): 5-19 years
 * 
 * Usage: php database/seeds/import_who_5_19_years_from_excel.php
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

$db = Database::getInstance()->getConnection();

// Pastikan tabel ada
$createTableSQL = "
CREATE TABLE IF NOT EXISTS growth_reference_lms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reference_type ENUM('WHO', 'PERMENKES') NOT NULL,
    indicator_type ENUM('BB/U', 'TB/U', 'IMT/U', 'BB/PB') NOT NULL,
    gender ENUM('male', 'female') NOT NULL,
    age_years INT DEFAULT 0,
    age_months INT DEFAULT 0,
    age_days INT DEFAULT 0,
    lambda_l DECIMAL(10, 6) NOT NULL,
    mu_m DECIMAL(10, 4) NOT NULL,
    sigma_s DECIMAL(10, 6) NOT NULL,
    notes TEXT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_reference (reference_type, indicator_type, gender, age_years, age_months, age_days),
    INDEX idx_reference_type (reference_type),
    INDEX idx_indicator (indicator_type),
    INDEX idx_gender (gender),
    INDEX idx_age (age_years, age_months),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";
try {
    $db->exec($createTableSQL);
    echo "✅ Tabel growth_reference_lms sudah siap\n";
} catch (PDOException $e) {
    echo "⚠️  Tabel mungkin sudah ada: " . $e->getMessage() . "\n";
}

$createTableSQL2 = "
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
    $db->exec($createTableSQL2);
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
        $worksheetXML = preg_replace('/xmlns[^=]*="[^"]*"/i', '', $worksheetXML);
        $xml = @simplexml_load_string($worksheetXML);
        if ($xml) {
            $sheetRows = $xml->xpath('//row');
            
            if (is_array($sheetRows)) {
                foreach ($sheetRows as $row) {
                    $rowData = [];
                    $cells = $row->xpath('.//c');
                    
                    if (!is_array($cells)) continue;
                    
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

// Mapping file Excel untuk 5-19 tahun
$dataDir = __DIR__ . '/../../data/DATA PERCENTIL DAN Z SCORE 5-19 TAHUN/';
$files = [
    // TB/U (Height-for-age) - Boys
    [
        'file' => $dataDir . 'hfa-boys-perc-who2007-Height-for-age (5-19 years).xlsx',
        'gender' => 'male',
        'indicator' => 'TB/U',
        'data_type' => 'percentile'
    ],
    [
        'file' => $dataDir . 'hfa-boys-z-who-2007-Height-for-age (5-19 years).xlsx',
        'gender' => 'male',
        'indicator' => 'TB/U',
        'data_type' => 'zscore'
    ],
    // TB/U (Height-for-age) - Girls
    [
        'file' => $dataDir . 'hfa-girls-perc-who2007-Height-for-age (5-19 years).xlsx',
        'gender' => 'female',
        'indicator' => 'TB/U',
        'data_type' => 'percentile'
    ],
    [
        'file' => $dataDir . 'hfa-girls-z-who-2007-Height-for-age (5-19 years).xlsx',
        'gender' => 'female',
        'indicator' => 'TB/U',
        'data_type' => 'zscore'
    ],
    // BB/U (Weight-for-age) - Boys (5-10 years)
    [
        'file' => $dataDir . 'hfa-boys-perc-who2007-Weight-for-age (5-10 years).xlsx',
        'gender' => 'male',
        'indicator' => 'BB/U',
        'data_type' => 'percentile'
    ],
    [
        'file' => $dataDir . 'hfa-boys-z-who-2007-Weight-for-age (5-10 years).xlsx',
        'gender' => 'male',
        'indicator' => 'BB/U',
        'data_type' => 'zscore'
    ],
    // BB/U (Weight-for-age) - Girls (5-10 years)
    [
        'file' => $dataDir . 'hfa-girls-perc-who2007-Weight-for-age (5-10 years).xlsx',
        'gender' => 'female',
        'indicator' => 'BB/U',
        'data_type' => 'percentile'
    ],
    [
        'file' => $dataDir . 'hfa-girls-z-who-2007-Weight-for-age (5-10 years).xlsx',
        'gender' => 'female',
        'indicator' => 'BB/U',
        'data_type' => 'zscore'
    ],
    // IMT/U (BMI-for-age) - Boys (5-19 years)
    [
        'file' => $dataDir . 'bmi-boys-perc-who2007-exp.xlsx',
        'gender' => 'male',
        'indicator' => 'IMT/U',
        'data_type' => 'percentile'
    ],
    [
        'file' => $dataDir . 'bmi-boys-z-who-2007-exp.xlsx',
        'gender' => 'male',
        'indicator' => 'IMT/U',
        'data_type' => 'zscore'
    ],
    // IMT/U (BMI-for-age) - Girls (5-19 years)
    [
        'file' => $dataDir . 'bmi-girls-perc-who2007-exp.xlsx',
        'gender' => 'female',
        'indicator' => 'IMT/U',
        'data_type' => 'percentile'
    ],
    [
        'file' => $dataDir . 'bmi-girls-z-who-2007-exp (1).xlsx',
        'gender' => 'female',
        'indicator' => 'IMT/U',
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
    
    echo "\n📄 Memproses: " . basename($filePath) . "\n";
    echo "   Gender: {$gender}, Indicator: {$indicator}, Type: {$dataType}\n";
    echo "   Table Type: Yearly (5-19 years)\n";
    
    try {
        $rows = readExcelFileForWHO($filePath);
        echo "   📊 Total baris dibaca dari Excel: " . count($rows) . "\n";
        if (count($rows) > 0) {
            echo "   📋 Baris pertama (sample): " . json_encode(array_slice($rows[0], 0, 5)) . "\n";
        }
    } catch (Exception $e) {
        echo "   ❌ Error: " . $e->getMessage() . "\n";
        $totalErrors++;
        continue;
    }
    
    if (empty($rows)) {
        echo "   ⚠️  File kosong atau tidak bisa dibaca\n";
        $totalErrors++;
        continue;
    }
    
    // Skip header - cari baris pertama yang berisi header
    $headerRow = null;
    $headerRowIndex = 0;
    foreach ($rows as $idx => $row) {
        $rowLower = array_map('strtolower', array_map('trim', $row));
        // Cari baris yang berisi kolom L, M, S atau Age/Year
        if ((in_array('l', $rowLower) && in_array('m', $rowLower) && in_array('s', $rowLower)) ||
            (in_array('age', $rowLower) || in_array('year', $rowLower) || in_array('years', $rowLower))) {
            $headerRow = $row;
            $headerRowIndex = $idx;
            unset($rows[$idx]);
            $rows = array_values($rows);
            break;
        }
    }
    
    if (empty($headerRow)) {
        echo "   ⚠️  Header tidak ditemukan\n";
        echo "   📋 Sample baris yang dibaca (baris 0-2):\n";
        for ($i = 0; $i < min(3, count($rows)); $i++) {
            echo "      Baris {$i}: " . json_encode(array_slice($rows[$i], 0, 10)) . "\n";
        }
        $totalErrors++;
        continue;
    }
    
    echo "   ✅ Header ditemukan di baris {$headerRowIndex}: " . json_encode(array_slice($headerRow, 0, 10)) . "\n";
    $headerLower = array_map('strtolower', array_map('trim', $headerRow));
    
    // Find column indices
    $ageColIndex = -1;
    $lIndex = -1;
    $mIndex = -1;
    $sIndex = -1;
    
    foreach ($headerLower as $idx => $col) {
        // Cari kolom usia - bisa "age", "year", "years", "month", atau "day"
        if (in_array($col, ['age', 'year', 'years', 'month', 'months', 'day', 'days'])) {
            $ageColIndex = $idx;
        }
        if ($col === 'l' || $col === 'lambda') $lIndex = $idx;
        if ($col === 'm' || $col === 'mu' || $col === 'median') $mIndex = $idx;
        if ($col === 's' || $col === 'sigma') $sIndex = $idx;
    }
    
    // Jika kolom usia adalah "month", kita perlu konversi bulan ke tahun
    $isMonthColumn = isset($headerLower[$ageColIndex]) && 
                     (strpos($headerLower[$ageColIndex], 'month') !== false);
    
    if ($ageColIndex < 0 || $lIndex < 0 || $mIndex < 0 || $sIndex < 0) {
        echo "   ⚠️  Kolom tidak ditemukan (Age: {$ageColIndex}, L: {$lIndex}, M: {$mIndex}, S: {$sIndex})\n";
        $totalErrors++;
        continue;
    }
    
    // Detect Z-score or Percentile columns
    $zscoreColumns = [];
    $percentileColumns = [];
    
    foreach ($headerLower as $idx => $col) {
        if ($col === 'sd4neg' || $col === '-4sd' || $col === '-4') $zscoreColumns['sd4neg'] = $idx;
        if ($col === 'sd3neg' || $col === '-3sd' || $col === '-3') $zscoreColumns['sd3neg'] = $idx;
        if ($col === 'sd2neg' || $col === '-2sd' || $col === '-2') $zscoreColumns['sd2neg'] = $idx;
        if ($col === 'sd1neg' || $col === '-1sd' || $col === '-1') $zscoreColumns['sd1neg'] = $idx;
        if ($col === 'sd0' || $col === '0sd' || $col === '0' || $col === 'median') $zscoreColumns['sd0'] = $idx;
        if ($col === 'sd1' || $col === '+1sd' || $col === '+1' || $col === '1') $zscoreColumns['sd1'] = $idx;
        if ($col === 'sd2' || $col === '+2sd' || $col === '+2' || $col === '2') $zscoreColumns['sd2'] = $idx;
        if ($col === 'sd3' || $col === '+3sd' || $col === '+3' || $col === '3') $zscoreColumns['sd3'] = $idx;
        if ($col === 'sd4' || $col === '+4sd' || $col === '+4' || $col === '4') $zscoreColumns['sd4'] = $idx;
        
        if ($col === 'p01' || $col === 'p0.1' || $col === '0.1') $percentileColumns['p01'] = $idx;
        if ($col === 'p1' || $col === '1') $percentileColumns['p1'] = $idx;
        if ($col === 'p3' || $col === '3') $percentileColumns['p3'] = $idx;
        if ($col === 'p5' || $col === '5') $percentileColumns['p5'] = $idx;
        if ($col === 'p10' || $col === '10') $percentileColumns['p10'] = $idx;
        if ($col === 'p15' || $col === '15') $percentileColumns['p15'] = $idx;
        if ($col === 'p25' || $col === '25') $percentileColumns['p25'] = $idx;
        if ($col === 'p50' || $col === '50' || $col === 'median') $percentileColumns['p50'] = $idx;
        if ($col === 'p75' || $col === '75') $percentileColumns['p75'] = $idx;
        if ($col === 'p85' || $col === '85') $percentileColumns['p85'] = $idx;
        if ($col === 'p90' || $col === '90') $percentileColumns['p90'] = $idx;
        if ($col === 'p95' || $col === '95') $percentileColumns['p95'] = $idx;
        if ($col === 'p97' || $col === '97') $percentileColumns['p97'] = $idx;
        if ($col === 'p99' || $col === '99') $percentileColumns['p99'] = $idx;
        if ($col === 'p999' || $col === '99.9') $percentileColumns['p999'] = $idx;
    }
    
    $processed = 0;
    $inserted = 0;
    $updated = 0;
    $zscoreInserted = 0;
    $zscoreUpdated = 0;
    
    foreach ($rows as $rowNum => $row) {
        if (empty($row) || count($row) <= $ageColIndex) continue;
        
        // Parse age value
        $ageValueStr = trim($row[$ageColIndex] ?? '');
        if (empty($ageValueStr) || !is_numeric($ageValueStr)) continue;
        
        $ageValue = (float)$ageValueStr;
        
        // Jika kolom adalah "month", konversi ke tahun (60 bulan = 5 tahun, 228 bulan = 19 tahun)
        if ($isMonthColumn) {
            $ageValue = $ageValue / 12; // Konversi bulan ke tahun
        }
        
        // Validasi: usia harus antara 5-19 tahun
        if ($ageValue < 5 || $ageValue > 19) {
            continue;
        }
        
        // Bulatkan ke integer untuk age_years (5, 6, 7, ..., 19)
        $ageYears = (int)round($ageValue);
        
        // Parse L, M, S
        $L = isset($row[$lIndex]) ? floatval($row[$lIndex]) : null;
        $M = isset($row[$mIndex]) ? floatval($row[$mIndex]) : null;
        $S = isset($row[$sIndex]) ? floatval($row[$sIndex]) : null;
        
        if ($L === null || $M === null || $S === null || 
            !is_finite($L) || !is_finite($M) || !is_finite($S) ||
            $M <= 0 || $S <= 0) {
            continue;
        }
        
        // Validasi M dan S
        if ($indicator === 'BB/U') {
            // M untuk BB/U harus dalam range 15-80 kg untuk 5-19 tahun
            if ($M < 15.0 || $M > 80.0) {
                continue;
            }
        } elseif ($indicator === 'TB/U') {
            // M untuk TB/U harus dalam range 100-200 cm untuk 5-19 tahun
            if ($M < 100 || $M > 200) {
                continue;
            }
        } elseif ($indicator === 'IMT/U') {
            // M untuk IMT/U harus dalam range 12-30 kg/m² untuk 5-19 tahun
            if ($M < 12.0 || $M > 30.0) {
                continue;
            }
        }
        
        // Convert age to years, months, days
        $age_years = $ageYears; // Sudah dihitung di atas
        $age_months = (int)(($ageValue - $age_years) * 12);
        $age_days = (int)(($ageValue - $age_years - $age_months/12) * 365.25);
        
        // Import LMS data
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
            AND age_weeks = 0
        ");
        $stmt->execute([$indicator, $gender, $age_years, $age_months, $age_days]);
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
                VALUES ('WHO', ?, ?, ?, ?, ?, 0,
                        ?, ?, ?, ?, ?, ?, ?, ?, ?,
                        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                        1)
            ");
            $stmt->execute([
                $indicator, $gender, $age_years, $age_months, $age_days,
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

