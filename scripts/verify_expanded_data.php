<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "📊 Verifikasi Data Expanded Tables (0-91 days)\n";
echo str_repeat("=", 60) . "\n\n";

// Check Z-score data
$stmt = $db->query("
    SELECT gender, 
           COUNT(*) as total, 
           MIN(age_days) as min_days, 
           MAX(age_days) as max_days,
           COUNT(CASE WHEN sd4neg IS NOT NULL THEN 1 END) as has_sd4neg,
           COUNT(CASE WHEN sd4 IS NOT NULL THEN 1 END) as has_sd4
    FROM growth_reference_zscore_percentile 
    WHERE age_days > 0 AND age_days <= 91
    GROUP BY gender
");

echo "Z-Score Data (0-91 days):\n";
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  Gender: {$row['gender']}\n";
    echo "    Total records: {$row['total']}\n";
    echo "    Days range: {$row['min_days']} - {$row['max_days']}\n";
    echo "    Records with SD4neg: {$row['has_sd4neg']}\n";
    echo "    Records with SD4: {$row['has_sd4']}\n";
    echo "\n";
}

// Check Percentile data
$stmt = $db->query("
    SELECT gender, 
           COUNT(*) as total, 
           MIN(age_days) as min_days, 
           MAX(age_days) as max_days
    FROM growth_reference_zscore_percentile 
    WHERE age_days > 0 AND age_days <= 91 
      AND p01 IS NOT NULL
    GROUP BY gender
");

echo "Percentile Data (0-91 days):\n";
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  Gender: {$row['gender']}\n";
    echo "    Total records: {$row['total']}\n";
    echo "    Days range: {$row['min_days']} - {$row['max_days']}\n";
    echo "\n";
}

echo "✅ Verifikasi selesai!\n";



