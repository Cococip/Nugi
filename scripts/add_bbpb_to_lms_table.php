<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

try {
    // Update ENUM untuk indicator_type
    $db->exec("ALTER TABLE growth_reference_lms MODIFY COLUMN indicator_type ENUM('BB/U', 'TB/U', 'IMT/U', 'BB/PB') NOT NULL COMMENT 'Jenis indikator'");
    echo "✅ Kolom indicator_type di growth_reference_lms sudah diupdate untuk support BB/PB\n";
} catch (PDOException $e) {
    echo "⚠️  Error: " . $e->getMessage() . "\n";
    echo "   Mungkin kolom sudah diupdate atau ada masalah lain.\n";
}



