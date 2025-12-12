<?php
/**
 * Test script untuk memverifikasi perhitungan BB/U
 * Simulasi perhitungan Z-score untuk beberapa kasus
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "📊 Test Perhitungan BB/U\n";
echo str_repeat("=", 70) . "\n\n";

// Test cases
$testCases = [
    ['gender' => 'male', 'age_days' => 0, 'age_months' => 0, 'weight' => 3.5, 'desc' => 'Lahir, 3.5 kg'],
    ['gender' => 'male', 'age_days' => 1, 'age_months' => 0, 'weight' => 3.5, 'desc' => '1 hari, 3.5 kg'],
    ['gender' => 'male', 'age_days' => 7, 'age_months' => 0, 'weight' => 3.8, 'desc' => '1 minggu, 3.8 kg'],
    ['gender' => 'male', 'age_days' => 30, 'age_months' => 1, 'weight' => 4.5, 'desc' => '1 bulan, 4.5 kg'],
    ['gender' => 'male', 'age_days' => 90, 'age_months' => 3, 'weight' => 6.0, 'desc' => '3 bulan, 6.0 kg'],
    ['gender' => 'male', 'age_days' => 365, 'age_months' => 12, 'weight' => 10.0, 'desc' => '1 tahun, 10.0 kg'],
    ['gender' => 'male', 'age_days' => 1825, 'age_months' => 60, 'weight' => 18.0, 'desc' => '5 tahun, 18.0 kg'],
];

foreach ($testCases as $test) {
    $gender = $test['gender'];
    $ageDays = $test['age_days'];
    $ageMonths = $test['age_months'];
    $weight = $test['weight'];
    
    echo "Test: {$test['desc']}\n";
    echo str_repeat("-", 70) . "\n";
    
    // Cari data LMS dari database
    // Prioritas: age_days jika > 0, lalu age_months
    $sql = "
        SELECT age_days, age_months, lambda_l as L, mu_m as M, sigma_s as S
        FROM growth_reference_lms
        WHERE reference_type = 'WHO'
        AND indicator_type = 'BB/U'
        AND gender = ?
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
        $gender, $ageDays, $ageMonths, $ageDays, $ageMonths,
        $ageDays, $ageMonths, $ageDays, $ageMonths, $ageDays, $ageMonths
    ]);
    $lms = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($lms) {
        $L = (float)$lms['L'];
        $M = (float)$lms['M'];
        $S = (float)$lms['S'];
        
        echo "  Data LMS ditemukan:\n";
        echo "    age_days: {$lms['age_days']}, age_months: {$lms['age_months']}\n";
        echo "    L (Lambda): {$L}\n";
        echo "    M (Median): {$M} kg\n";
        echo "    S (Sigma): {$S}\n";
        
        // Hitung Z-score
        // Formula: Z = ((X/M)^L - 1) / (L × S) untuk L ≠ 0
        // atau Z = LN(X/M) / S untuk L = 0
        if (abs($L) < 0.0001) {
            // L = 0 atau sangat kecil, gunakan formula log
            $zScore = log($weight / $M) / $S;
        } else {
            // L ≠ 0, gunakan formula Box-Cox
            $zScore = (pow($weight / $M, $L) - 1) / ($L * $S);
        }
        
        echo "\n  Perhitungan Z-score:\n";
        echo "    X (Berat Badan): {$weight} kg\n";
        echo "    M (Median): {$M} kg\n";
        echo "    L (Lambda): {$L}\n";
        echo "    S (Sigma): {$S}\n";
        
        if (abs($L) < 0.0001) {
            echo "    Formula: Z = LN(X/M) / S\n";
            echo "    Z = LN({$weight}/{$M}) / {$S}\n";
            echo "    Z = LN(" . ($weight / $M) . ") / {$S}\n";
            echo "    Z = " . log($weight / $M) . " / {$S}\n";
        } else {
            echo "    Formula: Z = ((X/M)^L - 1) / (L × S)\n";
            echo "    Z = (({$weight}/{$M})^{$L} - 1) / ({$L} × {$S})\n";
            $ratio = $weight / $M;
            $power = pow($ratio, $L);
            echo "    Z = ({$power} - 1) / " . ($L * $S) . "\n";
            echo "    Z = " . ($power - 1) . " / " . ($L * $S) . "\n";
        }
        
        echo "    Z-Score: " . round($zScore, 4) . "\n";
        echo "    Z-Score (rounded 2 decimal): " . round($zScore, 2) . "\n";
        
        // Tentukan status gizi
        if ($zScore < -3) {
            $status = 'Gizi Buruk';
        } elseif ($zScore < -2) {
            $status = 'Gizi Kurang';
        } elseif ($zScore <= 1) {
            $status = 'Gizi Baik';
        } elseif ($zScore <= 2) {
            $status = 'Risiko Lebih';
        } elseif ($zScore <= 3) {
            $status = 'Gizi Lebih';
        } else {
            $status = 'Obesitas';
        }
        
        echo "    Status Gizi: {$status}\n";
        
    } else {
        echo "  ❌ Data LMS TIDAK DITEMUKAN untuk usia ini!\n";
    }
    
    echo "\n";
}

echo "✅ Test selesai!\n";



