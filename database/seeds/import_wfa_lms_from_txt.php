<?php
/**
 * Script untuk mengimpor data LMS dari file txt ke database
 * Format: Day, L, M, S, SD4neg, SD3neg, SD2neg, SD1neg, SD0, SD1, SD2, SD3, SD4
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Fungsi untuk memparse file txt
function parseTxtFile($filePath) {
    $data = [];
    $handle = fopen($filePath, 'r');
    
    if (!$handle) {
        throw new Exception("Tidak dapat membuka file: $filePath");
    }
    
    // Skip header line
    $header = fgets($handle);
    
    while (($line = fgets($handle)) !== false) {
        $line = trim($line);
        if (empty($line)) continue;
        
        // Parse line (tab atau space separated)
        $parts = preg_split('/\s+/', $line);
        
        if (count($parts) < 4) continue;
        
        $day = intval($parts[0]);
        $l = floatval($parts[1]);
        $m = floatval($parts[2]);
        $s = floatval($parts[3]);
        
        // Skip jika data tidak valid
        if ($day < 0 || $l == 0 || $m == 0 || $s == 0) {
            continue;
        }
        
        $data[$day] = [
            'day' => $day,
            'L' => $l,
            'M' => $m,
            'S' => $s
        ];
    }
    
    fclose($handle);
    return $data;
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Tentukan file txt
    $baseDir = __DIR__ . '/../../data/';
    $files = [
        'male' => $baseDir . 'wfa-boys-zscore-expanded-tables.txt',
        'female' => $baseDir . 'wfa-girls-zscore-expanded-tables.txt'
    ];
    
    $totalInserted = 0;
    $totalUpdated = 0;
    
    foreach ($files as $gender => $filePath) {
        if (!file_exists($filePath)) {
            echo "File tidak ditemukan: $filePath\n";
            continue;
        }
        
        echo "Memproses file: " . basename($filePath) . " (Gender: $gender)\n";
        
        // Parse file
        $lmsData = parseTxtFile($filePath);
        
        echo "Ditemukan " . count($lmsData) . " data\n";
        
        // Insert/Update ke database
        foreach ($lmsData as $day => $data) {
            // Tentukan age_years, age_months, dan age_days berdasarkan day
            $ageYears = 0;
            $ageMonths = 0;
            $ageDays = 0;
            
            // Jika day <= 30, gunakan sebagai age_days (data harian)
            // Jika day > 30, konversi ke bulan (data bulanan)
            if ($day <= 30) {
                $ageDays = $day;
            } else {
                // Day 31+ adalah data bulanan, konversi ke bulan
                $ageMonths = $day; // Langsung gunakan day sebagai bulan
                $ageYears = floor($ageMonths / 12);
                $ageMonths = $ageMonths % 12;
            }
            
            // Check if data already exists
            $stmt = $db->prepare("
                SELECT id FROM growth_reference_lms 
                WHERE reference_type = 'WHO' 
                AND indicator_type = 'BB/U' 
                AND gender = ? 
                AND age_years = ? 
                AND age_months = ?
                AND age_days = ?
            ");
            $stmt->execute([$gender, $ageYears, $ageMonths, $ageDays]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existing) {
                // Update
                $stmt = $db->prepare("
                    UPDATE growth_reference_lms 
                    SET lambda_l = ?, mu_m = ?, sigma_s = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$data['L'], $data['M'], $data['S'], $existing['id']]);
                $totalUpdated++;
            } else {
                // Insert
                $stmt = $db->prepare("
                    INSERT INTO growth_reference_lms 
                    (reference_type, indicator_type, gender, age_years, age_months, age_days, lambda_l, mu_m, sigma_s)
                    VALUES ('WHO', 'BB/U', ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $gender, 
                    $ageYears, 
                    $ageMonths, 
                    $ageDays,
                    $data['L'], 
                    $data['M'], 
                    $data['S']
                ]);
                $totalInserted++;
            }
        }
        
        echo "Selesai memproses " . basename($filePath) . "\n\n";
    }
    
    echo "========================================\n";
    echo "Total Inserted: $totalInserted\n";
    echo "Total Updated: $totalUpdated\n";
    echo "========================================\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>

