<?php
/**
 * Script Setup Database untuk Nutrition Analysis Pro
 * Jalankan script ini sekali untuk membuat database dan mengimpor schema
 */

// Konfigurasi Database (sesuaikan dengan setup Anda)
$db_config = [
    'host' => 'localhost',
    'user' => 'root',
    'pass' => '',  // Password MySQL Anda, kosongkan jika tidak ada password
    'name' => 'nutrition_analysis_pro'
];

echo "=== Setup Database Nutrition Analysis Pro ===\n\n";

try {
    // Koneksi ke MySQL (tanpa database)
    $pdo = new PDO(
        "mysql:host={$db_config['host']};charset=utf8mb4",
        $db_config['user'],
        $db_config['pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
    
    echo "✓ Koneksi ke MySQL berhasil\n";
    
    // Buat database
    echo "Membuat database '{$db_config['name']}'...\n";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db_config['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Database '{$db_config['name']}' berhasil dibuat\n\n";
    
    // Pilih database
    $pdo->exec("USE `{$db_config['name']}`");
    
    // Baca dan eksekusi file schema.sql
    $schema_file = __DIR__ . '/../database/migrations/schema.sql';
    
    if (!file_exists($schema_file)) {
        throw new Exception("File schema.sql tidak ditemukan di: $schema_file");
    }
    
    echo "Membaca file schema.sql...\n";
    $schema_sql = file_get_contents($schema_file);
    
    // Hapus baris CREATE DATABASE dan USE
    $lines = explode("\n", $schema_sql);
    $filtered_lines = [];
    $skip_next = false;
    
    foreach ($lines as $line) {
        $trimmed = trim($line);
        
        // Skip CREATE DATABASE dan USE statement
        if (preg_match('/^CREATE DATABASE/i', $trimmed) || 
            preg_match('/^USE /i', $trimmed)) {
            continue;
        }
        
        // Skip komentar
        if (preg_match('/^--/', $trimmed)) {
            continue;
        }
        
        $filtered_lines[] = $line;
    }
    
    $schema_sql = implode("\n", $filtered_lines);
    
    // Split menjadi statements (perhatikan delimiter ; di akhir)
    $statements = [];
    $current_statement = '';
    
    // Remove single line comments
    $schema_sql = preg_replace('/--.*$/m', '', $schema_sql);
    
    // Split by semicolon, but keep multiline statements together
    $parts = preg_split('/;\s*\n/', $schema_sql);
    
    foreach ($parts as $part) {
        $part = trim($part);
        if (!empty($part)) {
            $statements[] = $part . ';';
        }
    }
    
    echo "Mengimpor schema database (" . count($statements) . " statements)...\n";
    $success_count = 0;
    $error_count = 0;
    
    foreach ($statements as $index => $statement) {
        if (empty(trim($statement)) || $statement === ';') continue;
        
        try {
            $pdo->exec($statement);
            $success_count++;
            if (($index + 1) % 5 == 0) {
                echo "  Progress: " . ($index + 1) . "/" . count($statements) . " statements...\n";
            }
        } catch (PDOException $e) {
            // Skip error untuk tabel/constraint yang sudah ada
            $error_msg = $e->getMessage();
            if (strpos($error_msg, 'already exists') !== false || 
                strpos($error_msg, 'Duplicate') !== false ||
                strpos($error_msg, 'Base table or view not found') !== false) {
                // Ignore these errors
                $success_count++;
            } else {
                echo "  ⚠ Error pada statement " . ($index + 1) . ": " . substr($error_msg, 0, 100) . "...\n";
                $error_count++;
            }
        }
    }
    
    echo "✓ Schema berhasil diimpor ($success_count statements diproses)\n";
    if ($error_count > 0) {
        echo "  ⚠ Ada $error_count error\n";
    }
    
    // Cek apakah user default sudah ada
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE username IN ('admin', 'demo')");
    $user_count = $stmt->fetch()['count'];
    
    if ($user_count == 0) {
        echo "\nMembuat user default...\n";
        
        // Generate password hash untuk 'admin123'
        $password_hash = password_hash('admin123', PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, role) VALUES 
            (?, ?, ?, ?, ?), (?, ?, ?, ?, ?)");
        $stmt->execute([
            'admin', 'admin@nutritionpro.com', $password_hash, 'Administrator', 'admin',
            'demo', 'demo@nutritionpro.com', $password_hash, 'Demo User', 'user'
        ]);
        
        echo "✓ User default berhasil dibuat\n";
        echo "  - Admin: admin / admin123\n";
        echo "  - User:  demo / admin123\n";
    } else {
        echo "\n✓ User default sudah ada\n";
    }
    
    echo "\n=== Setup Database Selesai ===\n";
    echo "✓ Database '{$db_config['name']}' siap digunakan!\n";
    echo "\nAnda sekarang bisa mengakses aplikasi di browser.\n";
    echo "URL: http://localhost/gizipro/\n";
    
} catch (PDOException $e) {
    echo "\n✗ ERROR: " . $e->getMessage() . "\n";
    echo "\nTips:\n";
    echo "1. Pastikan MySQL/MariaDB sudah berjalan\n";
    echo "2. Periksa kredensial database di file setup_database.php (baris 9-13)\n";
    echo "3. Pastikan user MySQL memiliki hak untuk membuat database\n";
    exit(1);
} catch (Exception $e) {
    echo "\n✗ ERROR: " . $e->getMessage() . "\n";
    exit(1);
}

