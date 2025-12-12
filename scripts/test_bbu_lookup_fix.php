<?php
/**
 * Test script untuk memverifikasi perbaikan lookup BB/U
 * Simulasi kasus: usia 7 hari, berat 2.90 kg
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "📊 Test Perbaikan Lookup BB/U untuk Usia 7 Hari\n";
echo str_repeat("=", 70) . "\n\n";

// Simulasi load data seperti di JavaScript
echo "1. Load data 0-13 weeks:\n";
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
");
$stmt->execute();
$results_0_13 = $stmt->fetchAll(PDO::FETCH_ASSOC);

$lmsData_0_13 = [];
foreach ($results_0_13 as $row) {
    // SELALU gunakan age_days sebagai key (tidak konversi ke week)
    if ($row['age_days'] > 0) {
        $key = $row['age_days'];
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
}

echo "  Total keys: " . count($lmsData_0_13) . "\n";
if (isset($lmsData_0_13[7])) {
    echo "  ✅ Key 7 ditemukan: L={$lmsData_0_13[7]['L']}, M={$lmsData_0_13[7]['M']}, S={$lmsData_0_13[7]['S']}\n";
} else {
    echo "  ❌ Key 7 TIDAK ditemukan!\n";
}

echo "\n2. Load data 0-60 months (PERBAIKAN: tidak ambil data 0-91 hari, sudah ada di 0-13 weeks):\n";
$stmt = $db->prepare("
    SELECT age_days, age_months, lambda_l as L, mu_m as M, sigma_s as S
    FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'BB/U'
    AND gender = 'male'
    AND (
        (age_days = 0 AND age_months >= 0 AND age_months <= 60) OR 
        (age_days > 91 AND age_days <= 1825)
    )
    AND is_active = 1
    ORDER BY age_months ASC, age_days ASC
");
$stmt->execute();
$results_0_60 = $stmt->fetchAll(PDO::FETCH_ASSOC);

$lmsData_0_60 = [];
foreach ($results_0_60 as $row) {
    // IMPORTANT: Gunakan key dengan offset untuk data bulanan (seperti di PHP)
    if ($row['age_days'] > 0) {
        $key = $row['age_days'];
    } elseif ($row['age_months'] >= 0) {
        $key = 10000 + $row['age_months']; // Offset untuk data bulanan
    } else {
        $key = 0;
    }
    
    $lmsData_0_60[$key] = [
        'L' => floatval($row['L']),
        'M' => floatval($row['M']),
        'S' => floatval($row['S'])
    ];
}

echo "  Total keys: " . count($lmsData_0_60) . "\n";
if (isset($lmsData_0_60[7])) {
    echo "  ✅ Key 7 ditemukan: L={$lmsData_0_60[7]['L']}, M={$lmsData_0_60[7]['M']}, S={$lmsData_0_60[7]['S']}\n";
} else {
    echo "  ❌ Key 7 TIDAK ditemukan!\n";
}

echo "\n3. Merge data (0-60 months + 0-13 weeks, 0-13 weeks override):\n";
$merged = array_merge($lmsData_0_60, $lmsData_0_13); // 0-13 weeks override

if (isset($merged[7])) {
    echo "  ✅ Key 7 setelah merge: L={$merged[7]['L']}, M={$merged[7]['M']}, S={$merged[7]['S']}\n";
    
    // Test perhitungan Z-score
    $weight = 2.90;
    $L = $merged[7]['L'];
    $M = $merged[7]['M'];
    $S = $merged[7]['S'];
    
    // Z = ((X/M)^L - 1) / (L × S)
    $ratio = $weight / $M;
    $powered = pow($ratio, $L);
    $zScore = ($powered - 1) / ($L * $S);
    
    echo "\n4. Test Perhitungan Z-Score:\n";
    echo "  X (Berat Badan): {$weight} kg\n";
    echo "  L: {$L}\n";
    echo "  M: {$M} kg\n";
    echo "  S: {$S}\n";
    echo "  Z = (({$weight}/{$M})^{$L} - 1) / ({$L} × {$S})\n";
    echo "  Z = ({$powered} - 1) / " . ($L * $S) . "\n";
    echo "  Z = " . round($zScore, 2) . "\n";
} else {
    echo "  ❌ Key 7 TIDAK ditemukan setelah merge!\n";
}

echo "\n✅ Test selesai!\n";

