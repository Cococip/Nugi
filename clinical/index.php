<?php
$page_title = 'Modul Klinis';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

$patient_types = [
    'diabetes' => ['name' => 'Diabetes', 'icon' => 'fa-heartbeat', 'color' => 'danger'],
    'ckd' => ['name' => 'Gagal Ginjal (CKD)', 'icon' => 'fa-kidneys', 'color' => 'warning'],
    'hypertension' => ['name' => 'Hipertensi', 'icon' => 'fa-heartbeat', 'color' => 'danger'],
    'dyslipidemia' => ['name' => 'Dyslipidemia', 'icon' => 'fa-chart-line', 'color' => 'warning'],
    'obesity' => ['name' => 'Obesitas', 'icon' => 'fa-weight', 'color' => 'info'],
    'liver_disease' => ['name' => 'Penyakit Hati', 'icon' => 'fa-liver', 'color' => 'warning'],
    'toddler' => ['name' => 'Anak Balita', 'icon' => 'fa-baby', 'color' => 'primary'],
    'pregnant' => ['name' => 'Ibu Hamil', 'icon' => 'fa-venus', 'color' => 'success'],
    'elderly' => ['name' => 'Lansia', 'icon' => 'fa-user-clock', 'color' => 'secondary']
];
?>

<div class="page-header">
    <h2 class="mb-1">
        <i class="fas fa-stethoscope me-2"></i>Modul Khusus Ahli Gizi Klinis
    </h2>
    <p class="text-muted mb-0">Analisis nutrisi untuk kondisi klinis khusus dengan standar PERSAGI/ADA</p>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($patient_types as $key => $type): ?>
        <div class="col-6 col-md-4 col-lg-3">
            <div class="card h-100">
                <div class="card-body text-center d-flex flex-column">
                    <div class="mb-3">
                        <?php
                        $colorMap = [
                            'danger' => 'linear-gradient(135deg, #ef4444 0%, #dc2626 100%)',
                            'warning' => 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)',
                            'info' => 'linear-gradient(135deg, #3b82f6 0%, #2563eb 100%)',
                            'primary' => 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                            'success' => 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
                            'secondary' => 'linear-gradient(135deg, #6b7280 0%, #4b5563 100%)'
                        ];
                        $gradient = $colorMap[$type['color']] ?? $colorMap['primary'];
                        ?>
                        <div class="stat-icon mx-auto" style="background: <?php echo $gradient; ?>; width: 80px; height: 80px;">
                            <i class="fas <?php echo $type['icon']; ?> fa-2x"></i>
                        </div>
                    </div>
                    <h5 class="card-title mb-2"><?php echo $type['name']; ?></h5>
                    <p class="card-text text-muted small flex-grow-1">
                        Analisis nutrisi khusus untuk <?php echo strtolower($type['name']); ?> dengan rekomendasi diet klinis sesuai standar PERSAGI/ADA
                    </p>
                    <a href="analyze.php?type=<?php echo $key; ?>" class="btn btn-<?php echo $type['color']; ?> mt-auto">
                        <i class="fas fa-arrow-right me-2"></i>Mulai Analisis
                    </a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-header">
        <i class="fas fa-info-circle me-2"></i>Informasi Modul Klinis
    </div>
    <div class="card-body">
        <p class="mb-3"><strong>Modul Klinis</strong> menyediakan analisis nutrisi khusus untuk berbagai kondisi pasien dengan:</p>
        <div class="row">
            <div class="col-md-6">
                <ul class="list-unstyled">
                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Batasan nutrisi sesuai kondisi (natrium, kalium, fosfor, karbohidrat, dll.)</li>
                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Rekomendasi distribusi makronutrien</li>
                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Rasio protein/energi yang sesuai</li>
                </ul>
            </div>
            <div class="col-md-6">
                <ul class="list-unstyled">
                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Peringatan khusus untuk nutrisi kritis</li>
                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Berdasarkan standar PERSAGI (Persatuan Ahli Gizi Indonesia)</li>
                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Berdasarkan standar ADA (American Diabetes Association)</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

