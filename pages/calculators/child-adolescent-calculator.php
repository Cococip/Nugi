<?php
$page_title = 'Kalkulator Gizi Anak & Remaja (5-19 Tahun)';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/functions.php';
?>

<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/toddler-calculator.css">

<div class="row mb-4 no-print">
    <div class="col-12">
        <h2 class="mb-0"><i class="fas fa-user-graduate me-2"></i>Kalkulator Gizi Anak & Remaja (5-19 Tahun)</h2>
        <p class="text-muted"> 
            Menilai status gizi anak sekolah hingga remaja secara <strong>otomatis, cepat, dan akurat</strong>.<br>
            Berbasis <strong>WHO Growth Reference (5–19 tahun)</strong> dan <strong>Standar Antropometri Anak Kemenkes 2020</strong>.<br>
            Dilengkapi dengan <strong>penjelasan Z-score, klasifikasi, dan grafik</strong> – pas untuk pembelajaran.
        </p>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="container-fluid px-3">
            <div class="calculator-form no-print mb-5">
            <form id="childAdolescentCalculatorForm">
                <div class="form-section">
                    <h5><i class="fas fa-info-circle me-2"></i>Informasi Anak/Remaja</h5>
                    <div class="row">
                        <div class="col-12 col-md-3 mb-3">
                            <label for="child_name" class="form-label">Nama</label>
                            <input type="text" class="form-control form-control-md" id="child_name" name="child_name" placeholder="Masukkan nama">
                            <small class="text-muted">Nama (opsional)</small>
                        </div>
                        <div class="col-12 col-md-3 mb-3">
                            <label for="birth_date" class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-md" id="birth_date" name="birth_date" required>
                            <small class="text-muted">Tanggal lahir</small>
                            <div class="validation-error" id="birth_date-error">Tanggal lahir harus valid</div>
                        </div>
                        <div class="col-12 col-md-3 mb-3">
                            <label for="measurement_date" class="form-label">Tanggal Ukur <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-md" id="measurement_date" name="measurement_date" required>
                            <small class="text-muted">Tanggal pengukuran</small>
                            <div class="validation-error" id="measurement_date-error">Tanggal ukur harus valid</div>
                        </div>
                        <div class="col-12 col-md-3 mb-3">
                            <label for="age_years" class="form-label">Usia (tahun) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-md" id="age_years" name="age_years" min="5" max="19" step="0.1" readonly>
                            <small class="text-muted">Dihitung otomatis dari tanggal lahir (5-19 tahun)</small>
                            <div class="validation-error" id="age_years-error">Usia harus antara 5-19 tahun</div>
                        </div>
                    </div>
                </div>
                
                <div class="form-section">
                    <h5><i class="fas fa-ruler-combined me-2"></i>Data Antropometri</h5>
                    <div class="row">
                        <div class="col-12 col-md-3 mb-3">
                            <label for="gender" class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                            <select class="form-select form-select-md" id="gender" name="gender" required>
                                <option value="">Pilih Jenis Kelamin</option>
                                <option value="male">Laki-laki</option>
                                <option value="female">Perempuan</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-3 mb-3">
                            <label for="weight" class="form-label">Berat Badan (kg) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-md" id="weight" name="weight" min="0" max="200" step="0.01" required>
                            <small class="text-muted">Berat badan dalam kilogram</small>
                            <div class="validation-error" id="weight-error">Berat badan harus valid</div>
                        </div>
                        <div class="col-12 col-md-3 mb-3">
                            <label for="height" class="form-label">Tinggi Badan (cm) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-md" id="height" name="height" min="0" max="250" step="0.1" required>
                            <small class="text-muted">Tinggi badan dalam sentimeter</small>
                            <div class="validation-error" id="height-error">Tinggi badan harus valid</div>
                        </div>
                        <div class="col-12 col-md-3 mb-3">
                            <label for="activity_level" class="form-label">Aktivitas Fisik <span class="text-danger">*</span></label>
                            <select class="form-select form-select-md" id="activity_level" name="activity_level" required>
                                <option value="">Pilih Aktivitas Fisik</option>
                                <option value="sedentary" selected>Sedentary</option>
                                <option value="light">Ringan</option>
                                <option value="moderate">Sedang</option>
                                <option value="active">Berat</option>
                            </select>
                            <small class="text-muted">PAL berbeda untuk Laki-laki dan Perempuan</small>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h5><i class="fas fa-percentage me-2"></i>Distribusi Makronutrien (Opsional)</h5>
                    <div class="row">
                        <div class="col-12 col-md-6 mb-3">
                            <label for="protein_percent" class="form-label">Persentase Protein (%)</label>
                            <input type="number" class="form-control form-control-md" id="protein_percent" name="protein_percent" min="10" max="40" step="0.1" value="15" placeholder="15">
                            <small class="text-muted">Rekomendasi: 10-20% dari total kalori (default: 15%)</small>
                        </div>
                        <div class="col-12 col-md-6 mb-3">
                            <label for="fat_percent" class="form-label">Persentase Lemak (%)</label>
                            <input type="number" class="form-control form-control-md" id="fat_percent" name="fat_percent" min="20" max="40" step="0.1" value="30" placeholder="30">
                            <small class="text-muted">Rekomendasi: 25-35% dari total kalori (default: 30%)</small>
                        </div>
                    </div>
                </div>

                <div class="form-section text-center">
                    <button type="submit" class="btn btn-primary btn-lg" id="calculateBtn">
                        <i class="fas fa-calculator me-2"></i>Hitung Status Gizi
                    </button>
                </div>
            </form>
            </div>

            <div id="resultsArea" class="result-card printable-area" style="display: none; margin-top: 50px;">
                <div class="printable-header">
                    <h3 class="mb-2">Hasil Analisis Status Gizi Anak & Remaja</h3>
                    <p class="mb-1 text-muted" style="font-size: 0.9rem;">
                        <strong>Status Gizi:</strong> Berdasarkan WHO Growth Reference (5–19 tahun) & Standar Antropometri Anak Kemenkes 2020<br>
                        <strong>Kebutuhan Gizi:</strong> Menggunakan rumus yang dipilih (ditampilkan di bawah)
                    </p>
                    <p class="mb-0 text-muted"><small>Tanggal: <span id="resultDate"></span></small></p>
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

<!-- Chart.js for nutrition status visualization -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<!-- html2canvas for PNG/PDF download -->
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<!-- jsPDF for PDF download -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
    // Define BASE_URL for JavaScript
    const BASE_URL = '<?php echo BASE_URL; ?>';
</script>
<script src="<?php echo BASE_URL; ?>assets/js/child-adolescent-calculator.js"></script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

