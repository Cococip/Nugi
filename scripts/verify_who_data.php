<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "📊 Verifikasi Data WHO 0-5 Tahun\n";
echo str_repeat("=", 60) . "\n\n";

// Check LMS data
$stmt = $db->query("
    SELECT indicator_type, gender, 
           COUNT(*) as total, 
           MIN(age_days) as min_days, 
           MAX(age_days) as max_days,
           MIN(age_months) as min_months,
           MAX(age_months) as max_months
    FROM growth_reference_lms 
    WHERE reference_type = 'WHO' 
      AND indicator_type IN ('BB/U', 'TB/U', 'BB/PB')
    GROUP BY indicator_type, gender
    ORDER BY indicator_type, gender
");

echo "LMS Data:\n";
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  {$row['indicator_type']} - {$row['gender']}:\n";
    echo "    Total: {$row['total']}\n";
    echo "    Days: {$row['min_days']} - {$row['max_days']}\n";
    echo "    Months: {$row['min_months']} - {$row['max_months']}\n";
    echo "\n";
}

// Check Z-score/Percentile data
$stmt = $db->query("
    SELECT indicator_type, gender, 
           COUNT(*) as total,
           COUNT(CASE WHEN sd0 IS NOT NULL THEN 1 END) as has_zscore,
           COUNT(CASE WHEN p50 IS NOT NULL THEN 1 END) as has_percentile
    FROM growth_reference_zscore_percentile 
    WHERE reference_type = 'WHO' 
      AND indicator_type IN ('BB/U', 'TB/U', 'BB/PB')
    GROUP BY indicator_type, gender
    ORDER BY indicator_type, gender
");

echo "Z-Score/Percentile Data:\n";
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  {$row['indicator_type']} - {$row['gender']}:\n";
    echo "    Total: {$row['total']}\n";
    echo "    With Z-score: {$row['has_zscore']}\n";
    echo "    With Percentile: {$row['has_percentile']}\n";
    echo "\n";
}

echo "✅ Verifikasi selesai!\n";



