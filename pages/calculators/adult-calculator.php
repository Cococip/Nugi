<?php
$page_title = 'Kalkulator Gizi Dewasa';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/functions.php';
?>

<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/toddler-calculator.css">

<div class="row mb-4 no-print">
    <div class="col-12">
        <h2 class="mb-0"><i class="fas fa-user me-2"></i>Kalkulator Gizi Dewasa</h2>
        <p class="text-muted">
            Menghitung status gizi dan kebutuhan gizi harian untuk dewasa (Pria & Wanita), dalam kondisi sehat maupun khusus (hamil/menyusui), 
            secara otomatis, cepat, dan akurat. Berbasis <strong>AKG Indonesia 2019</strong> dan <strong>Rekomendasi WHO</strong>.
        </p>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="container-fluid px-3">
            <!-- Form 1: Status Gizi -->
            <div class="calculator-form no-print">
                <form id="statusGiziForm">
                    <div class="form-section">
                        <h5><i class="fas fa-info-circle me-2"></i>Informasi Dasar</h5>
                        <div class="row g-3">
                            <div class="col-12 col-md-6 col-lg-3">
                                <label for="adult_name" class="form-label">Nama</label>
                                <input type="text" class="form-control form-control-md" id="adult_name" name="adult_name" placeholder="Masukkan nama">
                                <small class="text-muted">Nama (opsional)</small>
                            </div>
                            <div class="col-12 col-md-6 col-lg-3">
                                <label for="adult_birth_date" class="form-label">Tanggal Lahir</label>
                                <input type="date" class="form-control form-control-md" id="adult_birth_date" name="adult_birth_date">
                                <small class="text-muted">Tanggal lahir (opsional)</small>
                            </div>
                            <div class="col-12 col-md-6 col-lg-3">
                                <label for="adult_gender" class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                                <select class="form-select form-select-md" id="adult_gender" name="adult_gender" required>
                                    <option value="">Pilih Jenis Kelamin</option>
                                    <option value="male">Laki-laki</option>
                                    <option value="female">Perempuan</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-6 col-lg-3">
                                <label for="adult_age" class="form-label">Usia (tahun) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control form-control-md" id="adult_age" name="adult_age" min="18" max="100" step="1" required readonly>
                                <small class="text-muted">Dihitung otomatis dari tanggal lahir (18-100 tahun)</small>
                                <div class="validation-error" id="adult_age-error" style="display: none;">Usia harus antara 18-100 tahun</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h5><i class="fas fa-ruler-combined me-2"></i>Data Antropometri</h5>
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label for="adult_weight" class="form-label">Berat Badan (kg) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control form-control-md" id="adult_weight" name="adult_weight" min="0" max="300" step="0.1" required>
                                <small class="text-muted">Berat badan dalam kilogram</small>
                            </div>
                            <div class="col-12 col-md-4">
                                <label for="adult_height" class="form-label">Tinggi Badan (cm) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control form-control-md" id="adult_height" name="adult_height" min="0" max="250" step="0.1" required>
                                <small class="text-muted">Tinggi badan dalam sentimeter</small>
                            </div>
                            <div class="col-12 col-md-4">
                                <label for="adult_body_fat" class="form-label">Persentase Lemak Tubuh (%)</label>
                                <input type="number" class="form-control form-control-md" id="adult_body_fat" name="adult_body_fat" min="0" max="50" step="0.1" placeholder="0-50">
                                <small class="text-muted">Opsional - akan diestimasi menggunakan rumus Deurenberg (1991) jika tidak diisi</small>
                            </div>
                        </div>
                    </div>

                    <div class="form-section text-center">
                        <button type="submit" class="btn btn-primary btn-lg" id="calculateStatusBtn">
                            <i class="fas fa-chart-line me-2"></i>Cek Status Gizi
                        </button>
                    </div>
                </form>
            </div>

            <!-- Hasil Status Gizi -->
            <div class="row mt-5" id="statusGiziResultsArea" style="display: none;">
                <div class="col-md-12">
                    <div class="container-fluid px-3">
                        <div class="result-card printable-area" id="statusGiziContent">
                            <div class="printable-header">
                                <h3 class="mb-2">Hasil Status Gizi</h3>
                                <p class="mb-1 text-muted" style="font-size: 0.9rem;">
                                    <strong>Status Gizi:</strong> Berdasarkan Indeks Massa Tubuh (IMT) WHO
                                </p>
                                <p class="mb-0 text-muted"><small>Tanggal: <span id="statusGiziDate"></span></small></p>
                            </div>

                            <div id="statusGiziResults"></div>

                            <div class="mt-4 no-print text-center">
                                <button type="button" class="btn btn-info btn-lg me-2" onclick="downloadStatusPNG()">
                                    <i class="fas fa-image me-2"></i>Download PNG
                                </button>
                                <button type="button" class="btn btn-success btn-lg" id="calculateNutritionBtnFromStatus">
                                    <i class="fas fa-calculator me-2"></i>Hitung Kebutuhan Gizi
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form 2: Kebutuhan Gizi (Hidden by default, muncul di bawah Hasil Status Gizi) -->
            <div class="row mt-4" id="nutritionFormSection" style="display: none;">
                <div class="col-md-12">
                    <div class="container-fluid px-3">
                        <div class="calculator-form no-print">
                            <h5 class="mb-4"><i class="fas fa-calculator me-2"></i>Hitung Kebutuhan Gizi</h5>
                            <form id="nutritionForm">
                                <div class="form-section">
                                    <h5><i class="fas fa-running me-2"></i>Aktivitas & Tujuan Diet</h5>
                                    <div class="row g-3">
                                        <div class="col-12 col-md-6">
                                            <label for="adult_activity_level" class="form-label">Aktivitas Fisik <span class="text-danger">*</span></label>
                                            <select class="form-select form-select-md" id="adult_activity_level" name="adult_activity_level" required>
                                                <option value="">Pilih Aktivitas Fisik</option>
                                                <option value="sedentary" selected>Sedentary (PAL: 1.55)</option>
                                                <option value="light">Ringan (PAL: 1.76)</option>
                                                <option value="moderate">Sedang (PAL: 2.10)</option>
                                                <option value="active">Berat (PAL: 2.30-2.40)</option>
                                            </select>
                                            <small class="text-muted">Berdasarkan PAL (Physical Activity Level) WHO</small>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label for="adult_diet_goal" class="form-label">Tujuan Diet <span class="text-danger">*</span></label>
                                            <select class="form-select form-select-md" id="adult_diet_goal" name="adult_diet_goal" required>
                                                <option value="deficit_500">Defisit 500</option>
                                                <option value="deficit_400">Defisit 400</option>
                                                <option value="deficit_300">Defisit 300</option>
                                                <option value="deficit_200">Defisit 200</option>
                                                <option value="deficit_100">Defisit 100</option>
                                                <option value="maintain" selected>Maintenance</option>
                                                <option value="surplus_100">Surplus 100</option>
                                                <option value="surplus_200">Surplus 200</option>
                                                <option value="surplus_300">Surplus 300</option>
                                                <option value="surplus_400">Surplus 400</option>
                                                <option value="surplus_500">Surplus 500</option>
                                            </select>
                                            <small class="text-muted">Pilih tujuan diet</small>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-section" id="special_condition_section" style="display: none;">
                                    <h5><i class="fas fa-heart me-2"></i>Kondisi Khusus (Wanita)</h5>
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label for="adult_special_condition" class="form-label">Kondisi</label>
                                            <select class="form-select form-select-md" id="adult_special_condition" name="adult_special_condition">
                                                <option value="none" selected>Tidak sedang hamil dan tidak sedang menyusui</option>
                                                <option value="pregnant_1">Ibu hamil trimester 1</option>
                                                <option value="pregnant_2">Ibu hamil trimester 2</option>
                                                <option value="pregnant_3">Ibu hamil trimester 3</option>
                                                <option value="breastfeeding_0_6">Ibu menyusui 0-6 bulan</option>
                                                <option value="breastfeeding_6_12">Ibu menyusui 6-12 bulan</option>
                                            </select>
                                            <small class="text-muted">Pilih kondisi khusus jika berlaku</small>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <h5><i class="fas fa-calculator me-2"></i>Rumus BMR & Distribusi Makronutrien</h5>
                                    <div class="row g-3">
                                        <div class="col-12 col-md-6">
                                            <label for="adult_formula" class="form-label">Pilih Rumus BMR <span class="text-danger">*</span></label>
                                            <select class="form-select form-select-md" id="adult_formula" name="adult_formula" required>
                                                <option value="mifflin" selected>Mifflin-St Jeor (Rekomendasi)</option>
                                                <option value="harris">Harris-Benedict (Klasik)</option>
                                                <option value="katch">Katch-McArdle (Membutuhkan Body Fat %)</option>
                                            </select>
                                            <small class="text-muted">Mifflin-St Jeor lebih akurat untuk populasi modern</small>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label for="adult_protein_percent" class="form-label">Persentase Protein (%)</label>
                                            <input type="number" class="form-control form-control-md" id="adult_protein_percent" name="adult_protein_percent" min="10" max="40" step="0.1" value="15" placeholder="15">
                                            <small class="text-muted">Rekomendasi: 10-20% (default: 15%)</small>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label for="adult_fat_percent" class="form-label">Persentase Lemak (%)</label>
                                            <input type="number" class="form-control form-control-md" id="adult_fat_percent" name="adult_fat_percent" min="20" max="40" step="0.1" value="30" placeholder="30">
                                            <small class="text-muted">Rekomendasi: 25-35% (default: 30%)</small>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label for="adult_carb_percent" class="form-label">Persentase Karbohidrat (%)</label>
                                            <input type="number" class="form-control form-control-md" id="adult_carb_percent" name="adult_carb_percent" min="40" max="65" step="0.1" value="55" placeholder="55" readonly>
                                            <small class="text-muted">Otomatis terisi (sisa dari protein + lemak)</small>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-section text-center">
                                    <button type="submit" class="btn btn-success btn-lg" id="calculateNutritionBtn">
                                        <i class="fas fa-calculator me-2"></i>Hitung Kebutuhan Gizi
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Hasil Kebutuhan Gizi -->
            <div class="row mt-5" id="nutritionResultsArea" style="display: none;">
                <div class="col-md-12">
                    <div class="container-fluid px-3">
                        <div class="result-card printable-area" id="printableContent">
                            <div class="printable-header">
                                <h3 class="mb-2">Hasil Perhitungan Kebutuhan Gizi Dewasa</h3>
                                <p class="mb-1 text-muted" style="font-size: 0.9rem;">
                                    <strong>Status Gizi:</strong> Berdasarkan Indeks Massa Tubuh (IMT) WHO<br>
                                    <strong>Kebutuhan Gizi:</strong> Berdasarkan AKG Indonesia 2019 & Rekomendasi WHO
                                </p>
                                <p class="mb-0 text-muted"><small><span id="resultDate"></span></small></p>
                            </div>

                            <div id="nutritionResults"></div>

                            <div class="mt-4 no-print text-center">
                                <button type="button" class="btn btn-success btn-lg me-2" onclick="downloadPDF()">
                                    <i class="fas fa-file-pdf me-2"></i>Download PDF
                                </button>
                                <button type="button" class="btn btn-info btn-lg me-2" onclick="downloadPNG()">
                                    <i class="fas fa-image me-2"></i>Download PNG
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js for nutrition visualization -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<!-- html2canvas for PNG/PDF download -->
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<!-- jsPDF for PDF download -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
    // Define BASE_URL for JavaScript
    const BASE_URL = '<?php echo BASE_URL; ?>';
</script>
<script src="<?php echo BASE_URL; ?>assets/js/adult-calculator.js"></script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

