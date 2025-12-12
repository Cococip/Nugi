<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "📊 Verifikasi Data BB/PB (Weight-for-Length)\n";
echo str_repeat("=", 60) . "\n\n";

// Check BB/PB data
$stmt = $db->query("
    SELECT gender, 
           COUNT(*) as total, 
           MIN(age_days/10) as min_length_cm, 
           MAX(age_days/10) as max_length_cm,
           AVG(age_days/10) as avg_length_cm
    FROM growth_reference_lms 
    WHERE reference_type = 'WHO' 
      AND indicator_type = 'BB/PB'
    GROUP BY gender
");

echo "BB/PB Data (Length-based):\n";
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  Gender: {$row['gender']}\n";
    echo "    Total records: {$row['total']}\n";
    echo "    Length range: " . round($row['min_length_cm'], 1) . " - " . round($row['max_length_cm'], 1) . " cm\n";
    echo "    Average length: " . round($row['avg_length_cm'], 1) . " cm\n";
    echo "\n";
}

// Test lookup for specific length
$testLength = 50.0; // 50 cm
$lengthDays = (int)($testLength * 10);
$stmt = $db->prepare("
    SELECT age_days, lambda_l as L, mu_m as M, sigma_s as S
    FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'BB/PB'
    AND gender = 'male'
    AND age_days BETWEEN ? AND ?
    ORDER BY ABS(age_days - ?) ASC
    LIMIT 1
");
$stmt->execute([$lengthDays - 5, $lengthDays + 5, $lengthDays]);
$testData = $stmt->fetch(PDO::FETCH_ASSOC);

if ($testData) {
    echo "Test Lookup (Length = {$testLength} cm, Male):\n";
    echo "  Found: age_days = {$testData['age_days']} (length = " . ($testData['age_days'] / 10) . " cm)\n";
    echo "  L = {$testData['L']}\n";
    echo "  M = {$testData['M']} kg\n";
    echo "  S = {$testData['S']}\n";
} else {
    echo "Test Lookup: Data tidak ditemukan untuk length = {$testLength} cm\n";
}

echo "\n✅ Verifikasi selesai!\n";



