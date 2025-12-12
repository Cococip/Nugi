<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "📊 Pemeriksaan Data TB/U untuk Hari 0\n";
echo str_repeat("=", 70) . "\n\n";

$genders = ['male' => 'Laki-laki', 'female' => 'Perempuan'];

foreach ($genders as $gender => $genderLabel) {
    echo "{$genderLabel}:\n";
    echo str_repeat("-", 70) . "\n";
    
    // Check data dengan age_days = 0
    $stmt = $db->prepare("
        SELECT age_days, age_months, mu_m as M
        FROM growth_reference_lms
        WHERE reference_type = 'WHO'
        AND indicator_type = 'TB/U'
        AND gender = ?
        AND age_days = 0
        AND is_active = 1
        ORDER BY age_months
        LIMIT 10
    ");
    $stmt->execute([$gender]);
    $day0Records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($day0Records) > 0) {
        echo "  ✅ Data dengan age_days = 0 ditemukan:\n";
        foreach ($day0Records as $record) {
            echo "     age_days: {$record['age_days']}, age_months: {$record['age_months']}, M: {$record['M']} cm\n";
        }
    } else {
        echo "  ❌ Data dengan age_days = 0 TIDAK ditemukan\n";
    }
    
    // Check data dengan age_days = 0 AND age_months = 0 (lahir)
    $stmt = $db->prepare("
        SELECT COUNT(*) as count
        FROM growth_reference_lms
        WHERE reference_type = 'WHO'
        AND indicator_type = 'TB/U'
        AND gender = ?
        AND age_days = 0
        AND age_months = 0
        AND is_active = 1
    ");
    $stmt->execute([$gender]);
    $birthCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($birthCount > 0) {
        echo "  ✅ Data lahir (age_days=0, age_months=0): {$birthCount} records\n";
    } else {
        echo "  ❌ Data lahir (age_days=0, age_months=0): TIDAK ditemukan\n";
    }
    
    // Check data terdekat dengan hari 0
    $stmt = $db->prepare("
        SELECT age_days, age_months, mu_m as M
        FROM growth_reference_lms
        WHERE reference_type = 'WHO'
        AND indicator_type = 'TB/U'
        AND gender = ?
        AND age_days >= 0
        AND age_days <= 7
        AND is_active = 1
        ORDER BY age_days, age_months
        LIMIT 10
    ");
    $stmt->execute([$gender]);
    $nearDay0 = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "  📅 Data terdekat dengan hari 0 (0-7 hari):\n";
    foreach ($nearDay0 as $record) {
        echo "     age_days: {$record['age_days']}, age_months: {$record['age_months']}, M: {$record['M']} cm\n";
    }
    
    echo "\n";
}

echo str_repeat("=", 70) . "\n";
echo "✅ Pemeriksaan selesai!\n";

