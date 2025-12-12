<?php
/**
 * Script untuk membersihkan data BB/U lama dan mengimpor ulang dari file Excel
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "🧹 Membersihkan Data BB/U Lama\n";
echo str_repeat("=", 70) . "\n\n";

// Hapus data BB/U lama
$stmt = $db->prepare("
    DELETE FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'BB/U'
");
$stmt->execute();
$deleted = $stmt->rowCount();
echo "✅ Dihapus {$deleted} records data BB/U lama\n\n";

// Hapus data Z-score/Percentile BB/U lama
$stmt = $db->prepare("
    DELETE FROM growth_reference_zscore_percentile
    WHERE reference_type = 'WHO'
    AND indicator_type = 'BB/U'
");
$stmt->execute();
$deletedZ = $stmt->rowCount();
echo "✅ Dihapus {$deletedZ} records data Z-score/Percentile BB/U lama\n\n";

echo "✅ Data lama sudah dibersihkan. Silakan jalankan import script:\n";
echo "   php database/seeds/import_who_0_5_years_from_excel.php\n\n";

