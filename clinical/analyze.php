<?php
$page_title = 'Analisis Klinis';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

$patient_type = isset($_GET['type']) ? sanitize($_GET['type']) : '';

$patient_types = [
    'diabetes' => ['name' => 'Diabetes', 'limits' => ['carbohydrate_g' => 200, 'sugar_g' => 50]],
    'ckd' => ['name' => 'Gagal Ginjal (CKD)', 'limits' => ['potassium_mg' => 2000, 'phosphorus_mg' => 800, 'sodium_mg' => 2000]],
    'hypertension' => ['name' => 'Hipertensi', 'limits' => ['sodium_mg' => 1500]],
    'dyslipidemia' => ['name' => 'Dyslipidemia', 'limits' => ['saturated_fat_g' => 20, 'trans_fat_g' => 1]],
    'obesity' => ['name' => 'Obesitas', 'limits' => ['energy_kcal' => 1500]],
    'liver_disease' => ['name' => 'Penyakit Hati', 'limits' => ['protein_g' => 60]],
    'toddler' => ['name' => 'Anak Balita', 'limits' => []],
    'pregnant' => ['name' => 'Ibu Hamil', 'limits' => []],
    'elderly' => ['name' => 'Lansia', 'limits' => []]
];

if (empty($patient_type) || !isset($patient_types[$patient_type])) {
    header('Location: index.php');
    exit;
}

$patient_info = $patient_types[$patient_type];
?>

<div class="row mb-4">
    <div class="col-12">
        <a href="index.php" class="btn btn-secondary mb-3">
            <i class="fas fa-arrow-left me-2"></i>Kembali
        </a>
        <h2 class="mb-0"><i class="fas fa-stethoscope me-2"></i>Analisis Klinis: <?php echo $patient_info['name']; ?></h2>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <i class="fas fa-info-circle me-2"></i>Informasi Kondisi Klinis
    </div>
    <div class="card-body">
        <h5><?php echo $patient_info['name']; ?></h5>
        <?php if (!empty($patient_info['limits'])): ?>
            <p><strong>Batasan Nutrisi:</strong></p>
            <ul>
                <?php foreach ($patient_info['limits'] as $nutrient => $limit): ?>
                    <li><?php echo ucfirst(str_replace('_', ' ', $nutrient)); ?>: Maksimal <?php echo formatNumber($limit); ?> 
                        <?php echo strpos($nutrient, '_mg') !== false ? 'mg' : (strpos($nutrient, '_g') !== false ? 'g' : ''); ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p>Analisis khusus untuk kondisi ini sedang dikembangkan.</p>
        <?php endif; ?>
        
        <div class="alert alert-warning mt-3">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <strong>Catatan:</strong> Informasi ini bersifat referensi umum. 
            Untuk rekomendasi diet yang lebih spesifik, konsultasikan dengan ahli gizi atau dokter.
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <i class="fas fa-chart-bar me-2"></i>Alat Analisis
    </div>
    <div class="card-body">
        <p>Pilih salah satu opsi untuk menganalisis nutrisi:</p>
        <div class="row">
            <div class="col-md-4 mb-3">
                <a href="<?php echo BASE_URL; ?>recipes/index.php" class="btn btn-primary w-100">
                    <i class="fas fa-book me-2"></i>Analisis Resep
                </a>
            </div>
            <div class="col-md-4 mb-3">
                <a href="<?php echo BASE_URL; ?>meal-plan/index.php" class="btn btn-warning w-100">
                    <i class="fas fa-calendar-alt me-2"></i>Analisis Meal Plan
                </a>
            </div>
            <div class="col-md-4 mb-3">
                <a href="<?php echo BASE_URL; ?>foods/search.php" class="btn btn-info w-100">
                    <i class="fas fa-search me-2"></i>Cari Makanan
                </a>
            </div>
        </div>
        
        <div class="alert alert-info mt-3">
            <i class="fas fa-lightbulb me-2"></i>
            <strong>Tips:</strong> Saat membuat resep atau meal plan, pilih tipe pasien yang sesuai. 
            Sistem akan memberikan peringatan otomatis jika nutrisi melebihi batas yang disarankan.
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>











