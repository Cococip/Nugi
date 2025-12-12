<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

try {
    // Check if columns exist
    $stmt = $db->query("SHOW COLUMNS FROM growth_reference_zscore_percentile LIKE 'sd4neg'");
    if ($stmt->rowCount() == 0) {
        $db->exec("ALTER TABLE growth_reference_zscore_percentile ADD COLUMN sd4neg DECIMAL(10, 2) NULL COMMENT 'Z-score -4 SD' AFTER sd3neg");
        echo "✅ Kolom sd4neg ditambahkan\n";
    } else {
        echo "ℹ️  Kolom sd4neg sudah ada\n";
    }
    
    $stmt = $db->query("SHOW COLUMNS FROM growth_reference_zscore_percentile LIKE 'sd4'");
    if ($stmt->rowCount() == 0) {
        $db->exec("ALTER TABLE growth_reference_zscore_percentile ADD COLUMN sd4 DECIMAL(10, 2) NULL COMMENT 'Z-score +4 SD' AFTER sd3");
        echo "✅ Kolom sd4 ditambahkan\n";
    } else {
        echo "ℹ️  Kolom sd4 sudah ada\n";
    }
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}



