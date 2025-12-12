<?php
/**
 * Script untuk verifikasi data yang diimpor
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

try {
    $db = Database::getInstance()->getConnection();
    
    // Hitung total data per gender
    $stmt = $db->query("
        SELECT 
            gender, 
            COUNT(*) as total, 
            MIN(age_days) as min_days, 
            MAX(age_days) as max_days, 
            MIN(age_months) as min_months, 
            MAX(age_months) as max_months
        FROM growth_reference_lms 
        WHERE reference_type = 'WHO' AND indicator_type = 'BB/U' 
        GROUP BY gender
    ");
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "=== STATISTIK DATA YANG DIIMPOR ===\n\n";
    foreach($results as $row) {
        echo "Gender: " . $row['gender'] . "\n";
        echo "  Total: " . $row['total'] . " records\n";
        echo "  Days: " . $row['min_days'] . " - " . $row['max_days'] . "\n";
        echo "  Months: " . $row['min_months'] . " - " . $row['max_months'] . "\n\n";
    }
    
    // Sample data untuk 5 hari pertama
    echo "=== SAMPLE DATA (5 HARI PERTAMA - MALE) ===\n\n";
    $stmt = $db->query("
        SELECT age_days, age_months, lambda_l, mu_m, sigma_s 
        FROM growth_reference_lms 
        WHERE reference_type = 'WHO' 
        AND indicator_type = 'BB/U' 
        AND gender = 'male' 
        AND age_days > 0 
        ORDER BY age_days 
        LIMIT 5
    ");
    $samples = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach($samples as $row) {
        echo "Day: " . $row['age_days'] . " | L: " . $row['lambda_l'] . " | M: " . $row['mu_m'] . " | S: " . $row['sigma_s'] . "\n";
    }
    
    echo "\n=== SAMPLE DATA (3 BULAN PERTAMA - MALE) ===\n\n";
    $stmt = $db->query("
        SELECT age_days, age_months, lambda_l, mu_m, sigma_s 
        FROM growth_reference_lms 
        WHERE reference_type = 'WHO' 
        AND indicator_type = 'BB/U' 
        AND gender = 'male' 
        AND age_months > 0 
        AND age_days = 0
        ORDER BY age_months 
        LIMIT 3
    ");
    $samples = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach($samples as $row) {
        echo "Month: " . $row['age_months'] . " | L: " . $row['lambda_l'] . " | M: " . $row['mu_m'] . " | S: " . $row['sigma_s'] . "\n";
    }
    
    echo "\nImport berhasil! Data siap digunakan.\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>


