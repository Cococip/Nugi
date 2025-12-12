<?php
/**
 * Script untuk memverifikasi konflik key pada data BB/U
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "📊 Verifikasi Konflik Key pada Data BB/U\n";
echo str_repeat("=", 70) . "\n\n";

// Cari semua data dengan key yang akan menjadi 7
echo "Data yang akan menjadi key=7:\n";
echo str_repeat("-", 70) . "\n";

// Data 0-13 weeks: age_days=7
$stmt = $db->prepare("
    SELECT age_days, age_months, lambda_l as L, mu_m as M, sigma_s as S
    FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'BB/U'
    AND gender = 'male'
    AND age_days = 7
    AND is_active = 1
");
$stmt->execute();
$day7Results = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Data dengan age_days=7:\n";
foreach ($day7Results as $row) {
    echo "  age_days: {$row['age_days']}, age_months: {$row['age_months']} => L: {$row['L']}, M: {$row['M']}, S: {$row['S']}\n";
}

// Data 0-60 months: age_days=7 (jika masih ada setelah perbaikan query)
$stmt = $db->prepare("
    SELECT age_days, age_months, lambda_l as L, mu_m as M, sigma_s as S
    FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'BB/U'
    AND gender = 'male'
    AND age_days = 7
    AND age_days > 91
    AND is_active = 1
");
$stmt->execute();
$day7_0_60Results = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($day7_0_60Results) > 0) {
    echo "\nData dengan age_days=7 di range >91 hari (0-60 months):\n";
    foreach ($day7_0_60Results as $row) {
        echo "  age_days: {$row['age_days']}, age_months: {$row['age_months']} => L: {$row['L']}, M: {$row['M']}, S: {$row['S']}\n";
    }
} else {
    echo "\n✅ Tidak ada data dengan age_days=7 di range >91 hari (sudah diperbaiki)\n";
}

// Cek data dengan age_months=7 (7 bulan)
$stmt = $db->prepare("
    SELECT age_days, age_months, lambda_l as L, mu_m as M, sigma_s as S
    FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'BB/U'
    AND gender = 'male'
    AND age_months = 7
    AND is_active = 1
    LIMIT 5
");
$stmt->execute();
$month7Results = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "\nData dengan age_months=7 (7 bulan):\n";
foreach ($month7Results as $row) {
    echo "  age_days: {$row['age_days']}, age_months: {$row['age_months']} => L: {$row['L']}, M: {$row['M']}, S: {$row['S']}\n";
    // Tentukan key yang akan digunakan
    if ($row['age_days'] > 0) {
        $key = $row['age_days'];
    } else {
        $key = $row['age_months'];
    }
    echo "    → Key yang akan digunakan: {$key}\n";
}

echo "\n✅ Verifikasi selesai!\n";



