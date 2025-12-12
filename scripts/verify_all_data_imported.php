<?php
/**
 * Script untuk memverifikasi semua data yang sudah diimpor dari Excel
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "📊 Verifikasi Data yang Sudah Diimpor dari Excel\n";
echo str_repeat("=", 70) . "\n\n";

// Check BB/U
echo "1. BB/U (Berat Badan menurut Umur):\n";
echo str_repeat("-", 70) . "\n";

$indicators = ['BB/U', 'TB/U', 'BB/PB'];
$genders = ['male', 'female'];

foreach ($indicators as $indicator) {
    echo "\n📋 {$indicator}:\n";
    echo str_repeat("-", 70) . "\n";
    
    foreach ($genders as $gender) {
        $genderLabel = $gender === 'male' ? 'Laki-laki' : 'Perempuan';
        
        // Check LMS data
        $stmt = $db->query("
            SELECT 
                COUNT(*) as total,
                MIN(age_days) as min_days,
                MAX(age_days) as max_days,
                MIN(age_months) as min_months,
                MAX(age_months) as max_months,
                COUNT(DISTINCT age_days) as unique_days,
                COUNT(DISTINCT age_months) as unique_months
            FROM growth_reference_lms
            WHERE reference_type = 'WHO'
            AND indicator_type = '{$indicator}'
            AND gender = '{$gender}'
            AND is_active = 1
        ");
        $lms = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Check Z-score/Percentile data
        $stmt = $db->query("
            SELECT 
                COUNT(*) as total,
                MIN(age_days) as min_days,
                MAX(age_days) as max_days,
                MIN(age_months) as min_months,
                MAX(age_months) as max_months
            FROM growth_reference_zscore_percentile
            WHERE reference_type = 'WHO'
            AND indicator_type = '{$indicator}'
            AND gender = '{$gender}'
            AND is_active = 1
        ");
        $zp = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "  {$genderLabel}:\n";
        echo "    LMS Data: {$lms['total']} records\n";
        echo "      - Days: {$lms['min_days']} - {$lms['max_days']} ({$lms['unique_days']} unique)\n";
        echo "      - Months: {$lms['min_months']} - {$lms['max_months']} ({$lms['unique_months']} unique)\n";
        echo "    Z-Score/Percentile: {$zp['total']} records\n";
        echo "      - Days: {$zp['min_days']} - {$zp['max_days']}\n";
        echo "      - Months: {$zp['min_months']} - {$zp['max_months']}\n";
        
        // Check if data 0 hari exists
        $stmt = $db->query("
            SELECT COUNT(*) as count
            FROM growth_reference_lms
            WHERE reference_type = 'WHO'
            AND indicator_type = '{$indicator}'
            AND gender = '{$gender}'
            AND age_days = 0
            AND age_months = 0
            AND is_active = 1
        ");
        $birth = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($birth['count'] > 0) {
            echo "    ✅ Data 0 hari (lahir) tersedia\n";
        } else {
            echo "    ⚠️  Data 0 hari (lahir) TIDAK ditemukan\n";
        }
        
        // Check coverage for 0-5 years (0-1825 days)
        if ($indicator !== 'BB/PB') {
            $stmt = $db->query("
                SELECT COUNT(*) as count
                FROM growth_reference_lms
                WHERE reference_type = 'WHO'
                AND indicator_type = '{$indicator}'
                AND gender = '{$gender}'
                AND age_days >= 0
                AND age_days <= 1825
                AND is_active = 1
            ");
            $coverage = $stmt->fetch(PDO::FETCH_ASSOC);
            $coveragePercent = ($coverage['count'] / 1826) * 100; // 0-1825 = 1826 days
            echo "    Coverage 0-5 tahun: {$coverage['count']}/1826 hari ({$coveragePercent}%)\n";
        }
    }
}

echo "\n" . str_repeat("=", 70) . "\n";
echo "✅ Verifikasi selesai!\n";



