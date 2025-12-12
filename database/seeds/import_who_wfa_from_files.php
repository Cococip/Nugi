<?php
/**
 * Script untuk mengimpor data WHO Weight-for-Age (BB/U) dari file-file text
 * Mendukung data 0-13 minggu (dalam minggu) dan 0-5 tahun (dalam bulan)
 * 
 * Format file:
 * - tab_wfa_*_p_*.txt: Data dengan percentil (Week/Month, L, M, S, P01, P1, P3, ...)
 * - wfa_*_zscores_*.txt: Data dengan Z-score (Week/Month, L, M, S, SD3neg, SD2neg, ...)
 * 
 * Usage: php database/seeds/import_who_wfa_from_files.php
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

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

// Mapping file ke gender dan age range
$files = [
    // Boys 0-13 weeks (dalam minggu)
    [
        'file' => __DIR__ . '/../../tab_wfa_boys_p_0_13-_1_.txt',
        'gender' => 'male',
        'age_range' => '0-13-weeks',
        'age_unit' => 'week', // week atau month
        'indicator' => 'BB/U'
    ],
    [
        'file' => __DIR__ . '/../../wfa_boys_0-to-13-weeks_zscores-_1_.txt',
        'gender' => 'male',
        'age_range' => '0-13-weeks',
        'age_unit' => 'week',
        'indicator' => 'BB/U'
    ],
    // Girls 0-13 weeks
    [
        'file' => __DIR__ . '/../../tab_wfa_girls_p_0_13-_1_.txt',
        'gender' => 'female',
        'age_range' => '0-13-weeks',
        'age_unit' => 'week',
        'indicator' => 'BB/U'
    ],
    [
        'file' => __DIR__ . '/../../wfa_girls_0-to-13-weeks_zscores-_1_.txt',
        'gender' => 'female',
        'age_range' => '0-13-weeks',
        'age_unit' => 'week',
        'indicator' => 'BB/U'
    ],
    // Boys 0-5 years (dalam bulan)
    [
        'file' => __DIR__ . '/../../tab_wfa_boys_p_0_5 (1).txt',
        'gender' => 'male',
        'age_range' => '0-60-months',
        'age_unit' => 'month',
        'indicator' => 'BB/U'
    ],
    [
        'file' => __DIR__ . '/../../wfa_boys_0-to-5-years_zscores-_1_.txt',
        'gender' => 'male',
        'age_range' => '0-60-months',
        'age_unit' => 'month',
        'indicator' => 'BB/U'
    ],
    // Girls 0-5 years
    [
        'file' => __DIR__ . '/../../tab_wfa_girls_p_0_5 (1).txt',
        'gender' => 'female',
        'age_range' => '0-60-months',
        'age_unit' => 'month',
        'indicator' => 'BB/U'
    ],
    [
        'file' => __DIR__ . '/../../wfa_girls_0-to-5-years_zscores-_1_.txt',
        'gender' => 'female',
        'age_range' => '0-60-months',
        'age_unit' => 'month',
        'indicator' => 'BB/U'
    ],
    // Expanded tables berdasarkan hari (Day-based)
    // Boys Z-score expanded (daily)
    [
        'file' => __DIR__ . '/../../wfa-boys-zscore-expanded-tables (1).txt',
        'gender' => 'male',
        'age_range' => '0-91-days',
        'age_unit' => 'day',
        'indicator' => 'BB/U'
    ],
    // Boys Percentiles expanded (daily)
    [
        'file' => __DIR__ . '/../../wfa-boys-percentiles-expanded-tables (1).txt',
        'gender' => 'male',
        'age_range' => '0-91-days',
        'age_unit' => 'day',
        'indicator' => 'BB/U'
    ],
    // Girls Z-score expanded (daily)
    [
        'file' => __DIR__ . '/../../wfa-girls-zscore-expanded-tables (3).txt',
        'gender' => 'female',
        'age_range' => '0-91-days',
        'age_unit' => 'day',
        'indicator' => 'BB/U'
    ],
    // Girls Percentiles expanded (daily)
    [
        'file' => __DIR__ . '/../../wfa-girls-percentiles-expanded-tables (1).txt',
        'gender' => 'female',
        'age_range' => '0-91-days',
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
    
    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (empty($lines)) {
        echo "   ⚠️  File kosong\n";
        $totalErrors++;
        continue;
    }
    
    // Skip header line
    $headerLine = array_shift($lines);
    $headerParts = preg_split('/\s+/', trim($headerLine));
    
    // Deteksi format: apakah ada kolom Week/Month di awal
    $hasWeekMonth = (strtolower($headerParts[0]) === 'week' || strtolower($headerParts[0]) === 'month');
    $lIndex = $hasWeekMonth ? 1 : 0;
    $mIndex = $hasWeekMonth ? 2 : 1;
    $sIndex = $hasWeekMonth ? 3 : 2;
    
    // Deteksi apakah file berisi Z-score atau Percentil
    $isZScoreFile = false;
    $isPercentileFile = false;
    $headerLower = strtolower($headerLine);
    if (strpos($headerLower, 'sd3neg') !== false || strpos($headerLower, 'sd0') !== false) {
        $isZScoreFile = true;
    }
    if (strpos($headerLower, 'p01') !== false || strpos($headerLower, 'p1') !== false || strpos($headerLower, 'p3') !== false) {
        $isPercentileFile = true;
    }
    
    // Map kolom header untuk Z-score dan Percentil
    $zscoreColumns = [];
    $percentileColumns = [];
    foreach ($headerParts as $idx => $col) {
        $colLower = strtolower(trim($col));
        // Z-score columns
        if ($colLower === 'sd4neg') $zscoreColumns['sd4neg'] = $idx;
        if ($colLower === 'sd3neg') $zscoreColumns['sd3neg'] = $idx;
        if ($colLower === 'sd2neg') $zscoreColumns['sd2neg'] = $idx;
        if ($colLower === 'sd1neg') $zscoreColumns['sd1neg'] = $idx;
        if ($colLower === 'sd0') $zscoreColumns['sd0'] = $idx;
        if ($colLower === 'sd1') $zscoreColumns['sd1'] = $idx;
        if ($colLower === 'sd2') $zscoreColumns['sd2'] = $idx;
        if ($colLower === 'sd3') $zscoreColumns['sd3'] = $idx;
        if ($colLower === 'sd4') $zscoreColumns['sd4'] = $idx;
        // Percentile columns
        if ($colLower === 'p01') $percentileColumns['p01'] = $idx;
        if ($colLower === 'p1') $percentileColumns['p1'] = $idx;
        if ($colLower === 'p3') $percentileColumns['p3'] = $idx;
        if ($colLower === 'p5') $percentileColumns['p5'] = $idx;
        if ($colLower === 'p10') $percentileColumns['p10'] = $idx;
        if ($colLower === 'p15') $percentileColumns['p15'] = $idx;
        if ($colLower === 'p25') $percentileColumns['p25'] = $idx;
        if ($colLower === 'p50') $percentileColumns['p50'] = $idx;
        if ($colLower === 'p75') $percentileColumns['p75'] = $idx;
        if ($colLower === 'p85') $percentileColumns['p85'] = $idx;
        if ($colLower === 'p90') $percentileColumns['p90'] = $idx;
        if ($colLower === 'p95') $percentileColumns['p95'] = $idx;
        if ($colLower === 'p97') $percentileColumns['p97'] = $idx;
        if ($colLower === 'p99') $percentileColumns['p99'] = $idx;
        if ($colLower === 'p999') $percentileColumns['p999'] = $idx;
    }
    
    $processed = 0;
    $inserted = 0;
    $updated = 0;
    $zscoreInserted = 0; // Reset per file
    $zscoreUpdated = 0;  // Reset per file
    $zscoreInserted = 0;
    $zscoreUpdated = 0;
    
    foreach ($lines as $lineNum => $line) {
        $line = trim($line);
        if (empty($line) || preg_match('/^[\s-]+$/', $line)) {
            continue; // Skip empty lines or lines with only dashes
        }
        
        // Split by whitespace
        $parts = preg_split('/\s+/', $line);
        if (count($parts) < 4) {
            continue; // Skip invalid lines
        }
        
        // Parse age (first column)
        $ageValue = trim($parts[0]);
        if (!is_numeric($ageValue)) {
            continue; // Skip non-numeric age
        }
        
        $ageValue = (int)$ageValue;
        
        // Parse L, M, S
        $L = isset($parts[$lIndex]) ? floatval($parts[$lIndex]) : null;
        $M = isset($parts[$mIndex]) ? floatval($parts[$mIndex]) : null;
        $S = isset($parts[$sIndex]) ? floatval($parts[$sIndex]) : null;
        
        // Validasi
        if ($L === null || $M === null || $S === null || 
            !is_finite($L) || !is_finite($M) || !is_finite($S) ||
            $M <= 0 || $S <= 0) {
            echo "   ⚠️  Line " . ($lineNum + 2) . ": Data tidak valid (L={$L}, M={$M}, S={$S})\n";
            $totalErrors++;
            continue;
        }
        
        // Convert age to database format
        $age_years = 0;
        $age_months = 0;
        $age_days = 0;
        $age_weeks = 0; // Initialize age_weeks
        
        if ($ageUnit === 'week') {
            // Convert week to days (1 week = 7 days)
            // Untuk 0-13 weeks, kita simpan sebagai age_days (0-91 hari)
            $age_days = $ageValue * 7;
            $age_weeks = $ageValue; // Simpan juga sebagai weeks
            // Juga simpan sebagai age_months untuk overlap (1-3 bulan)
            if ($ageValue >= 4) { // 4 weeks = 1 month
                $age_months = (int)($ageValue / 4.33); // Approximate
            }
        } else if ($ageUnit === 'month') {
            $age_months = $ageValue;
            $age_weeks = 0; // Untuk data bulanan, weeks = 0
            // Untuk bulan 0, juga simpan sebagai age_days = 0
            if ($ageValue == 0) {
                $age_days = 0;
            }
        }
        
        // ========== IMPORT LMS DATA ==========
        // Check if record exists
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
            // Update existing record
            $stmt = $db->prepare("
                UPDATE growth_reference_lms 
                SET lambda_l = ?, mu_m = ?, sigma_s = ?, is_active = 1
                WHERE id = ?
            ");
            $stmt->execute([$L, $M, $S, $existing['id']]);
            $updated++;
        } else {
            // Insert new record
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
                if (isset($zscoreColumns['sd4neg']) && isset($parts[$zscoreColumns['sd4neg']])) {
                    $sd4neg = floatval($parts[$zscoreColumns['sd4neg']]);
                }
                if (isset($zscoreColumns['sd3neg']) && isset($parts[$zscoreColumns['sd3neg']])) {
                    $sd3neg = floatval($parts[$zscoreColumns['sd3neg']]);
                }
                if (isset($zscoreColumns['sd2neg']) && isset($parts[$zscoreColumns['sd2neg']])) {
                    $sd2neg = floatval($parts[$zscoreColumns['sd2neg']]);
                }
                if (isset($zscoreColumns['sd1neg']) && isset($parts[$zscoreColumns['sd1neg']])) {
                    $sd1neg = floatval($parts[$zscoreColumns['sd1neg']]);
                }
                if (isset($zscoreColumns['sd0']) && isset($parts[$zscoreColumns['sd0']])) {
                    $sd0 = floatval($parts[$zscoreColumns['sd0']]);
                }
                if (isset($zscoreColumns['sd1']) && isset($parts[$zscoreColumns['sd1']])) {
                    $sd1 = floatval($parts[$zscoreColumns['sd1']]);
                }
                if (isset($zscoreColumns['sd2']) && isset($parts[$zscoreColumns['sd2']])) {
                    $sd2 = floatval($parts[$zscoreColumns['sd2']]);
                }
                if (isset($zscoreColumns['sd3']) && isset($parts[$zscoreColumns['sd3']])) {
                    $sd3 = floatval($parts[$zscoreColumns['sd3']]);
                }
                if (isset($zscoreColumns['sd4']) && isset($parts[$zscoreColumns['sd4']])) {
                    $sd4 = floatval($parts[$zscoreColumns['sd4']]);
                }
            }
            
            // Parse Percentile values
            $p01 = null; $p1 = null; $p3 = null; $p5 = null; $p10 = null; $p15 = null;
            $p25 = null; $p50 = null; $p75 = null; $p85 = null; $p90 = null;
            $p95 = null; $p97 = null; $p99 = null; $p999 = null;
            
            if ($isPercentileFile) {
                if (isset($percentileColumns['p01']) && isset($parts[$percentileColumns['p01']])) {
                    $p01 = floatval($parts[$percentileColumns['p01']]);
                }
                if (isset($percentileColumns['p1']) && isset($parts[$percentileColumns['p1']])) {
                    $p1 = floatval($parts[$percentileColumns['p1']]);
                }
                if (isset($percentileColumns['p3']) && isset($parts[$percentileColumns['p3']])) {
                    $p3 = floatval($parts[$percentileColumns['p3']]);
                }
                if (isset($percentileColumns['p5']) && isset($parts[$percentileColumns['p5']])) {
                    $p5 = floatval($parts[$percentileColumns['p5']]);
                }
                if (isset($percentileColumns['p10']) && isset($parts[$percentileColumns['p10']])) {
                    $p10 = floatval($parts[$percentileColumns['p10']]);
                }
                if (isset($percentileColumns['p15']) && isset($parts[$percentileColumns['p15']])) {
                    $p15 = floatval($parts[$percentileColumns['p15']]);
                }
                if (isset($percentileColumns['p25']) && isset($parts[$percentileColumns['p25']])) {
                    $p25 = floatval($parts[$percentileColumns['p25']]);
                }
                if (isset($percentileColumns['p50']) && isset($parts[$percentileColumns['p50']])) {
                    $p50 = floatval($parts[$percentileColumns['p50']]);
                }
                if (isset($percentileColumns['p75']) && isset($parts[$percentileColumns['p75']])) {
                    $p75 = floatval($parts[$percentileColumns['p75']]);
                }
                if (isset($percentileColumns['p85']) && isset($parts[$percentileColumns['p85']])) {
                    $p85 = floatval($parts[$percentileColumns['p85']]);
                }
                if (isset($percentileColumns['p90']) && isset($parts[$percentileColumns['p90']])) {
                    $p90 = floatval($parts[$percentileColumns['p90']]);
                }
                if (isset($percentileColumns['p95']) && isset($parts[$percentileColumns['p95']])) {
                    $p95 = floatval($parts[$percentileColumns['p95']]);
                }
                if (isset($percentileColumns['p97']) && isset($parts[$percentileColumns['p97']])) {
                    $p97 = floatval($parts[$percentileColumns['p97']]);
                }
                if (isset($percentileColumns['p99']) && isset($parts[$percentileColumns['p99']])) {
                    $p99 = floatval($parts[$percentileColumns['p99']]);
                }
                if (isset($percentileColumns['p999']) && isset($parts[$percentileColumns['p999']])) {
                    $p999 = floatval($parts[$percentileColumns['p999']]);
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
                // Update existing record
                $stmt = $db->prepare("
                    UPDATE growth_reference_zscore_percentile 
                    SET sd3neg = ?, sd2neg = ?, sd1neg = ?, sd0 = ?, sd1 = ?, sd2 = ?, sd3 = ?,
                        p01 = ?, p1 = ?, p3 = ?, p5 = ?, p10 = ?, p15 = ?, p25 = ?, p50 = ?,
                        p75 = ?, p85 = ?, p90 = ?, p95 = ?, p97 = ?, p99 = ?, p999 = ?,
                        is_active = 1
                    WHERE id = ?
                ");
                $stmt->execute([
                    $sd3neg, $sd2neg, $sd1neg, $sd0, $sd1, $sd2, $sd3,
                    $p01, $p1, $p3, $p5, $p10, $p15, $p25, $p50,
                    $p75, $p85, $p90, $p95, $p97, $p99, $p999,
                    $existingZP['id']
                ]);
                $zscoreUpdated++;
            } else {
                // Insert new record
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

