<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "📊 Cek Data BB/PB di Database\n";
echo str_repeat("=", 60) . "\n\n";

// Check BB/PB LMS data
$stmt = $db->query("
    SELECT gender, 
           COUNT(*) as total, 
           MIN(age_days) as min_age_days, 
           MAX(age_days) as max_age_days,
           MIN(age_days/10) as min_length_cm, 
           MAX(age_days/10) as max_length_cm
    FROM growth_reference_lms 
    WHERE reference_type = 'WHO' 
      AND indicator_type = 'BB/PB'
    GROUP BY gender
");

echo "BB/PB LMS Data:\n";
$hasData = false;
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $hasData = true;
    echo "  Gender: {$row['gender']}\n";
    echo "    Total: {$row['total']}\n";
    echo "    age_days range: {$row['min_age_days']} - {$row['max_age_days']}\n";
    echo "    Length range: " . round($row['min_length_cm'], 1) . " - " . round($row['max_length_cm'], 1) . " cm\n";
    echo "\n";
}

if (!$hasData) {
    echo "  ⚠️  TIDAK ADA DATA BB/PB di tabel growth_reference_lms!\n";
    echo "  Perlu menjalankan import ulang dengan script yang sudah diperbaiki.\n\n";
}

// Check sample data
$stmt = $db->query("
    SELECT age_days, age_days/10 as length_cm, lambda_l as L, mu_m as M, sigma_s as S
    FROM growth_reference_lms 
    WHERE reference_type = 'WHO' 
      AND indicator_type = 'BB/PB'
      AND gender = 'male'
    ORDER BY age_days
    LIMIT 10
");

echo "Sample BB/PB Data (Male, first 10):\n";
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  Length: " . round($row['length_cm'], 1) . " cm (age_days: {$row['age_days']}), L: {$row['L']}, M: {$row['M']} kg, S: {$row['S']}\n";
}

echo "\n✅ Cek selesai!\n";



