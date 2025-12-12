<?php
/**
 * Script untuk membuat tabel growth_reference_lms dengan kolom age_days
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

try {
    $db = Database::getInstance()->getConnection();
    
    // Baca SQL file untuk create table
    $sqlFile = __DIR__ . '/../database/migrations/add_growth_reference_lms_table.sql';
    $sql = file_get_contents($sqlFile);
    
    // Eksekusi SQL
    $db->exec($sql);
    echo "Tabel growth_reference_lms berhasil dibuat.\n";
    
    // Cek apakah kolom age_days sudah ada
    $stmt = $db->query("SHOW COLUMNS FROM growth_reference_lms LIKE 'age_days'");
    $columnExists = $stmt->fetch();
    
    if (!$columnExists) {
        // Tambahkan kolom age_days
        $db->exec("ALTER TABLE growth_reference_lms ADD COLUMN age_days INT DEFAULT 0 COMMENT 'Usia dalam hari (0-30) untuk data harian' AFTER age_months");
        echo "Kolom age_days berhasil ditambahkan.\n";
    } else {
        echo "Kolom age_days sudah ada.\n";
    }
    
    // Cek apakah unique key sudah include age_days
    $stmt = $db->query("SHOW INDEX FROM growth_reference_lms WHERE Key_name = 'unique_reference'");
    $indexExists = $stmt->fetch();
    
    if ($indexExists) {
        // Cek apakah age_days ada di index
        $stmt = $db->query("SHOW CREATE TABLE growth_reference_lms");
        $createTable = $stmt->fetch();
        $createTableSql = $createTable['Create Table'];
        
        if (strpos($createTableSql, 'age_days') === false || strpos($createTableSql, 'unique_reference') === false) {
            // Drop dan recreate unique key
            try {
                $db->exec("ALTER TABLE growth_reference_lms DROP INDEX unique_reference");
            } catch (PDOException $e) {
                // Ignore jika index tidak ada
            }
            $db->exec("ALTER TABLE growth_reference_lms ADD UNIQUE KEY unique_reference (reference_type, indicator_type, gender, age_years, age_months, age_days)");
            echo "Unique key berhasil diupdate untuk include age_days.\n";
        } else {
            echo "Unique key sudah include age_days.\n";
        }
    } else {
        // Buat unique key
        $db->exec("ALTER TABLE growth_reference_lms ADD UNIQUE KEY unique_reference (reference_type, indicator_type, gender, age_years, age_months, age_days)");
        echo "Unique key berhasil dibuat.\n";
    }
    
    // Update age_years untuk allow 0
    $db->exec("ALTER TABLE growth_reference_lms MODIFY COLUMN age_years INT DEFAULT 0 COMMENT 'Usia dalam tahun (0-19)'");
    echo "Kolom age_years berhasil diupdate.\n";
    
    echo "Setup selesai!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
