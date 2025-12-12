<?php
$page_title = 'Kalkulator Gizi Ibu Hamil & Menyusui';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/functions.php';
?>

<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/pregnancy-calculator.css">

<div class="row mb-4 no-print">
    <div class="col-12">
        <h2 class="mb-0"><i class="fas fa-baby me-2"></i>Kalkulator Gizi Ibu Hamil & Menyusui</h2>
        <p class="text-muted">Hitung kebutuhan gizi lengkap untuk ibu hamil dan menyusui</p>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="container-fluid px-3">
            <div class="calculator-form no-print">
            <form id="pregnancyCalculatorForm">
                <div class="form-section">
                    <h5><i class="fas fa-info-circle me-2"></i>Informasi Umum</h5>
                    <div class="row">
                        <div class="col-12 col-md-3 mb-3">
                            <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                            <select class="form-select form-select-md" id="status" name="status" required>
                                <option value="">Pilih Status</option>
                                <option value="pregnant">Ibu Hamil</option>
                                <option value="breastfeeding">Ibu Menyusui</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-3 mb-3">
                            <label for="age" class="form-label">Usia (tahun) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-md" id="age" name="age" min="15" max="50" required>
                            <div class="validation-error" id="age-error">Usia harus antara 15-50 tahun</div>
                        </div>
                        <div class="col-12 col-md-3 mb-3">
                            <label for="height" class="form-label">Tinggi Badan (cm) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-md" id="height" name="height" min="100" max="200" step="0.1" required>
                            <div class="validation-error" id="height-error">Tinggi badan harus antara 100-200 cm</div>
                        </div>
                        <div class="col-12 col-md-3 mb-3" id="current_weight_wrapper">
                            <label for="current_weight" class="form-label">Berat Badan Saat Ini (kg) <span id="current_weight_required" class="text-danger" style="display: none;">*</span></label>
                            <input type="number" class="form-control form-control-md" id="current_weight" name="current_weight" min="30" max="150" step="0.1">
                            <div class="validation-error" id="current_weight-error">Berat badan harus antara 30-150 kg</div>
                        </div>
                    </div>
                </div>

                <!-- Fields for Pregnant -->
                <div id="pregnantFields" style="display: none;">
                    <div class="form-section">
                        <h5><i class="fas fa-baby me-2"></i>Informasi Kehamilan</h5>
                        <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="calculation_theory" class="form-label">Teori Perhitungan BMR <span class="text-danger">*</span></label>
                            <select class="form-select form-select-md" id="calculation_theory" name="calculation_theory">
                                <option value="">Pilih Teori</option>
                                <option value="theory_ic">Indirect Calorimetry (IC) - Standar Emas</option>
                                <option value="theory_mifflin" selected>Mifflin-St Jeor (REKOMENDASI)</option>
                                <option value="theory_who">WHO/FAO/UNU (AKG Indonesia)</option>
                                <option value="theory_harris">Harris-Benedict</option>
                            </select>
                            <small class="text-muted">Pilih metode perhitungan BMR yang ingin digunakan</small>
                        </div>
                        <div id="icInputField" class="col-md-6 mb-3" style="display: none;">
                            <label for="ic_value" class="form-label">Nilai IC (kcal/hari) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-md" id="ic_value" name="ic_value" min="800" max="3000" step="1" placeholder="Masukkan nilai BMR dari IC">
                            <small class="text-muted">Masukkan nilai BMR yang diperoleh dari Indirect Calorimetry</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="pregnancy_week" class="form-label">Usia Kehamilan (minggu) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-md" id="pregnancy_week" name="pregnancy_week" min="1" max="42" step="0.1">
                            <div class="validation-error" id="pregnancy_week-error">Usia kehamilan harus antara 1-42 minggu</div>
                        </div>
                        <div class="col-md-6 mb-3" id="weight_before_wrapper">
                            <label for="weight_before" class="form-label">Berat Badan Sebelum Hamil (kg) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-md" id="weight_before" name="weight_before" min="30" max="150" step="0.1" required>
                            <div class="validation-error" id="weight_before-error">Berat badan harus antara 30-150 kg</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="weight_calculation_method" class="form-label">Metode Perhitungan Berat Badan untuk BMR <span class="text-danger">*</span></label>
                            <select class="form-select form-select-md" id="weight_calculation_method" name="weight_calculation_method" required>
                                <option value="">Pilih Metode</option>
                                <option value="ideal_weight" selected>Berat Badan Ideal</option>
                                <option value="ideal_weight_pregnant">Berat Badan Ideal Hamil</option>
                                <option value="ideal_weight_before_pregnant">Berat Badan Ideal Sebelum Hamil</option>
                                <option value="weight_before">Berat Badan Sebelum Hamil (Inputan)</option>
                                <option value="current_weight">Berat Badan Saat Ini (Inputan)</option>
                            </select>
                            <small class="text-muted">Pilih berat badan yang akan digunakan untuk menghitung BMR</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="activity_level" class="form-label">Tingkat Aktivitas <span class="text-danger">*</span></label>
                            <select class="form-select form-select-md" id="activity_level" name="activity_level">
                                <option value="bedrest">Istirahat Bedrest - 1.1x</option>
                                <option value="bedrest_limited" selected>Bedrest Tapi Bergerak Terbatas - 1.2x</option>
                                <option value="ambulatory">Tidak Bedrest Bisa Jalan - 1.3x</option>
                                <option value="moderate">Aktifitas Sedang - 1.4x - 1.5x</option>
                                <option value="heavy">Aktifitas Berat - 1.75x</option>
                            </select>
                            <small class="text-muted">Faktor aktivitas digunakan untuk menghitung TEE (Total Energy Expenditure)</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="health_condition" class="form-label">Kondisi Kesehatan <span class="text-danger">*</span></label>
                            <select class="form-select form-select-md" id="health_condition" name="health_condition" required>
                                <option value="">Pilih Kondisi Kesehatan</option>
                                <option value="healthy" selected>Sehat</option>
                                <option value="sick">Sakit</option>
                            </select>
                            <small class="text-muted">Pilih kondisi kesehatan saat ini</small>
                        </div>
                        
                        <!-- Form Faktor Stres (muncul jika kondisi sakit) -->
                        <div id="stressFactorFields" class="col-md-12 mb-3" style="display: none;">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="stress_condition" class="form-label">Kondisi Klinis / Faktor Stres <span class="text-danger">*</span></label>
                                    <select class="form-select form-select-md" id="stress_condition" name="stress_condition">
                                        <option value="">Pilih Kondisi Klinis</option>
                                        <option value="normal" data-factor="1.1">Tidak sakit / normal - 1.1</option>
                                        <option value="minor_surgery" data-factor="1.05-1.1">Bedah kecil - 1.05 – 1.1</option>
                                        <option value="moderate_surgery" data-factor="1.15-1.2">Bedah sedang - 1.15 – 1.2</option>
                                        <option value="major_surgery" data-factor="1.3-1.5">Bedah besar - 1.3 – 1.5</option>
                                        <option value="multisystem_surgery" data-factor="1.5-1.6">Bedah multisistem / politrauma - 1.5 – 1.6</option>
                                        <option value="mild_trauma" data-factor="1.2-1.3">Trauma ringan - 1.2 – 1.3</option>
                                        <option value="moderate_trauma" data-factor="1.3-1.4">Trauma sedang - 1.3 – 1.4</option>
                                        <option value="severe_trauma" data-factor="1.5-1.7">Trauma berat - 1.5 – 1.7</option>
                                        <option value="moderate_tbi" data-factor="1.4-1.5">Cedera kepala sedang (moderate TBI) - 1.4 – 1.5</option>
                                        <option value="severe_head_injury" data-factor="1.7">Cedera kepala berat (severe head injury) - 1.7</option>
                                        <option value="burn_10_20" data-factor="1.3-1.5">Luka bakar 10–20% TBSA - 1.3 – 1.5</option>
                                        <option value="burn_20_40" data-factor="1.5-1.7">Luka bakar 20–40% TBSA - 1.5 – 1.7</option>
                                        <option value="burn_40_plus" data-factor="1.7-2.0">Luka bakar >40% TBSA - 1.7 – 2.0</option>
                                        <option value="mild_moderate_infection" data-factor="1.1-1.3">Infeksi ringan–sedang - 1.1 – 1.3</option>
                                        <option value="severe_infection_sepsis" data-factor="1.3-1.5">Infeksi berat / Sepsis - 1.3 – 1.5</option>
                                        <option value="severe_sepsis_septicemia" data-factor="1.4-1.6">Sepsis berat / Septikemia - 1.4 – 1.6</option>
                                        <option value="severe_pneumonia" data-factor="1.3-1.5">Pneumonia berat - 1.3 – 1.5</option>
                                        <option value="gi_inflammation" data-factor="1.1-1.2">Peradangan saluran cerna / inflamasi GI - 1.1 – 1.2</option>
                                        <option value="acute_pancreatitis" data-factor="1.3-1.5">Pankreatitis akut - 1.3 – 1.5</option>
                                        <option value="acute_renal_failure" data-factor="1.2-1.3">Gagal ginjal akut - 1.2 – 1.3</option>
                                        <option value="renal_failure_sepsis" data-factor="1.3-1.5">Gagal ginjal + sepsis - 1.3 – 1.5</option>
                                        <option value="chf" data-factor="1.2-1.3">Gagal jantung (CHF) - 1.2 – 1.3</option>
                                        <option value="hepatitis_liver_disease" data-factor="1.2-1.3">Hepatitis / penyakit hati - 1.2 – 1.3</option>
                                        <option value="active_cancer" data-factor="1.2-1.4">Kanker aktif - 1.2 – 1.4</option>
                                        <option value="metastatic_cancer" data-factor="1.3-1.5">Kanker metastasis - 1.3 – 1.5</option>
                                        <option value="hiv_no_complications" data-factor="1.1-1.2">HIV tanpa komplikasi - 1.1 – 1.2</option>
                                        <option value="hiv_opportunistic" data-factor="1.3-1.5">HIV + infeksi oportunistik - 1.3 – 1.5</option>
                                        <option value="aids_severe" data-factor="1.5-1.6">AIDS + komplikasi berat - 1.5 – 1.6</option>
                                        <option value="tb_pulmonary_uncomplicated" data-factor="1.2-1.3">TB paru tanpa komplikasi - 1.2 – 1.3</option>
                                        <option value="tb_pulmonary_complicated" data-factor="1.5-1.6">TB paru + komplikasi - 1.5 – 1.6</option>
                                        <option value="tb_extrapulmonary_severe" data-factor="1.5-1.7">TB ekstrapulmoner berat - 1.5 – 1.7</option>
                                        <option value="severe_bleeding" data-factor="1.3-1.5">Perdarahan berat - 1.3 – 1.5</option>
                                        <option value="moderate_severe_malnutrition" data-factor="1.1-1.2">Malnutrisi sedang–berat (fase awal rehab) - 1.1 – 1.2</option>
                                        <option value="long_term_bedrest" data-factor="0.9-1.0">Pasien tirah baring lama - 0.9 – 1.0</option>
                                    </select>
                                    <small class="text-muted">Pilih kondisi klinis yang sesuai</small>
                                </div>
                                <div class="col-md-6 mb-3" id="feverFields" style="display: none;">
                                    <label for="fever_temperature" class="form-label">Suhu Demam</label>
                                    <div class="row">
                                        <div class="col-md-6 mb-2">
                                            <label class="form-label small">Suhu (°C)</label>
                                            <input type="number" class="form-control form-control-md" id="fever_temperature_c" name="fever_temperature_c" min="36" max="42" step="0.1" placeholder="Contoh: 38.5">
                                            <small class="text-muted">Setiap 1°C = +12–13%</small>
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <label class="form-label small">Suhu (°F)</label>
                                            <input type="number" class="form-control form-control-md" id="fever_temperature_f" name="fever_temperature_f" min="96" max="108" step="0.1" placeholder="Contoh: 101.3">
                                            <small class="text-muted">Setiap 1°F = +7%</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Info Box untuk Teori Perhitungan -->
                        <div id="theoryICInfo" class="col-md-12 mb-3" style="display: none;">
                            <div class="alert alert-primary">
                                <h6 class="mb-2"><i class="fas fa-star me-2"></i>Indirect Calorimetry (IC) - Standar Emas</h6>
                                <p class="mb-2"><strong>Metode Pengukuran:</strong></p>
                                <ul class="mb-2">
                                    <li>Metode standar emas (gold standard) untuk mengukur BMR</li>
                                    <li>Nilai BMR diperoleh langsung dari pengukuran konsumsi oksigen (VO₂) dan produksi karbon dioksida (VCO₂)</li>
                                    <li>Paling akurat karena mengukur langsung dari tubuh pasien</li>
                                    <li><strong>TEE</strong> = BMR (dari IC) × Faktor Aktivitas</li>
                                </ul>
                                <p class="mb-0"><small><strong>Keterangan:</strong> Masukkan nilai BMR yang sudah diperoleh dari pengukuran Indirect Calorimetry</small></p>
                            </div>
                        </div>
                        <div id="theoryMifflinFields" class="col-md-12 mb-3" style="display: none;">
                            <div class="alert alert-success">
                                <h6 class="mb-2"><i class="fas fa-check-circle me-2"></i>Mifflin-St Jeor (REKOMENDASI)</h6>
                                <p class="mb-2"><strong>Rumus Perhitungan:</strong></p>
                                <ul class="mb-2">
                                    <li>Dikembangkan tahun 1990, lebih akurat untuk populasi modern</li>
                                    <li><strong>BMR</strong> = (10 × Berat Badan(kg)) + (6.25 × Tinggi Badan(cm)) - (5 × Usia(tahun)) - 161</li>
                                    <li><strong>TEE</strong> = BMR × Faktor Aktivitas</li>
                                    <li><strong>Total Kebutuhan</strong> = TEE + Tambahan Kalori Trimester (AKG 2019)</li>
                                </ul>
                                <p class="mb-0"><small><strong>Referensi:</strong> Mifflin MD, et al. (1990). A new predictive equation for resting energy expenditure in healthy individuals.</small></p>
                            </div>
                        </div>
                        <div id="theoryWHOInfo" class="col-md-12 mb-3" style="display: none;">
                            <div class="alert alert-info">
                                <h6 class="mb-2"><i class="fas fa-globe me-2"></i>WHO/FAO/UNU (AKG Indonesia)</h6>
                                <p class="mb-2"><strong>Rumus Perhitungan berdasarkan usia:</strong></p>
                                <ul class="mb-2">
                                    <li><strong>18-30 tahun:</strong> BMR = (14.7 × Berat Badan(kg)) + 496</li>
                                    <li><strong>30-60 tahun:</strong> BMR = (8.7 × Berat Badan(kg)) + 829</li>
                                    <li><strong>>60 tahun:</strong> BMR = (10.5 × Berat Badan(kg)) + 596</li>
                                    <li><strong>TEE</strong> = BMR × Faktor Aktivitas</li>
                                </ul>
                                <p class="mb-0"><small><strong>Referensi:</strong> Angka Kecukupan Gizi (AKG) Indonesia 2019 - Kementerian Kesehatan RI</small></p>
                            </div>
                        </div>
                        <div id="theoryHarrisInfo" class="col-md-12 mb-3" style="display: none;">
                            <div class="alert alert-warning">
                                <h6 class="mb-2"><i class="fas fa-calculator me-2"></i>Harris-Benedict</h6>
                                <p class="mb-2"><strong>Rumus Perhitungan:</strong></p>
                                <ul class="mb-2">
                                    <li>Rumus klasik yang dikembangkan tahun 1919</li>
                                    <li><strong>BMR</strong> = 655.1 + (9.563 × Berat Badan(kg)) + (1.850 × Tinggi Badan(cm)) - (4.676 × Usia(tahun))</li>
                                    <li><strong>TEE</strong> = BMR × Faktor Aktivitas</li>
                                </ul>
                                <p class="mb-0"><small><strong>Referensi:</strong> Harris JA, Benedict FG. (1919). A biometric study of human basal metabolism.</small></p>
                            </div>
                        </div>
                        </div>
                    </div>
                </div>

                <!-- Fields for Breastfeeding -->
                <div id="breastfeedingFields" style="display: none;">
                    <div class="form-section">
                        <h5><i class="fas fa-heart me-2"></i>Informasi Menyusui</h5>
                        <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="weight_calculation_method_bf" class="form-label">Metode Perhitungan Berat Badan untuk BMR <span class="text-danger">*</span></label>
                            <select class="form-select form-select-md" id="weight_calculation_method_bf" name="weight_calculation_method_bf" required>
                                <option value="">Pilih Metode</option>
                                <option value="ideal_weight" selected>Berat Badan Ideal</option>
                                <option value="ideal_weight_before_pregnant">Berat Badan Ideal Sebelum Hamil</option>
                                <option value="weight_before">Berat Badan Sebelum Hamil (Inputan)</option>
                                <option value="current_weight">Berat Badan Saat Ini (Inputan)</option>
                            </select>
                            <small class="text-muted">Pilih berat badan yang akan digunakan untuk menghitung BMR</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="calculation_theory_bf" class="form-label">Teori Perhitungan BMR <span class="text-danger">*</span></label>
                            <select class="form-select form-select-md" id="calculation_theory_bf" name="calculation_theory_bf">
                                <option value="">Pilih Teori</option>
                                <option value="theory_ic">Indirect Calorimetry (IC) - Standar Emas</option>
                                <option value="theory_mifflin" selected>Mifflin-St Jeor (REKOMENDASI)</option>
                                <option value="theory_who">WHO/FAO/UNU (AKG Indonesia)</option>
                                <option value="theory_harris">Harris-Benedict</option>
                            </select>
                            <small class="text-muted">Pilih metode perhitungan BMR yang ingin digunakan</small>
                        </div>
                        <div id="icInputFieldBF" class="col-md-6 mb-3" style="display: none;">
                            <label for="ic_value_bf" class="form-label">Nilai IC (kcal/hari) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-md" id="ic_value_bf" name="ic_value_bf" min="800" max="3000" step="1" placeholder="Masukkan nilai BMR dari IC">
                            <small class="text-muted">Masukkan nilai BMR yang diperoleh dari Indirect Calorimetry</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="baby_age_months" class="form-label">Usia Bayi (bulan) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-md" id="baby_age_months" name="baby_age_months" min="0" max="12" step="0.1">
                            <div class="validation-error" id="baby_age_months-error">Usia bayi harus antara 0-12 bulan</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="breastfeeding_activity_level" class="form-label">Tingkat Aktivitas <span class="text-danger">*</span></label>
                            <select class="form-select form-select-md" id="breastfeeding_activity_level" name="breastfeeding_activity_level">
                                <option value="bedrest">Istirahat Bedrest - 1.1x</option>
                                <option value="bedrest_limited" selected>Bedrest Tapi Bergerak Terbatas - 1.2x</option>
                                <option value="ambulatory">Tidak Bedrest Bisa Jalan - 1.3x</option>
                                <option value="moderate">Aktifitas Sedang - 1.4x - 1.5x</option>
                                <option value="heavy">Aktifitas Berat - 1.75x</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="health_condition_bf" class="form-label">Kondisi Kesehatan <span class="text-danger">*</span></label>
                            <select class="form-select form-select-md" id="health_condition_bf" name="health_condition_bf" required>
                                <option value="">Pilih Kondisi Kesehatan</option>
                                <option value="healthy" selected>Sehat</option>
                                <option value="sick">Sakit</option>
                            </select>
                            <small class="text-muted">Pilih kondisi kesehatan saat ini</small>
                        </div>
                        
                        <!-- Form Faktor Stres (muncul jika kondisi sakit) -->
                        <div id="stressFactorFields_bf" class="col-md-12 mb-3" style="display: none;">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="stress_condition_bf" class="form-label">Kondisi Klinis / Faktor Stres <span class="text-danger">*</span></label>
                                    <select class="form-select form-select-md" id="stress_condition_bf" name="stress_condition_bf">
                                        <option value="">Pilih Kondisi Klinis</option>
                                        <option value="normal" data-factor="1.1">Tidak sakit / normal - 1.1</option>
                                        <option value="minor_surgery" data-factor="1.05-1.1">Bedah kecil - 1.05 – 1.1</option>
                                        <option value="moderate_surgery" data-factor="1.15-1.2">Bedah sedang - 1.15 – 1.2</option>
                                        <option value="major_surgery" data-factor="1.3-1.5">Bedah besar - 1.3 – 1.5</option>
                                        <option value="multisystem_surgery" data-factor="1.5-1.6">Bedah multisistem / politrauma - 1.5 – 1.6</option>
                                        <option value="mild_trauma" data-factor="1.2-1.3">Trauma ringan - 1.2 – 1.3</option>
                                        <option value="moderate_trauma" data-factor="1.3-1.4">Trauma sedang - 1.3 – 1.4</option>
                                        <option value="severe_trauma" data-factor="1.5-1.7">Trauma berat - 1.5 – 1.7</option>
                                        <option value="moderate_tbi" data-factor="1.4-1.5">Cedera kepala sedang (moderate TBI) - 1.4 – 1.5</option>
                                        <option value="severe_head_injury" data-factor="1.7">Cedera kepala berat (severe head injury) - 1.7</option>
                                        <option value="burn_10_20" data-factor="1.3-1.5">Luka bakar 10–20% TBSA - 1.3 – 1.5</option>
                                        <option value="burn_20_40" data-factor="1.5-1.7">Luka bakar 20–40% TBSA - 1.5 – 1.7</option>
                                        <option value="burn_40_plus" data-factor="1.7-2.0">Luka bakar >40% TBSA - 1.7 – 2.0</option>
                                        <option value="mild_moderate_infection" data-factor="1.1-1.3">Infeksi ringan–sedang - 1.1 – 1.3</option>
                                        <option value="severe_infection_sepsis" data-factor="1.3-1.5">Infeksi berat / Sepsis - 1.3 – 1.5</option>
                                        <option value="severe_sepsis_septicemia" data-factor="1.4-1.6">Sepsis berat / Septikemia - 1.4 – 1.6</option>
                                        <option value="severe_pneumonia" data-factor="1.3-1.5">Pneumonia berat - 1.3 – 1.5</option>
                                        <option value="gi_inflammation" data-factor="1.1-1.2">Peradangan saluran cerna / inflamasi GI - 1.1 – 1.2</option>
                                        <option value="acute_pancreatitis" data-factor="1.3-1.5">Pankreatitis akut - 1.3 – 1.5</option>
                                        <option value="acute_renal_failure" data-factor="1.2-1.3">Gagal ginjal akut - 1.2 – 1.3</option>
                                        <option value="renal_failure_sepsis" data-factor="1.3-1.5">Gagal ginjal + sepsis - 1.3 – 1.5</option>
                                        <option value="chf" data-factor="1.2-1.3">Gagal jantung (CHF) - 1.2 – 1.3</option>
                                        <option value="hepatitis_liver_disease" data-factor="1.2-1.3">Hepatitis / penyakit hati - 1.2 – 1.3</option>
                                        <option value="active_cancer" data-factor="1.2-1.4">Kanker aktif - 1.2 – 1.4</option>
                                        <option value="metastatic_cancer" data-factor="1.3-1.5">Kanker metastasis - 1.3 – 1.5</option>
                                        <option value="hiv_no_complications" data-factor="1.1-1.2">HIV tanpa komplikasi - 1.1 – 1.2</option>
                                        <option value="hiv_opportunistic" data-factor="1.3-1.5">HIV + infeksi oportunistik - 1.3 – 1.5</option>
                                        <option value="aids_severe" data-factor="1.5-1.6">AIDS + komplikasi berat - 1.5 – 1.6</option>
                                        <option value="tb_pulmonary_uncomplicated" data-factor="1.2-1.3">TB paru tanpa komplikasi - 1.2 – 1.3</option>
                                        <option value="tb_pulmonary_complicated" data-factor="1.5-1.6">TB paru + komplikasi - 1.5 – 1.6</option>
                                        <option value="tb_extrapulmonary_severe" data-factor="1.5-1.7">TB ekstrapulmoner berat - 1.5 – 1.7</option>
                                        <option value="severe_bleeding" data-factor="1.3-1.5">Perdarahan berat - 1.3 – 1.5</option>
                                        <option value="moderate_severe_malnutrition" data-factor="1.1-1.2">Malnutrisi sedang–berat (fase awal rehab) - 1.1 – 1.2</option>
                                        <option value="long_term_bedrest" data-factor="0.9-1.0">Pasien tirah baring lama - 0.9 – 1.0</option>
                                    </select>
                                    <small class="text-muted">Pilih kondisi klinis yang sesuai</small>
                                </div>
                                <div class="col-md-6 mb-3" id="feverFields_bf" style="display: none;">
                                    <label for="fever_temperature_bf" class="form-label">Suhu Demam</label>
                                    <div class="row">
                                        <div class="col-md-6 mb-2">
                                            <label class="form-label small">Suhu (°C)</label>
                                            <input type="number" class="form-control form-control-md" id="fever_temperature_c_bf" name="fever_temperature_c_bf" min="36" max="42" step="0.1" placeholder="Contoh: 38.5">
                                            <small class="text-muted">Setiap 1°C = +12–13%</small>
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <label class="form-label small">Suhu (°F)</label>
                                            <input type="number" class="form-control form-control-md" id="fever_temperature_f_bf" name="fever_temperature_f_bf" min="96" max="108" step="0.1" placeholder="Contoh: 101.3">
                                            <small class="text-muted">Setiap 1°F = +7%</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Info Box untuk Teori Perhitungan (Breastfeeding) -->
                        <div id="theoryICInfo_bf" class="col-md-12 mb-3" style="display: none;">
                            <div class="alert alert-primary">
                                <h6 class="mb-2"><i class="fas fa-star me-2"></i>Indirect Calorimetry (IC) - Standar Emas</h6>
                                <p class="mb-2"><strong>Metode Pengukuran:</strong></p>
                                <ul class="mb-2">
                                    <li>Metode standar emas (gold standard) untuk mengukur BMR</li>
                                    <li>Nilai BMR diperoleh langsung dari pengukuran konsumsi oksigen (VO₂) dan produksi karbon dioksida (VCO₂)</li>
                                    <li>Paling akurat karena mengukur langsung dari tubuh pasien</li>
                                    <li><strong>TEE</strong> = BMR (dari IC) × Faktor Aktivitas</li>
                                    <li><strong>Total Kebutuhan</strong> = TEE + Tambahan Kalori Menyusui (AKG 2019)</li>
                                </ul>
                                <p class="mb-0"><small><strong>Keterangan:</strong> Masukkan nilai BMR yang sudah diperoleh dari pengukuran Indirect Calorimetry</small></p>
                            </div>
                        </div>
                        <div id="theoryMifflinInfo_bf" class="col-md-12 mb-3" style="display: none;">
                            <div class="alert alert-success">
                                <h6 class="mb-2"><i class="fas fa-check-circle me-2"></i>Mifflin-St Jeor (REKOMENDASI)</h6>
                                <p class="mb-2"><strong>Rumus Perhitungan:</strong></p>
                                <ul class="mb-2">
                                    <li>Dikembangkan tahun 1990, lebih akurat untuk populasi modern</li>
                                    <li><strong>BMR</strong> = (10 × Berat Badan(kg)) + (6.25 × Tinggi Badan(cm)) - (5 × Usia(tahun)) - 161</li>
                                    <li><strong>TEE</strong> = BMR × Faktor Aktivitas</li>
                                    <li><strong>Total Kebutuhan</strong> = TEE + Tambahan Kalori Menyusui (AKG 2019)</li>
                                    <li>0-6 bulan: +330 kcal/hari, +18g protein | 7-12 bulan: +400 kcal/hari, +18g protein</li>
                                </ul>
                                <p class="mb-0"><small><strong>Referensi:</strong> Mifflin MD, et al. (1990). A new predictive equation for resting energy expenditure in healthy individuals.</small></p>
                            </div>
                        </div>
                        <div id="theoryWHOInfo_bf" class="col-md-12 mb-3" style="display: none;">
                            <div class="alert alert-info">
                                <h6 class="mb-2"><i class="fas fa-globe me-2"></i>WHO/FAO/UNU (AKG Indonesia)</h6>
                                <p class="mb-2"><strong>Rumus Perhitungan berdasarkan usia:</strong></p>
                                <ul class="mb-2">
                                    <li><strong>18-30 tahun:</strong> BMR = (14.7 × Berat Badan(kg)) + 496</li>
                                    <li><strong>30-60 tahun:</strong> BMR = (8.7 × Berat Badan(kg)) + 829</li>
                                    <li><strong>>60 tahun:</strong> BMR = (10.5 × Berat Badan(kg)) + 596</li>
                                    <li><strong>TEE</strong> = BMR × Faktor Aktivitas</li>
                                    <li><strong>Total Kebutuhan</strong> = TEE + Tambahan Kalori Menyusui (AKG 2019)</li>
                                </ul>
                                <p class="mb-0"><small><strong>Referensi:</strong> Angka Kecukupan Gizi (AKG) Indonesia 2019 - Kementerian Kesehatan RI</small></p>
                            </div>
                        </div>
                        <div id="theoryHarrisInfo_bf" class="col-md-12 mb-3" style="display: none;">
                            <div class="alert alert-warning">
                                <h6 class="mb-2"><i class="fas fa-calculator me-2"></i>Harris-Benedict</h6>
                                <p class="mb-2"><strong>Rumus Perhitungan:</strong></p>
                                <ul class="mb-2">
                                    <li>Rumus klasik yang dikembangkan tahun 1919</li>
                                    <li><strong>BMR</strong> = 655.1 + (9.563 × Berat Badan(kg)) + (1.850 × Tinggi Badan(cm)) - (4.676 × Usia(tahun))</li>
                                    <li><strong>TEE</strong> = BMR × Faktor Aktivitas</li>
                                    <li><strong>Total Kebutuhan</strong> = TEE + Tambahan Kalori Menyusui (AKG 2019)</li>
                                </ul>
                                <p class="mb-0"><small><strong>Referensi:</strong> Harris JA, Benedict FG. (1919). A biometric study of human basal metabolism.</small></p>
                            </div>
                        </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-12 text-center">
                        <button type="submit" class="btn btn-primary btn-lg" id="calculateBtn">
                            <i class="fas fa-calculator me-2"></i>Hitung Kebutuhan Gizi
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
                <p class="mt-2 text-muted">Sedang menghitung kebutuhan gizi...</p>
            </div>
        </div>
        </div>
    </div>
