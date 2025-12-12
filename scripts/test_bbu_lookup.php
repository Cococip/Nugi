<?php
/**
 * Test script untuk memverifikasi lookup BB/U dari database
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "📊 Test Lookup BB/U dari Database\n";
echo str_repeat("=", 60) . "\n\n";

// Test beberapa usia
$testAges = [
    ['days' => 0, 'months' => 0, 'desc' => 'Lahir (0 hari)'],
    ['days' => 1, 'months' => 0, 'desc' => '1 hari'],
    ['days' => 7, 'months' => 0, 'desc' => '1 minggu'],
    ['days' => 30, 'months' => 1, 'desc' => '1 bulan'],
    ['days' => 60, 'months' => 2, 'desc' => '2 bulan'],
    ['days' => 90, 'months' => 3, 'desc' => '3 bulan'],
    ['days' => 180, 'months' => 6, 'desc' => '6 bulan'],
    ['days' => 365, 'months' => 12, 'desc' => '1 tahun'],
    ['days' => 730, 'months' => 24, 'desc' => '2 tahun'],
    ['days' => 1095, 'months' => 36, 'desc' => '3 tahun'],
    ['days' => 1460, 'months' => 48, 'desc' => '4 tahun'],
    ['days' => 1825, 'months' => 60, 'desc' => '5 tahun']
];

echo "Test untuk Laki-laki (Male):\n";
foreach ($testAges as $test) {
    $days = $test['days'];
    $months = $test['months'];
    
    // Query untuk mencari data terdekat
    $sql = "
        SELECT age_days, age_months, lambda_l as L, mu_m as M, sigma_s as S
        FROM growth_reference_lms
        WHERE reference_type = 'WHO'
        AND indicator_type = 'BB/U'
        AND gender = 'male'
        AND (
            (age_days = ? AND age_months = ?) OR
            (age_days = ? AND age_months = 0) OR
            (age_days = 0 AND age_months = ?)
        )
        AND is_active = 1
        ORDER BY ABS(age_days - ?) ASC, ABS(age_months - ?) ASC
        LIMIT 1
    ";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$days, $months, $days, $months, $days, $months]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "  {$test['desc']} ({$days} hari, {$months} bulan):\n";
        echo "    Found: age_days={$result['age_days']}, age_months={$result['age_months']}\n";
        echo "    L={$result['L']}, M={$result['M']} kg, S={$result['S']}\n";
    } else {
        // Cari data terdekat
        $sql2 = "
            SELECT age_days, age_months, lambda_l as L, mu_m as M, sigma_s as S
            FROM growth_reference_lms
            WHERE reference_type = 'WHO'
            AND indicator_type = 'BB/U'
            AND gender = 'male'
            AND is_active = 1
            ORDER BY ABS(age_days - ?) ASC, ABS(age_months - ?) ASC
            LIMIT 1
        ";
        $stmt2 = $db->prepare($sql2);
        $stmt2->execute([$days, $months]);
        $result2 = $stmt2->fetch(PDO::FETCH_ASSOC);
        
        if ($result2) {
            echo "  {$test['desc']} ({$days} hari, {$months} bulan):\n";
            echo "    Nearest: age_days={$result2['age_days']}, age_months={$result2['age_months']}\n";
            echo "    L={$result2['L']}, M={$result2['M']} kg, S={$result2['S']}\n";
        } else {
            echo "  {$test['desc']}: ❌ TIDAK DITEMUKAN\n";
        }
    }
    echo "\n";
}

echo "✅ Test selesai!\n";



