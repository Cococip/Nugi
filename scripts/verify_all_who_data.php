<?php
/**
 * Script untuk memverifikasi semua data WHO yang diimpor dari file Excel
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance()->getConnection();

echo "📊 Verifikasi Semua Data WHO dari File Excel\n";
echo str_repeat("=", 70) . "\n\n";

$indicators = ['BB/U', 'TB/U', 'BB/PB'];
$genders = ['male', 'female'];

foreach ($indicators as $indicator) {
    echo "\n" . str_repeat("=", 70) . "\n";
    echo "📋 Indicator: {$indicator}\n";
    echo str_repeat("=", 70) . "\n";
    
    foreach ($genders as $gender) {
        $genderLabel = $gender === 'male' ? 'Laki-laki' : 'Perempuan';
        echo "\n👤 Gender: {$genderLabel}\n";
        echo str_repeat("-", 70) . "\n";
        
        // Cek data LMS
        $stmt = $db->prepare("
            SELECT 
                COUNT(*) as total,
                MIN(age_days) as min_days,
                MAX(age_days) as max_days,
                MIN(age_months) as min_months,
                MAX(age_months) as max_months,
                COUNT(CASE WHEN age_days > 0 AND age_days <= 1825 THEN 1 END) as expanded_count,
                COUNT(CASE WHEN age_days = 0 AND age_months > 0 THEN 1 END) as monthly_count
            FROM growth_reference_lms
            WHERE reference_type = 'WHO'
            AND indicator_type = ?
            AND gender = ?
            AND is_active = 1
        ");
        $stmt->execute([$indicator, $gender]);
        $lmsStats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "LMS Data:\n";
        echo "  Total: {$lmsStats['total']} records\n";
        echo "  Expanded (days): {$lmsStats['expanded_count']} records (min: {$lmsStats['min_days']}, max: {$lmsStats['max_days']})\n";
        echo "  Monthly (months): {$lmsStats['monthly_count']} records (min: {$lmsStats['min_months']}, max: {$lmsStats['max_months']})\n";
        
        // Cek data untuk 0-10 hari (jika BB/U atau TB/U)
        if ($indicator === 'BB/U' || $indicator === 'TB/U') {
            $stmt = $db->prepare("
                SELECT COUNT(*) as count
                FROM growth_reference_lms
                WHERE reference_type = 'WHO'
                AND indicator_type = ?
                AND gender = ?
                AND age_days >= 0 AND age_days <= 10
                AND age_months = 0
                AND is_active = 1
            ");
            $stmt->execute([$indicator, $gender]);
            $day0_10 = $stmt->fetch(PDO::FETCH_ASSOC);
            echo "  Data 0-10 hari: {$day0_10['count']} records\n";
            
            if ($day0_10['count'] < 10) {
                echo "  ⚠️  Data 0-10 hari belum lengkap!\n";
            }
        }
        
        // Cek data Z-score/Percentile
        $stmt = $db->prepare("
            SELECT COUNT(*) as total
            FROM growth_reference_zscore_percentile
            WHERE reference_type = 'WHO'
            AND indicator_type = ?
            AND gender = ?
            AND is_active = 1
        ");
        $stmt->execute([$indicator, $gender]);
        $zscoreStats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "Z-Score/Percentile Data:\n";
        echo "  Total: {$zscoreStats['total']} records\n";
        
        if ($zscoreStats['total'] == 0) {
            echo "  ⚠️  Data Z-score/Percentile belum diimpor!\n";
        }
    }
}

echo "\n" . str_repeat("=", 70) . "\n";
echo "✅ Verifikasi selesai!\n";



