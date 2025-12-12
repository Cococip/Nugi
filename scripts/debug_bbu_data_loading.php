<?php
/**
 * Debug script untuk melihat bagaimana data BB/U di-load dari database
 * dan key apa yang digunakan
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "📊 Debug: Bagaimana Data BB/U di-Load dari Database\n";
echo str_repeat("=", 70) . "\n\n";

// Simulasi load data 0-13 weeks
echo "1. Data 0-13 weeks (male):\n";
echo str_repeat("-", 70) . "\n";
$stmt = $db->prepare("
    SELECT age_days, age_months, lambda_l as L, mu_m as M, sigma_s as S
    FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'BB/U'
    AND gender = 'male'
    AND (
        (age_days >= 0 AND age_days <= 91) OR 
        (age_days = 0 AND age_months >= 1 AND age_months <= 3)
    )
    AND is_active = 1
    ORDER BY age_days ASC, age_months ASC
    LIMIT 20
");
$stmt->execute();
$results_0_13 = $stmt->fetchAll(PDO::FETCH_ASSOC);

$lmsData_0_13 = [];
foreach ($results_0_13 as $row) {
    // IMPORTANT: Selalu gunakan age_days sebagai key untuk konsistensi
    if ($row['age_days'] > 0) {
        $key = $row['age_days']; // Selalu gunakan age_days
    } elseif ($row['age_months'] > 0) {
        $key = $row['age_months'];
    } else {
        $key = 0;
    }
    
    $lmsData_0_13[$key] = [
        'L' => floatval($row['L']),
        'M' => floatval($row['M']),
        'S' => floatval($row['S'])
    ];
    
    echo "  Key: {$key} (age_days: {$row['age_days']}, age_months: {$row['age_months']}) => L: {$row['L']}, M: {$row['M']}, S: {$row['S']}\n";
}

echo "\n2. Data 0-60 months (male) - sample untuk 0-10 hari:\n";
echo str_repeat("-", 70) . "\n";
$stmt = $db->prepare("
    SELECT age_days, age_months, lambda_l as L, mu_m as M, sigma_s as S
    FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'BB/U'
    AND gender = 'male'
    AND (
        (age_days = 0 AND age_months >= 0 AND age_months <= 60) OR 
        (age_days >= 0 AND age_days <= 10)
    )
    AND is_active = 1
    ORDER BY age_months ASC, age_days ASC
    LIMIT 20
");
$stmt->execute();
$results_0_60 = $stmt->fetchAll(PDO::FETCH_ASSOC);

$lmsData_0_60 = [];
foreach ($results_0_60 as $row) {
    if ($row['age_days'] > 0) {
        $key = $row['age_days'];
    } elseif ($row['age_months'] >= 0) {
        $key = $row['age_months'];
    } else {
        $key = 0;
    }
    
    $lmsData_0_60[$key] = [
        'L' => floatval($row['L']),
        'M' => floatval($row['M']),
        'S' => floatval($row['S'])
    ];
    
    echo "  Key: {$key} (age_days: {$row['age_days']}, age_months: {$row['age_months']}) => L: {$row['L']}, M: {$row['M']}, S: {$row['S']}\n";
}

echo "\n3. Merge data (0-60 months + 0-13 weeks, 0-13 weeks override):\n";
echo str_repeat("-", 70) . "\n";
$merged = array_merge($lmsData_0_60, $lmsData_0_13); // 0-13 weeks override

echo "Key untuk usia 7 hari:\n";
if (isset($merged[7])) {
    echo "  Key 7: L={$merged[7]['L']}, M={$merged[7]['M']}, S={$merged[7]['S']}\n";
} else {
    echo "  ❌ Key 7 TIDAK ditemukan!\n";
}

if (isset($merged[1])) {
    echo "  Key 1 (week): L={$merged[1]['L']}, M={$merged[1]['M']}, S={$merged[1]['S']}\n";
}

echo "\n✅ Debug selesai!\n";

