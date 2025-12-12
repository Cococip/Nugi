<?php
/**
 * Cek apakah file Excel untuk perempuan expanded tables ada
 */
$dataDir = __DIR__ . '/../data/DATA PERCENTIL DAN Z SCORE BALITA 0-5 TAHUN/';

echo "📂 Cek File Excel untuk Perempuan Expanded Tables\n";
echo str_repeat("=", 70) . "\n\n";

$files = [
    'Skor z anak perempuan tabel lengkap (Berat badan menurut usia).xlsx',
    'Persentil anak perempuan tabel lengkap (Berat badan menurut usia).xlsx'
];

foreach ($files as $file) {
    $filePath = $dataDir . $file;
    if (file_exists($filePath)) {
        echo "✅ {$file}\n";
    } else {
        echo "❌ {$file} - TIDAK DITEMUKAN\n";
    }
}

// Cek apakah ada file expanded untuk perempuan BB/U
$expandedFiles = glob($dataDir . '*perempuan*diperluas*BB/U*.xlsx');
$expandedFiles2 = glob($dataDir . '*perempuan*expanded*Weight-for-Age*.xlsx');

echo "\nFile Expanded untuk Perempuan BB/U:\n";
if (count($expandedFiles) > 0 || count($expandedFiles2) > 0) {
    foreach (array_merge($expandedFiles, $expandedFiles2) as $file) {
        echo "  ✅ " . basename($file) . "\n";
    }
} else {
    echo "  ⚠️  Tidak ada file expanded untuk perempuan BB/U\n";
    echo "  Mungkin file 'tabel lengkap' sudah berisi data expanded\n";
}



