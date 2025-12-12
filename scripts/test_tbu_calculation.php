<?php
/**
 * Test perhitungan TB/U untuk memverifikasi parameter SD
 * Simulasi: X = 50.0 cm, M = 50.103, L = 1, S = 0.03798
 */
$X = 50.0; // Panjang badan (cm)
$M = 50.103; // Median
$L = 1.0; // Lambda
$S = 0.03798; // Sigma

echo "📊 Test Perhitungan TB/U (PB/U)\n";
echo str_repeat("=", 70) . "\n\n";

echo "Parameter LMS:\n";
echo "  X (Panjang Badan): {$X} cm\n";
echo "  M (Median): {$M} cm\n";
echo "  L (Lambda): {$L}\n";
echo "  S (Sigma): {$S}\n\n";

// Perhitungan Z-score untuk L = 1
// Z = ((X/M)^L - 1) / (L × S)
$ratio = $X / $M;
$powered = pow($ratio, $L);
$numerator = $powered - 1;
$denominator = $L * $S;
$zScore = $numerator / $denominator;

echo "Perhitungan Z-Score:\n";
echo "  Z = (({$X}/{$M})^{$L} - 1) / ({$L} × {$S})\n";
echo "  Z = (({$ratio})^1 - 1) / {$denominator}\n";
echo "  Z = ({$powered} - 1) / {$denominator}\n";
echo "  Z = {$numerator} / {$denominator}\n";
echo "  Z = " . round($zScore, 2) . "\n\n";

// Perhitungan SD untuk L = 1
// Simpangan Baku = M × S
$simpangBaku = $M * $S;
$minus1SD = $M - $simpangBaku; // -1 SD = M - (M × S)
$plus1SD = $M + $simpangBaku; // +1 SD = M + (M × S)

echo "Parameter SD (untuk L = 1):\n";
echo "  Simpangan Baku = M × S = {$M} × {$S} = {$simpangBaku}\n";
echo "  -1 SD = M - Simpangan Baku = {$M} - {$simpangBaku} = " . round($minus1SD, 2) . " cm\n";
echo "  SD0 (Median) = {$M} cm\n";
echo "  +1 SD = M + Simpangan Baku = {$M} + {$simpangBaku} = " . round($plus1SD, 2) . " cm\n\n";

echo "✅ Test selesai!\n";



