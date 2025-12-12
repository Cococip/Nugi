<?php
/**
 * Verifikasi data TB/U dari database untuk usia 2 hari (male)
 * Simulasi: X = 50.0 cm, usia 2 hari
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "📊 Verifikasi Data TB/U untuk Usia 2 Hari (Male)\n";
echo str_repeat("=", 70) . "\n\n";

// Cari data untuk 2 hari
$stmt = $db->prepare("
    SELECT age_days, age_months, lambda_l as L, mu_m as M, sigma_s as S
    FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'TB/U'
    AND gender = 'male'
    AND age_days = 2
    AND is_active = 1
    LIMIT 5
");
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($results) > 0) {
    echo "Data TB/U untuk 2 hari:\n";
    foreach ($results as $row) {
        echo "  age_days: {$row['age_days']}, age_months: {$row['age_months']}\n";
        echo "  L: {$row['L']}, M: {$row['M']}, S: {$row['S']}\n";
        
        // Test perhitungan
        $X = 50.0;
        $M = floatval($row['M']);
        $L = floatval($row['L']);
        $S = floatval($row['S']);
        
        echo "\n  Perhitungan Z-Score (X = {$X} cm):\n";
        if (abs($L - 1) < 0.001) {
            // L = 1
            $ratio = $X / $M;
            $zScore = ($ratio - 1) / $S;
            echo "    Z = (({$X}/{$M})^1 - 1) / (1 × {$S})\n";
            echo "    Z = ({$ratio} - 1) / {$S}\n";
            echo "    Z = " . round($zScore, 2) . "\n";
        } else {
            // L ≠ 1
            $ratio = $X / $M;
            $powered = pow($ratio, $L);
            $zScore = ($powered - 1) / ($L * $S);
            echo "    Z = (({$X}/{$M})^{$L} - 1) / ({$L} × {$S})\n";
            echo "    Z = " . round($zScore, 2) . "\n";
        }
        
        echo "\n  Parameter SD:\n";
        if (abs($L - 1) < 0.001) {
            $simpangBaku = $M * $S;
            $minus1SD = $M - $simpangBaku;
            $plus1SD = $M + $simpangBaku;
            echo "    Simpangan Baku = {$M} × {$S} = {$simpangBaku}\n";
            echo "    -1 SD = {$M} - {$simpangBaku} = " . round($minus1SD, 2) . " cm\n";
            echo "    SD0 (Median) = {$M} cm\n";
            echo "    +1 SD = {$M} + {$simpangBaku} = " . round($plus1SD, 2) . " cm\n";
        }
    }
} else {
    echo "❌ Data untuk 2 hari TIDAK ditemukan!\n";
}

echo "\n✅ Verifikasi selesai!\n";



