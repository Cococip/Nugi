<?php
$page_title = 'Kalkulator Status Gizi Balita';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/functions.php';
?>

<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/toddler-calculator.css">

<div class="row mb-4 no-print">
    <div class="col-12">
        <h2 class="mb-0"><i class="fas fa-child me-2"></i>Kalkulator Status Gizi Balita</h2>
        <p class="text-muted">
            Pantau status gizi anak balita secara otomatis dan akurat berdasarkan <strong>WHO Child Growth Standards</strong> dan <strong>Standar Antropometri Anak Kemenkes 2020</strong>
        </p>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="container-fluid px-3">
            <div class="calculator-form no-print">
            <form id="toddlerCalculatorForm">
                <div class="form-section">
                    <h5><i class="fas fa-info-circle me-2"></i>Informasi Anak</h5>
                    <div class="row">
                        <div class="col-12 col-md-3 mb-3">
                            <label for="child_name" class="form-label">Nama Anak</label>
                            <input type="text" class="form-control form-control-md" id="child_name" name="child_name" placeholder="Masukkan nama anak">
                            <small class="text-muted">Nama anak (opsional)</small>
                        </div>
                        <div class="col-12 col-md-3 mb-3">
                            <label for="birth_date" class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-md" id="birth_date" name="birth_date" required>
                            <small class="text-muted">Tanggal lahir anak</small>
                            <div class="validation-error" id="birth_date-error">Tanggal lahir harus valid</div>
                        </div>
                        <div class="col-12 col-md-3 mb-3">
                            <label for="measurement_date" class="form-label">Tanggal Ukur <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-md" id="measurement_date" name="measurement_date" required>
                            <small class="text-muted">Tanggal pengukuran</small>
                            <div class="validation-error" id="measurement_date-error">Tanggal ukur harus valid</div>
                        </div>
                        <div class="col-12 col-md-3 mb-3" id="ageDaysContainer" style="display: none;">
                            <label for="age_days" class="form-label">Usia (hari) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-md" id="age_days" name="age_days" min="0" max="30" step="1" readonly>
                            <small class="text-muted">Dihitung otomatis dari tanggal lahir</small>
                            <div class="validation-error" id="age_days-error">Usia harus antara 0-30 hari</div>
                        </div>
                        <div class="col-12 col-md-3 mb-3" id="ageMonthsContainer">
                            <label for="age_months" class="form-label">Usia (bulan) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-md" id="age_months" name="age_months" min="0" max="60" step="0.1" readonly>
                            <small class="text-muted">Dihitung otomatis dari tanggal lahir</small>
                            <div class="validation-error" id="age_months-error">Usia harus antara 0-60 bulan</div>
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
                            <input type="number" class="form-control form-control-md" id="weight" name="weight" min="0" max="50" step="0.01" required>
                            <small class="text-muted">Berat badan dalam kilogram</small>
                            <div class="validation-error" id="weight-error">Berat badan harus valid</div>
                        </div>
                        <div class="col-12 col-md-3 mb-3">
                            <label for="height" class="form-label">Tinggi Badan (cm) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-md" id="height" name="height" min="0" max="150" step="0.1" required>
                            <small class="text-muted">Tinggi badan dalam sentimeter</small>
                            <div class="validation-error" id="height-error">Tinggi badan harus valid</div>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h5><i class="fas fa-calculator me-2"></i>Pilih Rumus Perhitungan</h5>
                    <div class="row">
                        <div class="col-12 col-md-6 mb-3">
                            <label for="formula" class="form-label">Rumus Kebutuhan Gizi <span class="text-danger">*</span></label>
                            <select class="form-select form-select-md" id="formula" name="formula" required>
                                <option value="">Pilih Rumus</option>
                                <option value="akg2019">AKG 2019 – Kemenkes RI (Angka Kecukupan Gizi Indonesia)</option>
                                <option value="who_fao_energy">WHO/FAO Human Energy Requirements (2004–2014)</option>
                                <option value="who_growth">WHO Growth Standards (Z-Score)</option>
                                <option value="iom_eer">IOM EER – Estimated Energy Requirement</option>
                                <option value="rda">RDA – Recommended Dietary Allowance (USA)</option>
                                <option value="dri">DRI – Dietary Reference Intake</option>
                                <option value="fao_who_unu">FAO/WHO/UNU Protein and Energy Requirements</option>
                                <option value="schofield">Schofield Equation (BMR anak)</option>
                                <option value="oxford">Oxford Equation (BMR alternatif)</option>
                                <option value="who_bmr">WHO BMR Equation (anak 0–10 tahun)</option>
                                <option value="pal">PAL (Physical Activity Level – WHO)</option>
                            </select>
                            <small class="text-muted">Pilih rumus untuk menghitung kebutuhan gizi</small>
                        </div>
                        <div class="col-12 col-md-3 mb-3" id="activityLevelContainer" style="display: none;">
                            <label for="activity_level" class="form-label">Tingkat Aktivitas</label>
                            <select class="form-select form-select-md" id="activity_level" name="activity_level">
                                <option value="sedentary">Sedentary (1.0-1.4)</option>
                                <option value="low">Low Active (1.4-1.6)</option>
                                <option value="moderate" selected>Moderate (1.6-1.9)</option>
                                <option value="high">High Active (1.9-2.5)</option>
                            </select>
                            <small class="text-muted">Untuk rumus yang memerlukan PAL</small>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h5><i class="fas fa-percentage me-2"></i>Distribusi Makronutrien (Opsional)</h5>
                    <div class="row">
                        <div class="col-12 col-md-4 mb-3">
                            <label for="protein_percent" class="form-label">Persentase Protein (%)</label>
                            <input type="number" class="form-control form-control-md" id="protein_percent" name="protein_percent" min="0" max="100" step="0.1" value="15">
                            <small class="text-muted">Persentase protein dari total kalori (default: 15%)</small>
                            <div class="validation-error" id="protein_percent-error">Persentase protein harus antara 0-100%</div>
                        </div>
                        <div class="col-12 col-md-4 mb-3">
                            <label for="fat_percent" class="form-label">Persentase Lemak (%)</label>
                            <input type="number" class="form-control form-control-md" id="fat_percent" name="fat_percent" min="0" max="100" step="0.1" value="30">
                            <small class="text-muted">Persentase lemak dari total kalori (default: 30%)</small>
                            <div class="validation-error" id="fat_percent-error">Persentase lemak harus antara 0-100%</div>
                        </div>
                        <div class="col-12 col-md-4 mb-3">
                            <label for="carb_percent" class="form-label">Persentase Karbohidrat (%)</label>
                            <input type="number" class="form-control form-control-md" id="carb_percent" name="carb_percent" min="0" max="100" step="0.1" value="55" readonly>
                            <small class="text-muted">Dihitung otomatis (100% - Protein% - Lemak%)</small>
                        </div>
                    </div>
                    <div class="alert alert-info">
                        <small><i class="fas fa-info-circle me-1"></i>Total persentase protein, lemak, dan karbohidrat harus sama dengan 100%. Jika melebihi 100%, akan disesuaikan secara proporsional.</small>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-12 text-center">
                        <button type="submit" class="btn btn-primary btn-lg" id="calculateBtn">
                            <i class="fas fa-calculator me-2"></i>Hitung Status Gizi
                        </button>
                        <button type="reset" class="btn btn-secondary btn-lg ms-2" onclick="resetForm()">
                            <i class="fas fa-redo me-2"></i>Reset
                        </button>
                    </div>
                </div>
            </form>
            
            <!-- Loading Spinner -->
            <div class="loading-spinner" id="loadingSpinner">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Menghitung...</span>
                </div>
                <p class="mt-2 text-muted">Sedang menghitung status gizi...</p>
            </div>
        </div>
        </div>
    </div>
