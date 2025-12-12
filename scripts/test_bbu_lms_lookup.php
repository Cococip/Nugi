<?php
/**
 * Test script untuk memverifikasi lookup LMS BB/U dari database
 * Simulasi kasus: 2.90 kg, usia tertentu
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "📊 Test Lookup LMS BB/U dari Database\n";
echo str_repeat("=", 70) . "\n\n";

// Test cases - cari usia yang menghasilkan L=0.2776, M=3.4879, S=0.14483
$targetL = 0.2776;
$targetM = 3.4879;
$targetS = 0.14483;

echo "Mencari data dengan L={$targetL}, M={$targetM}, S={$targetS}\n";
echo str_repeat("-", 70) . "\n";

// Cari di database
$stmt = $db->prepare("
    SELECT age_days, age_months, lambda_l as L, mu_m as M, sigma_s as S
    FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'BB/U'
    AND gender = 'male'
    AND ABS(lambda_l - ?) < 0.0001
    AND ABS(mu_m - ?) < 0.0001
    AND ABS(sigma_s - ?) < 0.0001
    AND is_active = 1
    LIMIT 10
");
$stmt->execute([$targetL, $targetM, $targetS]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($results) > 0) {
    echo "✅ Data ditemukan di database:\n";
    foreach ($results as $row) {
        echo "  age_days: {$row['age_days']}, age_months: {$row['age_months']}\n";
        echo "  L: {$row['L']}, M: {$row['M']}, S: {$row['S']}\n";
    }
} else {
    echo "❌ Data TIDAK ditemukan dengan nilai exact tersebut\n";
    echo "\nMencari data terdekat...\n";
    
    // Cari data terdekat
    $stmt = $db->prepare("
        SELECT age_days, age_months, lambda_l as L, mu_m as M, sigma_s as S,
               ABS(lambda_l - ?) as diffL,
               ABS(mu_m - ?) as diffM,
               ABS(sigma_s - ?) as diffS
        FROM growth_reference_lms
        WHERE reference_type = 'WHO'
        AND indicator_type = 'BB/U'
        AND gender = 'male'
        AND is_active = 1
        ORDER BY (ABS(lambda_l - ?) + ABS(mu_m - ?) + ABS(sigma_s - ?)) ASC
        LIMIT 10
    ");
    $stmt->execute([$targetL, $targetM, $targetS, $targetL, $targetM, $targetS]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($results as $row) {
        echo "  age_days: {$row['age_days']}, age_months: {$row['age_months']}\n";
        echo "  L: {$row['L']} (diff: {$row['diffL']}), M: {$row['M']} (diff: {$row['diffM']}), S: {$row['S']} (diff: {$row['diffS']})\n";
    }
}

echo "\n" . str_repeat("=", 70) . "\n";
echo "Test untuk usia 7 hari (1 minggu):\n";
echo str_repeat("-", 70) . "\n";

// Test untuk usia 7 hari
$stmt = $db->prepare("
    SELECT age_days, age_months, lambda_l as L, mu_m as M, sigma_s as S
    FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'BB/U'
    AND gender = 'male'
    AND age_days = 7
    AND is_active = 1
    LIMIT 5
");
$stmt->execute();
$day7Results = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($day7Results) > 0) {
    echo "Data untuk 7 hari:\n";
    foreach ($day7Results as $row) {
        echo "  age_days: {$row['age_days']}, age_months: {$row['age_months']}\n";
        echo "  L: {$row['L']}, M: {$row['M']}, S: {$row['S']}\n";
    }
} else {
    echo "❌ Data untuk 7 hari TIDAK ditemukan\n";
}

echo "\n✅ Test selesai!\n";

