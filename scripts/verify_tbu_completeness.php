<?php
/**
 * Script untuk memverifikasi kelengkapan data TB/U (PB/U) di database
 * Memeriksa coverage untuk 0-5 tahun (0-1825 hari, 0-60 bulan)
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "📊 Verifikasi Kelengkapan Data TB/U (PB/U) - 0-5 Tahun\n";
echo str_repeat("=", 70) . "\n\n";

// Check untuk Male
echo "LAKI-LAKI (Male):\n";
echo str_repeat("-", 70) . "\n";

// Check data harian (0-1825 hari)
$stmt = $db->query("
    SELECT 
        COUNT(*) as total_days,
        MIN(age_days) as min_days,
        MAX(age_days) as max_days,
        COUNT(DISTINCT age_days) as unique_days
    FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'TB/U'
    AND gender = 'male'
    AND age_days > 0
    AND age_days <= 1825
    AND is_active = 1
");
$dailyData = $stmt->fetch(PDO::FETCH_ASSOC);

echo "Data Harian (age_days > 0):\n";
echo "  Total records: {$dailyData['total_days']}\n";
echo "  Range: {$dailyData['min_days']} - {$dailyData['max_days']} hari\n";
echo "  Unique days: {$dailyData['unique_days']}\n";
echo "  Coverage: " . round(($dailyData['unique_days'] / 1825) * 100, 2) . "% dari 1825 hari\n\n";

// Check data bulanan (0-60 bulan)
$stmt = $db->query("
    SELECT 
        COUNT(*) as total_months,
        MIN(age_months) as min_months,
        MAX(age_months) as max_months,
        COUNT(DISTINCT age_months) as unique_months
    FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'TB/U'
    AND gender = 'male'
    AND age_months >= 0
    AND age_months <= 60
    AND is_active = 1
");
$monthlyData = $stmt->fetch(PDO::FETCH_ASSOC);

echo "Data Bulanan (age_months >= 0):\n";
echo "  Total records: {$monthlyData['total_months']}\n";
echo "  Range: {$monthlyData['min_months']} - {$monthlyData['max_months']} bulan\n";
echo "  Unique months: {$monthlyData['unique_months']}\n";
echo "  Coverage: " . round(($monthlyData['unique_months'] / 61) * 100, 2) . "% dari 61 bulan (0-60)\n\n";

// Check missing months
echo "Bulan yang TIDAK ada data:\n";
$stmt = $db->query("
    SELECT age_months
    FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'TB/U'
    AND gender = 'male'
    AND age_months >= 0
    AND age_months <= 60
    AND is_active = 1
    ORDER BY age_months
");
$existingMonths = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $existingMonths[] = (int)$row['age_months'];
}

$missingMonths = [];
for ($i = 0; $i <= 60; $i++) {
    if (!in_array($i, $existingMonths)) {
        $missingMonths[] = $i;
    }
}

if (empty($missingMonths)) {
    echo "  ✅ Semua bulan (0-60) ada datanya\n";
} else {
    echo "  ⚠️  Bulan yang hilang: " . implode(', ', $missingMonths) . "\n";
}
echo "\n";

// Check sample data untuk beberapa usia penting
echo "Sample Data untuk Usia Penting:\n";
$importantAges = [
    ['days' => 0, 'months' => 0, 'desc' => 'Lahir'],
    ['days' => 1, 'months' => 0, 'desc' => '1 hari'],
    ['days' => 7, 'months' => 0, 'desc' => '1 minggu'],
    ['days' => 30, 'months' => 1, 'desc' => '1 bulan'],
    ['days' => 90, 'months' => 3, 'desc' => '3 bulan'],
    ['days' => 180, 'months' => 6, 'desc' => '6 bulan'],
    ['days' => 365, 'months' => 12, 'desc' => '1 tahun'],
    ['days' => 730, 'months' => 24, 'desc' => '2 tahun'],
    ['days' => 1095, 'months' => 36, 'desc' => '3 tahun'],
    ['days' => 1460, 'months' => 48, 'desc' => '4 tahun'],
    ['days' => 1825, 'months' => 60, 'desc' => '5 tahun']
];

foreach ($importantAges as $age) {
    $stmt = $db->prepare("
        SELECT age_days, age_months, lambda_l as L, mu_m as M, sigma_s as S
        FROM growth_reference_lms
        WHERE reference_type = 'WHO'
        AND indicator_type = 'TB/U'
        AND gender = 'male'
        AND (
            (age_days = ? AND age_months = ?) OR
            (age_days = ? AND age_months = 0) OR
            (age_days = 0 AND age_months = ?)
        )
        AND is_active = 1
        ORDER BY ABS(age_days - ?) ASC, ABS(age_months - ?) ASC
        LIMIT 1
    ");
    $stmt->execute([$age['days'], $age['months'], $age['days'], $age['months'], $age['days'], $age['months']]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "  ✅ {$age['desc']} ({$age['days']} hari, {$age['months']} bulan): ";
        echo "M={$result['M']} cm, L={$result['L']}, S={$result['S']}\n";
    } else {
        echo "  ❌ {$age['desc']}: TIDAK DITEMUKAN\n";
    }
}

echo "\n" . str_repeat("=", 70) . "\n";
echo "PEREMPUAN (Female):\n";
echo str_repeat("-", 70) . "\n";

// Check untuk Female
$stmt = $db->query("
    SELECT 
        COUNT(*) as total_days,
        MIN(age_days) as min_days,
        MAX(age_days) as max_days,
        COUNT(DISTINCT age_days) as unique_days
    FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'TB/U'
    AND gender = 'female'
    AND age_days > 0
    AND age_days <= 1825
    AND is_active = 1
");
$dailyDataF = $stmt->fetch(PDO::FETCH_ASSOC);

echo "Data Harian (age_days > 0):\n";
echo "  Total records: {$dailyDataF['total_days']}\n";
echo "  Range: {$dailyDataF['min_days']} - {$dailyDataF['max_days']} hari\n";
echo "  Unique days: {$dailyDataF['unique_days']}\n";
echo "  Coverage: " . round(($dailyDataF['unique_days'] / 1825) * 100, 2) . "% dari 1825 hari\n\n";

$stmt = $db->query("
    SELECT 
        COUNT(*) as total_months,
        MIN(age_months) as min_months,
        MAX(age_months) as max_months,
        COUNT(DISTINCT age_months) as unique_months
    FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'TB/U'
    AND gender = 'female'
    AND age_months >= 0
    AND age_months <= 60
    AND is_active = 1
");
$monthlyDataF = $stmt->fetch(PDO::FETCH_ASSOC);

echo "Data Bulanan (age_months >= 0):\n";
echo "  Total records: {$monthlyDataF['total_months']}\n";
echo "  Range: {$monthlyDataF['min_months']} - {$monthlyDataF['max_months']} bulan\n";
echo "  Unique months: {$monthlyDataF['unique_months']}\n";
echo "  Coverage: " . round(($monthlyDataF['unique_months'] / 61) * 100, 2) . "% dari 61 bulan (0-60)\n\n";

// Check missing months untuk female
$stmt = $db->query("
    SELECT age_months
    FROM growth_reference_lms
    WHERE reference_type = 'WHO'
    AND indicator_type = 'TB/U'
    AND gender = 'female'
    AND age_months >= 0
    AND age_months <= 60
    AND is_active = 1
    ORDER BY age_months
");
$existingMonthsF = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $existingMonthsF[] = (int)$row['age_months'];
}

$missingMonthsF = [];
for ($i = 0; $i <= 60; $i++) {
    if (!in_array($i, $existingMonthsF)) {
        $missingMonthsF[] = $i;
    }
}

if (empty($missingMonthsF)) {
    echo "  ✅ Semua bulan (0-60) ada datanya\n";
} else {
    echo "  ⚠️  Bulan yang hilang: " . implode(', ', $missingMonthsF) . "\n";
}

echo "\n" . str_repeat("=", 70) . "\n";
echo "📊 RINGKASAN:\n";
echo str_repeat("-", 70) . "\n";

$totalRecords = $dailyData['total_days'] + $monthlyData['total_months'] + $dailyDataF['total_days'] + $monthlyDataF['total_months'];
echo "Total Records TB/U (PB/U): {$totalRecords}\n";
echo "  - Male: " . ($dailyData['total_days'] + $monthlyData['total_months']) . " records\n";
echo "  - Female: " . ($dailyDataF['total_days'] + $monthlyDataF['total_months']) . " records\n";

$coverageDays = round((($dailyData['unique_days'] + $dailyDataF['unique_days']) / 2 / 1825) * 100, 2);
$coverageMonths = round((($monthlyData['unique_months'] + $monthlyDataF['unique_months']) / 2 / 61) * 100, 2);

echo "\nCoverage:\n";
echo "  - Data Harian: {$coverageDays}% dari 1825 hari (0-5 tahun)\n";
echo "  - Data Bulanan: {$coverageMonths}% dari 61 bulan (0-60 bulan)\n";

if ($coverageDays >= 95 && $coverageMonths >= 95 && empty($missingMonths) && empty($missingMonthsF)) {
    echo "\n✅ Data TB/U (PB/U) LENGKAP dan DETAIL untuk 0-5 tahun!\n";
} else {
    echo "\n⚠️  Data TB/U (PB/U) mungkin belum lengkap. Perlu verifikasi lebih lanjut.\n";
}

echo "\n✅ Verifikasi selesai!\n";



