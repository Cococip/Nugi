<?php
/**
 * Script untuk mengecek data IMT/U di database
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "=== CEK DATA IMT/U DI DATABASE ===\n\n";

// Cek total data IMT/U
$stmt = $db->prepare("
    SELECT COUNT(*) as total 
    FROM growth_reference_lms 
    WHERE reference_type = 'WHO' 
    AND indicator_type = 'IMT/U' 
    AND age_years >= 5 AND age_years <= 19
");
$stmt->execute();
$result = $stmt->fetch();
echo "Total data IMT/U (5-19 tahun): " . $result['total'] . "\n\n";

// Cek per gender
echo "--- Data per Gender ---\n";
foreach (['male', 'female'] as $gender) {
    $stmt = $db->prepare("
        SELECT COUNT(*) as total, 
               MIN(age_years) as min_age, 
               MAX(age_years) as max_age
        FROM growth_reference_lms 
        WHERE reference_type = 'WHO' 
        AND indicator_type = 'IMT/U' 
        AND gender = ?
        AND age_years >= 5 AND age_years <= 19
    ");
    $stmt->execute([$gender]);
    $result = $stmt->fetch();
    echo ucfirst($gender) . ": {$result['total']} data (usia {$result['min_age']}-{$result['max_age']} tahun)\n";
}

echo "\n--- Detail Data per Usia (Laki-laki) ---\n";
$stmt = $db->prepare("
    SELECT age_years, lambda_l as L, mu_m as M, sigma_s as S
    FROM growth_reference_lms 
    WHERE reference_type = 'WHO' 
    AND indicator_type = 'IMT/U' 
    AND gender = 'male'
    AND age_years >= 5 AND age_years <= 19
    ORDER BY age_years ASC
");
$stmt->execute();
$results = $stmt->fetchAll();

if (count($results) > 0) {
    echo "Usia\tL\t\tM\t\tS\n";
    echo str_repeat("-", 50) . "\n";
    foreach ($results as $row) {
        echo "{$row['age_years']}\t{$row['L']}\t{$row['M']}\t{$row['S']}\n";
    }
} else {
    echo "TIDAK ADA DATA!\n";
}

echo "\n--- Detail Data per Usia (Perempuan) ---\n";
$stmt = $db->prepare("
    SELECT age_years, lambda_l as L, mu_m as M, sigma_s as S
    FROM growth_reference_lms 
    WHERE reference_type = 'WHO' 
    AND indicator_type = 'IMT/U' 
    AND gender = 'female'
    AND age_years >= 5 AND age_years <= 19
    ORDER BY age_years ASC
");
$stmt->execute();
$results = $stmt->fetchAll();

if (count($results) > 0) {
    echo "Usia\tL\t\tM\t\tS\n";
    echo str_repeat("-", 50) . "\n";
    foreach ($results as $row) {
        echo "{$row['age_years']}\t{$row['L']}\t{$row['M']}\t{$row['S']}\n";
    }
} else {
    echo "TIDAK ADA DATA!\n";
}

echo "\n=== SELESAI ===\n";



