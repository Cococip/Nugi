<?php
/**
 * Cek isi file Excel perempuan BB/U untuk melihat apakah berisi data expanded atau monthly
 */
require_once __DIR__ . '/../database/seeds/import_who_0_5_years_from_excel.php';

$dataDir = __DIR__ . '/../data/DATA PERCENTIL DAN Z SCORE BALITA 0-5 TAHUN/';
$filePath = $dataDir . 'Skor z anak perempuan tabel lengkap (Berat badan menurut usia).xlsx';

echo "📄 Analisis File: " . basename($filePath) . "\n";
echo str_repeat("=", 70) . "\n\n";

if (!file_exists($filePath)) {
    echo "❌ File tidak ditemukan!\n";
    exit(1);
}

try {
    $rows = readExcelFileForWHO($filePath);
    
    if (empty($rows)) {
        echo "⚠️  File kosong\n";
        exit(1);
    }
    
    // Skip header
    $headerRow = array_shift($rows);
    $headerLower = array_map('strtolower', array_map('trim', $headerRow));
    
    // Find age column
    $ageColIndex = -1;
    foreach ($headerLower as $idx => $col) {
        if (in_array($col, ['week', 'month', 'day', 'age', 'length', 'height', 'cm'])) {
            $ageColIndex = $idx;
            break;
        }
    }
    
    if ($ageColIndex < 0) {
        echo "⚠️  Kolom age tidak ditemukan\n";
        exit(1);
    }
    
    echo "Kolom Age: Index {$ageColIndex}\n";
    echo "Total baris data: " . count($rows) . "\n\n";
    
    // Analisis 20 baris pertama
    echo "Sample 20 baris pertama:\n";
    echo str_repeat("-", 70) . "\n";
    
    $maxValue = 0;
    $minValue = PHP_INT_MAX;
    $hasDecimal = false;
    $hasValueOver60 = false;
    
    for ($i = 0; $i < min(20, count($rows)); $i++) {
        $row = $rows[$i];
        if (empty($row) || count($row) <= $ageColIndex) continue;
        
        $ageValueStr = trim($row[$ageColIndex] ?? '');
        if (empty($ageValueStr) || !is_numeric($ageValueStr)) continue;
        
        $ageValue = (float)$ageValueStr;
        
        if ($ageValue > $maxValue) $maxValue = $ageValue;
        if ($ageValue < $minValue) $minValue = $ageValue;
        if ($ageValue != floor($ageValue)) $hasDecimal = true;
        if ($ageValue > 60) $hasValueOver60 = true;
        
        echo "  Baris " . ($i + 1) . ": {$ageValue}\n";
    }
    
    // Cek semua baris untuk nilai maksimal
    foreach ($rows as $row) {
        if (empty($row) || count($row) <= $ageColIndex) continue;
        $ageValueStr = trim($row[$ageColIndex] ?? '');
        if (empty($ageValueStr) || !is_numeric($ageValueStr)) continue;
        $ageValue = (float)$ageValueStr;
        if ($ageValue > $maxValue) $maxValue = $ageValue;
        if ($ageValue < $minValue) $minValue = $ageValue;
        if ($ageValue != floor($ageValue)) $hasDecimal = true;
        if ($ageValue > 60) $hasValueOver60 = true;
    }
    
    echo "\nAnalisis:\n";
    echo str_repeat("-", 70) . "\n";
    echo "Min value: {$minValue}\n";
    echo "Max value: {$maxValue}\n";
    echo "Has decimal: " . ($hasDecimal ? 'Yes' : 'No') . "\n";
    echo "Has value > 60: " . ($hasValueOver60 ? 'Yes' : 'No') . "\n";
    
    if ($maxValue > 60 || $hasDecimal) {
        echo "\n✅ File ini berisi data EXPANDED (days) - max value > 60 atau ada decimal\n";
        echo "   File ini seharusnya dianggap sebagai expanded table!\n";
    } else {
        echo "\n📋 File ini berisi data MONTHLY (months) - max value <= 60, integer only\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}



