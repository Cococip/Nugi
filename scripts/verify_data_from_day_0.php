<?php
/**
 * Script untuk memverifikasi kelengkapan data mulai dari 0 hari
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "📊 Verifikasi Kelengkapan Data Mulai dari 0 Hari\n";
echo str_repeat("=", 70) . "\n\n";

$indicators = ['BB/U', 'TB/U', 'BB/PB'];
$genders = ['male' => 'Laki-laki', 'female' => 'Perempuan'];

foreach ($indicators as $indicator) {
    echo "📋 {$indicator}:\n";
    echo str_repeat("-", 70) . "\n";
    
    foreach ($genders as $gender => $genderLabel) {
        echo "\n  {$genderLabel}:\n";
        
        // Check data 0 hari (lahir)
        $stmt = $db->prepare("
            SELECT COUNT(*) as count
            FROM growth_reference_lms
            WHERE reference_type = 'WHO'
            AND indicator_type = ?
            AND gender = ?
            AND age_days = 0
            AND age_months = 0
            AND is_active = 1
        ");
        $stmt->execute([$indicator, $gender]);
        $day0Count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        if ($day0Count > 0) {
            // Get actual LMS values
            $stmt = $db->prepare("
                SELECT lambda_l as L, mu_m as M, sigma_s as S
                FROM growth_reference_lms
                WHERE reference_type = 'WHO'
                AND indicator_type = ?
                AND gender = ?
                AND age_days = 0
                AND age_months = 0
                AND is_active = 1
                LIMIT 1
            ");
            $stmt->execute([$indicator, $gender]);
            $day0Data = $stmt->fetch(PDO::FETCH_ASSOC);
            
            echo "    ✅ Data 0 hari (lahir): TERSEDIA ({$day0Count} record)\n";
            if ($day0Data) {
                echo "       L: {$day0Data['L']}, M: {$day0Data['M']}, S: {$day0Data['S']}\n";
            }
        } else {
            echo "    ❌ Data 0 hari (lahir): TIDAK TERSEDIA\n";
        }
        
        // Check data hari pertama (1 hari)
        $stmt = $db->prepare("
            SELECT COUNT(*) as count
            FROM growth_reference_lms
            WHERE reference_type = 'WHO'
            AND indicator_type = ?
            AND gender = ?
            AND age_days = 1
            AND is_active = 1
        ");
        $stmt->execute([$indicator, $gender]);
        $day1Count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        if ($day1Count > 0) {
            // Get actual LMS values
            $stmt = $db->prepare("
                SELECT lambda_l as L, mu_m as M, sigma_s as S
                FROM growth_reference_lms
                WHERE reference_type = 'WHO'
                AND indicator_type = ?
                AND gender = ?
                AND age_days = 1
                AND is_active = 1
                LIMIT 1
            ");
            $stmt->execute([$indicator, $gender]);
            $day1Data = $stmt->fetch(PDO::FETCH_ASSOC);
            
            echo "    ✅ Data 1 hari: TERSEDIA ({$day1Count} record)\n";
            if ($day1Data) {
                echo "       L: {$day1Data['L']}, M: {$day1Data['M']}, S: {$day1Data['S']}\n";
            }
        } else {
            echo "    ❌ Data 1 hari: TIDAK TERSEDIA\n";
        }
        
        // Check data 0-7 hari (minggu pertama)
        $stmt = $db->prepare("
            SELECT COUNT(*) as count,
                   MIN(age_days) as min_day,
                   MAX(age_days) as max_day
            FROM growth_reference_lms
            WHERE reference_type = 'WHO'
            AND indicator_type = ?
            AND gender = ?
            AND age_days >= 0
            AND age_days <= 7
            AND is_active = 1
        ");
        $stmt->execute([$indicator, $gender]);
        $week1 = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "    📅 Data 0-7 hari: {$week1['count']} records\n";
        if ($week1['min_day'] !== null) {
            echo "       Range: hari {$week1['min_day']} - {$week1['max_day']}\n";
            if ($week1['min_day'] > 0) {
                echo "       ⚠️  Data dimulai dari hari {$week1['min_day']}, bukan hari 0\n";
            }
        }
        
        // Check data 0-30 hari (bulan pertama)
        $stmt = $db->prepare("
            SELECT COUNT(*) as count,
                   MIN(age_days) as min_day,
                   MAX(age_days) as max_day
            FROM growth_reference_lms
            WHERE reference_type = 'WHO'
            AND indicator_type = ?
            AND gender = ?
            AND age_days >= 0
            AND age_days <= 30
            AND is_active = 1
        ");
        $stmt->execute([$indicator, $gender]);
        $month1 = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "    📅 Data 0-30 hari: {$month1['count']} records\n";
        if ($month1['min_day'] !== null) {
            echo "       Range: hari {$month1['min_day']} - {$month1['max_day']}\n";
            $coverage = ($month1['count'] / 31) * 100; // 0-30 = 31 days
            echo "       Coverage: " . round($coverage, 2) . "%\n";
        }
        
        // Check data 0-1825 hari (0-5 tahun)
        $stmt = $db->prepare("
            SELECT COUNT(*) as count,
                   MIN(age_days) as min_day,
                   MAX(age_days) as max_day,
                   COUNT(DISTINCT age_days) as unique_days
            FROM growth_reference_lms
            WHERE reference_type = 'WHO'
            AND indicator_type = ?
            AND gender = ?
            AND age_days >= 0
            AND age_days <= 1825
            AND is_active = 1
        ");
        $stmt->execute([$indicator, $gender]);
        $all = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "    📅 Data 0-1825 hari (0-5 tahun): {$all['count']} records\n";
        if ($all['min_day'] !== null) {
            echo "       Range: hari {$all['min_day']} - {$all['max_day']}\n";
            echo "       Unique days: {$all['unique_days']}\n";
            $coverage = ($all['unique_days'] / 1826) * 100; // 0-1825 = 1826 days
            echo "       Coverage: " . round($coverage, 2) . "%\n";
            
            if ($all['min_day'] > 0) {
                echo "       ⚠️  PERINGATAN: Data TIDAK dimulai dari hari 0!\n";
            }
        }
        
        // Check Z-score/Percentile data untuk 0 hari
        $stmt = $db->prepare("
            SELECT COUNT(*) as count
            FROM growth_reference_zscore_percentile
            WHERE reference_type = 'WHO'
            AND indicator_type = ?
            AND gender = ?
            AND age_days = 0
            AND age_months = 0
            AND is_active = 1
        ");
        $stmt->execute([$indicator, $gender]);
        $zpDay0 = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($zpDay0['count'] > 0) {
            echo "    ✅ Z-Score/Percentile untuk 0 hari: TERSEDIA\n";
        } else {
            echo "    ❌ Z-Score/Percentile untuk 0 hari: TIDAK TERSEDIA\n";
        }
    }
    
    echo "\n";
}

echo str_repeat("=", 70) . "\n";
echo "✅ Verifikasi selesai!\n";

