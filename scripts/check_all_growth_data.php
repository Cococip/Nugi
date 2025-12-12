<?php
/**
 * Script untuk mengecek semua data Growth Reference di database
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "=== CEK SEMUA DATA GROWTH REFERENCE DI DATABASE ===\n\n";

$indicators = ['BB/U', 'TB/U', 'IMT/U'];

foreach ($indicators as $indicator) {
    echo str_repeat("=", 60) . "\n";
    echo "INDIKATOR: {$indicator}\n";
    echo str_repeat("=", 60) . "\n\n";
    
    // Cek total data
    $stmt = $db->prepare("
        SELECT COUNT(*) as total 
        FROM growth_reference_lms 
        WHERE reference_type = 'WHO' 
        AND indicator_type = ?
        AND age_years >= 5 AND age_years <= 19
    ");
    $stmt->execute([$indicator]);
    $result = $stmt->fetch();
    echo "Total data {$indicator} (5-19 tahun): " . $result['total'] . "\n\n";
    
    // Cek per gender
    echo "--- Data per Gender ---\n";
    foreach (['male', 'female'] as $gender) {
        $stmt = $db->prepare("
            SELECT COUNT(*) as total, 
                   MIN(age_years) as min_age, 
                   MAX(age_years) as max_age,
                   COUNT(DISTINCT age_years) as distinct_ages
            FROM growth_reference_lms 
            WHERE reference_type = 'WHO' 
            AND indicator_type = ?
            AND gender = ?
            AND age_years >= 5 AND age_years <= 19
        ");
        $stmt->execute([$indicator, $gender]);
        $result = $stmt->fetch();
        
        $genderName = $gender === 'male' ? 'Laki-laki' : 'Perempuan';
        echo "  {$genderName}: {$result['total']} data";
        if ($result['total'] > 0) {
            echo " (usia {$result['min_age']}-{$result['max_age']} tahun, {$result['distinct_ages']} usia berbeda)";
        }
        echo "\n";
    }
    
    // Cek detail per usia untuk laki-laki
    echo "\n--- Detail Data per Usia (Laki-laki) - Sample ---\n";
    $stmt = $db->prepare("
        SELECT age_years, COUNT(*) as count, 
               AVG(lambda_l) as avg_L, 
               AVG(mu_m) as avg_M, 
               AVG(sigma_s) as avg_S
        FROM growth_reference_lms 
        WHERE reference_type = 'WHO' 
        AND indicator_type = ?
        AND gender = 'male'
        AND age_years >= 5 AND age_years <= 19
        GROUP BY age_years
        ORDER BY age_years ASC
    ");
    $stmt->execute([$indicator]);
    $results = $stmt->fetchAll();
    
    if (count($results) > 0) {
        echo "Usia\tJumlah Data\tL (avg)\t\tM (avg)\t\tS (avg)\n";
        echo str_repeat("-", 70) . "\n";
        foreach ($results as $row) {
            echo "{$row['age_years']}\t{$row['count']}\t\t" . 
                 number_format($row['avg_L'], 4) . "\t" . 
                 number_format($row['avg_M'], 2) . "\t" . 
                 number_format($row['avg_S'], 6) . "\n";
        }
    } else {
        echo "TIDAK ADA DATA!\n";
    }
    
    // Cek detail per usia untuk perempuan
    echo "\n--- Detail Data per Usia (Perempuan) - Sample ---\n";
    $stmt = $db->prepare("
        SELECT age_years, COUNT(*) as count, 
               AVG(lambda_l) as avg_L, 
               AVG(mu_m) as avg_M, 
               AVG(sigma_s) as avg_S
        FROM growth_reference_lms 
        WHERE reference_type = 'WHO' 
        AND indicator_type = ?
        AND gender = 'female'
        AND age_years >= 5 AND age_years <= 19
        GROUP BY age_years
        ORDER BY age_years ASC
    ");
    $stmt->execute([$indicator]);
    $results = $stmt->fetchAll();
    
    if (count($results) > 0) {
        echo "Usia\tJumlah Data\tL (avg)\t\tM (avg)\t\tS (avg)\n";
        echo str_repeat("-", 70) . "\n";
        foreach ($results as $row) {
            echo "{$row['age_years']}\t{$row['count']}\t\t" . 
                 number_format($row['avg_L'], 4) . "\t" . 
                 number_format($row['avg_M'], 2) . "\t" . 
                 number_format($row['avg_S'], 6) . "\n";
        }
    } else {
        echo "TIDAK ADA DATA!\n";
    }
    
    echo "\n";
}

// Ringkasan
echo str_repeat("=", 60) . "\n";
echo "RINGKASAN\n";
echo str_repeat("=", 60) . "\n\n";

$stmt = $db->prepare("
    SELECT indicator_type, gender, COUNT(*) as total
    FROM growth_reference_lms 
    WHERE reference_type = 'WHO' 
    AND age_years >= 5 AND age_years <= 19
    GROUP BY indicator_type, gender
    ORDER BY indicator_type, gender
");
$stmt->execute();
$summary = $stmt->fetchAll();

echo "Total Data per Indikator dan Gender:\n";
echo str_repeat("-", 60) . "\n";
foreach ($summary as $row) {
    $indicator = $row['indicator_type'];
    $gender = $row['gender'] === 'male' ? 'Laki-laki' : 'Perempuan';
    echo "{$indicator} - {$gender}: {$row['total']} data\n";
}

echo "\n=== SELESAI ===\n";