</div>

<!-- Results Area -->
<div class="row mt-5" id="resultsArea" style="display: none;">
    <div class="col-md-12">
        <div class="container-fluid px-3">
            <div class="result-card printable-area" id="printableContent">
                <div class="printable-header">
                    <h3 class="mb-2">Hasil Analisis Status Gizi Balita</h3>
                    <p class="mb-1 text-muted" style="font-size: 0.9rem;">
                        <strong>Status Gizi:</strong> Berdasarkan WHO Child Growth Standards & Standar Antropometri Anak Kemenkes 2020<br>
                        <strong>Kebutuhan Gizi:</strong> Menggunakan rumus yang dipilih (ditampilkan di bawah)
                    </p>
                    <p class="mb-0 text-muted"><small>Tanggal: <span id="resultDate"></span></small></p>
                </div>

                <!-- Informasi Anak -->
                <div class="result-section">
                    <h5><i class="fas fa-user me-2"></i>Informasi Anak</h5>
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <strong>Nama Anak:</strong>
                            <div id="resultChildName" class="nutrition-value" style="font-size: 1.1rem;"></div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <strong>Jenis Kelamin:</strong>
                            <div id="resultGender" class="nutrition-value"></div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <strong>Tanggal Lahir:</strong>
                            <div id="resultBirthDate" class="nutrition-value" style="font-size: 1rem;"></div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <strong>Tanggal Ukur:</strong>
                            <div id="resultMeasurementDate" class="nutrition-value" style="font-size: 1rem;"></div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <strong>Usia:</strong>
                            <div id="resultAge" class="nutrition-value"></div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <strong>Berat Badan:</strong>
                            <div id="resultWeight" class="nutrition-value"></div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <strong>Tinggi Badan:</strong>
                            <div id="resultHeight" class="nutrition-value"></div>
                        </div>
                    </div>
                </div>

                <!-- Hasil Z-Score dalam Tabel -->
                <div class="result-section">
                    <h5><i class="fas fa-chart-line me-2"></i>Status Gizi</h5>
                    <div class="row g-3">
                        <!-- Card BB/U -->
                        <div class="col-12 col-md-4">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid #667eea !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0 text-primary">
                                        <i class="fas fa-weight me-2"></i><strong id="bbuCardLabel">BB/U</strong>
                                    </h6>
                                    <small class="text-muted" id="bbuCardSubLabel">Berat Badan menurut Umur</small>
                                </div>
                                <div class="card-body">
                                    <!-- Z-Score -->
                                    <div class="mb-3 text-center">
                                        <div class="mb-2">
                                            <span class="badge bg-primary" style="font-size: 1rem; padding: 0.5rem 1rem;">
                                                Z-Score: <span id="bbuZScoreValue">-</span>
                                            </span>
                                        </div>
                                        <div id="bbuZScoreDetail" class="text-muted small">
                                            <!-- Detail Z-Score akan diisi di sini -->
                                        </div>
                                    </div>
                                    
                                    <!-- Status Gizi -->
                                    <div class="mb-3 text-center">
                                        <div id="bbuStatusBadge">
                                            <!-- Status badge akan diisi di sini -->
                                        </div>
                                    </div>
                                    
                                    <!-- Parameter LMS -->
                                    <div class="mb-3">
                                        <h6 class="text-muted small mb-2"><strong>Parameter LMS:</strong></h6>
                                        <div id="bbuLMSParams" class="small">
                                            <!-- L, M, S akan diisi di sini -->
                                        </div>
                                    </div>
                                    
                                    <!-- Rumus Perhitungan -->
                                    <div class="border-top pt-3">
                                        <h6 class="text-muted small mb-2"><strong>Rumus Z-Score:</strong></h6>
                                        <div id="bbuFormula" class="small text-muted" style="font-family: 'Courier New', monospace;">
                                            <!-- Rumus akan diisi di sini -->
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Card TB/U atau PB/U -->
                        <div class="col-12 col-md-4">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid #764ba2 !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color: #764ba2;">
                                        <i class="fas fa-ruler-vertical me-2"></i><strong id="tbuCardLabel">TB/U</strong>
                                    </h6>
                                    <small class="text-muted" id="tbuCardSubLabel">Tinggi Badan menurut Umur</small>
                                </div>
                                <div class="card-body">
                                    <!-- Z-Score -->
                                    <div class="mb-3 text-center">
                                        <div class="mb-2">
                                            <span class="badge" style="font-size: 1rem; padding: 0.5rem 1rem; background: #764ba2 !important; color: white;">
                                                Z-Score: <span id="tbuZScoreValue">-</span>
                                            </span>
                                        </div>
                                        <div id="tbuZScoreDetail" class="text-muted small">
                                            <!-- Detail Z-Score akan diisi di sini -->
                                        </div>
                                    </div>
                                    
                                    <!-- Status Gizi -->
                                    <div class="mb-3 text-center">
                                        <div id="tbuStatusBadge">
                                            <!-- Status badge akan diisi di sini -->
                                        </div>
                                    </div>
                                    
                                    <!-- Parameter SD -->
                                    <div class="mb-3">
                                        <h6 class="text-muted small mb-2"><strong>Parameter SD:</strong></h6>
                                        <div id="tbuSDParams" class="small">
                                            <!-- -1SD, SD0, +1SD, Simpangan Baku akan diisi di sini -->
                                        </div>
                                    </div>
                                    
                                    <!-- Rumus Perhitungan -->
                                    <div class="border-top pt-3">
                                        <h6 class="text-muted small mb-2"><strong>Rumus Z-Score:</strong></h6>
                                        <div id="tbuFormula" class="small text-muted" style="font-family: 'Courier New', monospace;">
                                            <!-- Rumus akan diisi di sini -->
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Card BB/TB atau BB/PB -->
                        <div class="col-12 col-md-4" id="bbtbCardContainer">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid #f093fb !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color: #f093fb;">
                                        <i class="fas fa-balance-scale me-2"></i><strong id="bbtbCardLabel">BB/TB</strong>
                                    </h6>
                                    <small class="text-muted" id="bbtbCardSubLabel">Berat Badan menurut Tinggi Badan</small>
                                </div>
                                <div class="card-body">
                                    <!-- Z-Score -->
                                    <div class="mb-3 text-center">
                                        <div class="mb-2">
                                            <span class="badge" style="font-size: 1rem; padding: 0.5rem 1rem; background: #f093fb !important; color: white;">
                                                Z-Score: <span id="bbtbZScoreValue">-</span>
                                            </span>
                                        </div>
                                        <div id="bbtbZScoreDetail" class="text-muted small">
                                            <!-- Detail Z-Score akan diisi di sini -->
                                        </div>
                                    </div>
                                    
                                    <!-- Status Gizi -->
                                    <div class="mb-3 text-center">
                                        <div id="bbtbStatusBadge">
                                            <!-- Status badge akan diisi di sini -->
                                        </div>
                                    </div>
                                    
                                    <!-- Parameter LMS -->
                                    <div class="mb-3">
                                        <h6 class="text-muted small mb-2"><strong>Parameter LMS:</strong></h6>
                                        <div id="bbtbLMSParams" class="small">
                                            <!-- L, M, S akan diisi di sini -->
                                        </div>
                                    </div>
                                    
                                    <!-- Rumus Perhitungan -->
                                    <div class="border-top pt-3">
                                        <h6 class="text-muted small mb-2"><strong>Rumus Z-Score:</strong></h6>
                                        <div id="bbtbFormula" class="small text-muted" style="font-family: 'Courier New', monospace;">
                                            <!-- Rumus akan diisi di sini -->
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Card IMT/U (opsional) -->
                        <div class="col-md-4" id="imtuCardContainer" style="display: none;">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid #4facfe !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0 text-info">
                                        <i class="fas fa-calculator me-2"></i><strong>IMT/U</strong>
                                    </h6>
                                    <small class="text-muted">Indeks Massa Tubuh menurut Umur</small>
                                </div>
                                <div class="card-body">
                                    <!-- Z-Score -->
                                    <div class="mb-3 text-center">
                                        <div class="mb-2">
                                            <span class="badge bg-info" style="font-size: 1rem; padding: 0.5rem 1rem;">
                                                Z-Score: <span id="imtuZScoreValue">-</span>
                                            </span>
                                        </div>
                                        <div id="imtuZScoreDetail" class="text-muted small">
                                            <!-- Detail Z-Score akan diisi di sini -->
                                        </div>
                                    </div>
                                    
                                    <!-- Status Gizi -->
                                    <div class="mb-3 text-center">
                                        <div id="imtuStatusBadge">
                                            <!-- Status badge akan diisi di sini -->
                                        </div>
                                    </div>
                                    
                                    <!-- Parameter LMS -->
                                    <div class="mb-3">
                                        <h6 class="text-muted small mb-2"><strong>Parameter LMS:</strong></h6>
                                        <div id="imtuLMSParams" class="small">
                                            <!-- L, M, S akan diisi di sini -->
                                        </div>
                                    </div>
                                    
                                    <!-- Rumus Perhitungan -->
                                    <div class="border-top pt-3">
                                        <h6 class="text-muted small mb-2"><strong>Rumus Z-Score:</strong></h6>
                                        <div id="imtuFormula" class="small text-muted" style="font-family: 'Courier New', monospace;">
                                            <!-- Rumus akan diisi di sini -->
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kebutuhan Gizi -->
                <div class="result-section d-none" id="nutritionRequirementSection">
                    <h5><i class="fas fa-utensils me-2"></i>Kebutuhan Gizi Harian <span id="formulaBasedOn" class="text-muted" style="font-size: 0.9rem; font-weight: normal;"></span></h5>
                    <div class="alert alert-info mb-3">
                        <strong>Rumus yang digunakan:</strong> <span id="resultFormula"></span>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="card">
                                <div class="card-header bg-primary text-white">
                                    <h6 class="mb-0"><i class="fas fa-fire me-2"></i>Energi (Kalori)</h6>
                                </div>
                                <div class="card-body">
                                    <div class="nutrition-value" id="resultEnergy" style="font-size: 1.5rem; font-weight: bold;"></div>
                                    <small class="text-muted d-block mt-2" id="resultEnergyDetail"></small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card">
                                <div class="card-header bg-success text-white">
                                    <h6 class="mb-0"><i class="fas fa-drumstick-bite me-2"></i>Protein</h6>
                                </div>
                                <div class="card-body">
                                    <div class="nutrition-value" id="resultProtein" style="font-size: 1.5rem; font-weight: bold;"></div>
                                    <small class="text-muted d-block mt-2" id="resultProteinDetail"></small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card">
                                <div class="card-header bg-warning text-white">
                                    <h6 class="mb-0"><i class="fas fa-oil-can me-2"></i>Lemak</h6>
                                </div>
                                <div class="card-body">
                                    <div class="nutrition-value" id="resultFat" style="font-size: 1.5rem; font-weight: bold;"></div>
                                    <small class="text-muted d-block mt-2" id="resultFatDetail"></small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card">
                                <div class="card-header bg-info text-white">
                                    <h6 class="mb-0"><i class="fas fa-bread-slice me-2"></i>Karbohidrat</h6>
                                </div>
                                <div class="card-body">
                                    <div class="nutrition-value" id="resultCarbohydrate" style="font-size: 1.5rem; font-weight: bold;"></div>
                                    <small class="text-muted d-block mt-2" id="resultCarbohydrateDetail"></small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card">
                                <div class="card-header bg-secondary text-white">
                                    <h6 class="mb-0"><i class="fas fa-calculator me-2"></i>BMR</h6>
                                </div>
                                <div class="card-body">
                                    <div class="nutrition-value" id="resultBMR" style="font-size: 1.5rem; font-weight: bold;"></div>
                                    <small class="text-muted d-block mt-2" id="resultBMRDetail"></small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card">
                                <div class="card-header bg-dark text-white">
                                    <h6 class="mb-0"><i class="fas fa-running me-2"></i>TEE</h6>
                                </div>
                                <div class="card-body">
                                    <div class="nutrition-value" id="resultTEE" style="font-size: 1.5rem; font-weight: bold;"></div>
                                    <small class="text-muted d-block mt-2" id="resultTEEDetail"></small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="alert alert-light mt-3" id="nutritionRequirementDetail">
                        <!-- Detail perhitungan kebutuhan gizi akan ditampilkan di sini -->
                    </div>
                </div>
                

                <!-- Pembelajaran -->
                <div class="result-section no-print-png" id="pembelajaranSection">
                    <h5><i class="fas fa-book me-2"></i>Pembelajaran</h5>
                    <div id="pembelajaran">
                        <!-- Pembelajaran akan ditampilkan di sini -->
                    </div>
                </div>
                
                <!-- Download Buttons -->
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

<!-- Include libraries for PDF/PNG export -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

<script>
    // Define BASE_URL for JavaScript
    const BASE_URL = "<?php echo BASE_URL; ?>";
</script>
<script src="<?php echo BASE_URL; ?>assets/js/toddler-calculator.js"></script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

