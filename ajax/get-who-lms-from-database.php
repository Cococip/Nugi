<?php
/**
 * Endpoint untuk membaca data LMS dari database
 * Mendukung data 0-30 hari (age_days) dan 0-60 bulan (age_months)
 */

header('Content-Type: application/json');
error_reporting(0); // Disable error reporting untuk mencegah HTML output
ini_set('display_errors', 0);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

try {
    $gender = isset($_GET['gender']) ? $_GET['gender'] : 'male'; // male atau female
    $type = isset($_GET['type']) ? $_GET['type'] : 'BBU'; // BBU, TBU, BBTB, IMTU
    $ageRange = isset($_GET['age_range']) ? $_GET['age_range'] : '0-60'; // 0-13-weeks atau 0-60-months
    
    // Validasi gender
    if (!in_array($gender, ['male', 'female'])) {
        throw new Exception('Gender harus male atau female');
    }
    
    // Validasi type
    $indicatorType = 'BB/U'; // Default
    if ($type === 'BBU') $indicatorType = 'BB/U';
    elseif ($type === 'TBU') $indicatorType = 'TB/U';
    elseif ($type === 'IMTU') $indicatorType = 'IMT/U';
    elseif ($type === 'BBPB' || $type === 'BBTB') $indicatorType = 'BB/PB';
    
    $db = Database::getInstance()->getConnection();
    
    // Support lookup by length/height for BB/PB
    $length_cm = isset($_GET['length_cm']) ? floatval($_GET['length_cm']) : null;
    
    // Tentukan query berdasarkan age_range dan indicator type
    if ($indicatorType === 'BB/PB' && $length_cm !== null) {
        // Untuk BB/PB, lookup berdasarkan length/height (disimpan di age_days sebagai cm * 10)
        $length_days = (int)($length_cm * 10);
        // Cari data terdekat dengan range ±5 (0.5 cm)
        $sql = "
            SELECT age_days, age_months, age_years, lambda_l as L, mu_m as M, sigma_s as S
            FROM growth_reference_lms
            WHERE reference_type = 'WHO'
            AND indicator_type = ?
            AND gender = ?
            AND age_days BETWEEN ? AND ?
            AND is_active = 1
            ORDER BY ABS(age_days - ?) ASC
            LIMIT 1
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute([$indicatorType, $gender, $length_days - 5, $length_days + 5, $length_days]);
    } else if ($ageRange === '5-19-years' || $ageRange === '5-19') {
        // Data 5-19 tahun (untuk anak dan remaja)
        $sql = "
            SELECT age_days, age_months, age_years, lambda_l as L, mu_m as M, sigma_s as S
            FROM growth_reference_lms
            WHERE reference_type = 'WHO'
            AND indicator_type = ?
            AND gender = ?
            AND age_years >= 5 AND age_years <= 19
            AND is_active = 1
            ORDER BY age_years ASC, age_months ASC
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute([$indicatorType, $gender]);
    } else if ($ageRange === '0-13-weeks' || $ageRange === '0-13') {
        // Data 0-13 minggu = 0-91 hari = 0-3 bulan
        $sql = "
            SELECT age_days, age_months, age_years, lambda_l as L, mu_m as M, sigma_s as S
            FROM growth_reference_lms
            WHERE reference_type = 'WHO'
            AND indicator_type = ?
            AND gender = ?
            AND (
                (age_days >= 0 AND age_days <= 91) OR 
                (age_days = 0 AND age_months >= 1 AND age_months <= 3)
            )
            AND is_active = 1
            ORDER BY age_days ASC, age_months ASC, age_years ASC
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute([$indicatorType, $gender]);
    } else {
        // Data 0-60 bulan atau expanded (0-1825 hari = 0-5 tahun)
        // IMPORTANT: Untuk menghindari konflik dengan data 0-13 weeks (0-91 hari),
        // hanya ambil data harian untuk usia > 91 hari (setelah 13 minggu)
        // Data bulanan (age_months 0-60) tetap diambil semua
        $sql = "
            SELECT age_days, age_months, age_years, lambda_l as L, mu_m as M, sigma_s as S
            FROM growth_reference_lms
            WHERE reference_type = 'WHO'
            AND indicator_type = ?
            AND gender = ?
            AND (
                (age_days = 0 AND age_months >= 0 AND age_months <= 60) OR 
                (age_days > 91 AND age_days <= 1825)
            )
            AND is_active = 1
            ORDER BY age_months ASC, age_days ASC
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute([$indicatorType, $gender]);
    }
    
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Konversi ke format yang diharapkan
    $lmsData = [];
    foreach ($results as $row) {
        // Tentukan key berdasarkan age_range dan indicator type
        if ($indicatorType === 'BB/PB' && $length_cm !== null) {
            // Untuk BB/PB, data disimpan dengan age_days = length_cm * 10
            // Return data dengan key = length_cm (dibulatkan ke 1 desimal)
            $key = round($length_cm, 1);
        } else if ($ageRange === '5-19-years' || $ageRange === '5-19') {
            // Untuk 5-19 tahun, gunakan age_years sebagai key (dengan offset 20000 untuk membedakan dari data lain)
            // Key untuk tahunan: 20000 + age_years (20005-20019)
            $key = 20000 + $row['age_years'];
        } else if ($ageRange === '0-13-weeks' || $ageRange === '0-13') {
            // Untuk 0-13 weeks, gunakan age_days sebagai key (untuk expanded tables)
            // IMPORTANT: Selalu gunakan age_days sebagai key untuk konsistensi dengan lookup di JavaScript
            // Jangan konversi ke week number karena lookup di JavaScript menggunakan age_days
            if ($row['age_days'] > 0) {
                $key = $row['age_days']; // Selalu gunakan age_days untuk konsistensi
            } elseif ($row['age_months'] > 0) {
                $key = $row['age_months'];
            } else {
                $key = 0;
            }
        } else {
            // Untuk 0-60 months atau expanded (0-1825 days), gunakan age_days atau age_months
            // IMPORTANT: Untuk menghindari konflik dengan data 0-13 weeks (0-91 hari),
            // gunakan key yang berbeda untuk data bulanan
            // Prioritas: age_days untuk expanded tables (lebih presisi dan akurat)
            if ($row['age_days'] > 0) {
                // Prioritas: gunakan age_days untuk expanded tables (data lebih akurat)
                $key = $row['age_days']; // Use days for expanded tables (0-1825)
            } elseif ($row['age_months'] >= 0) {
                // Untuk data bulanan (age_days=0), gunakan key yang unik
                // Tambahkan offset 10000 untuk membedakan dari data harian (0-1825)
                // Key untuk bulanan: 10000 + age_months (10000-10060)
                $key = 10000 + $row['age_months']; // Use months with offset to avoid conflict
            } else {
                $key = 0;
            }
        }
        
        $lmsData[$key] = [
            'L' => floatval($row['L']),
            'M' => floatval($row['M']),
            'S' => floatval($row['S'])
        ];
    }
    
    // Return JSON
    echo json_encode([
        'success' => true,
        'data' => $lmsData,
        'count' => count($lmsData),
        'gender' => $gender,
        'type' => $type,
        'age_range' => $ageRange
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
?>

