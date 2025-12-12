<?php
/**
 * Script untuk membersihkan semua data WHO lama dan mengimpor ulang
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "🧹 Membersihkan Semua Data WHO Lama\n";
echo str_repeat("=", 70) . "\n\n";

// Hapus semua data WHO lama
$indicators = ['BB/U', 'TB/U', 'BB/PB'];

foreach ($indicators as $indicator) {
    echo "Menghapus data {$indicator}...\n";
    
    // Hapus data LMS
    $stmt = $db->prepare("
        DELETE FROM growth_reference_lms
        WHERE reference_type = 'WHO'
        AND indicator_type = ?
    ");
    $stmt->execute([$indicator]);
    $deletedLMS = $stmt->rowCount();
    echo "  ✅ Dihapus {$deletedLMS} records LMS\n";
    
    // Hapus data Z-score/Percentile
    $stmt = $db->prepare("
        DELETE FROM growth_reference_zscore_percentile
        WHERE reference_type = 'WHO'
        AND indicator_type = ?
    ");
    $stmt->execute([$indicator]);
    $deletedZ = $stmt->rowCount();
    echo "  ✅ Dihapus {$deletedZ} records Z-score/Percentile\n\n";
}

echo "✅ Semua data WHO lama sudah dibersihkan!\n";
echo "Silakan jalankan import script:\n";
echo "   php database/seeds/import_who_0_5_years_from_excel.php\n\n";



