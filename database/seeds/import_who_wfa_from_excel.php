<?php
/**
 * Script untuk mengimpor data WHO Weight-for-Age (BB/U) dari file Excel
 * Mendukung data 0-13 minggu, 0-5 tahun, dan expanded tables (0-5 tahun berdasarkan hari)
 * 
 * Format file Excel:
 * - tab_wfa_*_p_*.xlsx: Data dengan percentil (Week/Month/Day, L, M, S, P01, P1, P3, ...)
 * - wfa_*_zscores_*.xlsx: Data dengan Z-score (Week/Month/Day, L, M, S, SD4neg, SD3neg, ...)
 * - wfa-*-expanded-tables_*.xlsx: Data expanded berdasarkan hari (Day, L, M, S, SD4neg, ...)
 * 
 * Usage: php database/seeds/import_who_wfa_from_excel.php
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

// Function to read Excel file (copied from admin/import-foods.php)
function readExcelFileForWHO($file_path, $ext = 'xlsx') {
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

$db = Database::getInstance()->getConnection();

// Pastikan tabel growth_reference_zscore_percentile ada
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
    echo "⚠️  Tabel mungkin sudah ada atau error: " . $e->getMessage() . "\n";
}

// Use existing function from admin/import-foods.php
// readExcelFile() is already defined there

// Mapping file Excel ke gender dan age range
$files = [
    // Boys 0-13 weeks (dalam minggu)
    [
        'file' => __DIR__ . '/../../tab_wfa_boys_p_0_13 (1).xlsx',
        'gender' => 'male',
        'age_range' => '0-13-weeks',
        'age_unit' => 'week',
        'indicator' => 'BB/U'
    ],
    [
        'file' => __DIR__ . '/../../wfa_boys_0-to-13-weeks_zscores (1).xlsx',
        'gender' => 'male',
        'age_range' => '0-13-weeks',
        'age_unit' => 'week',
        'indicator' => 'BB/U'
    ],
    // Girls 0-13 weeks
    [
        'file' => __DIR__ . '/../../tab_wfa_girls_p_0_13 (1).xlsx',
        'gender' => 'female',
        'age_range' => '0-13-weeks',
        'age_unit' => 'week',
        'indicator' => 'BB/U'
    ],
    [
        'file' => __DIR__ . '/../../wfa_girls_0-to-13-weeks_zscores (1).xlsx',
        'gender' => 'female',
        'age_range' => '0-13-weeks',
        'age_unit' => 'week',
        'indicator' => 'BB/U'
    ],
    // Boys 0-5 years (dalam bulan)
    [
        'file' => __DIR__ . '/../../tab_wfa_boys_p_0_5 (1).xlsx',
        'gender' => 'male',
        'age_range' => '0-60-months',
        'age_unit' => 'month',
        'indicator' => 'BB/U'
    ],
    [
        'file' => __DIR__ . '/../../wfa_boys_0-to-5-years_zscores (1).xlsx',
        'gender' => 'male',
        'age_range' => '0-60-months',
        'age_unit' => 'month',
        'indicator' => 'BB/U'
    ],
    // Girls 0-5 years
    [
        'file' => __DIR__ . '/../../tab_wfa_girls_p_0_5 (1).xlsx',
        'gender' => 'female',
        'age_range' => '0-60-months',
        'age_unit' => 'month',
        'indicator' => 'BB/U'
    ],
    [
        'file' => __DIR__ . '/../../wfa_girls_0-to-5-years_zscores (1).xlsx',
        'gender' => 'female',
        'age_range' => '0-60-months',
        'age_unit' => 'month',
        'indicator' => 'BB/U'
    ],
    // Expanded tables berdasarkan hari (0-5 tahun)
    [
        'file' => __DIR__ . '/../../wfa-boys-zscore-expanded-tables (1).xlsx',
        'gender' => 'male',
        'age_range' => '0-1825-days',
        'age_unit' => 'day',
        'indicator' => 'BB/U'
    ],
    [
        'file' => __DIR__ . '/../../wfa-boys-percentiles-expanded-tables (1).xlsx',
        'gender' => 'male',
        'age_range' => '0-1825-days',
        'age_unit' => 'day',
        'indicator' => 'BB/U'
    ],
    [
        'file' => __DIR__ . '/../../wfa-girls-zscore-expanded-tables (3).xlsx',
        'gender' => 'female',
        'age_range' => '0-1825-days',
        'age_unit' => 'day',
        'indicator' => 'BB/U'
    ],
    [
        'file' => __DIR__ . '/../../wfa-girls-percentiles-expanded-tables (1).xlsx',
        'gender' => 'female',
        'age_range' => '0-1825-days',
        'age_unit' => 'day',
        'indicator' => 'BB/U'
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
    $ageRange = $fileConfig['age_range'];
    $ageUnit = $fileConfig['age_unit'];
    $indicator = $fileConfig['indicator'];
    
    if (!file_exists($filePath)) {
        echo "⚠️  File tidak ditemukan: {$filePath}\n";
        $totalErrors++;
        continue;
    }
    
    echo "\n📄 Memproses: " . basename($filePath) . "\n";
    echo "   Gender: {$gender}, Age Range: {$ageRange}, Unit: {$ageUnit}\n";
    
    try {
        $rows = readExcelFileForWHO($filePath, 'xlsx');
    } catch (Exception $e) {
        echo "   ❌ Error membaca file: " . $e->getMessage() . "\n";
        $totalErrors++;
        continue;
    }
    
    if (empty($rows)) {
        echo "   ⚠️  File kosong atau tidak dapat dibaca\n";
        $totalErrors++;
        continue;
    }
    
    // Skip header line (first row)
    $headerRow = array_shift($rows);
    if (empty($headerRow)) {
        echo "   ⚠️  Header tidak ditemukan\n";
        $totalErrors++;
        continue;
    }
    
    // Convert header to lowercase for easier matching
    $headerLower = array_map('strtolower', array_map('trim', $headerRow));
    
    // Find column indices
    $ageColIndex = -1;
    $lIndex = -1;
    $mIndex = -1;
    $sIndex = -1;
    
    // Detect age column (Week, Month, Day, Age)
    foreach ($headerLower as $idx => $col) {
        if (in_array($col, ['week', 'month', 'day', 'age'])) {
            $ageColIndex = $idx;
            break;
        }
    }
    
    // Find L, M, S columns
    foreach ($headerLower as $idx => $col) {
        if ($col === 'l') $lIndex = $idx;
        if ($col === 'm') $mIndex = $idx;
        if ($col === 's') $sIndex = $idx;
    }
    
    if ($ageColIndex < 0 || $lIndex < 0 || $mIndex < 0 || $sIndex < 0) {
        echo "   ⚠️  Kolom tidak ditemukan (Age: {$ageColIndex}, L: {$lIndex}, M: {$mIndex}, S: {$sIndex})\n";
        $totalErrors++;
        continue;
    }
    
    // Detect if file contains Z-score or Percentile
    $isZScoreFile = false;
    $isPercentileFile = false;
    $zscoreColumns = [];
    $percentileColumns = [];
    
    foreach ($headerLower as $idx => $col) {
        // Z-score columns
        if ($col === 'sd4neg') $zscoreColumns['sd4neg'] = $idx;
        if ($col === 'sd3neg') $zscoreColumns['sd3neg'] = $idx;
        if ($col === 'sd2neg') $zscoreColumns['sd2neg'] = $idx;
        if ($col === 'sd1neg') $zscoreColumns['sd1neg'] = $idx;
        if ($col === 'sd0') $zscoreColumns['sd0'] = $idx;
        if ($col === 'sd1') $zscoreColumns['sd1'] = $idx;
        if ($col === 'sd2') $zscoreColumns['sd2'] = $idx;
        if ($col === 'sd3') $zscoreColumns['sd3'] = $idx;
        if ($col === 'sd4') $zscoreColumns['sd4'] = $idx;
        
        // Percentile columns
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
    
    $isZScoreFile = !empty($zscoreColumns);
    $isPercentileFile = !empty($percentileColumns);
    
    $processed = 0;
    $inserted = 0;
    $updated = 0;
    $zscoreInserted = 0;
    $zscoreUpdated = 0;
    
    foreach ($rows as $rowNum => $row) {
        // Skip empty rows
        if (empty($row) || (count($row) <= $ageColIndex)) {
            continue;
        }
        
        // Parse age value
        $ageValueStr = trim($row[$ageColIndex] ?? '');
        if (empty($ageValueStr) || !is_numeric($ageValueStr)) {
            continue;
        }
        
        $ageValue = (float)$ageValueStr;
        if ($ageUnit === 'week' || $ageUnit === 'month') {
            $ageValue = (int)$ageValue;
        }
        
        // Parse L, M, S
        $L = isset($row[$lIndex]) ? floatval($row[$lIndex]) : null;
        $M = isset($row[$mIndex]) ? floatval($row[$mIndex]) : null;
        $S = isset($row[$sIndex]) ? floatval($row[$sIndex]) : null;
        
        // Validasi
        if ($L === null || $M === null || $S === null || 
            !is_finite($L) || !is_finite($M) || !is_finite($S) ||
            $M <= 0 || $S <= 0) {
            continue;
        }
        
        // Convert age to database format
        $age_years = 0;
        $age_months = 0;
        $age_days = 0;
        $age_weeks = 0;
        
        if ($ageUnit === 'day') {
            $age_days = (int)$ageValue;
            $age_weeks = (int)($ageValue / 7);
            if ($ageValue >= 30) {
                $age_months = (int)($ageValue / 30.44);
            }
            if ($ageValue >= 365) {
                $age_years = (int)($ageValue / 365.25);
            }
        } else if ($ageUnit === 'week') {
            $age_days = (int)($ageValue * 7);
            $age_weeks = (int)$ageValue;
            if ($ageValue >= 4) {
                $age_months = (int)($ageValue / 4.33);
            }
        } else if ($ageUnit === 'month') {
            $age_months = (int)$ageValue;
            if ($ageValue == 0) {
                $age_days = 0;
            }
            if ($ageValue >= 12) {
                $age_years = (int)($ageValue / 12);
            }
        }
        
        // ========== IMPORT LMS DATA ==========
        $stmt = $db->prepare("
            SELECT id FROM growth_reference_lms 
            WHERE reference_type = 'WHO' 
            AND indicator_type = ? 
            AND gender = ? 
            AND age_years = ? 
            AND age_months = ? 
            AND age_days = ?
        ");
        $stmt->execute([$indicator, $gender, $age_years, $age_months, $age_days]);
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
        
        // ========== IMPORT Z-SCORE & PERCENTILE DATA ==========
        if ($isZScoreFile || $isPercentileFile) {
            // Parse Z-score values
            $sd4neg = null; $sd3neg = null; $sd2neg = null; $sd1neg = null; $sd0 = null;
            $sd1 = null; $sd2 = null; $sd3 = null; $sd4 = null;
            
            if ($isZScoreFile) {
                if (isset($zscoreColumns['sd4neg']) && isset($row[$zscoreColumns['sd4neg']])) {
                    $sd4neg = floatval($row[$zscoreColumns['sd4neg']]);
                }
                if (isset($zscoreColumns['sd3neg']) && isset($row[$zscoreColumns['sd3neg']])) {
                    $sd3neg = floatval($row[$zscoreColumns['sd3neg']]);
                }
                if (isset($zscoreColumns['sd2neg']) && isset($row[$zscoreColumns['sd2neg']])) {
                    $sd2neg = floatval($row[$zscoreColumns['sd2neg']]);
                }
                if (isset($zscoreColumns['sd1neg']) && isset($row[$zscoreColumns['sd1neg']])) {
                    $sd1neg = floatval($row[$zscoreColumns['sd1neg']]);
                }
                if (isset($zscoreColumns['sd0']) && isset($row[$zscoreColumns['sd0']])) {
                    $sd0 = floatval($row[$zscoreColumns['sd0']]);
                }
                if (isset($zscoreColumns['sd1']) && isset($row[$zscoreColumns['sd1']])) {
                    $sd1 = floatval($row[$zscoreColumns['sd1']]);
                }
                if (isset($zscoreColumns['sd2']) && isset($row[$zscoreColumns['sd2']])) {
                    $sd2 = floatval($row[$zscoreColumns['sd2']]);
                }
                if (isset($zscoreColumns['sd3']) && isset($row[$zscoreColumns['sd3']])) {
                    $sd3 = floatval($row[$zscoreColumns['sd3']]);
                }
                if (isset($zscoreColumns['sd4']) && isset($row[$zscoreColumns['sd4']])) {
                    $sd4 = floatval($row[$zscoreColumns['sd4']]);
                }
            }
            
            // Parse Percentile values
            $p01 = null; $p1 = null; $p3 = null; $p5 = null; $p10 = null; $p15 = null;
            $p25 = null; $p50 = null; $p75 = null; $p85 = null; $p90 = null;
            $p95 = null; $p97 = null; $p99 = null; $p999 = null;
            
            if ($isPercentileFile) {
                foreach ($percentileColumns as $key => $idx) {
                    if (isset($row[$idx])) {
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
                    SET sd4neg = ?, sd3neg = ?, sd2neg = ?, sd1neg = ?, sd0 = ?, sd1 = ?, sd2 = ?, sd3 = ?, sd4 = ?,
                        p01 = ?, p1 = ?, p3 = ?, p5 = ?, p10 = ?, p15 = ?, p25 = ?, p50 = ?,
                        p75 = ?, p85 = ?, p90 = ?, p95 = ?, p97 = ?, p99 = ?, p999 = ?,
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
        }
        
        $processed++;
    }
    
    echo "   ✅ Diproses: {$processed} baris, Inserted: {$inserted}, Updated: {$updated}\n";
    if ($isZScoreFile || $isPercentileFile) {
        echo "   📊 Z-Score/Percentile: Inserted: {$zscoreInserted}, Updated: {$zscoreUpdated}\n";
        $totalZScoreInserted += $zscoreInserted;
        $totalZScoreUpdated += $zscoreUpdated;
    }
    $totalInserted += $inserted;
    $totalUpdated += $updated;
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "📊 RINGKASAN:\n";
echo "   LMS Data:\n";
echo "      Total Inserted: {$totalInserted}\n";
echo "      Total Updated: {$totalUpdated}\n";
if ($totalZScoreInserted > 0 || $totalZScoreUpdated > 0) {
    echo "   Z-Score/Percentile Data:\n";
    echo "      Total Inserted: {$totalZScoreInserted}\n";
    echo "      Total Updated: {$totalZScoreUpdated}\n";
}
echo "   Total Errors: {$totalErrors}\n";
echo str_repeat("=", 60) . "\n";
echo "✅ Import selesai!\n";

