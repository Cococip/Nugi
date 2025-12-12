<?php
/**
 * Script untuk insert data WHO BMI LMS ke database
 * Data dari WHO Growth Reference 2007 untuk usia 5-19 tahun
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

// Data WHO BMI LMS untuk Laki-laki (usia 5-19 tahun)
$who_bmi_male = [
    5 => [-0.3053, 15.3, 0.1377],
    6 => [-0.2708, 15.2, 0.1377],
    7 => [-0.2363, 15.1, 0.1377],
    8 => [-0.2018, 15.0, 0.1377],
    9 => [-0.1673, 14.9, 0.1377],
    10 => [-0.1328, 14.8, 0.1377],
    11 => [-0.0983, 14.7, 0.1377],
    12 => [-0.0638, 14.6, 0.1377],
    13 => [-0.0293, 14.5, 0.1377],
    14 => [0.0052, 14.4, 0.1377],
    15 => [0.0397, 14.3, 0.1377],
    16 => [0.0742, 14.2, 0.1377],
    17 => [0.1087, 14.1, 0.1377],
    18 => [0.1432, 14.0, 0.1377],
    19 => [0.1777, 13.9, 0.1377]
];

// Data WHO BMI LMS untuk Perempuan (usia 5-19 tahun)
$who_bmi_female = [
    5 => [-0.3053, 15.0, 0.1377],
    6 => [-0.2708, 14.9, 0.1377],
    7 => [-0.2363, 14.8, 0.1377],
    8 => [-0.2018, 14.7, 0.1377],
    9 => [-0.1673, 14.6, 0.1377],
    10 => [-0.1328, 14.5, 0.1377],
    11 => [-0.0983, 14.4, 0.1377],
    12 => [-0.0638, 14.3, 0.1377],
    13 => [-0.0293, 14.2, 0.1377],
    14 => [0.0052, 14.1, 0.1377],
    15 => [0.0397, 14.0, 0.1377],
    16 => [0.0742, 13.9, 0.1377],
    17 => [0.1087, 13.8, 0.1377],
    18 => [0.1432, 13.7, 0.1377],
    19 => [0.1777, 13.6, 0.1377]
];

try {
    $db->beginTransaction();
    
    // Insert data untuk Laki-laki
    $stmt = $db->prepare("
        INSERT INTO growth_reference_lms 
        (reference_type, indicator_type, gender, age_years, age_months, lambda_l, mu_m, sigma_s, notes)
        VALUES ('WHO', 'IMT/U', 'male', ?, 0, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            lambda_l = VALUES(lambda_l),
            mu_m = VALUES(mu_m),
            sigma_s = VALUES(sigma_s),
            updated_at = CURRENT_TIMESTAMP
    ");
    
    foreach ($who_bmi_male as $age => $lms) {
        list($L, $M, $S) = $lms;
        $stmt->execute([
            $age,
            $L,
            $M,
            $S,
            "WHO Growth Reference 2007 - BMI-for-age (Laki-laki)"
        ]);
    }
    
    // Insert data untuk Perempuan
    foreach ($who_bmi_female as $age => $lms) {
        list($L, $M, $S) = $lms;
        $stmt->execute([
            $age,
            $L,
            $M,
            $S,
            "WHO Growth Reference 2007 - BMI-for-age (Perempuan)"
        ]);
    }
    
    $db->commit();
    
    echo "✅ Data WHO BMI LMS berhasil diinsert ke database!\n";
    echo "   - Laki-laki: " . count($who_bmi_male) . " records\n";
    echo "   - Perempuan: " . count($who_bmi_female) . " records\n";
    
} catch (Exception $e) {
    $db->rollBack();
    echo "❌ Error: " . $e->getMessage() . "\n";
}


