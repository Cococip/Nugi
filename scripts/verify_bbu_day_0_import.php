<?php
/**
 * Verifikasi bahwa data BB/U dari file Excel expanded tables sudah diimpor dengan benar
 * Mulai dari umur 0 hari
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "📊 Verifikasi Import Data BB/U dari File Excel Expanded Tables\n";
echo str_repeat("=", 70) . "\n\n";

// Cek data untuk 0-10 hari (dari expanded tables)
echo "Data BB/U untuk 0-10 hari (dari expanded tables):\n";
echo str_repeat("-", 70) . "\n";

$stmt = $db->prepare("
    SELECT age_days, age_months, lambda_l as L, mu_m as M, sigma_s as S
    FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'BB/U'
    AND gender = 'male'
    AND age_days >= 0 AND age_days <= 10
    AND is_active = 1
    ORDER BY age_days ASC
    LIMIT 15
");
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($results) > 0) {
    echo "✅ Data ditemukan:\n";
    foreach ($results as $row) {
        echo "  age_days: {$row['age_days']}, age_months: {$row['age_months']} => L: {$row['L']}, M: {$row['M']}, S: {$row['S']}\n";
    }
} else {
    echo "❌ Data TIDAK ditemukan untuk 0-10 hari!\n";
}

// Cek data untuk 0 hari (birth)
echo "\nData BB/U untuk 0 hari (birth):\n";
echo str_repeat("-", 70) . "\n";

$stmt = $db->prepare("
    SELECT age_days, age_months, lambda_l as L, mu_m as M, sigma_s as S
    FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'BB/U'
    AND gender = 'male'
    AND age_days = 0
    AND age_months = 0
    AND is_active = 1
    LIMIT 5
");
$stmt->execute();
$day0Results = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($day0Results) > 0) {
    echo "✅ Data untuk 0 hari ditemukan:\n";
    foreach ($day0Results as $row) {
        echo "  age_days: {$row['age_days']}, age_months: {$row['age_months']} => L: {$row['L']}, M: {$row['M']}, S: {$row['S']}\n";
    }
} else {
    echo "❌ Data untuk 0 hari TIDAK ditemukan!\n";
}

// Hitung total data untuk expanded tables (0-1825 hari)
echo "\nTotal data BB/U untuk expanded tables (0-1825 hari):\n";
echo str_repeat("-", 70) . "\n";

$stmt = $db->prepare("
    SELECT COUNT(*) as total
    FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'BB/U'
    AND gender = 'male'
    AND age_days > 0
    AND age_days <= 1825
    AND is_active = 1
");
$stmt->execute();
$total = $stmt->fetch(PDO::FETCH_ASSOC);

echo "Total data: {$total['total']} records\n";

if ($total['total'] >= 1800) {
    echo "✅ Data expanded tables lengkap (diharapkan ~1825 records)\n";
} else {
    echo "⚠️  Data expanded tables mungkin belum lengkap (diharapkan ~1825 records)\n";
}

echo "\n✅ Verifikasi selesai!\n";