</div>

<!-- Results Area - Same Width as Calculator -->
<div class="row" id="resultsArea" style="display: none;">
    <div class="col-md-12">
        <div class="container-fluid px-3">
            <div class="result-card printable-area" id="printableContent">
                <div class="printable-header">
                    <h3 class="mb-2">Hasil Kalkulasi Gizi</h3>
                    <h5 id="resultStatus" class="text-muted"></h5>
                    <p id="calculationMethod" class="mb-1 text-muted" style="font-size: 0.9rem;"></p>
                    <p id="stressFactorInfo" class="mb-1 text-muted" style="font-size: 0.85rem; display: none;"></p>
                    <p id="proteinFactorInfo" class="mb-1 text-muted" style="font-size: 0.85rem; display: none;"></p>
                    <p class="mb-0 text-muted"><small>Tanggal: <span id="resultDate"></span></small></p>
                </div>

                <!-- Detail Perhitungan -->
                <div class="result-section" id="calculationDetailSection" style="display: none;">
                    <h5><i class="fas fa-calculator me-2"></i>Detail Perhitungan</h5>
                    <div class="alert alert-light" id="calculationDetail">
                        <!-- Detail perhitungan akan ditampilkan di sini -->
                    </div>
                </div>

                <!-- Status Gizi -->
                <div class="result-section">
                    <h5 id="bmiSectionTitle"><i class="fas fa-chart-line me-2"></i>Status Gizi</h5>
                    <div class="row d-md-flex flex-md-nowrap">
                        <div class="col-12 col-md mb-3" style="flex: 1 1 0%; min-width: 0;">
                            <strong>IMT (Indeks Massa Tubuh):</strong>
                            <div class="d-flex align-items-center mt-1 flex-wrap">
                                <span class="nutrition-value" id="bmiValue"></span>
                                <span id="bmiStatus" class="badge badge-custom ms-2"></span>
                            </div>
                        </div>
                        <div class="col-12 col-md mb-3" style="flex: 1 1 0%; min-width: 0;">
                            <strong>Usia:</strong>
                            <div class="d-flex align-items-center mt-1">
                                <span class="nutrition-value" id="ageValue"></span>
                                <span class="text-muted ms-1">tahun</span>
                            </div>
                        </div>
                        <div class="col-12 col-md mb-3" style="flex: 1 1 0%; min-width: 0;">
                            <strong>Tinggi Badan:</strong>
                            <div class="d-flex align-items-center mt-1">
                                <span class="nutrition-value" id="heightValue"></span>
                                <span class="text-muted ms-1">cm</span>
                            </div>
                        </div>
                        <div class="col-12 col-md mb-3" style="flex: 1 1 0%; min-width: 0;">
                            <strong>Berat Badan Ideal:</strong>
                            <div class="d-flex align-items-center mt-1">
                                <span class="nutrition-value" id="idealWeightValue"></span>
                                <span class="text-muted ms-1">kg</span>
                            </div>
                        </div>
                        <div class="col-12 col-md mb-3" style="flex: 1 1 0%; min-width: 0;">
                            <strong>Status Gizi:</strong>
                            <div class="d-flex align-items-center mt-1">
                                <span id="nutritionStatusValue" class="nutrition-value"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Perhitungan BMR dan TEE -->
                <div id="bmrTeeSection" class="result-section" style="display: none;">
                    <h5><i class="fas fa-calculator me-2"></i>Perhitungan BMR dan TEE</h5>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6 class="card-title" id="idealWeightForBMRTitle"><i class="fas fa-weight me-2"></i>Berat Badan Ideal Ibu Hamil</h6>
                                    <div class="nutrition-value" id="idealWeightForBMR" style="font-size: 1.5rem; font-weight: bold; color: #6c757d;"></div>
                                    <small class="text-muted" id="idealWeightFormula"></small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6 class="card-title"><i class="fas fa-fire me-2"></i>BMR (Basal Metabolic Rate)</h6>
                                    <div class="nutrition-value" id="bmrValue" style="font-size: 1.5rem; font-weight: bold; color: #007bff;"></div>
                                    <small class="text-muted" id="bmrFormula"></small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6 class="card-title"><i class="fas fa-bolt me-2"></i>TEE (Total Energy Expenditure)</h6>
                                    <div class="nutrition-value" id="teeValue" style="font-size: 1.5rem; font-weight: bold; color: #28a745;"></div>
                                    <small class="text-muted" id="teeFormula"></small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6 class="card-title"><i class="fas fa-calendar-alt me-2"></i>Kebutuhan Kalori Trimester Saat Ini</h6>
                                    <div class="nutrition-value" id="trimesterCaloriesValue" style="font-size: 1.5rem; font-weight: bold; color: #dc3545;"></div>
                                    <small class="text-muted" id="trimesterCaloriesFormula"></small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Rekomendasi Kenaikan Berat Badan (Pregnant only) -->
                <div id="weightGainSection" class="result-section" style="display: none;">
                    <h5><i class="fas fa-weight me-2"></i>Rekomendasi Kenaikan Berat Badan Selama Kehamilan</h5>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <p><strong>Total Kenaikan Berat Badan yang Direkomendasikan:</strong></p>
                            <div class="nutrition-value" id="totalWeightGainValue"></div>
                            <span class="text-muted">kg</span>
                        </div>
                        <div class="col-md-12">
                            <table class="nutrition-table">
                                <thead>
                                    <tr>
                                        <th>Trimester</th>
                                        <th>Kenaikan per Minggu</th>
                                        <th>Total Kenaikan</th>
                                    </tr>
                                </thead>
                                <tbody id="trimesterWeightGainBody">
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Kebutuhan Gizi Ibu Menyusui -->
                <div id="breastfeedingNutritionSection" class="result-section" style="display: none;">
                    <h5><i class="fas fa-heart me-2"></i>Kebutuhan Gizi Ibu Menyusui</h5>
                    <div id="breastfeedingNutritionCards">
                    </div>
                </div>

                <!-- Informasi Penambahan Nutrisi (Pregnant) -->
                <div id="nutritionAdditionInfoPregnant" class="result-section" style="display: none;">
                    <h5><i class="fas fa-info-circle me-2"></i>Informasi Penambahan Nutrisi Selama Kehamilan (AKG 2019)</h5>
                    <div class="alert alert-info">
                        <p class="mb-2"><strong>Standar Penambahan Nutrisi menurut Angka Kecukupan Gizi (AKG) Indonesia 2019:</strong></p>
                        <table class="table table-bordered table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>Trimester</th>
                                    <th>Usia Kehamilan</th>
                                    <th>Penambahan Energi</th>
                                    <th>Penambahan Protein</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>Trimester 1</strong></td>
                                    <td>Minggu 1-13</td>
                                    <td><strong>+180 kcal/hari</strong></td>
                                    <td>Tidak ada penambahan khusus</td>
                                    <td>Penambahan minimal karena pertumbuhan janin masih kecil</td>
                                </tr>
                                <tr>
                                    <td><strong>Trimester 2</strong></td>
                                    <td>Minggu 14-27</td>
                                    <td><strong>+300 kcal/hari</strong></td>
                                    <td><strong>+20 g/hari</strong></td>
                                    <td>Pertumbuhan janin mulai meningkat, perlu tambahan energi dan protein</td>
                                </tr>
                                <tr>
                                    <td><strong>Trimester 3</strong></td>
                                    <td>Minggu 28-40</td>
                                    <td><strong>+300 kcal/hari</strong></td>
                                    <td><strong>+20 g/hari</strong></td>
                                    <td>Pertumbuhan janin maksimal, persiapan menyusui</td>
                                </tr>
                            </tbody>
                        </table>
                        <p class="mb-0 mt-2"><small><strong>Rumus Perhitungan:</strong></p>
                        <ul class="mb-0 small">
                            <li><strong>Total Kebutuhan Energi</strong> = TEE (Total Energy Expenditure) + Penambahan Energi Trimester</li>
                            <li><strong>Total Kebutuhan Protein</strong> = (Berat Badan × 1.1 g/kg) + Penambahan Protein Trimester</li>
                            <li><strong>TEE</strong> = BMR × Faktor Aktivitas (dan faktor penyakit jika ada)</li>
                        </ul>
                    </div>
                </div>

                <!-- Informasi Penambahan Nutrisi (Breastfeeding) -->
                <div id="nutritionAdditionInfoBreastfeeding" class="result-section" style="display: none;">
                    <h5><i class="fas fa-info-circle me-2"></i>Informasi Penambahan Nutrisi Selama Menyusui (AKG 2019)</h5>
                    <div class="alert alert-info">
                        <p class="mb-2"><strong>Standar Penambahan Nutrisi menurut Angka Kecukupan Gizi (AKG) Indonesia 2019:</strong></p>
                        <table class="table table-bordered table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>Fase Menyusui</th>
                                    <th>Usia Bayi</th>
                                    <th>Penambahan Energi</th>
                                    <th>Penambahan Protein</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>ASI Eksklusif</strong></td>
                                    <td>0-6 bulan</td>
                                    <td><strong>+330 kcal/hari</strong></td>
                                    <td><strong>+18 g/hari</strong></td>
                                    <td>Bayi hanya mendapat ASI, kebutuhan energi ibu tinggi untuk produksi ASI</td>
                                </tr>
                                <tr>
                                    <td><strong>ASI + MPASI</strong></td>
                                    <td>7-12 bulan</td>
                                    <td><strong>+400 kcal/hari</strong></td>
                                    <td><strong>+18 g/hari</strong></td>
                                    <td>Bayi mulai mendapat makanan pendamping, namun ASI masih menjadi sumber utama</td>
                                </tr>
                            </tbody>
                        </table>
                        <p class="mb-0 mt-2"><small><strong>Rumus Perhitungan:</strong></p>
                        <ul class="mb-0 small">
                            <li><strong>Total Kebutuhan Energi</strong> = TEE (Total Energy Expenditure) + Penambahan Energi Menyusui</li>
                            <li><strong>Total Kebutuhan Protein</strong> = (Berat Badan × 1.1-1.2 g/kg) + Penambahan Protein Menyusui</li>
                            <li><strong>TEE</strong> = BMR × Faktor Aktivitas</li>
                            <li><strong>Catatan:</strong> Kebutuhan cairan juga meningkat menjadi minimal 13-15 gelas per hari selama menyusui</li>
                        </ul>
                    </div>
                </div>

                <!-- Sumber Referensi -->
                <div id="referenceSection" class="result-section" style="display: none;">
                    <h5><i class="fas fa-book me-2"></i>Sumber Referensi</h5>
                    <div id="referenceContent">
                        <!-- Konten referensi akan ditampilkan di sini berdasarkan teori yang dipilih -->
                    </div>
                </div>

                <!-- Kebutuhan Mikronutrien -->
                <div id="micronutrientSection" class="result-section" style="display: none;">
                    <h5><i class="fas fa-pills me-2"></i>Kebutuhan Vitamin & Mineral Penting</h5>
                    <div id="micronutrientContent"></div>
                </div>

                <!-- Tips & Rekomendasi -->
                <div id="tipsSection" class="tips-section" style="display: none;">
                    <h6><i class="fas fa-lightbulb me-2"></i>Tips & Rekomendasi</h6>
                    <div id="tipsContent"></div>
                </div>

                <!-- Makanan yang Dihindari -->
                <div id="avoidFoodsSection" class="result-section" style="display: none;">
                    <h5><i class="fas fa-ban me-2 text-danger"></i>Makanan yang Perlu Dihindari</h5>
                    <div id="avoidFoodsContent"></div>
                </div>

                <!-- Rumus Perhitungan Detail -->
                <div id="formulaDetailSection" class="result-section" style="display: none;">
                    <h5><i class="fas fa-calculator me-2"></i>Rumus Perhitungan Detail</h5>
                    <div id="formulaDetailContent" class="alert alert-light">
                        <!-- Detail rumus akan ditampilkan di sini berdasarkan teori yang dipilih -->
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

<script src="<?php echo BASE_URL; ?>assets/js/pregnancy-calculator.js"></script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
