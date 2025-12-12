<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "📊 Pemeriksaan Data BB/U Bulanan vs Harian\n";
echo str_repeat("=", 70) . "\n\n";

echo "Data Bulanan (age_months > 0, age_days = 0):\n";
$stmt = $db->query("
    SELECT age_months, mu_m as M
    FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'BB/U'
    AND gender = 'male'
    AND age_months IN (3, 6, 12, 24, 36, 48, 60)
    AND age_days = 0
    ORDER BY age_months
");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  Month {$row['age_months']}: M = {$row['M']} kg\n";
}

echo "\nData Harian yang Setara:\n";
$stmt = $db->query("
    SELECT age_days, mu_m as M
    FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'BB/U'
    AND gender = 'male'
    AND age_days IN (90, 180, 365, 730, 1095, 1460, 1825)
    AND age_months = 0
    ORDER BY age_days
");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $equivalentMonth = round($row['age_days'] / 30.44);
    echo "  Day {$row['age_days']} (~{$equivalentMonth} months): M = {$row['M']} kg\n";
}

echo "\n✅ Pemeriksaan selesai!\n";



