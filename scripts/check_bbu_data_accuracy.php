<?php
/**
 * Script untuk memeriksa akurasi data BB/U di database
 * Memeriksa apakah data M (Median) sesuai dengan usia
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "📊 Pemeriksaan Akurasi Data BB/U di Database\n";
echo str_repeat("=", 70) . "\n\n";

// Test cases dengan expected median (dari WHO standards)
$testCases = [
    ['age_days' => 0, 'age_months' => 0, 'expected_M_min' => 2.5, 'expected_M_max' => 4.0, 'desc' => 'Lahir'],
    ['age_days' => 1, 'age_months' => 0, 'expected_M_min' => 3.0, 'expected_M_max' => 3.5, 'desc' => '1 hari'],
    ['age_days' => 7, 'age_months' => 0, 'expected_M_min' => 3.3, 'expected_M_max' => 3.7, 'desc' => '1 minggu'],
    ['age_days' => 30, 'age_months' => 1, 'expected_M_min' => 4.0, 'expected_M_max' => 4.8, 'desc' => '1 bulan'],
    ['age_days' => 90, 'age_months' => 3, 'expected_M_min' => 5.5, 'expected_M_max' => 6.5, 'desc' => '3 bulan'],
    ['age_days' => 180, 'age_months' => 6, 'expected_M_min' => 7.0, 'expected_M_max' => 8.0, 'desc' => '6 bulan'],
    ['age_days' => 365, 'age_months' => 12, 'expected_M_min' => 9.0, 'expected_M_max' => 10.5, 'desc' => '1 tahun'],
    ['age_days' => 730, 'age_months' => 24, 'expected_M_min' => 11.5, 'expected_M_max' => 13.0, 'desc' => '2 tahun'],
    ['age_days' => 1095, 'age_months' => 36, 'expected_M_min' => 13.5, 'expected_M_max' => 15.5, 'desc' => '3 tahun'],
    ['age_days' => 1460, 'age_months' => 48, 'expected_M_min' => 15.5, 'expected_M_max' => 17.5, 'desc' => '4 tahun'],
    ['age_days' => 1825, 'age_months' => 60, 'expected_M_min' => 17.5, 'expected_M_max' => 20.0, 'desc' => '5 tahun'],
];

echo "LAKI-LAKI (Male):\n";
echo str_repeat("-", 70) . "\n";

foreach ($testCases as $test) {
    $ageDays = $test['age_days'];
    $ageMonths = $test['age_months'];
    $expectedMin = $test['expected_M_min'];
    $expectedMax = $test['expected_M_max'];
    
    // Cari data dengan prioritas: age_days jika > 0, lalu age_months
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
        ORDER BY 
            CASE WHEN age_days = ? AND age_months = ? THEN 1
                 WHEN age_days = ? THEN 2
                 WHEN age_months = ? THEN 3
                 ELSE 4 END,
            ABS(age_days - ?) ASC,
            ABS(age_months - ?) ASC
        LIMIT 1
    ";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([
        $ageDays, $ageMonths, $ageDays, $ageMonths,
        $ageDays, $ageMonths, $ageDays, $ageMonths, $ageDays, $ageMonths
    ]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        $M = (float)$result['M'];
        $isValid = ($M >= $expectedMin && $M <= $expectedMax);
        $status = $isValid ? '✅' : '❌';
        
        echo "{$status} {$test['desc']} ({$ageDays} hari, {$ageMonths} bulan):\n";
        echo "    Found: age_days={$result['age_days']}, age_months={$result['age_months']}\n";
        echo "    M (Median): {$M} kg\n";
        echo "    Expected: {$expectedMin} - {$expectedMax} kg\n";
        
        if (!$isValid) {
            echo "    ⚠️  WARNING: M tidak sesuai dengan expected range!\n";
        }
        echo "\n";
    } else {
        echo "❌ {$test['desc']}: Data TIDAK DITEMUKAN\n\n";
    }
}

echo "\n" . str_repeat("=", 70) . "\n";
echo "✅ Pemeriksaan selesai!\n";



