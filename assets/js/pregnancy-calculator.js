// Wait for DOM to be ready
// Note: All setTimeout/setInterval calls use function references, not strings
// This ensures CSP compliance for our code (external libraries may still require unsafe-eval)
// 
// CSP WARNING NOTE:
// The CSP warning about 'eval()' comes from external libraries (jsPDF, html2canvas)
// which use eval() internally for dynamic code generation. This is expected behavior
// and is already handled by the CSP header in config/config.php which allows 'unsafe-eval'.
// All application code uses function references, not string evaluation, for security.


document.addEventListener('DOMContentLoaded', function() {

// Activity multipliers (Faktor Aktivitas)
const activityMultipliers = {
    bedrest: 1.1,              // Istirahat Bedrest
    bedrest_limited: 1.2,      // Bedrest Tapi Bergerak Terbatas
    ambulatory: 1.3,           // Tidak Bedrest Bisa Jalan
    moderate: 1.45,            // Aktifitas Sedang (rata-rata 1.4-1.5)
    heavy: 1.75                 // Aktifitas Berat
};

const statusEl = document.getElementById('status');

if (statusEl) {
    statusEl.addEventListener('change', function() {
        const status = this.value;
        const pregnantFields = document.getElementById('pregnantFields');
        const breastfeedingFields = document.getElementById('breastfeedingFields');
        const pregnancyWeek = document.getElementById('pregnancy_week');
        const babyAgeMonths = document.getElementById('baby_age_months');

        const calculationTheory = document.getElementById('calculation_theory');
        const calculationTheoryBF = document.getElementById('calculation_theory_bf');

        // ================================
        // STATUS: PREGNANT
        // ================================
        if (status === 'pregnant') {
            if (pregnantFields) {
                pregnantFields.style.display = 'block';
                void pregnantFields.offsetHeight;
            }
            if (breastfeedingFields) breastfeedingFields.style.display = 'none';

            // Tampilkan berat badan sebelum hamil (di dalam pregnantFields, required) dan berat badan saat ini (di form umum, optional)
            const weightBefore = document.getElementById('weight_before');
            const weightBeforeWrapper = weightBefore ? document.getElementById('weight_before_wrapper') : null;
            const currentWeight = document.getElementById('current_weight');
            const currentWeightWrapper = currentWeight ? document.getElementById('current_weight_wrapper') : null;

            if (weightBeforeWrapper) {
                weightBeforeWrapper.style.display = 'block';
                if (weightBefore) {
                    weightBefore.setAttribute('required', 'required');
                }
            }
            if (currentWeightWrapper) {
                currentWeightWrapper.style.display = 'block';
                if (currentWeight) {
                    currentWeight.removeAttribute('required');
                }
            }


            if (calculationTheory) calculationTheory.required = true;
            if (pregnancyWeek) pregnancyWeek.required = true;

            if (babyAgeMonths) babyAgeMonths.required = false;
            if (calculationTheoryBF) calculationTheoryBF.required = false;

            // Setup health condition event listener setelah section ditampilkan
            setTimeout(function() {
                const healthCondition = document.getElementById('health_condition');
                if (healthCondition && !healthCondition.hasAttribute('data-listener-attached')) {
                    healthCondition.setAttribute('data-listener-attached', 'true');
                    healthCondition.addEventListener('change', function() {
                        const condition = this.value;
                        const stressFactorFields = document.getElementById('stressFactorFields');
                        const stressCondition = document.getElementById('stress_condition');
                        
                        if (condition === 'sick' && stressFactorFields) {
                            stressFactorFields.style.display = 'block';
                            stressFactorFields.style.visibility = 'visible';
                            stressFactorFields.classList.add('show');
                            stressFactorFields.setAttribute('style', 'display: block !important; visibility: visible !important;');
                            if (stressCondition) {
                                stressCondition.setAttribute('required', 'required');
                                stressCondition.value = '';
                            }
                        } else if (condition === 'healthy' && stressFactorFields) {
                            stressFactorFields.style.display = 'none';
                            stressFactorFields.classList.remove('show');
                            if (stressCondition) {
                                stressCondition.value = 'normal';
                                stressCondition.removeAttribute('required');
                            }
                        }
                    });
                }
            }, 200);
        }

        // ================================
        // STATUS: BREASTFEEDING
        // ================================
        else if (status === 'breastfeeding') {
            if (pregnantFields) pregnantFields.style.display = 'none';
            if (breastfeedingFields) {
                breastfeedingFields.style.display = 'block';
                void breastfeedingFields.offsetHeight;
            }

            // Sembunyikan berat badan sebelum hamil (di dalam pregnantFields) dan tampilkan berat badan saat ini (di form umum, required)
            const weightBefore = document.getElementById('weight_before');
            const weightBeforeWrapper = weightBefore ? document.getElementById('weight_before_wrapper') : null;
            const currentWeight = document.getElementById('current_weight');
            const currentWeightWrapper = currentWeight ? document.getElementById('current_weight_wrapper') : null;

            if (weightBeforeWrapper) {
                weightBeforeWrapper.style.display = 'none';
                if (weightBefore) {
                    weightBefore.removeAttribute('required');
                }
            }
            if (currentWeightWrapper) {
                currentWeightWrapper.style.display = 'block';
                if (currentWeight) {
                    currentWeight.setAttribute('required', 'required');
                }
            }


            if (calculationTheory) calculationTheory.required = false;
            if (pregnancyWeek) pregnancyWeek.required = false;

            const icValue = document.getElementById('ic_value');

            if (icValue) icValue.required = false;

            if (babyAgeMonths) babyAgeMonths.required = true;
            if (calculationTheoryBF) calculationTheoryBF.required = true;

            // Setup health condition event listener setelah section ditampilkan
            setTimeout(function() {
                const healthConditionBF = document.getElementById('health_condition_bf');
                if (healthConditionBF && !healthConditionBF.hasAttribute('data-listener-attached')) {
                    healthConditionBF.setAttribute('data-listener-attached', 'true');
                    healthConditionBF.addEventListener('change', function() {
                        const condition = this.value;
                        const stressFactorFieldsBF = document.getElementById('stressFactorFields_bf');
                        const stressConditionBF = document.getElementById('stress_condition_bf');
                        
                        if (condition === 'sick' && stressFactorFieldsBF) {
                            stressFactorFieldsBF.style.display = 'block';
                            stressFactorFieldsBF.style.visibility = 'visible';
                            stressFactorFieldsBF.classList.add('show');
                            stressFactorFieldsBF.setAttribute('style', 'display: block !important; visibility: visible !important;');
                            if (stressConditionBF) {
                                stressConditionBF.setAttribute('required', 'required');
                                stressConditionBF.value = '';
                            }
                        } else if (condition === 'healthy' && stressFactorFieldsBF) {
                            stressFactorFieldsBF.style.display = 'none';
                            stressFactorFieldsBF.classList.remove('show');
                            if (stressConditionBF) {
                                stressConditionBF.value = 'normal';
                                stressConditionBF.removeAttribute('required');
                            }
                        }
                    });
                }
            }, 200);
        }

        // ================================
        // STATUS: NONE
        // ================================
        else {
            if (pregnantFields) pregnantFields.style.display = 'none';
            if (breastfeedingFields) breastfeedingFields.style.display = 'none';

            if (calculationTheory) calculationTheory.required = false;
            if (pregnancyWeek) pregnancyWeek.required = false;
            if (babyAgeMonths) babyAgeMonths.required = false;
            if (calculationTheoryBF) calculationTheoryBF.required = false;
            if (healthCondition) healthCondition.required = false;

            const icValue = document.getElementById('ic_value');
            const icValueBF = document.getElementById('ic_value_bf');
            const stressCondition = document.getElementById('stress_condition');
            const stressConditionBF = document.getElementById('stress_condition_bf');
            const feverTemp = document.getElementById('fever_temperature');
            const feverTempBF = document.getElementById('fever_temperature_bf');
            const healthConditionBF = document.getElementById('health_condition_bf');

            if (icValue) icValue.required = false;
            if (icValueBF) icValueBF.required = false;
            if (stressCondition) stressCondition.required = false;
            if (stressConditionBF) stressConditionBF.required = false;
            if (feverTemp) feverTemp.required = false;
            if (feverTempBF) feverTempBF.required = false;
            if (healthConditionBF) healthConditionBF.required = false;
        }
    });

    // Trigger on load
    setTimeout(function() {
        if (statusEl.value) {
            statusEl.dispatchEvent(new Event('change'));
        }
    }, 100);

    // Fallback display on load
    setTimeout(function() {
        const status = statusEl.value;
        const breastfeedingFields = document.getElementById('breastfeedingFields');
        const pregnantFields = document.getElementById('pregnantFields');

        if (status === 'breastfeeding') {
            if (pregnantFields) pregnantFields.style.display = 'none';
            if (breastfeedingFields) breastfeedingFields.style.display = 'block';
        } else if (status === 'pregnant') {
            if (breastfeedingFields) breastfeedingFields.style.display = 'none';
            if (pregnantFields) pregnantFields.style.display = 'block';
        }
    }, 200);
}

// FIX: tidak ada penutup DOMContentLoaded palsu di bawah


// Setup event listeners for calculation theory and health condition (only once)
document.addEventListener('DOMContentLoaded', function() {
    const calculationTheory = document.getElementById('calculation_theory');
    const icInputField = document.getElementById('icInputField');
    const theoryICInfo = document.getElementById('theoryICInfo');
    const theoryMifflinFields = document.getElementById('theoryMifflinFields');
    const theoryWHOInfo = document.getElementById('theoryWHOInfo');
    const theoryHarrisInfo = document.getElementById('theoryHarrisInfo');

    // Event listener for calculation theory (pregnant)
    if (calculationTheory) {
        calculationTheory.addEventListener('change', function() {
            const selectedTheory = this.value;
            const icValueInput = document.getElementById('ic_value');

            // Show/hide IC input field
            if (icInputField) icInputField.style.display = selectedTheory === 'theory_ic' ? 'block' : 'none';
            if (icValueInput) {
                if (selectedTheory === 'theory_ic') {
                    icValueInput.setAttribute('required', 'required');
                } else {
                    icValueInput.removeAttribute('required');
                    icValueInput.value = '';
                }
            }

            // Show/hide theory info boxes
            if (theoryICInfo) theoryICInfo.style.display = selectedTheory === 'theory_ic' ? 'block' : 'none';
            if (theoryMifflinFields) theoryMifflinFields.style.display = selectedTheory === 'theory_mifflin' ? 'block' : 'none';
            if (theoryWHOInfo) theoryWHOInfo.style.display = selectedTheory === 'theory_who' ? 'block' : 'none';
            if (theoryHarrisInfo) theoryHarrisInfo.style.display = selectedTheory === 'theory_harris' ? 'block' : 'none';
        });

        // Trigger change event on page load if theory has a value
        if (calculationTheory.value) {
            calculationTheory.dispatchEvent(new Event('change'));
        }
    }

    // Event listener for calculation theory (breastfeeding)
    const calculationTheoryBF = document.getElementById('calculation_theory_bf');
    const icInputFieldBF = document.getElementById('icInputFieldBF');
    const theoryICInfoBF = document.getElementById('theoryICInfo_bf');
    const theoryMifflinInfoBF = document.getElementById('theoryMifflinInfo_bf');
    const theoryWHOInfoBF = document.getElementById('theoryWHOInfo_bf');
    const theoryHarrisInfoBF = document.getElementById('theoryHarrisInfo_bf');

    if (calculationTheoryBF) {
        calculationTheoryBF.addEventListener('change', function() {
            const selectedTheory = this.value;
            const icValueInputBF = document.getElementById('ic_value_bf');

            // Show/hide IC input field
            if (icInputFieldBF) icInputFieldBF.style.display = selectedTheory === 'theory_ic' ? 'block' : 'none';
            if (icValueInputBF) {
                if (selectedTheory === 'theory_ic') {
                    icValueInputBF.setAttribute('required', 'required');
                } else {
                    icValueInputBF.removeAttribute('required');
                    icValueInputBF.value = '';
                }
            }

            // Show/hide theory info boxes
            if (theoryICInfoBF) theoryICInfoBF.style.display = selectedTheory === 'theory_ic' ? 'block' : 'none';
            if (theoryMifflinInfoBF) theoryMifflinInfoBF.style.display = selectedTheory === 'theory_mifflin' ? 'block' : 'none';
            if (theoryWHOInfoBF) theoryWHOInfoBF.style.display = selectedTheory === 'theory_who' ? 'block' : 'none';
            if (theoryHarrisInfoBF) theoryHarrisInfoBF.style.display = selectedTheory === 'theory_harris' ? 'block' : 'none';
        });

        // Trigger change event on page load if theory has a value
        if (calculationTheoryBF.value) {
            calculationTheoryBF.dispatchEvent(new Event('change'));
        }
    }

    // Event listener for health condition (pregnant)
    const healthCondition = document.getElementById('health_condition');
    const stressFactorFields = document.getElementById('stressFactorFields');
    const stressCondition = document.getElementById('stress_condition');
    const feverFields = document.getElementById('feverFields');

    function handleHealthConditionChange(condition) {
        if (condition === 'healthy') {
            // Jika sehat, auto-fill "Tidak sakit / normal" dan sembunyikan form
            if (stressFactorFields) {
                stressFactorFields.style.display = 'none';
                stressFactorFields.style.visibility = 'hidden';
                stressFactorFields.classList.remove('show');
            }
            if (stressCondition) {
                stressCondition.value = 'normal';
                stressCondition.removeAttribute('required');
            }
            if (feverFields) {
                feverFields.style.display = 'none';
            }
        } else if (condition === 'sick') {
            // Jika sakit, tampilkan form faktor stres
            if (stressFactorFields) {
                // Pastikan parent section juga visible
                const pregnantFields = document.getElementById('pregnantFields');
                if (pregnantFields && pregnantFields.style.display === 'none') {
                    // Jika parent section tersembunyi, tetap tampilkan form
                    stressFactorFields.style.display = 'block';
                    stressFactorFields.style.visibility = 'visible';
                } else {
                    stressFactorFields.style.display = 'block';
                    stressFactorFields.style.visibility = 'visible';
                }
                stressFactorFields.classList.add('show');
                // Force show dengan !important melalui style
                stressFactorFields.setAttribute('style', 'display: block !important; visibility: visible !important;');
            }
            if (stressCondition) {
                stressCondition.setAttribute('required', 'required');
                stressCondition.value = ''; // Reset value
            }
        } else {
            // Jika tidak ada pilihan, sembunyikan form
            if (stressFactorFields) {
                stressFactorFields.style.display = 'none';
                stressFactorFields.style.visibility = 'hidden';
                stressFactorFields.classList.remove('show');
            }
            if (stressCondition) {
                stressCondition.removeAttribute('required');
                stressCondition.value = '';
            }
            if (feverFields) {
                feverFields.style.display = 'none';
            }
        }
    }

    if (healthCondition) {
        // Gunakan event delegation untuk memastikan event listener terpasang
        healthCondition.addEventListener('change', function() {
            handleHealthConditionChange(this.value);
        }, false);

        // Trigger change event on page load
        setTimeout(function() {
            if (healthCondition.value) {
                handleHealthConditionChange(healthCondition.value);
            }
        }, 100);
    } else {
        // Jika element belum ada, coba lagi setelah delay
        setTimeout(function() {
            const healthConditionRetry = document.getElementById('health_condition');
            if (healthConditionRetry) {
                healthConditionRetry.addEventListener('change', function() {
                    const condition = this.value;
                    const stressFactorFields = document.getElementById('stressFactorFields');
                    const stressCondition = document.getElementById('stress_condition');
                    
                    if (condition === 'sick' && stressFactorFields) {
                        stressFactorFields.style.display = 'block';
                        stressFactorFields.style.visibility = 'visible';
                        stressFactorFields.classList.add('show');
                        stressFactorFields.setAttribute('style', 'display: block !important; visibility: visible !important;');
                        if (stressCondition) {
                            stressCondition.setAttribute('required', 'required');
                            stressCondition.value = '';
                        }
                    } else if (condition === 'healthy' && stressFactorFields) {
                        stressFactorFields.style.display = 'none';
                        stressFactorFields.classList.remove('show');
                        if (stressCondition) {
                            stressCondition.value = 'normal';
                            stressCondition.removeAttribute('required');
                        }
                    }
                });
            }
        }, 500);
    }

    // Event listener for health condition (breastfeeding)
    const healthConditionBF = document.getElementById('health_condition_bf');
    const stressFactorFieldsBF = document.getElementById('stressFactorFields_bf');
    const stressConditionBF = document.getElementById('stress_condition_bf');
    const feverFieldsBF = document.getElementById('feverFields_bf');

    function handleHealthConditionBFChange(condition) {
        if (condition === 'healthy') {
            // Jika sehat, auto-fill "Tidak sakit / normal" dan sembunyikan form
            if (stressFactorFieldsBF) {
                stressFactorFieldsBF.style.display = 'none';
                stressFactorFieldsBF.style.visibility = 'hidden';
                stressFactorFieldsBF.classList.remove('show');
            }
            if (stressConditionBF) {
                stressConditionBF.value = 'normal';
                stressConditionBF.removeAttribute('required');
            }
            if (feverFieldsBF) {
                feverFieldsBF.style.display = 'none';
            }
        } else if (condition === 'sick') {
            // Jika sakit, tampilkan form faktor stres
            if (stressFactorFieldsBF) {
                // Pastikan parent section juga visible
                const breastfeedingFields = document.getElementById('breastfeedingFields');
                if (breastfeedingFields && breastfeedingFields.style.display === 'none') {
                    // Jika parent section tersembunyi, tetap tampilkan form
                    stressFactorFieldsBF.style.display = 'block';
                    stressFactorFieldsBF.style.visibility = 'visible';
                } else {
                    stressFactorFieldsBF.style.display = 'block';
                    stressFactorFieldsBF.style.visibility = 'visible';
                }
                stressFactorFieldsBF.classList.add('show');
                // Force show dengan !important melalui style
                stressFactorFieldsBF.setAttribute('style', 'display: block !important; visibility: visible !important;');
            }
            if (stressConditionBF) {
                stressConditionBF.setAttribute('required', 'required');
                stressConditionBF.value = ''; // Reset value
            }
        } else {
            // Jika tidak ada pilihan, sembunyikan form
            if (stressFactorFieldsBF) {
                stressFactorFieldsBF.style.display = 'none';
                stressFactorFieldsBF.style.visibility = 'hidden';
                stressFactorFieldsBF.classList.remove('show');
            }
            if (stressConditionBF) {
                stressConditionBF.removeAttribute('required');
                stressConditionBF.value = '';
            }
            if (feverFieldsBF) {
                feverFieldsBF.style.display = 'none';
            }
        }
    }

    if (healthConditionBF) {
        // Gunakan event delegation untuk memastikan event listener terpasang
        healthConditionBF.addEventListener('change', function() {
            handleHealthConditionBFChange(this.value);
        }, false);

        // Trigger change event on page load
        setTimeout(function() {
            if (healthConditionBF.value) {
                handleHealthConditionBFChange(healthConditionBF.value);
            }
        }, 100);
    } else {
        // Jika element belum ada, coba lagi setelah delay
        setTimeout(function() {
            const healthConditionBFRetry = document.getElementById('health_condition_bf');
            if (healthConditionBFRetry) {
                healthConditionBFRetry.addEventListener('change', function() {
                    const condition = this.value;
                    const stressFactorFieldsBF = document.getElementById('stressFactorFields_bf');
                    const stressConditionBF = document.getElementById('stress_condition_bf');
                    
                    if (condition === 'sick' && stressFactorFieldsBF) {
                        stressFactorFieldsBF.style.display = 'block';
                        stressFactorFieldsBF.style.visibility = 'visible';
                        stressFactorFieldsBF.classList.add('show');
                        stressFactorFieldsBF.setAttribute('style', 'display: block !important; visibility: visible !important;');
                        if (stressConditionBF) {
                            stressConditionBF.setAttribute('required', 'required');
                            stressConditionBF.value = '';
                        }
                    } else if (condition === 'healthy' && stressFactorFieldsBF) {
                        stressFactorFieldsBF.style.display = 'none';
                        stressFactorFieldsBF.classList.remove('show');
                        if (stressConditionBF) {
                            stressConditionBF.value = 'normal';
                            stressConditionBF.removeAttribute('required');
                        }
                    }
                });
            }
        }, 500);
    }

    // Event listener for stress condition change (to show/hide fever fields if needed)
    if (stressCondition) {
        stressCondition.addEventListener('change', function() {
            // Untuk sekarang, kita tidak perlu menampilkan field demam secara otomatis
            // karena demam bisa dihitung terpisah berdasarkan suhu
            // Jika diperlukan, bisa ditambahkan logika di sini
        });
    }

    if (stressConditionBF) {
        stressConditionBF.addEventListener('change', function() {
            // Sama seperti di atas
        });
    }


}); // End of DOMContentLoaded for event listeners setup

// Calculate BMI
function calculateBMI(weight, height) {
    const heightInMeters = height / 100;
    return parseFloat((weight / (heightInMeters * heightInMeters)).toFixed(1));
}

// Get BMI status
function getBMIStatus(bmi) {
    if (bmi < 18.5) return { text: 'Kurang', class: 'bg-warning text-dark' };
    if (bmi < 25) return { text: 'Normal', class: 'bg-success' };
    if (bmi < 30) return { text: 'Berlebih', class: 'bg-warning text-dark' };
    return { text: 'Obesitas', class: 'bg-danger' };
}


// Calculate ideal weight berdasarkan rumus yang dipilih
function calculateIdealWeight(height, status = null, pregnancyWeek = null, method = 'ideal_weight', weightBefore = null, currentWeight = null) {
    let idealWeight = 0;
    
    // Rumus berat badan ideal dasar
    // Untuk tinggi badan > 150cm: ((tb-100)-10%*(tb-100))
    // Untuk tinggi badan <= 150cm: (tb-100)
    if (height > 150) {
        idealWeight = (height - 100) - (0.1 * (height - 100));
    } else {
        idealWeight = height - 100;
    }
    
    // Sesuaikan berdasarkan metode yang dipilih
    if (method === 'ideal_weight') {
        // Berat badan ideal (tanpa tambahan)
        return {
            min: idealWeight.toFixed(1),
            max: idealWeight.toFixed(1),
            average: idealWeight.toFixed(1),
            formula: height > 150 ? `((TB-100) - 10% × (TB-100)) = ((${height}-100) - 0.1 × (${height}-100)) = ${idealWeight.toFixed(1)} kg` : `(TB-100) = (${height}-100) = ${idealWeight.toFixed(1)} kg`
        };
    } else if (method === 'ideal_weight_pregnant') {
        // Berat badan ideal hamil = Berat badan ideal + (usia kehamilan * 0.35)
        if (!pregnancyWeek) pregnancyWeek = 0;
        const additionalWeight = 0.35 * pregnancyWeek;
        const idealWeightPregnant = idealWeight + additionalWeight;
        return {
            min: idealWeightPregnant.toFixed(1),
            max: idealWeightPregnant.toFixed(1),
            average: idealWeightPregnant.toFixed(1),
            formula: `BB Ideal Hamil = BB Ideal + (Usia Kehamilan × 0.35) = ${idealWeight.toFixed(1)} + (${pregnancyWeek} × 0.35) = ${idealWeightPregnant.toFixed(1)} kg`
        };
    } else if (method === 'ideal_weight_before_pregnant') {
        // Berat badan ideal sebelum hamil (sama seperti berat badan ideal)
        return {
            min: idealWeight.toFixed(1),
            max: idealWeight.toFixed(1),
            average: idealWeight.toFixed(1),
            formula: height > 150 ? `((TB-100) - 10% × (TB-100)) = ((${height}-100) - 0.1 × (${height}-100)) = ${idealWeight.toFixed(1)} kg` : `(TB-100) = (${height}-100) = ${idealWeight.toFixed(1)} kg`
        };
    } else if (method === 'weight_before') {
        // Berat badan sebelum hamil (dari inputan)
        if (!weightBefore || weightBefore <= 0) {
            return {
                min: idealWeight.toFixed(1),
                max: idealWeight.toFixed(1),
                average: idealWeight.toFixed(1),
                formula: 'BB Sebelum Hamil (Inputan) = ' + (weightBefore || idealWeight).toFixed(1) + ' kg'
            };
        }
        return {
            min: weightBefore.toFixed(1),
            max: weightBefore.toFixed(1),
            average: weightBefore.toFixed(1),
            formula: 'BB Sebelum Hamil (Inputan) = ' + weightBefore.toFixed(1) + ' kg'
        };
    } else if (method === 'current_weight') {
        // Berat badan saat ini (dari inputan)
        if (!currentWeight || currentWeight <= 0) {
            return {
                min: idealWeight.toFixed(1),
                max: idealWeight.toFixed(1),
                average: idealWeight.toFixed(1),
                formula: 'BB Saat Ini (Inputan) = ' + (currentWeight || idealWeight).toFixed(1) + ' kg'
            };
        }
        return {
            min: currentWeight.toFixed(1),
            max: currentWeight.toFixed(1),
            average: currentWeight.toFixed(1),
            formula: 'BB Saat Ini (Inputan) = ' + currentWeight.toFixed(1) + ' kg'
        };
    }
    
    // Default: berat badan ideal
    return {
        min: idealWeight.toFixed(1),
        max: idealWeight.toFixed(1),
        average: idealWeight.toFixed(1),
        formula: height > 150 ? `((TB-100) - 10% × (TB-100)) = ${idealWeight.toFixed(1)} kg` : `(TB-100) = ${idealWeight.toFixed(1)} kg`
    };
}

// Fungsi untuk mendapatkan faktor stres dari kondisi klinis
function getStressFactor(stressCondition, feverTempC = null, feverTempF = null) {
    if (!stressCondition || stressCondition === '' || stressCondition === 'normal') {
        return 1.1; // Tidak sakit / normal
    }
    
    // Mapping kondisi klinis ke faktor stres (menggunakan nilai tengah dari range)
    const stressFactors = {
        'normal': 1.1,
        'minor_surgery': 1.075, // (1.05 + 1.1) / 2
        'moderate_surgery': 1.175, // (1.15 + 1.2) / 2
        'major_surgery': 1.4, // (1.3 + 1.5) / 2
        'multisystem_surgery': 1.55, // (1.5 + 1.6) / 2
        'mild_trauma': 1.25, // (1.2 + 1.3) / 2
        'moderate_trauma': 1.35, // (1.3 + 1.4) / 2
        'severe_trauma': 1.6, // (1.5 + 1.7) / 2
        'moderate_tbi': 1.45, // (1.4 + 1.5) / 2
        'severe_head_injury': 1.7,
        'burn_10_20': 1.4, // (1.3 + 1.5) / 2
        'burn_20_40': 1.6, // (1.5 + 1.7) / 2
        'burn_40_plus': 1.85, // (1.7 + 2.0) / 2
        'mild_moderate_infection': 1.2, // (1.1 + 1.3) / 2
        'severe_infection_sepsis': 1.4, // (1.3 + 1.5) / 2
        'severe_sepsis_septicemia': 1.5, // (1.4 + 1.6) / 2
        'severe_pneumonia': 1.4, // (1.3 + 1.5) / 2
        'gi_inflammation': 1.15, // (1.1 + 1.2) / 2
        'acute_pancreatitis': 1.4, // (1.3 + 1.5) / 2
        'acute_renal_failure': 1.25, // (1.2 + 1.3) / 2
        'renal_failure_sepsis': 1.4, // (1.3 + 1.5) / 2
        'chf': 1.25, // (1.2 + 1.3) / 2
        'hepatitis_liver_disease': 1.25, // (1.2 + 1.3) / 2
        'active_cancer': 1.3, // (1.2 + 1.4) / 2
        'metastatic_cancer': 1.4, // (1.3 + 1.5) / 2
        'hiv_no_complications': 1.15, // (1.1 + 1.2) / 2
        'hiv_opportunistic': 1.4, // (1.3 + 1.5) / 2
        'aids_severe': 1.55, // (1.5 + 1.6) / 2
        'tb_pulmonary_uncomplicated': 1.25, // (1.2 + 1.3) / 2
        'tb_pulmonary_complicated': 1.55, // (1.5 + 1.6) / 2
        'tb_extrapulmonary_severe': 1.6, // (1.5 + 1.7) / 2
        'severe_bleeding': 1.4, // (1.3 + 1.5) / 2
        'moderate_severe_malnutrition': 1.15, // (1.1 + 1.2) / 2
        'long_term_bedrest': 0.95 // (0.9 + 1.0) / 2
    };
    
    let factor = stressFactors[stressCondition] || 1.1;
    
    // Tambahkan faktor demam jika ada
    if (feverTempC && feverTempC > 37) {
        // Setiap 1°C di atas 37°C = +12-13% (gunakan 12.5%)
        const feverIncrease = (feverTempC - 37) * 0.125;
        factor += feverIncrease;
    } else if (feverTempF && feverTempF > 98.6) {
        // Setiap 1°F di atas 98.6°F = +7%
        const feverIncrease = (feverTempF - 98.6) * 0.07;
        factor += feverIncrease;
    }
    
    return factor;
}

// Get weight gain recommendation based on pre-pregnancy BMI
function getWeightGainRecommendation(bmi) {
    if (bmi < 18.5) {
        return {
            total: { min: 12.5, max: 18, average: 15.25 },
            trimester1: { perWeek: 0.5, total: 1.5 },
            trimester2: { perWeek: 0.5, total: 5.5 },
            trimester3: { perWeek: 0.5, total: 8.25 }
        };
    } else if (bmi < 25) {
        return {
            total: { min: 11.5, max: 16, average: 13.75 },
            trimester1: { perWeek: 0.45, total: 1.5 },
            trimester2: { perWeek: 0.45, total: 5 },
            trimester3: { perWeek: 0.45, total: 7.25 }
        };
    } else if (bmi < 30) {
        return {
            total: { min: 7, max: 11.5, average: 9.25 },
            trimester1: { perWeek: 0.35, total: 1 },
            trimester2: { perWeek: 0.35, total: 4 },
            trimester3: { perWeek: 0.35, total: 6.25 }
        };
    } else {
        return {
            total: { min: 5, max: 9, average: 7 },
            trimester1: { perWeek: 0.25, total: 0.5 },
            trimester2: { perWeek: 0.25, total: 3 },
            trimester3: { perWeek: 0.25, total: 4.5 }
        };
    }
}

// Calculate BMR using Indirect Calorimetry (IC) - langsung dari input user
// IC adalah standar emas, nilai BMR langsung dari hasil pengukuran
function calculateBMR_IC(icValue) {
    return parseFloat(icValue) || 0;
}

// Calculate BMR using Harris-Benedict Equation
// Rumus: BMR = 655.1 + (9.563 Ã— BB) + (1.850 Ã— TB) âˆ’ (4.676 Ã— umur)
function calculateBMR_HarrisBenedict(weight, height, age, gender = 'female') {
    return 655.1 + (9.563 * weight) + (1.850 * height) - (4.676 * age);
}

// Calculate BMR using Mifflin-St Jeor Equation (lebih akurat untuk populasi modern)
// Rumus: BMR = (10 Ã— BB) + (6.25 Ã— TB) âˆ’ (5 Ã— umur) âˆ’ 161
function calculateBMR_Mifflin(weight, height, age, gender = 'female') {
    return (10 * weight) + (6.25 * height) - (5 * age) - 161;
}

// Calculate BMR using WHO/FAO/UNU Equation (dipakai pada AKG Indonesia)
// Untuk wanita 18-30 tahun: BMR = 14.7 Ã— BB(kg) + 496
// Untuk wanita 30-60 tahun: BMR = 8.7 Ã— BB(kg) + 829
// Untuk wanita >60 tahun: BMR = 10.5 Ã— BB(kg) + 596
function calculateBMR_WHO(weight, height, age, gender = 'female') {
    if (age >= 18 && age < 30) {
        return (14.7 * weight) + 496;
    } else if (age >= 30 && age < 60) {
        return (8.7 * weight) + 829;
    } else if (age >= 60) {
        return (10.5 * weight) + 596;
    } else {
        // Fallback untuk usia < 18 tahun (menggunakan formula 18-30)
        return (14.7 * weight) + 496;
    }
}

// Get stress factor name for display

// Calculate protein requirement based on stress condition
// Menggunakan stress_condition yang sama untuk perhitungan protein
// Protein factor umumnya mengikuti pola yang sama dengan stress factor kalori
function getProteinRequirement(weight, isPregnant = false, trimester = null, isBreastfeeding = false) {
    let baseProteinPerKg = 0.8; // Default untuk sehat

    // Removed stress condition logic - using standard protein requirements

    let baseProtein = weight * baseProteinPerKg;

    // Add pregnancy protein requirements (AKG 2019)
    if (isPregnant && trimester && trimester >= 2) {
        baseProtein += 20; // +20g untuk trimester 2-3
    }

    // Add breastfeeding protein requirements (AKG 2019)
    if (isBreastfeeding) {
        baseProtein += 18; // +18g untuk menyusui
    }

    return Math.round(baseProtein);
}

// Calculate daily caloric needs
// Untuk SEHAT: hanya BMR Ã— Aktivitas (tidak ada faktor penyakit/penambahan AKG)
// Untuk SAKIT: BMR Ã— Aktivitas Ã— Faktor Penyakit + Penambahan AKG
function calculateCalories(bmr, activityLevel, additional = 0, diseaseFactor = 1.0, akgAddition = 0, isHealthy = false) {
    const activityMultiplier = activityMultipliers[activityLevel] || 1.2;
    let totalCalories = (bmr * activityMultiplier) + additional;

    // Jika SEHAT: hanya gunakan BMR Ã— Aktivitas (tidak ada penambahan)
    if (isHealthy || diseaseFactor <= 1.0) {
        return Math.round(totalCalories);
    }

    // Jika SAKIT: menggunakan Mifflin dengan faktor penyakit dan penambahan AKG
    // Langkah 1: BMR Mifflin sudah dihitung sebelumnya
    // Langkah 2: Kalikan dengan faktor penyakit/stress
    totalCalories = totalCalories * diseaseFactor;

    // Langkah 3: Tambahkan penambahan persentase dari AKG standar
    // AKG standar untuk wanita dewasa Indonesia (usia 19-29 tahun, aktivitas ringan) = 2150 kcal
    // Sumber: Peraturan Menteri Kesehatan RI tentang Angka Kecukupan Gizi
    if (akgAddition > 0) {
        const akgBase = 2150; // AKG standar untuk wanita dewasa Indonesia (aktivitas ringan)
        const akgExtra = (akgBase * akgAddition) / 100;
        totalCalories = totalCalories + akgExtra;
    }

    return Math.round(totalCalories);
}

// Calculate nutrition needs for pregnant women by trimester (AKG 2019)
// Trimester 1: +180 kcal/hari
// Trimester 2: +300 kcal/hari, +20g protein
// Trimester 3: +300 kcal/hari, +20g protein
function calculatePregnantNutrition(baseCalories, week, weight) {
    let trimester = 1;
    let additionalCalories = 0;
    let additionalProtein = 0; // Tambahan protein dari AKG 2019

    if (week > 13 && week <= 27) {
        trimester = 2;
        additionalCalories = 300; // AKG 2019: +300 kcal/hari
        additionalProtein = 20; // AKG 2019: +20g protein untuk trimester 2-3
    } else if (week > 27) {
        trimester = 3;
        additionalCalories = 300; // AKG 2019: +300 kcal/hari
        additionalProtein = 20; // AKG 2019: +20g protein untuk trimester 2-3
    } else {
        trimester = 1;
        additionalCalories = 180; // AKG 2019: +180 kcal/hari untuk trimester 1
        additionalProtein = 0;
    }

    const totalCalories = baseCalories + additionalCalories;
    // Calculate protein based on pregnancy requirement
    const proteinGrams = getProteinRequirement(weight, true, trimester, false);
    // Fat: 25-30% of calories (using 27.5% as average)
    const fatGrams = Math.round(totalCalories * 0.275 / 9);
    const carbGrams = Math.round((totalCalories - (proteinGrams * 4) - (fatGrams * 9)) / 4);

    return {
        trimester,
        calories: totalCalories,
        protein: proteinGrams,
        fat: fatGrams,
        carbohydrate: carbGrams,
        additionalCalories: additionalCalories,
        additionalProtein: additionalProtein
    };
}

// Calculate nutrition needs for breastfeeding mothers (AKG 2019)
// 0-6 bulan: +330 kcal/hari, +18g protein
// 7-12 bulan: +400 kcal/hari, +18g protein
function calculateBreastfeedingNutrition(baseCalories, babyAgeMonths, weight) {
    let additionalCalories = 0;
    let additionalProtein = 18; // AKG 2019: +18g protein untuk menyusui

    if (babyAgeMonths <= 6) {
        additionalCalories = 330; // AKG 2019: +330 kcal/hari untuk 0-6 bulan
    } else if (babyAgeMonths <= 12) {
        additionalCalories = 400; // AKG 2019: +400 kcal/hari untuk 7-12 bulan
    }

    const totalCalories = baseCalories + additionalCalories;
    // Calculate protein based on breastfeeding requirement
    const proteinGrams = getProteinRequirement(weight, false, null, true);
    // Fat: 25-30% of calories (using 27.5% as average)
    const fatGrams = Math.round(totalCalories * 0.275 / 9);
    const carbGrams = Math.round((totalCalories - (proteinGrams * 4) - (fatGrams * 9)) / 4);

    return {
        calories: totalCalories,
        protein: proteinGrams,
        fat: fatGrams,
        carbohydrate: carbGrams,
        babyAgeMonths: babyAgeMonths,
        additionalCalories: additionalCalories,
        additionalProtein: additionalProtein
    };
}

// Validation functions
function validateInput(inputId, min, max, errorId) {
    const input = document.getElementById(inputId);
    const error = document.getElementById(errorId);
    const value = parseFloat(input.value);

    if (isNaN(value) || value < min || value > max) {
        input.classList.add('is-invalid');
        error.classList.add('show');
        return false;
    } else {
        input.classList.remove('is-invalid');
        error.classList.remove('show');
        return true;
    }
}

function validateForm(status) {
    let isValid = true;

    // Validate basic fields
    isValid &= validateInput('age', 15, 50, 'age-error');
    isValid &= validateInput('height', 100, 200, 'height-error');

    // Validasi berat badan berdasarkan status
    if (status === 'pregnant') {
        isValid &= validateInput('weight_before', 30, 150, 'weight_before-error');
    } else if (status === 'breastfeeding') {
        isValid &= validateInput('current_weight', 30, 150, 'current_weight-error');
    } else {
        isValid &= validateInput('weight_before', 30, 150, 'weight_before-error');
    }

    if (status === 'pregnant') {
        // Remove required from breastfeeding fields first (to prevent validation error on hidden fields)
        const calculationTheoryBFEl = document.getElementById('calculation_theory_bf');
        const babyAgeMonthsEl = document.getElementById('baby_age_months');
        if (calculationTheoryBFEl) {
            calculationTheoryBFEl.required = false;
            calculationTheoryBFEl.removeAttribute('required');
        }
        if (babyAgeMonthsEl) {
            babyAgeMonthsEl.required = false;
            babyAgeMonthsEl.removeAttribute('required');
        }

        // Validate pregnant fields
        const calculationTheoryEl = document.getElementById('calculation_theory');
        if (calculationTheoryEl && !calculationTheoryEl.value) {
            alert('Harap pilih teori perhitungan!');
            isValid = false;
        }
        isValid &= validateInput('pregnancy_week', 1, 42, 'pregnancy_week-error');
    } else if (status === 'breastfeeding') {
        // Remove required from pregnant fields first (to prevent validation error on hidden fields)
        const calculationTheoryEl = document.getElementById('calculation_theory');
        const pregnancyWeekEl = document.getElementById('pregnancy_week');
        if (calculationTheoryEl) {
            calculationTheoryEl.required = false;
            calculationTheoryEl.removeAttribute('required');
        }
        if (pregnancyWeekEl) {
            pregnancyWeekEl.required = false;
            pregnancyWeekEl.removeAttribute('required');
        }

        // Validate breastfeeding fields
        const calculationTheoryBFEl = document.getElementById('calculation_theory_bf');
        if (calculationTheoryBFEl && !calculationTheoryBFEl.value) {
            alert('Harap pilih teori perhitungan!');
            isValid = false;
        }
        isValid &= validateInput('baby_age_months', 0, 12, 'baby_age_months-error');
    } else {
        // Remove required from all conditional fields
        const calculationTheoryEl = document.getElementById('calculation_theory');
        const calculationTheoryBFEl = document.getElementById('calculation_theory_bf');
        const pregnancyWeekEl = document.getElementById('pregnancy_week');
        const babyAgeMonthsEl = document.getElementById('baby_age_months');

        if (calculationTheoryEl) {
            calculationTheoryEl.required = false;
            calculationTheoryEl.removeAttribute('required');
        }
        if (calculationTheoryBFEl) {
            calculationTheoryBFEl.required = false;
            calculationTheoryBFEl.removeAttribute('required');
        }
        if (pregnancyWeekEl) {
            pregnancyWeekEl.required = false;
            pregnancyWeekEl.removeAttribute('required');
        }
        if (babyAgeMonthsEl) {
            babyAgeMonthsEl.required = false;
            babyAgeMonthsEl.removeAttribute('required');
        }
    }

    return isValid;
}

// Reset form function (global, called from onclick)
window.resetForm = function() {
    const form = document.getElementById('pregnancyCalculatorForm');
    if (form) form.reset();

    const resultsArea = document.getElementById('resultsArea');
    const pregnantFieldsReset = document.getElementById('pregnantFields');
    const breastfeedingFieldsReset = document.getElementById('breastfeedingFields');

    if (resultsArea) resultsArea.style.display = 'none';
    if (pregnantFieldsReset) pregnantFieldsReset.style.display = 'none';
    if (breastfeedingFieldsReset) breastfeedingFieldsReset.style.display = 'none';

    // Reset health condition dan form faktor stres untuk pregnant
    const healthCondition = document.getElementById('health_condition');
    const stressFactorFields = document.getElementById('stressFactorFields');
    if (healthCondition) {
        healthCondition.value = 'healthy';
        if (stressFactorFields) stressFactorFields.style.display = 'none';
    }

    // Reset health condition dan form faktor stres untuk breastfeeding
    const healthConditionBF = document.getElementById('health_condition_bf');
    const stressFactorFieldsBF = document.getElementById('stressFactorFields_bf');
    if (healthConditionBF) {
        healthConditionBF.value = 'healthy';
        if (stressFactorFieldsBF) stressFactorFieldsBF.style.display = 'none';
    }

    // Hide theory fields (legacy - removed, using theoryICInfo, theoryMifflinFields, etc. instead)

    // Clear validation errors
    document.querySelectorAll('.validation-error').forEach(el => {
        el.classList.remove('show');
    });
    document.querySelectorAll('.form-control').forEach(el => {
        el.classList.remove('is-invalid');
    });
};

// Calculate micronutrients for pregnant women
function calculatePregnantMicronutrients(trimester) {
    const micronutrients = {
        1: {
            'Asam Folat (B9)': '600 mcg',
            'Zat Besi': '27 mg',
            'Kalsium': '1000 mg',
            'Vitamin D': '15 mcg',
            'Vitamin C': '85 mg',
            'Zinc': '11 mg',
            'Iodium': '220 mcg'
        },
        2: {
            'Asam Folat (B9)': '600 mcg',
            'Zat Besi': '27 mg',
            'Kalsium': '1300 mg',
            'Vitamin D': '15 mcg',
            'Vitamin C': '85 mg',
            'Zinc': '11 mg',
            'Iodium': '220 mcg'
        },
        3: {
            'Asam Folat (B9)': '600 mcg',
            'Zat Besi': '27 mg',
            'Kalsium': '1300 mg',
            'Vitamin D': '15 mcg',
            'Vitamin C': '85 mg',
            'Zinc': '11 mg',
            'Iodium': '220 mcg'
        }
    };
    return micronutrients[trimester] || micronutrients[2];
}

// Calculate micronutrients for breastfeeding
function calculateBreastfeedingMicronutrients(babyAgeMonths) {
    return {
        'Vitamin A': '1300 mcg',
        'Vitamin C': '120 mg',
        'Vitamin D': '15 mcg',
        'Asam Folat (B9)': '500 mcg',
        'Zat Besi': '18 mg',
        'Kalsium': '1300 mg',
        'Zinc': '13 mg',
        'Iodium': '270 mcg'
    };
}

// Generate tips based on BMI and status
function generateTips(bmi, bmiStatus, status, trimester = null, stressCondition = '', isSick = false) {
    const tips = [];

    if (bmi < 18.5) {
        tips.push('<strong>Berat Badan Kurang:</strong> Fokus pada penambahan berat badan yang sehat dengan makanan padat nutrisi.');
        tips.push('Konsumsilah makanan tinggi protein seperti daging, ikan, telur, dan kacang-kacangan.');
        tips.push('Tingkatkan asupan lemak sehat dari alpukat, kacang, dan minyak zaitun.');
    } else if (bmi >= 30) {
        tips.push('<strong>Berat Badan Berlebih:</strong> Kontrol kenaikan berat badan dengan pola makan sehat dan aktivitas fisik ringan.');
        tips.push('Fokus pada makanan tinggi serat dan rendah kalori seperti sayuran dan buah-buahan.');
        tips.push('Batasi makanan tinggi gula dan lemak jenuh.');
    }

    if (status === 'pregnant') {
        tips.push('<strong>Untuk Ibu Hamil:</strong>');
        tips.push('Konsumsi asam folat sejak awal kehamilan untuk mencegah cacat tabung saraf.');
        tips.push('Pastikan asupan zat besi cukup untuk mencegah anemia.');
        tips.push('Lakukan kontrol rutin ke dokter kandungan.');

        if (trimester === 1) {
            tips.push('<strong>Trimester 1:</strong> Fokus pada asam folat dan hindari morning sickness dengan makan porsi kecil lebih sering.');
        } else if (trimester === 2) {
            tips.push('<strong>Trimester 2:</strong> Tingkatkan asupan kalsium dan protein untuk pertumbuhan janin yang optimal.');
        } else if (trimester === 3) {
            tips.push('<strong>Trimester 3:</strong> Perbanyak asupan omega-3 untuk perkembangan otak janin dan siapkan tubuh untuk persalinan.');
        }

        // Tips khusus jika sakit
        if (isSick && stressCondition) {
            tips.push('<strong>Perhatian Khusus:</strong> Konsultasikan dengan dokter gizi untuk penyesuaian diet sesuai kondisi kesehatan.');
            tips.push('Pastikan asupan protein dan kalori sesuai dengan kebutuhan metabolik yang meningkat.');
        }
    } else if (status === 'breastfeeding') {
        tips.push('<strong>Untuk Ibu Menyusui:</strong>');
        tips.push('Tetap konsumsi makanan bergizi seimbang untuk produksi ASI yang optimal.');
        tips.push('Perbanyak asupan air putih minimal 3 liter per hari.');
        tips.push('Konsumsi makanan tinggi DHA dan omega-3 untuk perkembangan otak bayi.');
        tips.push('Hindari diet ketat, fokus pada nutrisi berkualitas.');

        // Tips khusus jika sakit
        if (isSick && stressCondition) {
            tips.push('<strong>Perhatian Khusus:</strong> Konsultasikan dengan dokter gizi untuk penyesuaian diet sesuai kondisi kesehatan.');
            tips.push('Pastikan asupan protein dan kalori sesuai dengan kebutuhan metabolik yang meningkat.');
        }
    }

    return tips;
}

// Generate makanan yang dihindari berdasarkan status dan kondisi
function generateAvoidFoods(status, stressCondition = '', isSick = false) {
    const avoidFoods = [];

    // Makanan yang dihindari untuk ibu hamil
    if (status === 'pregnant') {
        avoidFoods.push({
            category: 'Makanan Mentah & Setengah Matang',
            items: [
                'Sushi, sashimi, dan ikan mentah',
                'Daging mentah atau setengah matang',
                'Telur mentah atau setengah matang',
                'Susu yang tidak dipasteurisasi',
                'Keju lunak yang tidak dipasteurisasi (brie, camembert, feta)'
            ],
            reason: 'Berisiko mengandung bakteri Listeria, Salmonella, atau parasit yang dapat membahayakan janin'
        });

        avoidFoods.push({
            category: 'Makanan & Minuman Berbahaya',
            items: [
                'Alkohol (semua jenis)',
                'Kafein berlebihan (maksimal 200mg/hari atau 1-2 cangkir kopi)',
                'Rokok dan produk tembakau',
                'Makanan tinggi merkuri (ikan hiu, ikan todak, king mackerel)'
            ],
            reason: 'Dapat menyebabkan cacat lahir, keguguran, atau masalah perkembangan janin'
        });

        avoidFoods.push({
            category: 'Makanan Olahan & Tinggi Gula',
            items: [
                'Makanan olahan tinggi natrium',
                'Makanan cepat saji berlebihan',
                'Minuman bersoda dan tinggi gula',
                'Makanan dengan pemanis buatan berlebihan'
            ],
            reason: 'Dapat menyebabkan kenaikan berat badan berlebihan dan komplikasi kehamilan'
        });

        avoidFoods.push({
            category: 'Sayuran & Buah Tertentu',
            items: [
                'Nanas muda (dalam jumlah besar)',
                'Pepaya muda (dalam jumlah besar)',
                'Sayuran mentah yang tidak dicuci bersih'
            ],
            reason: 'Dapat menyebabkan kontraksi atau risiko infeksi'
        });
    }

    // Makanan yang dihindari untuk ibu menyusui
    if (status === 'breastfeeding') {
        avoidFoods.push({
            category: 'Makanan yang Dapat Mengganggu ASI',
            items: [
                'Alkohol (dapat masuk ke ASI)',
                'Kafein berlebihan (dapat membuat bayi rewel)',
                'Makanan pedas berlebihan (dapat mengganggu pencernaan bayi)',
                'Makanan yang menyebabkan alergi pada bayi'
            ],
            reason: 'Dapat mempengaruhi kualitas ASI dan kesehatan bayi'
        });

        avoidFoods.push({
            category: 'Makanan Olahan & Tidak Sehat',
            items: [
                'Makanan cepat saji berlebihan',
                'Minuman bersoda dan tinggi gula',
                'Makanan dengan pengawet berlebihan',
                'Makanan tinggi lemak trans'
            ],
            reason: 'Dapat mengurangi kualitas nutrisi ASI'
        });
    }

    // Makanan yang dihindari berdasarkan kondisi stres/penyakit
    if (isSick && stressCondition) {
        const stressAvoidFoods = {
            'infection_severe': {
                category: 'Makanan yang Perlu Dihindari saat Infeksi Berat',
                items: [
                    'Makanan tinggi gula sederhana',
                    'Makanan olahan dan cepat saji',
                    'Makanan tinggi lemak jenuh',
                    'Alkohol dan kafein berlebihan'
                ],
                reason: 'Dapat memperburuk inflamasi dan menghambat proses penyembuhan'
            },
            'kidney_failure_acute': {
                category: 'Makanan yang Perlu Dihindari saat Gagal Ginjal',
                items: [
                    'Makanan tinggi natrium (garam)',
                    'Makanan tinggi kalium (pisang, kentang, tomat)',
                    'Makanan tinggi fosfor (produk susu, kacang-kacangan)',
                    'Protein berlebihan (sesuai anjuran dokter)'
                ],
                reason: 'Dapat membebani fungsi ginjal yang terganggu'
            },
            'liver_disease': {
                category: 'Makanan yang Perlu Dihindari saat Penyakit Hati',
                items: [
                    'Alkohol (sangat dilarang)',
                    'Makanan tinggi lemak jenuh',
                    'Makanan tinggi natrium',
                    'Makanan dengan pengawet kimia'
                ],
                reason: 'Dapat memperburuk kondisi hati dan menghambat regenerasi sel hati'
            },
            'pancreatitis_acute': {
                category: 'Makanan yang Perlu Dihindari saat Pankreatitis',
                items: [
                    'Makanan tinggi lemak',
                    'Alkohol (sangat dilarang)',
                    'Makanan pedas',
                    'Makanan yang digoreng'
                ],
                reason: 'Dapat merangsang pankreas dan memperburuk peradangan'
            },
            'gi_inflammation': {
                category: 'Makanan yang Perlu Dihindari saat Inflamasi Saluran Cerna',
                items: [
                    'Makanan pedas',
                    'Makanan asam',
                    'Makanan tinggi serat kasar',
                    'Makanan yang digoreng dan berlemak'
                ],
                reason: 'Dapat mengiritasi saluran pencernaan yang sedang meradang'
            }
        };

        if (stressAvoidFoods[stressCondition]) {
            avoidFoods.push(stressAvoidFoods[stressCondition]);
        }
    }

    return avoidFoods;
}

// Display makanan yang dihindari
function displayAvoidFoods(status, stressCondition = '', isSick = false) {
    const section = document.getElementById('avoidFoodsSection');
    const content = document.getElementById('avoidFoodsContent');

    if (!section || !content) return;

    const avoidFoods = generateAvoidFoods(status, stressCondition, isSick);

    if (avoidFoods.length > 0) {
        let html = '';
        avoidFoods.forEach((category, index) => {
            html += `
                <div class="card mb-3 border-warning">
                    <div class="card-header bg-warning text-dark">
                        <strong><i class="fas fa-exclamation-triangle me-2"></i>${category.category}</strong>
                    </div>
                    <div class="card-body">
                        <ul class="mb-2">
            `;
            category.items.forEach(item => {
                html += `<li>${item}</li>`;
            });
            html += `
                        </ul>
                        <p class="mb-0"><small class="text-muted"><strong>Alasan:</strong> ${category.reason}</small></p>
                    </div>
                </div>
            `;
        });
        content.innerHTML = html;
        section.style.display = 'block';
    } else {
        section.style.display = 'none';
    }
}

// Form submission
const form = document.getElementById('pregnancyCalculatorForm');
if (form) {
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        e.stopPropagation();

        try {
            const statusEl = document.getElementById('status');
            if (!statusEl) {
                alert('Form field tidak ditemukan. Silakan refresh halaman.');
                return false;
            }

            const status = statusEl.value;
            if (!status) {
                alert('Harap pilih status terlebih dahulu!');
                return false;
            }

            // Remove required from hidden fields to prevent HTML5 validation error
            const pregnantFields = document.getElementById('pregnantFields');
            const breastfeedingFields = document.getElementById('breastfeedingFields');
            const healthCondition = document.getElementById('health_condition');
            const pregnancyWeek = document.getElementById('pregnancy_week');
            const babyAgeMonths = document.getElementById('baby_age_months');
            const calculationTheory = document.getElementById('calculation_theory');
            const calculationTheoryBF = document.getElementById('calculation_theory_bf');
            const healthConditionBF = document.getElementById('health_condition_bf');
            const stressCondition = document.getElementById('stress_condition');
            const stressConditionBF = document.getElementById('stress_condition_bf');
            const icValue = document.getElementById('ic_value');
            const icValueBF = document.getElementById('ic_value_bf');
            const feverTemp = document.getElementById('fever_temperature');
            const feverTempBF = document.getElementById('fever_temperature_bf');

            // Remove required from pregnant fields if hidden
            if (pregnantFields && (pregnantFields.style.display === 'none' || !pregnantFields.offsetParent)) {
                if (healthCondition) {
                    healthCondition.removeAttribute('required');
                    healthCondition.required = false;
                }
                if (pregnancyWeek) {
                    pregnancyWeek.removeAttribute('required');
                    pregnancyWeek.required = false;
                }
                if (calculationTheory) {
                    calculationTheory.removeAttribute('required');
                    calculationTheory.required = false;
                }
                if (icValue) {
                    icValue.removeAttribute('required');
                    icValue.required = false;
                }
                if (stressCondition) {
                    stressCondition.removeAttribute('required');
                    stressCondition.required = false;
                }
                if (feverTemp) {
                    feverTemp.removeAttribute('required');
                    feverTemp.required = false;
                }
            }

            // Remove required from breastfeeding fields if hidden
            if (breastfeedingFields && (breastfeedingFields.style.display === 'none' || !breastfeedingFields.offsetParent)) {
                if (babyAgeMonths) {
                    babyAgeMonths.removeAttribute('required');
                    babyAgeMonths.required = false;
                }
                if (calculationTheoryBF) {
                    calculationTheoryBF.removeAttribute('required');
                    calculationTheoryBF.required = false;
                }
                if (icValueBF) {
                    icValueBF.removeAttribute('required');
                    icValueBF.required = false;
                }
                if (healthConditionBF) {
                    healthConditionBF.removeAttribute('required');
                    healthConditionBF.required = false;
                }
                if (stressConditionBF) {
                    stressConditionBF.removeAttribute('required');
                    stressConditionBF.required = false;
                }
                if (feverTempBF) {
                    feverTempBF.removeAttribute('required');
                    feverTempBF.required = false;
                }
            }

            // Also check individual field visibility - remove required if field is hidden
            if (babyAgeMonths && (babyAgeMonths.offsetParent === null || babyAgeMonths.style.display === 'none')) {
                babyAgeMonths.removeAttribute('required');
                babyAgeMonths.required = false;
            }
            if (pregnancyWeek && (pregnancyWeek.offsetParent === null || pregnancyWeek.style.display === 'none')) {
                pregnancyWeek.removeAttribute('required');
                pregnancyWeek.required = false;
            }
            if (calculationTheory && (calculationTheory.offsetParent === null || calculationTheory.style.display === 'none')) {
                calculationTheory.removeAttribute('required');
                calculationTheory.required = false;
            }
            if (calculationTheoryBF && (calculationTheoryBF.offsetParent === null || calculationTheoryBF.style.display === 'none')) {
                calculationTheoryBF.removeAttribute('required');
                calculationTheoryBF.required = false;
            }

            if (typeof validateForm !== 'function') {
                console.error('validateForm function tidak ditemukan!');
                alert('Terjadi kesalahan pada sistem validasi. Silakan refresh halaman.');
                return false;
            }

            if (!validateForm(status)) {
                return false;
            }

            // Show loading
            const loadingSpinner = document.getElementById('loadingSpinner');
            const calculateBtn = document.getElementById('calculateBtn');
            if (loadingSpinner) loadingSpinner.classList.add('active');
            if (calculateBtn) calculateBtn.disabled = true;

            // Simulate processing time for better UX
            setTimeout(() => {
                if (typeof calculateNutrition === 'function') {
                    calculateNutrition(status);
                } else {
                    console.error('calculateNutrition function tidak ditemukan!');
                    alert('Terjadi kesalahan pada sistem perhitungan. Silakan refresh halaman.');
                    if (loadingSpinner) loadingSpinner.classList.remove('active');
                    if (calculateBtn) calculateBtn.disabled = false;
                }
            }, 500);
        } catch (error) {
            console.error('Error in form submission:', error);
            alert('Terjadi kesalahan. Silakan coba lagi atau refresh halaman.\nError: ' + error.message);
            const loadingSpinner = document.getElementById('loadingSpinner');
            const calculateBtn = document.getElementById('calculateBtn');
            if (loadingSpinner) loadingSpinner.classList.remove('active');
            if (calculateBtn) calculateBtn.disabled = false;
        }

        return false;
    });
} else {
    // Try alternative: direct button click handler
    const calculateBtn = document.getElementById('calculateBtn');
    if (calculateBtn) {
        calculateBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const form = document.getElementById('pregnancyCalculatorForm');
            if (form) {
                form.dispatchEvent(new Event('submit'));
            }
        });
    }
}

function calculateNutrition(status) {
    try {
        const ageEl = document.getElementById('age');
        const heightEl = document.getElementById('height');

        // Get weight based on status
        const weightBeforeEl = document.getElementById('weight_before');
        const currentWeightEl = document.getElementById('current_weight');
        let weightEl, weight;

        if (status === 'breastfeeding') {
            weightEl = currentWeightEl;
            weight = currentWeightEl ? parseFloat(currentWeightEl.value) : NaN;
        } else {
            weightEl = weightBeforeEl;
            weight = weightBeforeEl ? parseFloat(weightBeforeEl.value) : NaN;
        }

        if (!ageEl || !heightEl || !weightEl) {
            alert('Form field tidak ditemukan. Silakan refresh halaman.');
            const loadingSpinner = document.getElementById('loadingSpinner');
            const calculateBtn = document.getElementById('calculateBtn');
            if (loadingSpinner) loadingSpinner.classList.remove('active');
            if (calculateBtn) calculateBtn.disabled = false;
            return;
        }

        const age = parseFloat(ageEl.value);
        const height = parseFloat(heightEl.value);

        // Validate inputs
        if (isNaN(age) || isNaN(height) || isNaN(weight)) {
            alert('Mohon isi semua field yang wajib diisi dengan benar!');
            const loadingSpinner = document.getElementById('loadingSpinner');
            const calculateBtn = document.getElementById('calculateBtn');
            if (loadingSpinner) loadingSpinner.classList.remove('active');
            if (calculateBtn) calculateBtn.disabled = false;
            return;
        }

        // Calculate BMI and status
        const bmi = parseFloat(calculateBMI(weight, height));
        const bmiStatus = getBMIStatus(bmi);
        
        // Get pregnancy week for ideal weight calculation (if pregnant)
        let pregnancyWeek = null;
        if (status === 'pregnant') {
            const pregnancyWeekEl = document.getElementById('pregnancy_week');
            if (pregnancyWeekEl) {
                pregnancyWeek = parseFloat(pregnancyWeekEl.value) || null;
            }
        }
        
        // Get weight calculation method
        let weightMethod = 'ideal_weight';
        if (status === 'pregnant') {
            const weightMethodEl = document.getElementById('weight_calculation_method');
            if (weightMethodEl) {
                weightMethod = weightMethodEl.value || 'ideal_weight';
            }
        } else if (status === 'breastfeeding') {
            const weightMethodEl = document.getElementById('weight_calculation_method_bf');
            if (weightMethodEl) {
                weightMethod = weightMethodEl.value || 'ideal_weight';
            }
        }
        
        // Get weight before and current weight
        const weightBefore = weightBeforeEl ? parseFloat(weightBeforeEl.value) : null;
        const currentWeight = currentWeightEl ? parseFloat(currentWeightEl.value) : null;
        
        // Calculate ideal weight based on selected method
        const idealWeight = calculateIdealWeight(height, status, pregnancyWeek, weightMethod, weightBefore, currentWeight);

        // Display basic info
        const bmiValueEl = document.getElementById('bmiValue');
        const bmiStatusEl = document.getElementById('bmiStatus');
        const ageValueEl = document.getElementById('ageValue');
        const heightValueEl = document.getElementById('heightValue');
        const idealWeightEl = document.getElementById('idealWeightValue');
        const nutritionStatusEl = document.getElementById('nutritionStatusValue');

        if (bmiValueEl) bmiValueEl.textContent = bmi;
        if (bmiStatusEl) {
            bmiStatusEl.textContent = bmiStatus.text;
            bmiStatusEl.className = 'badge badge-custom ms-2 ' + bmiStatus.class;
        }
        if (ageValueEl) {
            ageValueEl.textContent = age;
        }
        if (heightValueEl) {
            heightValueEl.textContent = height;
        }
        if (idealWeightEl) {
            // Hanya tampilkan nilai berat badan ideal tanpa formula
            idealWeightEl.textContent = idealWeight.average;
        }
        if (nutritionStatusEl) nutritionStatusEl.textContent = bmiStatus.text;

        // Set date
        const resultDateEl = document.getElementById('resultDate');
        if (resultDateEl) {
            resultDateEl.textContent = new Date().toLocaleDateString('id-ID', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
        }

        let trimester = null;
        let babyAgeMonths = null;

        if (status === 'pregnant') {
            const pregnancyWeekEl = document.getElementById('pregnancy_week');
            const activityLevelEl = document.getElementById('activity_level');
            const calculationTheoryEl = document.getElementById('calculation_theory');

            if (!pregnancyWeekEl || !activityLevelEl || !calculationTheoryEl) {
                alert('Form field tidak ditemukan. Silakan refresh halaman.');
                const loadingSpinner = document.getElementById('loadingSpinner');
                const calculateBtn = document.getElementById('calculateBtn');
                if (loadingSpinner) loadingSpinner.classList.remove('active');
                if (calculateBtn) calculateBtn.disabled = false;
                return;
            }

            const pregnancyWeek = parseFloat(pregnancyWeekEl.value) || 1;
            const activityLevel = activityLevelEl.value || 'light';
            const calculationTheory = calculationTheoryEl.value;

            if (!calculationTheory) {
                const loadingSpinner = document.getElementById('loadingSpinner');
                const calculateBtn = document.getElementById('calculateBtn');
                if (loadingSpinner) loadingSpinner.classList.remove('active');
                if (calculateBtn) calculateBtn.disabled = false;
                alert('Harap pilih teori perhitungan terlebih dahulu!');
                return;
            }

            // Gunakan berat badan sesuai metode yang dipilih untuk menghitung BMR
            const weightForBMR = parseFloat(idealWeight.average);

            // Calculate BMR based on selected theory (menggunakan berat badan ideal)
            let bmr;
            let bmrFormula = '';

            if (calculationTheory === 'theory_ic') {
                // Indirect Calorimetry (IC) - standar emas
                const icValueEl = document.getElementById('ic_value');
                const icValue = icValueEl ? parseFloat(icValueEl.value) : 0;
                if (!icValue || icValue <= 0) {
                    alert('Harap masukkan nilai IC (kcal/hari)!');
                    const loadingSpinner = document.getElementById('loadingSpinner');
                    const calculateBtn = document.getElementById('calculateBtn');
                    if (loadingSpinner) loadingSpinner.classList.remove('active');
                    if (calculateBtn) calculateBtn.disabled = false;
                    return;
                }
                bmr = calculateBMR_IC(icValue);
                bmrFormula = `Nilai BMR dari Indirect Calorimetry: ${icValue} kcal/hari`;
            } else if (calculationTheory === 'theory_mifflin') {
                // Mifflin-St Jeor - menggunakan berat badan ideal
                bmr = calculateBMR_Mifflin(weightForBMR, height, age);
                bmrFormula = `(10 Ã— ${weightForBMR.toFixed(1)}) + (6.25 Ã— ${height}) - (5 Ã— ${age}) - 161`;
            } else if (calculationTheory === 'theory_who') {
                // WHO/FAO/UNU (AKG Indonesia) - menggunakan berat badan ideal
                bmr = calculateBMR_WHO(weightForBMR, height, age);
                if (age >= 18 && age < 30) {
                    bmrFormula = `(14.7 Ã— ${weightForBMR.toFixed(1)}) + 496`;
                } else if (age >= 30 && age < 60) {
                    bmrFormula = `(8.7 Ã— ${weightForBMR.toFixed(1)}) + 829`;
                } else {
                    bmrFormula = `(10.5 Ã— ${weightForBMR.toFixed(1)}) + 596`;
                }
            } else if (calculationTheory === 'theory_harris') {
                // Harris-Benedict - menggunakan berat badan ideal
                bmr = calculateBMR_HarrisBenedict(weightForBMR, height, age);
                bmrFormula = `655.1 + (9.563 Ã— ${weightForBMR.toFixed(1)}) + (1.850 Ã— ${height}) - (4.676 Ã— ${age})`;
            } else {
                alert('Teori perhitungan tidak valid!');
                const loadingSpinner = document.getElementById('loadingSpinner');
                const calculateBtn = document.getElementById('calculateBtn');
                if (loadingSpinner) loadingSpinner.classList.remove('active');
                if (calculateBtn) calculateBtn.disabled = false;
                return;
            }

            // Get health condition and stress factor
            const healthConditionEl = document.getElementById('health_condition');
            const stressConditionEl = document.getElementById('stress_condition');
            const feverTempCEl = document.getElementById('fever_temperature_c');
            const feverTempFEl = document.getElementById('fever_temperature_f');
            
            const healthCondition = healthConditionEl ? healthConditionEl.value : 'healthy';
            const stressCondition = stressConditionEl ? stressConditionEl.value : 'normal';
            const feverTempC = feverTempCEl ? parseFloat(feverTempCEl.value) : null;
            const feverTempF = feverTempFEl ? parseFloat(feverTempFEl.value) : null;
            
            // Calculate TEE: BMR × Activity × Stress Factor (jika sakit)
            const activityMultPregnant = activityMultipliers[activityLevel] || 1.2;
            let stressFactor = 1.0;
            
            if (healthCondition === 'sick' && stressCondition && stressCondition !== '') {
                stressFactor = getStressFactor(stressCondition, feverTempC, feverTempF);
            } else {
                // Jika sehat, gunakan faktor normal (1.1)
                stressFactor = 1.1;
            }
            
            const tee = bmr * activityMultPregnant * stressFactor;
            const baseCalories = Math.round(tee);

            // Weight gain recommendation
            const weightGain = getWeightGainRecommendation(bmi);
            const totalWeightGainEl = document.getElementById('totalWeightGainValue');
            if (totalWeightGainEl) {
                totalWeightGainEl.textContent = weightGain.total.average.toFixed(1) + ' kg';
                totalWeightGainEl.innerHTML += '<br><small class="text-muted">(Range: ' + weightGain.total.min + ' - ' + weightGain.total.max + ' kg)</small>';
            }

            // Trimester weight gain table
            const weightGainBody = document.getElementById('trimesterWeightGainBody');
            if (weightGainBody) {
                weightGainBody.innerHTML = `
                    <tr>
                        <td><strong>Trimester 1</strong> (Minggu 1-13)</td>
                        <td>${weightGain.trimester1.perWeek} kg/minggu</td>
                        <td>${weightGain.trimester1.total} kg</td>
                    </tr>
                    <tr>
                        <td><strong>Trimester 2</strong> (Minggu 14-27)</td>
                        <td>${weightGain.trimester2.perWeek} kg/minggu</td>
                        <td>${weightGain.trimester2.total} kg</td>
                    </tr>
                    <tr>
                        <td><strong>Trimester 3</strong> (Minggu 28-40)</td>
                        <td>${weightGain.trimester3.perWeek} kg/minggu</td>
                        <td>${weightGain.trimester3.total} kg</td>
                    </tr>
                `;
            }

            // Calculate current trimester for tips (section trimester nutrition dihapus)
            const trimesters = [
                { week: 1, name: 'Trimester 1', weeks: 'Minggu 1-13' },
                { week: 14, name: 'Trimester 2', weeks: 'Minggu 14-27' },
                { week: 28, name: 'Trimester 3', weeks: 'Minggu 28-40' }
            ];

            let currentTrimester = 1;
            trimesters.forEach(trimester => {
                const nutrition = calculatePregnantNutrition(baseCalories, trimester.week, weight);
                if (pregnancyWeek >= trimester.week) {
                    currentTrimester = nutrition.trimester;
                }
            });

            // Store current trimester for tips
            window.currentTrimester = currentTrimester;

            // Display BMR and TEE in result section
            const bmrTeeSection = document.getElementById('bmrTeeSection');
            const idealWeightForBMREl = document.getElementById('idealWeightForBMR');
            const idealWeightFormulaEl = document.getElementById('idealWeightFormula');
            const bmrValueEl = document.getElementById('bmrValue');
            const bmrFormulaEl = document.getElementById('bmrFormula');
            const teeValueEl = document.getElementById('teeValue');
            const teeFormulaEl = document.getElementById('teeFormula');
            const trimesterCaloriesValueEl = document.getElementById('trimesterCaloriesValue');
            const trimesterCaloriesFormulaEl = document.getElementById('trimesterCaloriesFormula');

            const bmrRounded = Math.round(bmr);
            
            // Get ideal weight for BMR (already calculated above)
            const idealWeightForBMRDisplay = parseFloat(idealWeight.average);
            const weightForBMRDisplay = idealWeightForBMRDisplay;
            
            // Get current trimester nutrition for BMR/TEE section
            const currentTrimesterNutrition = calculatePregnantNutrition(baseCalories, pregnancyWeek, weight);
            // Simpan data nutrition untuk PDF
            window.currentTrimesterNutritionData = currentTrimesterNutrition;

            if (bmrTeeSection) {
                bmrTeeSection.style.display = 'block';
            }

            // Display Berat Badan Ideal Ibu Hamil
            const idealWeightForBMRTitleEl = document.getElementById('idealWeightForBMRTitle');
            if (idealWeightForBMRTitleEl) {
                idealWeightForBMRTitleEl.innerHTML = '<i class="fas fa-weight me-2"></i>Berat Badan Ideal Ibu Hamil';
            }
            if (idealWeightForBMREl) {
                idealWeightForBMREl.textContent = idealWeightForBMRDisplay.toFixed(1) + ' kg';
            }
            
            if (idealWeightFormulaEl) {
                if (idealWeight.formula) {
                    idealWeightFormulaEl.innerHTML = idealWeight.formula;
                } else {
                    const heightInMeters = height / 100;
                    const baseIdealMin = 18.5 * heightInMeters * heightInMeters;
                    const baseIdealMax = 24.9 * heightInMeters * heightInMeters;
                    const additionalWeight = 0.35 * pregnancyWeek;
                    idealWeightFormulaEl.innerHTML = `BB Ideal = (IMT 18.5-24.9 × TB²) + (0.35 kg × ${pregnancyWeek} minggu)<br>BB Ideal = (${baseIdealMin.toFixed(1)}-${baseIdealMax.toFixed(1)}) + ${additionalWeight.toFixed(1)} = ${idealWeightForBMRDisplay.toFixed(1)} kg`;
                }
            }

            if (bmrValueEl) {
                bmrValueEl.textContent = bmrRounded + ' kcal/hari';
            }

            if (bmrFormulaEl) {
                if (calculationTheory === 'theory_ic') {
                    bmrFormulaEl.textContent = 'Nilai dari Indirect Calorimetry (IC)';
                } else if (calculationTheory === 'theory_mifflin') {
                    bmrFormulaEl.textContent = `(10 × ${weightForBMRDisplay.toFixed(1)}) + (6.25 × ${height}) - (5 × ${age}) - 161`;
                } else if (calculationTheory === 'theory_who') {
                    if (age >= 18 && age < 30) {
                        bmrFormulaEl.textContent = `(14.7 × ${weightForBMRDisplay.toFixed(1)}) + 496`;
                    } else if (age >= 30 && age < 60) {
                        bmrFormulaEl.textContent = `(8.7 × ${weightForBMRDisplay.toFixed(1)}) + 829`;
                    } else {
                        bmrFormulaEl.textContent = `(10.5 × ${weightForBMRDisplay.toFixed(1)}) + 596`;
                    }
                } else if (calculationTheory === 'theory_harris') {
                    bmrFormulaEl.textContent = `655.1 + (9.563 × ${weightForBMRDisplay.toFixed(1)}) + (1.850 × ${height}) - (4.676 × ${age})`;
                }
            }

            if (teeValueEl) {
                // Now baseCalories always includes the health factor (1.1 for healthy, stress factor for sick)
                teeValueEl.textContent = baseCalories + ' kcal/hari';
            }

            if (teeFormulaEl) {
                if (healthCondition === 'sick' && stressFactor > 1.0) {
                    teeFormulaEl.innerHTML = `TEE = BMR × Tingkat Aktivitas × Faktor Stres<br>TEE = ${bmrRounded} × ${activityMultPregnant} × ${stressFactor.toFixed(2)} = ${baseCalories} kcal/hari`;
                } else {
                    teeFormulaEl.innerHTML = `TEE = BMR × Tingkat Aktivitas × Faktor Stres<br>TEE = ${bmrRounded} × ${activityMultPregnant} × 1.1 = ${baseCalories} kcal/hari`;
                }
            }
            
            // Display Kebutuhan Kalori Trimester Saat Ini (untuk ibu hamil)
            if (trimesterCaloriesValueEl) {
                const trimesterCaloriesCard = trimesterCaloriesValueEl.closest('.col-md-6');
                if (trimesterCaloriesCard) {
                    trimesterCaloriesCard.style.display = 'block';
                }
                trimesterCaloriesValueEl.textContent = currentTrimesterNutrition.calories + ' kcal/hari';
            }
            
            if (trimesterCaloriesFormulaEl) {
                const trimesterName = currentTrimesterNutrition.trimester === 1 ? '1' : currentTrimesterNutrition.trimester === 2 ? '2' : '3';
                const additionalCalText = currentTrimesterNutrition.additionalCalories > 0 ? ` + ${currentTrimesterNutrition.additionalCalories} (Trimester ${trimesterName})` : '';
                trimesterCaloriesFormulaEl.innerHTML = `Kebutuhan Kalori = TEE + Tambahan Kalori Trimester<br>Kebutuhan Kalori = ${baseCalories}${additionalCalText} = ${currentTrimesterNutrition.calories} kcal/hari<br><small class="text-muted">Usia Kehamilan: ${pregnancyWeek} minggu (Trimester ${trimesterName})</small>`;
            }

            // Display status and calculation method with detailed steps
            let methodText = '';
            let calculationDetail = '';

            if (calculationTheory === 'theory_ic') {
                // Indirect Calorimetry (IC)
                methodText = 'Indirect Calorimetry (IC) - Standar Emas';
                calculationDetail = `
                    <h6 class="mb-3"><strong>Langkah-langkah Perhitungan:</strong></h6>
                    <ol class="mb-0">
                        <li class="mb-2">
                            <strong>BMR dari Indirect Calorimetry:</strong><br>
                            <code>BMR (IC) = ${bmrRounded} kcal/hari</code><br>
                            <small class="text-muted">Nilai ini diperoleh langsung dari pengukuran Indirect Calorimetry (standar emas)</small>
                        </li>
                        <li class="mb-2">
                            <strong>Hitung TEE (Total Energy Expenditure):</strong><br>
                            <code>TEE = BMR Ã— Tingkat Aktivitas Ã— Faktor Kesehatan</code><br>
                            <code>TEE = ${bmrRounded} Ã— ${activityMultPregnant} = ${baseCalories} kcal/hari</code>
                        </li>
                    </ol>
                `;
            } else if (calculationTheory === 'theory_mifflin') {
                // Mifflin-St Jeor
                methodText = 'Mifflin-St Jeor (REKOMENDASI)';
                calculationDetail = `
                    <h6 class="mb-3"><strong>Langkah-langkah Perhitungan:</strong></h6>
                    <ol class="mb-0">
                        <li class="mb-2">
                            <strong>Hitung BMR (Basal Metabolic Rate) dengan Mifflin-St Jeor:</strong><br>
                            <code>BMR = (10 Ã— ${weight}) + (6.25 Ã— ${height}) - (5 Ã— ${age}) - 161</code><br>
                            <strong>BMR = ${bmrRounded} kcal/hari</strong>
                        </li>
                        <li class="mb-2">
                            <strong>Hitung TEE (Total Energy Expenditure):</strong><br>
                            <code>TEE = BMR Ã— Tingkat Aktivitas</code><br>
                            <code>TEE = ${bmrRounded} Ã— ${activityMultPregnant} = ${baseCalories} kcal/hari</code>
                        </li>
                    </ol>
                `;
            } else if (calculationTheory === 'theory_who') {
                // WHO/FAO/UNU
                let ageRange = '';
                if (age >= 18 && age < 30) {
                    ageRange = '18-30 tahun';
                } else if (age >= 30 && age < 60) {
                    ageRange = '30-60 tahun';
                } else {
                    ageRange = '>60 tahun';
                }

                methodText = 'WHO/FAO/UNU (AKG Indonesia)';
                calculationDetail = `
                    <h6 class="mb-3"><strong>Langkah-langkah Perhitungan:</strong></h6>
                    <ol class="mb-0">
                        <li class="mb-2">
                            <strong>Hitung BMR (Basal Metabolic Rate) dengan WHO/FAO/UNU:</strong><br>
                            <small>Formula untuk usia ${ageRange}:</small><br>
                            <code>${bmrFormula}</code><br>
                            <strong>BMR = ${bmrRounded} kcal/hari</strong>
                        </li>
                        <li class="mb-2">
                            <strong>Hitung TEE (Total Energy Expenditure):</strong><br>
                            <code>TEE = BMR Ã— Tingkat Aktivitas</code><br>
                            <code>TEE = ${bmrRounded} Ã— ${activityMultPregnant} = ${baseCalories} kcal/hari</code>
                        </li>
                    </ol>
                `;
            } else if (calculationTheory === 'theory_harris') {
                // Harris-Benedict
                methodText = 'Harris-Benedict';
                calculationDetail = `
                    <h6 class="mb-3"><strong>Langkah-langkah Perhitungan:</strong></h6>
                    <ol class="mb-0">
                        <li class="mb-2">
                            <strong>Hitung BMR (Basal Metabolic Rate) dengan Harris-Benedict:</strong><br>
                            <code>BMR = 655.1 + (9.563 Ã— ${weight}) + (1.850 Ã— ${height}) - (4.676 Ã— ${age})</code><br>
                            <strong>BMR = ${bmrRounded} kcal/hari</strong>
                        </li>
                        <li class="mb-2">
                            <strong>Hitung TEE (Total Energy Expenditure):</strong><br>
                            <code>TEE = BMR Ã— Tingkat Aktivitas</code><br>
                            <code>TEE = ${bmrRounded} Ã— ${activityMultPregnant} = ${baseCalories} kcal/hari</code>
                        </li>
                    </ol>
                `;
            }

            // Determine current trimester
            if (pregnancyWeek <= 13) {
                trimester = 1;
            } else if (pregnancyWeek <= 27) {
                trimester = 2;
            } else {
                trimester = 3;
            }

            // Get current trimester nutrition for detail calculation
            const currentNutrition = calculatePregnantNutrition(baseCalories, pregnancyWeek, weight);

            // Add trimester details to calculation detail
            const baseProtein = Math.round(weight * 1.1);
            const totalProtein = currentNutrition.protein;

            // Tentukan informasi tambahan kalori berdasarkan trimester
            let tambahanKaloriInfo = '';
            if (trimester === 1) {
                tambahanKaloriInfo = currentNutrition.additionalCalories > 0 ?
                    `<code>Tambahan Energi Trimester 1 = +${currentNutrition.additionalCalories} kcal/hari (AKG 2019)</code><br><small class="text-muted">Trimester 1: +180 kcal/hari (tidak ada tambahan protein)</small>` :
                    '<small class="text-muted">Trimester 1: Tidak ada tambahan kalori</small>';
            } else {
                tambahanKaloriInfo = currentNutrition.additionalCalories > 0 ?
                    `<code>Tambahan Energi Trimester ${trimester} = +${currentNutrition.additionalCalories} kcal/hari (AKG 2019)</code><br><code>Tambahan Protein Trimester ${trimester} = +${currentNutrition.additionalProtein} g/hari (AKG 2019)</code><br><small class="text-muted">Trimester 2-3: +300 kcal/hari, +20g protein/hari</small>` :
                    '';
            }

            calculationDetail += `
                        <li class="mb-2">
                            <strong>Tambahan Kebutuhan Trimester ${trimester} (AKG 2019):</strong><br>
                            ${tambahanKaloriInfo}
                        </li>
                        <li class="mb-2">
                            <strong>Total Kebutuhan Kalori Harian untuk Trimester ${trimester}:</strong><br>
                            <code>Total Kalori = TEE (${baseCalories} kcal/hari) + Tambahan Trimester ${trimester} (${currentNutrition.additionalCalories} kcal/hari) = ${currentNutrition.calories} kcal/hari</code><br>
                            <small class="text-muted">
                                <strong>Rumus:</strong> Total = TEE + Tambahan Trimester
                            </small>
                        </li>
                        <li class="mb-2">
                            <strong>Total Kebutuhan Protein Harian:</strong><br>
                            <code>Protein = ${currentNutrition.protein} g/hari</code>
                            <br><small class="text-muted">Perhitungan protein: 0.8 g/kg BB${currentNutrition.additionalProtein > 0 ? ' + ' + currentNutrition.additionalProtein + 'g (Trimester ' + trimester + ')' : ''}</small>
                        </li>
                        <li class="mb-2">
                            <strong>Distribusi Makronutrien:</strong><br>
                            <code>Protein: ${currentNutrition.protein} g Ã— 4 kcal/g = ${currentNutrition.protein * 4} kcal (${((currentNutrition.protein * 4 / currentNutrition.calories) * 100).toFixed(1)}%)</code><br>
                            <code>Lemak: ${currentNutrition.fat} g Ã— 9 kcal/g = ${currentNutrition.fat * 9} kcal (${((currentNutrition.fat * 9 / currentNutrition.calories) * 100).toFixed(1)}%)</code><br>
                            <code>Karbohidrat: ${currentNutrition.carbohydrate} g Ã— 4 kcal/g = ${currentNutrition.carbohydrate * 4} kcal (${((currentNutrition.carbohydrate * 4 / currentNutrition.calories) * 100).toFixed(1)}%)</code><br>
                            <code>Total: ${currentNutrition.calories} kcal</code>
                        </li>
                    </ol>
                    <p class="mt-3 mb-0"><small class="text-muted"><strong>Sumber:</strong> Angka Kecukupan Gizi (AKG) Indonesia 2019 - Kementerian Kesehatan RI</small></p>
                `;

            const resultStatusEl = document.getElementById('resultStatus');
            const calculationMethodEl = document.getElementById('calculationMethod');
            const calculationDetailSection = document.getElementById('calculationDetailSection');
            const calculationDetailEl = document.getElementById('calculationDetail');
            const formulaDetailSection = document.getElementById('formulaDetailSection');
            const formulaDetailContent = document.getElementById('formulaDetailContent');

            if (resultStatusEl) {
                resultStatusEl.textContent = 'Ibu Hamil - Usia Kehamilan: ' + pregnancyWeek + ' minggu (Trimester ' + trimester + ')';
            }
            if (calculationMethodEl) {
                calculationMethodEl.textContent = methodText;
            }

            // Ubah label Status Gizi Sebelum Hamil menjadi Status Gizi untuk ibu hamil
            const bmiSectionTitleEl = document.getElementById('bmiSectionTitle');
            if (bmiSectionTitleEl) {
                bmiSectionTitleEl.innerHTML = '<i class="fas fa-chart-line me-2"></i>Status Gizi';
            }

            // Removed stress factor info display - no longer needed
            const stressFactorInfoEl = document.getElementById('stressFactorInfo');
            const proteinFactorInfoEl = document.getElementById('proteinFactorInfo');
            if (stressFactorInfoEl) stressFactorInfoEl.style.display = 'none';
            if (proteinFactorInfoEl) proteinFactorInfoEl.style.display = 'none';
            // Sembunyikan section lama, tampilkan section baru dengan rumus detail
            if (calculationDetailSection) {
                calculationDetailSection.style.display = 'none';
            }
            // Tampilkan detail rumus di section baru
            if (formulaDetailSection && formulaDetailContent) {
                formulaDetailContent.innerHTML = calculationDetail;
                formulaDetailSection.style.display = 'block';
            }

            // Tampilkan sumber referensi berdasarkan teori yang dipilih
            const referenceSection = document.getElementById('referenceSection');
            const referenceContent = document.getElementById('referenceContent');
            if (referenceSection && referenceContent) {
                let referenceHTML = '';

                if (calculationTheory === 'theory_ic') {
                    referenceHTML = `
                        <div class="row">
                            <div class="col-md-12 mb-4">
                                <div class="card border-primary">
                                    <div class="card-header bg-primary text-white">
                                        <h6 class="mb-0"><i class="fas fa-calculator me-2"></i>Rumus yang Digunakan: Indirect Calorimetry (IC)</h6>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-2"><strong>Rumus Perhitungan:</strong></p>
                                        <div class="alert alert-info mb-3">
                                            <code class="fs-6">BMR = Nilai dari Indirect Calorimetry (pengukuran langsung)</code>
                                        </div>
                                        <p class="mb-2"><strong>Detail Perhitungan:</strong></p>
                                        <ul class="mb-0">
                                            <li>Indirect Calorimetry adalah metode standar emas (gold standard) untuk mengukur BMR</li>
                                            <li>Nilai BMR diperoleh langsung dari pengukuran konsumsi oksigen dan produksi karbon dioksida</li>
                                            <li><strong>TEE</strong> = BMR Ã— Faktor Aktivitas</li>
                                            <li>Jika ada kondisi sakit: <strong>TEE</strong> = BMR Ã— Faktor Aktivitas Ã— Stress Factor</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="card border-secondary">
                                    <div class="card-header bg-secondary text-white">
                                        <h6 class="mb-0"><i class="fas fa-book me-2"></i>Referensi</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <strong>Indirect Calorimetry</strong>
                                            <p class="mb-1 text-muted small">Metode standar emas untuk pengukuran resting energy expenditure</p>
                                            <p class="mb-0 text-muted small">Mengukur konsumsi oksigen (VOâ‚‚) dan produksi karbon dioksida (VCOâ‚‚)</p>
                                        </div>
                                        <hr>
                                        <div class="mb-0">
                                            <strong>Angka Kecukupan Gizi (AKG) Indonesia 2019</strong>
                                            <p class="mb-1 text-muted small">Kementerian Kesehatan Republik Indonesia</p>
                                            <p class="mb-0 text-muted small">Standar resmi untuk penambahan kebutuhan gizi ibu hamil dan menyusui</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                } else if (calculationTheory === 'theory_mifflin') {
                    referenceHTML = `
                        <div class="row">
                            <div class="col-md-12 mb-4">
                                <div class="card border-primary">
                                    <div class="card-header bg-primary text-white">
                                        <h6 class="mb-0"><i class="fas fa-calculator me-2"></i>Rumus yang Digunakan: Mifflin-St Jeor</h6>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-2"><strong>Rumus Perhitungan BMR:</strong></p>
                                        <div class="alert alert-info mb-3">
                                            <code class="fs-6">BMR = (10 Ã— Berat Badan(kg)) + (6.25 Ã— Tinggi Badan(cm)) - (5 Ã— Usia(tahun)) - 161</code>
                                        </div>
                                        <p class="mb-2"><strong>Detail Perhitungan:</strong></p>
                                        <ul class="mb-0">
                                            <li>Rumus ini dikembangkan pada tahun 1990 dan lebih akurat dibanding Harris-Benedict</li>
                                            <li>Khusus untuk wanita: dikurangi 161</li>
                                            <li>Lebih akurat untuk populasi overweight/obesitas</li>
                                            <li><strong>TEE</strong> = BMR Ã— Faktor Aktivitas</li>
                                            <li>Jika ada kondisi sakit: <strong>TEE</strong> = BMR Ã— Faktor Aktivitas Ã— Stress Factor</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="card border-secondary">
                                    <div class="card-header bg-secondary text-white">
                                        <h6 class="mb-0"><i class="fas fa-book me-2"></i>Referensi</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <strong>Mifflin-St Jeor Equation (1990)</strong>
                                            <p class="mb-1 text-muted small">Mifflin, M. D., St Jeor, S. T., Hill, L. A., Scott, B. J., Daugherty, S. A., & Koh, Y. O.</p>
                                            <p class="mb-1 text-muted small">A new predictive equation for resting energy expenditure in healthy individuals.</p>
                                            <p class="mb-0 text-muted small"><em>American Journal of Clinical Nutrition, 51(2), 241-247.</em></p>
                                        </div>
                                        <hr>
                                        <div class="mb-0">
                                            <strong>Angka Kecukupan Gizi (AKG) Indonesia 2019</strong>
                                            <p class="mb-1 text-muted small">Kementerian Kesehatan Republik Indonesia</p>
                                            <p class="mb-0 text-muted small">Standar resmi untuk penambahan kebutuhan gizi ibu hamil dan menyusui</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                } else if (calculationTheory === 'theory_who') {
                    let ageRangeText = '';
                    if (age >= 18 && age < 30) {
                        ageRangeText = '18-30 tahun: BMR = (14.7 Ã— Berat Badan(kg)) + 496';
                    } else if (age >= 30 && age < 60) {
                        ageRangeText = '30-60 tahun: BMR = (8.7 Ã— Berat Badan(kg)) + 829';
                    } else {
                        ageRangeText = '>60 tahun: BMR = (10.5 Ã— Berat Badan(kg)) + 596';
                    }
                    referenceHTML = `
                        <div class="row">
                            <div class="col-md-12 mb-4">
                                <div class="card border-primary">
                                    <div class="card-header bg-primary text-white">
                                        <h6 class="mb-0"><i class="fas fa-calculator me-2"></i>Rumus yang Digunakan: WHO/FAO/UNU</h6>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-2"><strong>Rumus Perhitungan BMR (berdasarkan usia):</strong></p>
                                        <div class="alert alert-info mb-3">
                                            <code class="fs-6">${ageRangeText}</code>
                                        </div>
                                        <p class="mb-2"><strong>Detail Perhitungan:</strong></p>
                                        <ul class="mb-0">
                                            <li>Rumus ini dikembangkan oleh WHO/FAO/UNU berdasarkan penelitian internasional</li>
                                            <li>Digunakan sebagai dasar perhitungan AKG Indonesia</li>
                                            <li>Formula berbeda untuk setiap kelompok usia</li>
                                            <li><strong>TEE</strong> = BMR Ã— Faktor Aktivitas</li>
                                            <li>Jika ada kondisi sakit: <strong>TEE</strong> = BMR Ã— Faktor Aktivitas Ã— Stress Factor</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="card border-secondary">
                                    <div class="card-header bg-secondary text-white">
                                        <h6 class="mb-0"><i class="fas fa-book me-2"></i>Referensi</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <strong>WHO/FAO/UNU Equations</strong>
                                            <p class="mb-1 text-muted small">World Health Organization, Food and Agriculture Organization, United Nations University</p>
                                            <p class="mb-0 text-muted small"><em>Human energy requirements. FAO Food and Nutrition Technical Report Series No. 1. Rome, 2001.</em></p>
                                        </div>
                                        <hr>
                                        <div class="mb-0">
                                            <strong>Angka Kecukupan Gizi (AKG) Indonesia 2019</strong>
                                            <p class="mb-1 text-muted small">Kementerian Kesehatan Republik Indonesia</p>
                                            <p class="mb-0 text-muted small">Standar resmi untuk penambahan kebutuhan gizi ibu hamil dan menyusui</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                } else if (calculationTheory === 'theory_harris') {
                    referenceHTML = `
                        <div class="row">
                            <div class="col-md-12 mb-4">
                                <div class="card border-primary">
                                    <div class="card-header bg-primary text-white">
                                        <h6 class="mb-0"><i class="fas fa-calculator me-2"></i>Rumus yang Digunakan: Harris-Benedict</h6>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-2"><strong>Rumus Perhitungan BMR:</strong></p>
                                        <div class="alert alert-info mb-3">
                                            <code class="fs-6">BMR = 655.1 + (9.563 Ã— Berat Badan(kg)) + (1.850 Ã— Tinggi Badan(cm)) - (4.676 Ã— Usia(tahun))</code>
                                        </div>
                                        <p class="mb-2"><strong>Detail Perhitungan:</strong></p>
                                        <ul class="mb-0">
                                            <li>Rumus klasik yang dikembangkan pada tahun 1919</li>
                                            <li>Salah satu rumus BMR yang paling banyak digunakan</li>
                                            <li>Khusus untuk wanita: konstanta 655.1</li>
                                            <li><strong>TEE</strong> = BMR Ã— Faktor Aktivitas</li>
                                            <li>Jika ada kondisi sakit: <strong>TEE</strong> = BMR Ã— Faktor Aktivitas Ã— Stress Factor</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="card border-secondary">
                                    <div class="card-header bg-secondary text-white">
                                        <h6 class="mb-0"><i class="fas fa-book me-2"></i>Referensi</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <strong>Harris-Benedict Equation (1919)</strong>
                                            <p class="mb-1 text-muted small">Harris, J. A., & Benedict, F. G.</p>
                                            <p class="mb-1 text-muted small">A biometric study of human basal metabolism.</p>
                                            <p class="mb-0 text-muted small"><em>Proceedings of the National Academy of Sciences, 4(12), 370-373.</em></p>
                                        </div>
                                        <hr>
                                        <div class="mb-0">
                                            <strong>Angka Kecukupan Gizi (AKG) Indonesia 2019</strong>
                                            <p class="mb-1 text-muted small">Kementerian Kesehatan Republik Indonesia</p>
                                            <p class="mb-0 text-muted small">Standar resmi untuk penambahan kebutuhan gizi ibu hamil dan menyusui</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                }

                referenceContent.innerHTML = referenceHTML;
                referenceSection.style.display = 'block';
            }

            const weightGainSection = document.getElementById('weightGainSection');
            const trimesterNutritionSection = document.getElementById('trimesterNutritionSection');
            const breastfeedingNutritionSection = document.getElementById('breastfeedingNutritionSection');
            const nutritionAdditionInfoPregnant = document.getElementById('nutritionAdditionInfoPregnant');
            const nutritionAdditionInfoBreastfeeding = document.getElementById('nutritionAdditionInfoBreastfeeding');
            if (weightGainSection) weightGainSection.style.display = 'block';
            // trimesterNutritionSection dihapus sesuai permintaan user
            if (breastfeedingNutritionSection) breastfeedingNutritionSection.style.display = 'none';
            if (nutritionAdditionInfoPregnant) nutritionAdditionInfoPregnant.style.display = 'block';
            if (nutritionAdditionInfoBreastfeeding) nutritionAdditionInfoBreastfeeding.style.display = 'none';

        } else if (status === 'breastfeeding') {
            const babyAgeMonthsEl = document.getElementById('baby_age_months');
            const breastfeedingActivityLevelEl = document.getElementById('breastfeeding_activity_level');
            const calculationTheoryEl = document.getElementById('calculation_theory_bf');

            if (!babyAgeMonthsEl || !breastfeedingActivityLevelEl || !calculationTheoryEl) {
                alert('Form field tidak ditemukan. Silakan refresh halaman.');
                const loadingSpinner = document.getElementById('loadingSpinner');
                const calculateBtn = document.getElementById('calculateBtn');
                if (loadingSpinner) loadingSpinner.classList.remove('active');
                if (calculateBtn) calculateBtn.disabled = false;
                return;
            }

            babyAgeMonths = parseFloat(babyAgeMonthsEl.value) || 0;
            const activityLevel = breastfeedingActivityLevelEl.value || 'light';
            const calculationTheory = calculationTheoryEl.value;

            if (!calculationTheory) {
                const loadingSpinner = document.getElementById('loadingSpinner');
                const calculateBtn = document.getElementById('calculateBtn');
                if (loadingSpinner) loadingSpinner.classList.remove('active');
                if (calculateBtn) calculateBtn.disabled = false;
                alert('Harap pilih teori perhitungan terlebih dahulu!');
                return;
            }

            // Gunakan berat badan sesuai metode yang dipilih untuk menghitung BMR
            const weightForBMR = parseFloat(idealWeight.average);

            // Calculate BMR based on selected theory
            let bmr;
            let bmrFormula = '';

            if (calculationTheory === 'theory_ic') {
                // Indirect Calorimetry (IC)
                const icValueEl = document.getElementById('ic_value_bf');
                const icValue = icValueEl ? parseFloat(icValueEl.value) : 0;
                if (!icValue || icValue <= 0) {
                    alert('Harap masukkan nilai IC (kcal/hari)!');
                    const loadingSpinner = document.getElementById('loadingSpinner');
                    const calculateBtn = document.getElementById('calculateBtn');
                    if (loadingSpinner) loadingSpinner.classList.remove('active');
                    if (calculateBtn) calculateBtn.disabled = false;
                    return;
                }
                bmr = calculateBMR_IC(icValue);
                bmrFormula = `Nilai BMR dari Indirect Calorimetry: ${icValue} kcal/hari`;
            } else if (calculationTheory === 'theory_mifflin') {
                bmr = calculateBMR_Mifflin(weightForBMR, height, age);
                bmrFormula = `(10 Ã— ${weightForBMR.toFixed(1)}) + (6.25 Ã— ${height}) - (5 Ã— ${age}) - 161`;
            } else if (calculationTheory === 'theory_who') {
                bmr = calculateBMR_WHO(weightForBMR, height, age);
                if (age >= 18 && age < 30) {
                    bmrFormula = `(14.7 Ã— ${weightForBMR.toFixed(1)}) + 496`;
                } else if (age >= 30 && age < 60) {
                    bmrFormula = `(8.7 Ã— ${weightForBMR.toFixed(1)}) + 829`;
                } else {
                    bmrFormula = `(10.5 Ã— ${weightForBMR.toFixed(1)}) + 596`;
                }
            } else if (calculationTheory === 'theory_harris') {
                bmr = calculateBMR_HarrisBenedict(weightForBMR, height, age);
                bmrFormula = `655.1 + (9.563 Ã— ${weightForBMR.toFixed(1)}) + (1.850 Ã— ${height}) - (4.676 Ã— ${age})`;
            } else {
                alert('Teori perhitungan tidak valid!');
                const loadingSpinner = document.getElementById('loadingSpinner');
                const calculateBtn = document.getElementById('calculateBtn');
                if (loadingSpinner) loadingSpinner.classList.remove('active');
                if (calculateBtn) calculateBtn.disabled = false;
                return;
            }

            // Get health condition and stress factor
            const healthConditionBFEl = document.getElementById('health_condition_bf');
            const stressConditionBFEl = document.getElementById('stress_condition_bf');
            const feverTempCBFEl = document.getElementById('fever_temperature_c_bf');
            const feverTempFBFEl = document.getElementById('fever_temperature_f_bf');
            
            const healthConditionBF = healthConditionBFEl ? healthConditionBFEl.value : 'healthy';
            const stressConditionBF = stressConditionBFEl ? stressConditionBFEl.value : 'normal';
            const feverTempCBF = feverTempCBFEl ? parseFloat(feverTempCBFEl.value) : null;
            const feverTempFBF = feverTempFBFEl ? parseFloat(feverTempFBFEl.value) : null;
            
            // Calculate TEE: BMR × Activity × Stress Factor (jika sakit)
            const activityMultBreastfeeding = activityMultipliers[activityLevel] || 1.2;
            let stressFactorBF = 1.0;
            
            if (healthConditionBF === 'sick' && stressConditionBF && stressConditionBF !== '') {
                stressFactorBF = getStressFactor(stressConditionBF, feverTempCBF, feverTempFBF);
            } else {
                // Jika sehat, gunakan faktor normal (1.1)
                stressFactorBF = 1.1;
            }
            
            const tee = bmr * activityMultBreastfeeding * stressFactorBF;
            const baseCalories = Math.round(tee);

            // Display BMR and TEE in result section for breastfeeding
            const bmrTeeSection = document.getElementById('bmrTeeSection');
            const idealWeightForBMREl = document.getElementById('idealWeightForBMR');
            const idealWeightFormulaEl = document.getElementById('idealWeightFormula');
            const bmrValueEl = document.getElementById('bmrValue');
            const bmrFormulaEl = document.getElementById('bmrFormula');
            const teeValueEl = document.getElementById('teeValue');
            const teeFormulaEl = document.getElementById('teeFormula');

            const bmrRoundedBF = Math.round(bmr);
            const idealWeightForBMRDisplay = parseFloat(idealWeight.average);

            if (bmrTeeSection) {
                bmrTeeSection.style.display = 'block';
            }

            // Display Berat Badan Ideal Ibu Menyusui
            const idealWeightForBMRTitleElBF = document.getElementById('idealWeightForBMRTitle');
            if (idealWeightForBMRTitleElBF) {
                idealWeightForBMRTitleElBF.innerHTML = '<i class="fas fa-weight me-2"></i>Berat Badan Ideal Ibu Menyusui';
            }
            if (idealWeightForBMREl) {
                idealWeightForBMREl.textContent = idealWeightForBMRDisplay.toFixed(1) + ' kg';
            }
            
            if (idealWeightFormulaEl) {
                if (idealWeight.formula) {
                    idealWeightFormulaEl.innerHTML = idealWeight.formula;
                } else {
                    idealWeightFormulaEl.innerHTML = 'BB yang digunakan: ' + idealWeightForBMRDisplay.toFixed(1) + ' kg';
                }
            }

            if (bmrValueEl) {
                bmrValueEl.textContent = bmrRoundedBF + ' kcal/hari';
            }

            if (bmrFormulaEl) {
                if (calculationTheory === 'theory_ic') {
                    bmrFormulaEl.textContent = 'Nilai dari Indirect Calorimetry (IC)';
                } else if (calculationTheory === 'theory_mifflin') {
                    bmrFormulaEl.textContent = `(10 Ã— ${weightForBMR.toFixed(1)}) + (6.25 Ã— ${height}) - (5 Ã— ${age}) - 161`;
                } else if (calculationTheory === 'theory_who') {
                    if (age >= 18 && age < 30) {
                        bmrFormulaEl.textContent = `(14.7 Ã— ${weightForBMR.toFixed(1)}) + 496`;
                    } else if (age >= 30 && age < 60) {
                        bmrFormulaEl.textContent = `(8.7 Ã— ${weightForBMR.toFixed(1)}) + 829`;
                    } else {
                        bmrFormulaEl.textContent = `(10.5 Ã— ${weightForBMR.toFixed(1)}) + 596`;
                    }
                } else if (calculationTheory === 'theory_harris') {
                    bmrFormulaEl.textContent = `655.1 + (9.563 Ã— ${weightForBMR.toFixed(1)}) + (1.850 Ã— ${height}) - (4.676 Ã— ${age})`;
                }
            }

            if (teeValueEl) {
                // Now baseCalories always includes the health factor (1.1 for healthy, stress factor for sick)
                teeValueEl.textContent = baseCalories + ' kcal/hari';
            }

            if (teeFormulaEl) {
                if (healthConditionBF === 'sick' && stressFactorBF > 1.0) {
                    teeFormulaEl.innerHTML = `TEE = BMR Ã— Tingkat Aktivitas Ã— Faktor Stres<br>TEE = ${bmrRoundedBF} Ã— ${activityMultBreastfeeding} Ã— ${stressFactorBF.toFixed(2)} = ${baseCalories} kcal/hari`;
                } else {
                    teeFormulaEl.innerHTML = `TEE = BMR Ã— Tingkat Aktivitas Ã— Faktor Stres<br>TEE = ${bmrRoundedBF} Ã— ${activityMultBreastfeeding} Ã— ${stressFactorBF.toFixed(2)} = ${baseCalories} kcal/hari`;
                }
            }

            // Hide Kebutuhan Kalori Trimester Saat Ini untuk ibu menyusui (tidak relevan)
            const trimesterCaloriesValueElBF = document.getElementById('trimesterCaloriesValue');
            const trimesterCaloriesFormulaElBF = document.getElementById('trimesterCaloriesFormula');
            if (trimesterCaloriesValueElBF) {
                const trimesterCaloriesCardBF = trimesterCaloriesValueElBF.closest('.col-md-6');
                if (trimesterCaloriesCardBF) {
                    trimesterCaloriesCardBF.style.display = 'none';
                }
            }

            // Calculate nutrition for current month and next month only
            const breastfeedingCards = document.getElementById('breastfeedingNutritionCards');
            if (breastfeedingCards) {
                breastfeedingCards.innerHTML = '';

                // Hanya tampilkan bulan saat ini dan 1 bulan ke depan (maksimal sampai bulan 12)
                const monthsToShow = [];
                const currentMonth = Math.floor(babyAgeMonths);
                monthsToShow.push(currentMonth);
                if (currentMonth < 12) {
                    monthsToShow.push(currentMonth + 1);
                }

                for (const month of monthsToShow) {
                    const nutrition = calculateBreastfeedingNutrition(baseCalories, month, weight);
                    let monthLabel = month === 0 ? '0-1' : month.toString();
                    let breastfeedingType = month <= 6 ? '(ASI Eksklusif)' : '(ASI + MPASI)';

                    const card = document.createElement('div');
                    card.className = 'month-card';
                    card.innerHTML = `
                        <h6 class="mb-2"><strong>Bulan ${monthLabel}</strong> ${breastfeedingType}</h6>
                        <div class="row">
                            <div class="col-md-3 mb-2">
                                <strong>Kalori:</strong><br>
                                <span class="nutrition-value">${nutrition.calories} kcal</span>
                                ${nutrition.additionalCalories > 0 ? `<br><small class="text-muted">(TEE ${baseCalories} + Tambahan ${nutrition.additionalCalories})</small>` : ''}
                            </div>
                            <div class="col-md-3 mb-2">
                                <strong>Protein:</strong><br>
                                <span class="nutrition-value">${nutrition.protein} g</span>
                                ${nutrition.additionalProtein > 0 ? `<br><small class="text-muted">(+${nutrition.additionalProtein}g dari AKG)</small>` : ''}
                            </div>
                            <div class="col-md-3 mb-2">
                                <strong>Lemak:</strong><br>
                                <span class="nutrition-value">${nutrition.fat} g</span>
                                <br><small class="text-muted">(${((nutrition.fat * 9 / nutrition.calories) * 100).toFixed(1)}% dari total kalori)</small>
                            </div>
                            <div class="col-md-3 mb-2">
                                <strong>Karbohidrat:</strong><br>
                                <span class="nutrition-value">${nutrition.carbohydrate} g</span>
                                <br><small class="text-muted">(${((nutrition.carbohydrate * 4 / nutrition.calories) * 100).toFixed(1)}% dari total kalori)</small>
                            </div>
                        </div>
                    `;
                    breastfeedingCards.appendChild(card);
                }
            }

            // Display calculation detail for breastfeeding
            let methodTextBF = '';
            let calculationDetailBF = '';
            // bmrRoundedBF sudah dideklarasikan di atas (baris 3571)

            if (calculationTheory === 'theory_ic') {
                methodTextBF = 'Indirect Calorimetry (IC) - Standar Emas';
                calculationDetailBF = `
                    <h6 class="mb-3"><strong>Langkah-langkah Perhitungan:</strong></h6>
                    <ol class="mb-0">
                        <li class="mb-2">
                            <strong>BMR dari Indirect Calorimetry:</strong><br>
                            <code>BMR (IC) = ${bmrRoundedBF} kcal/hari</code><br>
                            <small class="text-muted">Nilai ini diperoleh langsung dari pengukuran Indirect Calorimetry (standar emas)</small>
                        </li>
                        <li class="mb-2">
                            <strong>Hitung TEE (Total Energy Expenditure):</strong><br>
                            <code>TEE = BMR Ã— Tingkat Aktivitas Ã— Faktor Stres</code><br>
                            <code>TEE = ${bmrRoundedBF} Ã— ${activityMultBreastfeeding} Ã— ${stressFactorBF.toFixed(2)} = ${baseCalories} kcal/hari</code>
                        </li>
                `;
            } else if (calculationTheory === 'theory_mifflin') {
                methodTextBF = 'Mifflin-St Jeor (REKOMENDASI)';
                calculationDetailBF = `
                    <h6 class="mb-3"><strong>Langkah-langkah Perhitungan:</strong></h6>
                    <ol class="mb-0">
                        <li class="mb-2">
                            <strong>Hitung BMR (Basal Metabolic Rate) dengan Mifflin-St Jeor:</strong><br>
                            <code>BMR = (10 Ã— ${weight}) + (6.25 Ã— ${height}) - (5 Ã— ${age}) - 161</code><br>
                            <strong>BMR = ${bmrRoundedBF} kcal/hari</strong>
                        </li>
                        <li class="mb-2">
                            <strong>Hitung TEE (Total Energy Expenditure):</strong><br>
                            <code>TEE = BMR Ã— Tingkat Aktivitas Ã— Faktor Stres</code><br>
                            <code>TEE = ${bmrRoundedBF} Ã— ${activityMultBreastfeeding} Ã— ${stressFactorBF.toFixed(2)} = ${baseCalories} kcal/hari</code>
                        </li>
                `;
            } else if (calculationTheory === 'theory_who') {
                let ageRange = '';
                if (age >= 18 && age < 30) {
                    ageRange = '18-30 tahun';
                } else if (age >= 30 && age < 60) {
                    ageRange = '30-60 tahun';
                } else {
                    ageRange = '>60 tahun';
                }
                methodTextBF = 'WHO/FAO/UNU (AKG Indonesia)';
                calculationDetailBF = `
                    <h6 class="mb-3"><strong>Langkah-langkah Perhitungan:</strong></h6>
                    <ol class="mb-0">
                        <li class="mb-2">
                            <strong>Hitung BMR (Basal Metabolic Rate) dengan WHO/FAO/UNU:</strong><br>
                            <small>Formula untuk usia ${ageRange}:</small><br>
                            <code>${bmrFormula}</code><br>
                            <strong>BMR = ${bmrRoundedBF} kcal/hari</strong>
                        </li>
                        <li class="mb-2">
                            <strong>Hitung TEE (Total Energy Expenditure):</strong><br>
                            <code>TEE = BMR Ã— Tingkat Aktivitas Ã— Faktor Stres</code><br>
                            <code>TEE = ${bmrRoundedBF} Ã— ${activityMultBreastfeeding} Ã— ${stressFactorBF.toFixed(2)} = ${baseCalories} kcal/hari</code>
                        </li>
                `;
            } else if (calculationTheory === 'theory_harris') {
                methodTextBF = 'Harris-Benedict';
                calculationDetailBF = `
                    <h6 class="mb-3"><strong>Langkah-langkah Perhitungan:</strong></h6>
                    <ol class="mb-0">
                        <li class="mb-2">
                            <strong>Hitung BMR (Basal Metabolic Rate) dengan Harris-Benedict:</strong><br>
                            <code>BMR = 655.1 + (9.563 Ã— ${weight}) + (1.850 Ã— ${height}) - (4.676 Ã— ${age})</code><br>
                            <strong>BMR = ${bmrRoundedBF} kcal/hari</strong>
                        </li>
                        <li class="mb-2">
                            <strong>Hitung TEE (Total Energy Expenditure):</strong><br>
                            <code>TEE = BMR Ã— Tingkat Aktivitas Ã— Faktor Stres</code><br>
                            <code>TEE = ${bmrRoundedBF} Ã— ${activityMultBreastfeeding} Ã— ${stressFactorBF.toFixed(2)} = ${baseCalories} kcal/hari</code>
                        </li>
                `;
            }

            // Get current month nutrition for detail calculation
            const currentNutritionBF = calculateBreastfeedingNutrition(baseCalories, babyAgeMonths, weight);

            // Add breastfeeding details to calculation detail
            // Calculate base protein per kg from stress condition
            let baseProteinPerKg = 0.8; // Default untuk sehat
            if (stressConditionBF && stressConditionBF !== '' && stressConditionBF !== 'normal') {
                const proteinFactors = {
                    'infection_mild': 1.1,
                    'infection_moderate': 1.3,
                    'infection_severe': 1.5,
                    'trauma_mild': 1.1,
                    'trauma_moderate': 1.3,
                    'trauma_severe': 1.5,
                    'burn_20_40': 1.75,
                    'burn_40plus': 2.25,
                    'surgery_minor': 1.1,
                    'surgery_major': 1.3,
                    'sepsis': 1.65,
                    'cancer': 1.35,
                    'kidney_failure': 1.15,
                    'liver_failure': 1.2
                };
                if (stressConditionBF === 'fever' && feverTempCBF && feverTempCBF > 37) {
                    const tempIncrease = feverTempCBF - 37;
                    baseProteinPerKg = 0.8 * (1 + (tempIncrease * 0.12));
                } else {
                    baseProteinPerKg = proteinFactors[stressConditionBF] || 0.8;
                }
            }
            const baseProtein = Math.round(weight * baseProteinPerKg);
            const totalProtein = currentNutritionBF.protein;

            calculationDetailBF += `
                    <li class="mb-2">
                        <strong>Tambahan Kebutuhan Menyusui - Bulan ${babyAgeMonths} (AKG 2019):</strong><br>
                        ${currentNutritionBF.additionalCalories > 0 ? `
                        <code>Tambahan Energi = +${currentNutritionBF.additionalCalories} kcal/hari</code><br>
                        ` : ''}
                        ${currentNutritionBF.additionalProtein > 0 ? `
                        <code>Tambahan Protein = +${currentNutritionBF.additionalProtein} g/hari</code><br>
                        ` : ''}
                        <small class="text-muted">
                            <br>0-6 bulan (ASI Eksklusif): +330 kcal/hari, +18g protein/hari
                            <br>7-12 bulan (ASI + MPASI): +400 kcal/hari, +18g protein/hari
                        </small>
                    </li>
                    <li class="mb-2">
                        <strong>Total Kebutuhan Kalori Harian:</strong><br>
                        <code>Total = TEE (${baseCalories}) + Tambahan Menyusui (${currentNutritionBF.additionalCalories}) = ${currentNutritionBF.calories} kcal/hari</code>
                    </li>
                    <li class="mb-2">
                        <strong>Total Kebutuhan Protein Harian:</strong><br>
                        <code>Protein = Berat Badan Ã— ${baseProteinPerKg.toFixed(2)} g/kg + Tambahan Protein</code><br>
                        <code>Protein = ${weight} Ã— ${baseProteinPerKg.toFixed(2)} + ${currentNutritionBF.additionalProtein} = ${baseProtein} + ${currentNutritionBF.additionalProtein} = ${totalProtein} g/hari</code>
                        <br><small class="text-muted">Perhitungan protein berdasarkan kondisi: ${stressConditionBF === '' || stressConditionBF === 'normal' ? 'Sehat (0.8 g/kg BB)' : getStressFactorName(stressConditionBF, feverTempCBF)} + ${currentNutritionBF.additionalProtein}g (Menyusui)</small>
                    </li>
                    <li class="mb-2">
                        <strong>Distribusi Makronutrien:</strong><br>
                        <code>Protein: ${currentNutritionBF.protein} g Ã— 4 kcal/g = ${currentNutritionBF.protein * 4} kcal (${((currentNutritionBF.protein * 4 / currentNutritionBF.calories) * 100).toFixed(1)}%)</code><br>
                        <code>Lemak: ${currentNutritionBF.fat} g Ã— 9 kcal/g = ${currentNutritionBF.fat * 9} kcal (${((currentNutritionBF.fat * 9 / currentNutritionBF.calories) * 100).toFixed(1)}%)</code><br>
                        <code>Karbohidrat: ${currentNutritionBF.carbohydrate} g Ã— 4 kcal/g = ${currentNutritionBF.carbohydrate * 4} kcal (${((currentNutritionBF.carbohydrate * 4 / currentNutritionBF.calories) * 100).toFixed(1)}%)</code><br>
                        <code>Total: ${currentNutritionBF.calories} kcal</code>
                    </li>
                </ol>
                <p class="mt-3 mb-0"><small class="text-muted">
                    <strong>Sumber:</strong> Angka Kecukupan Gizi (AKG) Indonesia 2019 - Kementerian Kesehatan RI<br>
                    <strong>Catatan:</strong> ${babyAgeMonths <= 6 ? 'ASI Eksklusif: +330 kcal/hari, +18g protein/hari' : 'ASI + MPASI: +400 kcal/hari, +18g protein/hari'}
                </small></p>
            `;

            const resultStatusEl = document.getElementById('resultStatus');
            const calculationMethodEl = document.getElementById('calculationMethod');
            const calculationDetailSection = document.getElementById('calculationDetailSection');
            const calculationDetailEl = document.getElementById('calculationDetail');
            const formulaDetailSection = document.getElementById('formulaDetailSection');
            const formulaDetailContent = document.getElementById('formulaDetailContent');

            if (resultStatusEl) resultStatusEl.textContent = 'Ibu Menyusui - Usia Bayi: ' + babyAgeMonths + ' bulan';
            if (calculationMethodEl) calculationMethodEl.textContent = methodTextBF;

            // Ubah label Status Gizi Sebelum Hamil menjadi Status Gizi untuk ibu menyusui
            const bmiSectionTitleElBF = document.getElementById('bmiSectionTitle');
            if (bmiSectionTitleElBF) {
                bmiSectionTitleElBF.innerHTML = '<i class="fas fa-chart-line me-2"></i>Status Gizi';
            }

            // Removed stress factor info display - no longer needed
            const stressFactorInfoEl = document.getElementById('stressFactorInfo');
            const proteinFactorInfoEl = document.getElementById('proteinFactorInfo');
            if (stressFactorInfoEl) stressFactorInfoEl.style.display = 'none';
            if (proteinFactorInfoEl) proteinFactorInfoEl.style.display = 'none';
            // Sembunyikan section lama, tampilkan section baru dengan rumus detail
            if (calculationDetailSection) {
                calculationDetailSection.style.display = 'none';
            }
            // Tampilkan detail rumus di section baru
            if (formulaDetailSection && formulaDetailContent) {
                formulaDetailContent.innerHTML = calculationDetailBF;
                formulaDetailSection.style.display = 'block';
            }

            // Tampilkan sumber referensi berdasarkan teori yang dipilih (breastfeeding)
            const referenceSection = document.getElementById('referenceSection');
            const referenceContent = document.getElementById('referenceContent');
            if (referenceSection && referenceContent) {
                let referenceHTML = '';

                if (calculationTheory === 'theory_ic') {
                    referenceHTML = `
                        <div class="row">
                            <div class="col-md-12 mb-4">
                                <div class="card border-primary">
                                    <div class="card-header bg-primary text-white">
                                        <h6 class="mb-0"><i class="fas fa-calculator me-2"></i>Rumus yang Digunakan: Indirect Calorimetry (IC)</h6>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-2"><strong>Rumus Perhitungan:</strong></p>
                                        <div class="alert alert-info mb-3">
                                            <code class="fs-6">BMR = Nilai dari Indirect Calorimetry (pengukuran langsung)</code>
                                        </div>
                                        <p class="mb-2"><strong>Detail Perhitungan:</strong></p>
                                        <ul class="mb-0">
                                            <li>Indirect Calorimetry adalah metode standar emas (gold standard) untuk mengukur BMR</li>
                                            <li>Nilai BMR diperoleh langsung dari pengukuran konsumsi oksigen dan produksi karbon dioksida</li>
                                            <li><strong>TEE</strong> = BMR Ã— Faktor Aktivitas Ã— Faktor Stres</li>
                                            <li>Faktor Stres: 1.1 untuk kondisi sehat, atau sesuai kondisi klinis jika sakit</li>
                                            <li>Tambahan untuk menyusui: +330 kcal (0-6 bulan) atau +400 kcal (7-12 bulan) + 18g protein</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="card border-secondary">
                                    <div class="card-header bg-secondary text-white">
                                        <h6 class="mb-0"><i class="fas fa-book me-2"></i>Referensi</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <strong>Indirect Calorimetry</strong>
                                            <p class="mb-1 text-muted small">Metode standar emas untuk pengukuran resting energy expenditure</p>
                                            <p class="mb-0 text-muted small">Mengukur konsumsi oksigen (VOâ‚‚) dan produksi karbon dioksida (VCOâ‚‚)</p>
                                        </div>
                                        <hr>
                                        <div class="mb-0">
                                            <strong>Angka Kecukupan Gizi (AKG) Indonesia 2019</strong>
                                            <p class="mb-1 text-muted small">Kementerian Kesehatan Republik Indonesia</p>
                                            <p class="mb-0 text-muted small">Standar resmi untuk penambahan kebutuhan gizi ibu menyusui</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                } else if (calculationTheory === 'theory_mifflin') {
                    referenceHTML = `
                        <div class="row">
                            <div class="col-md-12 mb-4">
                                <div class="card border-primary">
                                    <div class="card-header bg-primary text-white">
                                        <h6 class="mb-0"><i class="fas fa-calculator me-2"></i>Rumus yang Digunakan: Mifflin-St Jeor</h6>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-2"><strong>Rumus Perhitungan BMR:</strong></p>
                                        <div class="alert alert-info mb-3">
                                            <code class="fs-6">BMR = (10 Ã— Berat Badan(kg)) + (6.25 Ã— Tinggi Badan(cm)) - (5 Ã— Usia(tahun)) - 161</code>
                                        </div>
                                        <p class="mb-2"><strong>Detail Perhitungan:</strong></p>
                                        <ul class="mb-0">
                                            <li>Rumus ini dikembangkan pada tahun 1990 dan lebih akurat dibanding Harris-Benedict</li>
                                            <li>Khusus untuk wanita: dikurangi 161</li>
                                            <li><strong>TEE</strong> = BMR Ã— Faktor Aktivitas Ã— Faktor Stres</li>
                                            <li>Faktor Stres: 1.1 untuk kondisi sehat, atau sesuai kondisi klinis jika sakit</li>
                                            <li>Tambahan untuk menyusui: +330 kcal (0-6 bulan) atau +400 kcal (7-12 bulan) + 18g protein</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="card border-secondary">
                                    <div class="card-header bg-secondary text-white">
                                        <h6 class="mb-0"><i class="fas fa-book me-2"></i>Referensi</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <strong>Mifflin-St Jeor Equation (1990)</strong>
                                            <p class="mb-1 text-muted small">Mifflin, M. D., St Jeor, S. T., Hill, L. A., Scott, B. J., Daugherty, S. A., & Koh, Y. O.</p>
                                            <p class="mb-1 text-muted small">A new predictive equation for resting energy expenditure in healthy individuals.</p>
                                            <p class="mb-0 text-muted small"><em>American Journal of Clinical Nutrition, 51(2), 241-247.</em></p>
                                        </div>
                                        <hr>
                                        <div class="mb-0">
                                            <strong>Angka Kecukupan Gizi (AKG) Indonesia 2019</strong>
                                            <p class="mb-1 text-muted small">Kementerian Kesehatan Republik Indonesia</p>
                                            <p class="mb-0 text-muted small">Standar resmi untuk penambahan kebutuhan gizi ibu menyusui</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                } else if (calculationTheory === 'theory_who') {
                    let ageRangeText = '';
                    if (age >= 18 && age < 30) {
                        ageRangeText = '18-30 tahun: BMR = (14.7 Ã— Berat Badan(kg)) + 496';
                    } else if (age >= 30 && age < 60) {
                        ageRangeText = '30-60 tahun: BMR = (8.7 Ã— Berat Badan(kg)) + 829';
                    } else {
                        ageRangeText = '>60 tahun: BMR = (10.5 Ã— Berat Badan(kg)) + 596';
                    }
                    referenceHTML = `
                        <div class="row">
                            <div class="col-md-12 mb-4">
                                <div class="card border-primary">
                                    <div class="card-header bg-primary text-white">
                                        <h6 class="mb-0"><i class="fas fa-calculator me-2"></i>Rumus yang Digunakan: WHO/FAO/UNU</h6>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-2"><strong>Rumus Perhitungan BMR (berdasarkan usia):</strong></p>
                                        <div class="alert alert-info mb-3">
                                            <code class="fs-6">${ageRangeText}</code>
                                        </div>
                                        <p class="mb-2"><strong>Detail Perhitungan:</strong></p>
                                        <ul class="mb-0">
                                            <li>Rumus ini dikembangkan oleh WHO/FAO/UNU berdasarkan penelitian internasional</li>
                                            <li>Digunakan sebagai dasar perhitungan AKG Indonesia</li>
                                            <li>Formula berbeda untuk setiap kelompok usia</li>
                                            <li><strong>TEE</strong> = BMR Ã— Faktor Aktivitas Ã— Faktor Stres</li>
                                            <li>Faktor Stres: 1.1 untuk kondisi sehat, atau sesuai kondisi klinis jika sakit</li>
                                            <li>Tambahan untuk menyusui: +330 kcal (0-6 bulan) atau +400 kcal (7-12 bulan) + 18g protein</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="card border-secondary">
                                    <div class="card-header bg-secondary text-white">
                                        <h6 class="mb-0"><i class="fas fa-book me-2"></i>Referensi</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <strong>WHO/FAO/UNU Equations</strong>
                                            <p class="mb-1 text-muted small">World Health Organization, Food and Agriculture Organization, United Nations University</p>
                                            <p class="mb-0 text-muted small"><em>Human energy requirements. FAO Food and Nutrition Technical Report Series No. 1. Rome, 2001.</em></p>
                                        </div>
                                        <hr>
                                        <div class="mb-0">
                                            <strong>Angka Kecukupan Gizi (AKG) Indonesia 2019</strong>
                                            <p class="mb-1 text-muted small">Kementerian Kesehatan Republik Indonesia</p>
                                            <p class="mb-0 text-muted small">Standar resmi untuk penambahan kebutuhan gizi ibu menyusui</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                } else if (calculationTheory === 'theory_harris') {
                    referenceHTML = `
                        <div class="row">
                            <div class="col-md-12 mb-4">
                                <div class="card border-primary">
                                    <div class="card-header bg-primary text-white">
                                        <h6 class="mb-0"><i class="fas fa-calculator me-2"></i>Rumus yang Digunakan: Harris-Benedict</h6>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-2"><strong>Rumus Perhitungan BMR:</strong></p>
                                        <div class="alert alert-info mb-3">
                                            <code class="fs-6">BMR = 655.1 + (9.563 Ã— Berat Badan(kg)) + (1.850 Ã— Tinggi Badan(cm)) - (4.676 Ã— Usia(tahun))</code>
                                        </div>
                                        <p class="mb-2"><strong>Detail Perhitungan:</strong></p>
                                        <ul class="mb-0">
                                            <li>Rumus klasik yang dikembangkan pada tahun 1919</li>
                                            <li>Salah satu rumus BMR yang paling banyak digunakan</li>
                                            <li>Khusus untuk wanita: konstanta 655.1</li>
                                            <li><strong>TEE</strong> = BMR Ã— Faktor Aktivitas Ã— Faktor Stres</li>
                                            <li>Faktor Stres: 1.1 untuk kondisi sehat, atau sesuai kondisi klinis jika sakit</li>
                                            <li>Tambahan untuk menyusui: +330 kcal (0-6 bulan) atau +400 kcal (7-12 bulan) + 18g protein</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="card border-secondary">
                                    <div class="card-header bg-secondary text-white">
                                        <h6 class="mb-0"><i class="fas fa-book me-2"></i>Referensi</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <strong>Harris-Benedict Equation (1919)</strong>
                                            <p class="mb-1 text-muted small">Harris, J. A., & Benedict, F. G.</p>
                                            <p class="mb-1 text-muted small">A biometric study of human basal metabolism.</p>
                                            <p class="mb-0 text-muted small"><em>Proceedings of the National Academy of Sciences, 4(12), 370-373.</em></p>
                                        </div>
                                        <hr>
                                        <div class="mb-0">
                                            <strong>Angka Kecukupan Gizi (AKG) Indonesia 2019</strong>
                                            <p class="mb-1 text-muted small">Kementerian Kesehatan Republik Indonesia</p>
                                            <p class="mb-0 text-muted small">Standar resmi untuk penambahan kebutuhan gizi ibu menyusui</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                }

                referenceContent.innerHTML = referenceHTML;
                referenceSection.style.display = 'block';
            }

            const weightGainSection = document.getElementById('weightGainSection');
            const trimesterNutritionSection = document.getElementById('trimesterNutritionSection');
            const breastfeedingNutritionSection = document.getElementById('breastfeedingNutritionSection');
            if (weightGainSection) weightGainSection.style.display = 'none';
            // trimesterNutritionSection dihapus sesuai permintaan user
            if (breastfeedingNutritionSection) breastfeedingNutritionSection.style.display = 'block';
        }

        // Calculate and display micronutrients
        displayMicronutrients(status, trimester || null, babyAgeMonths || null);

        // Get stress condition and health status for tips and avoid foods
        let stressConditionForTips = '';
        let isSickForTips = false;
        if (status === 'pregnant') {
            const healthConditionEl = document.getElementById('health_condition');
            const stressConditionEl = document.getElementById('stress_condition');
            isSickForTips = healthConditionEl ? healthConditionEl.value === 'sick' : false;
            stressConditionForTips = stressConditionEl ? stressConditionEl.value : '';
        } else if (status === 'breastfeeding') {
            const healthConditionBFEl = document.getElementById('health_condition_bf');
            const stressConditionBFEl = document.getElementById('stress_condition_bf');
            isSickForTips = healthConditionBFEl ? healthConditionBFEl.value === 'sick' : false;
            stressConditionForTips = stressConditionBFEl ? stressConditionBFEl.value : '';
        }

        // Generate and display tips
        displayTips(bmi, bmiStatus, status, trimester || null, stressConditionForTips, isSickForTips);

        // Display makanan yang dihindari
        displayAvoidFoods(status, stressConditionForTips, isSickForTips);

        // Show results
        const resultsArea = document.getElementById('resultsArea');
        if (resultsArea) {
            resultsArea.style.display = 'block';
            // Scroll dengan offset untuk spacing yang lebih baik
            setTimeout(() => {
                const offset = 20;
                const elementPosition = resultsArea.getBoundingClientRect().top;
                const offsetPosition = elementPosition + window.pageYOffset - offset;
                window.scrollTo({
                    top: offsetPosition,
                    behavior: 'smooth'
                });
            }, 100);
        }

    } catch (error) {
        console.error('Error calculating nutrition:', error);
        alert('Terjadi kesalahan saat menghitung. Silakan coba lagi.\nError: ' + error.message);
    } finally {
        // Hide loading
        const loadingSpinner = document.getElementById('loadingSpinner');
        const calculateBtn = document.getElementById('calculateBtn');
        if (loadingSpinner) loadingSpinner.classList.remove('active');
        if (calculateBtn) calculateBtn.disabled = false;
    }
}

function displayMicronutrients(status, trimester, babyAgeMonths) {
    const section = document.getElementById('micronutrientSection');
    const content = document.getElementById('micronutrientContent');

    if (!section || !content) return;

    let micronutrients = {};
    if (status === 'pregnant' && trimester) {
        micronutrients = calculatePregnantMicronutrients(trimester);
    } else if (status === 'breastfeeding') {
        micronutrients = calculateBreastfeedingMicronutrients(babyAgeMonths);
    }

    if (Object.keys(micronutrients).length > 0) {
        let html = '<div class="micronutrient-grid">';
        for (const [nutrient, value] of Object.entries(micronutrients)) {
            html += `
                <div class="micronutrient-item">
                    <strong>${nutrient}</strong>
                    <span class="value">${value}</span>
                </div>
            `;
        }
        html += '</div>';
        content.innerHTML = html;
        section.style.display = 'block';
    } else {
        section.style.display = 'none';
    }
}

function displayTips(bmi, bmiStatus, status, trimester, stressCondition = '', isSick = false) {
    const section = document.getElementById('tipsSection');
    const content = document.getElementById('tipsContent');

    if (!section || !content) return;

    const tips = generateTips(bmi, bmiStatus, status, trimester, stressCondition, isSick);

    if (tips.length > 0) {
        let html = '<ul>';
        tips.forEach(tip => {
            html += `<li>${tip}</li>`;
        });
        html += '</ul>';
        content.innerHTML = html;
        section.style.display = 'block';
    } else {
        section.style.display = 'none';
    }
}

}); // End of DOMContentLoaded

// Function to extract data from results for table format (global scope)
function extractResultsData() {
    const data = {
        header: {
            title: document.getElementById('resultStatus')?.textContent || '',
            method: document.getElementById('calculationMethod')?.textContent || '',
            stressFactor: document.getElementById('stressFactorInfo')?.textContent || '',
            proteinFactor: document.getElementById('proteinFactorInfo')?.textContent || '',
            date: document.getElementById('resultDate')?.textContent || ''
        },
        bmi: {},
        bmrTee: {},
        weightGain: {},
        nutrition: [],
        micronutrients: [],
        tips: [],
        avoidFoods: []
    };

    // Extract BMI data
    const bmiValue = document.querySelector('#bmiValue')?.textContent;
    const idealWeight = document.querySelector('#idealWeightValue')?.textContent;
    const bmiStatus = document.querySelector('#bmiStatus')?.textContent;
    const ageValue = document.querySelector('#ageValue')?.textContent;
    const heightValue = document.querySelector('#heightValue')?.textContent;
    if (bmiValue) {
        data.bmi = { 
            value: bmiValue, 
            idealWeight: idealWeight, 
            status: bmiStatus,
            age: ageValue || '',
            height: heightValue || ''
        };
    }

    // Extract BMR and TEE data
    const idealWeightForBMR = document.querySelector('#idealWeightForBMR')?.textContent;
    const bmrValue = document.querySelector('#bmrValue')?.textContent;
    const teeValue = document.querySelector('#teeValue')?.textContent;
    const trimesterCaloriesValue = document.querySelector('#trimesterCaloriesValue')?.textContent;
    if (bmrValue || teeValue) {
        data.bmrTee = {
            idealWeight: idealWeightForBMR || '',
            bmr: bmrValue || '',
            tee: teeValue || '',
            trimesterCalories: trimesterCaloriesValue || ''
        };
    }

    // Extract weight gain data
    const totalWeightGain = document.querySelector('#totalWeightGainValue')?.textContent;
    const weightGainRows = document.querySelectorAll('#trimesterWeightGainBody tr, #monthWeightGainBody tr');
    const weightGainData = [];
    weightGainRows.forEach(row => {
        const cells = row.querySelectorAll('td');
        if (cells.length >= 3) {
            weightGainData.push({
                period: cells[0]?.textContent?.trim() || '',
                perWeek: cells[1]?.textContent?.trim() || '',
                total: cells[2]?.textContent?.trim() || ''
            });
        }
    });
    if (totalWeightGain || weightGainData.length > 0) {
        data.weightGain = { total: totalWeightGain, details: weightGainData };
    }

    // Extract trimester/month nutrition
    const trimesterCards = document.querySelectorAll('.trimester-card, .month-card');
    trimesterCards.forEach(card => {
        const title = card.querySelector('h6')?.textContent?.trim() || '';
        const nutritionValues = card.querySelectorAll('.nutrition-value');
        const calories = nutritionValues[0]?.textContent?.trim() || '';
        const protein = nutritionValues[1]?.textContent?.trim() || '';
        const fat = nutritionValues[2]?.textContent?.trim() || '';
        const carb = nutritionValues[3]?.textContent?.trim() || '';
        if (title) {
            data.nutrition.push({ title, calories, protein, fat, carb });
        }
    });

    // Jika tidak ada data nutrition dan status adalah ibu hamil, gunakan data yang sudah disimpan
    if (data.nutrition.length === 0 && data.header.title && data.header.title.includes('Ibu Hamil')) {
        if (window.currentTrimesterNutritionData) {
            const nutrition = window.currentTrimesterNutritionData;
            const trimesterName = nutrition.trimester === 1 ? '1' : nutrition.trimester === 2 ? '2' : '3';
            
            data.nutrition.push({
                title: `Trimester ${trimesterName}`,
                calories: nutrition.calories + ' kcal',
                protein: nutrition.protein + ' g',
                fat: nutrition.fat + ' g',
                carb: nutrition.carbohydrate + ' g'
            });
        } else {
            // Fallback: ekstrak dari HTML jika data tidak tersedia
            const trimesterCaloriesValue = document.querySelector('#trimesterCaloriesValue')?.textContent;
            const trimesterCaloriesFormula = document.querySelector('#trimesterCaloriesFormula')?.textContent;
            
            if (trimesterCaloriesValue) {
                let trimesterName = '1';
                if (trimesterCaloriesFormula) {
                    const trimesterMatch = trimesterCaloriesFormula.match(/Trimester (\d+)/);
                    if (trimesterMatch) {
                        trimesterName = trimesterMatch[1];
                    }
                }
                
                const caloriesMatch = trimesterCaloriesValue.match(/(\d+)\s*kcal/);
                const calories = caloriesMatch ? caloriesMatch[1] + ' kcal' : trimesterCaloriesValue;
                const totalCalories = parseInt(caloriesMatch ? caloriesMatch[1] : 0);
                
                if (totalCalories > 0) {
                    // Gunakan distribusi yang sama dengan calculatePregnantNutrition
                    // Protein: dari getProteinRequirement (estimasi ~1.1g/kg untuk trimester 1, lebih tinggi untuk trimester 2-3)
                    // Fat: 27.5% dari total kalori
                    // Carb: sisa setelah protein dan fat
                    const fat = Math.round(totalCalories * 0.275 / 9);
                    // Estimasi protein: ~70-90g untuk ibu hamil (tergantung berat badan)
                    const estimatedProtein = Math.round(totalCalories * 0.18 / 4); // ~18% dari kalori
                    const carb = Math.round((totalCalories - (estimatedProtein * 4) - (fat * 9)) / 4);
                    
                    data.nutrition.push({
                        title: `Trimester ${trimesterName}`,
                        calories: calories,
                        protein: estimatedProtein + ' g',
                        fat: fat + ' g',
                        carb: carb + ' g'
                    });
                }
            }
        }
    }

    // Extract micronutrients (vitamin & mineral)
    const micronutrientContent = document.querySelector('#micronutrientContent');
    if (micronutrientContent) {
        const micronutrientData = [];
        // Extract from micronutrient-item structure
        const micronutrientItems = micronutrientContent.querySelectorAll('.micronutrient-item');
        micronutrientItems.forEach(item => {
            const nameEl = item.querySelector('strong');
            const valueEl = item.querySelector('.value, span');
            const name = nameEl?.textContent?.trim() || '';
            const value = valueEl?.textContent?.trim() || '';
            if (name && value) {
                micronutrientData.push({ name, value });
            }
        });
        // If no items found, try alternative structure
        if (micronutrientData.length === 0) {
            const allDivs = micronutrientContent.querySelectorAll('div');
            allDivs.forEach(div => {
                const text = div.textContent?.trim() || '';
                // Look for pattern like "Asam Folat (B9) 600 mcg"
                const match = text.match(/^([^0-9]+?)\s+([0-9]+\s*[a-zA-Z]+)/);
                if (match) {
                    const name = match[1].trim();
                    const value = match[2].trim();
                    if (!micronutrientData.find(m => m.name === name)) {
                        micronutrientData.push({ name, value });
                    }
                }
            });
        }
        if (micronutrientData.length > 0) {
            data.micronutrients = micronutrientData;
        }
    }

    // Extract tips & recommendations
    const tipsContent = document.querySelector('#tipsContent');
    if (tipsContent) {
        const tipsList = tipsContent.querySelectorAll('li, p, .tip-item');
        const tipsData = [];
        tipsList.forEach(tip => {
            const tipText = tip.textContent?.trim() || '';
            if (tipText && tipText.length > 10) { // Filter out empty or very short tips
                tipsData.push(tipText);
            }
        });
        if (tipsData.length > 0) {
            data.tips = tipsData;
        }
    }

    // Extract avoid foods
    const avoidFoodsContent = document.querySelector('#avoidFoodsContent');
    if (avoidFoodsContent) {
        const avoidFoodsData = [];
        // Look for card structure with card-header (category) and card-body (items)
        const cards = avoidFoodsContent.querySelectorAll('.card');
        cards.forEach(card => {
            const categoryHeader = card.querySelector('.card-header');
            const categoryTitleEl = categoryHeader?.querySelector('strong, h6, .font-weight-bold');
            const categoryTitle = categoryTitleEl?.textContent?.trim() || 
                                 categoryHeader?.textContent?.trim() || '';
            // Clean category title (remove icons and extra text)
            const cleanCategoryTitle = categoryTitle.replace(/<[^>]*>/g, '')
                                                     .replace(/[🔴⚠️❌]/g, '')
                                                     .replace(/^.*?([A-Za-z].*)/, '$1')
                                                     .trim();
            
            const cardBody = card.querySelector('.card-body');
            const items = cardBody ? cardBody.querySelectorAll('li, ul li') : [];
            const foodItems = [];
            items.forEach(item => {
                const itemText = item.textContent?.trim() || '';
                if (itemText && itemText.length > 3) {
                    foodItems.push(itemText);
                }
            });
            if (cleanCategoryTitle && foodItems.length > 0) {
                avoidFoodsData.push({ category: cleanCategoryTitle, items: foodItems });
            }
        });
        if (avoidFoodsData.length > 0) {
            data.avoidFoods = avoidFoodsData;
        }
    }

    return data;
}

// Download PDF (global, called from onclick) - Table Format
window.downloadPDF = function() {
    const { jsPDF } = window.jspdf;
    const element = document.getElementById('printableContent');

    if (!element) {
        alert('Konten tidak ditemukan. Silakan hitung terlebih dahulu.');
        return;
    }

    try {
        const data = extractResultsData();
        const pdf = new jsPDF('p', 'mm', 'a4');

        // A4 dimensions in mm - Professional margin
        const pdfWidth = 210;
        const pdfHeight = 297;
        const pdfMargin = 15; // Professional margin
        const contentWidth = pdfWidth - (pdfMargin * 2);

        let yPos = pdfMargin;
        const lineHeight = 6;
        const sectionSpacing = 8;

        // Website Theme Color Scheme - Purple Gradient
        const primaryPurple = [102, 126, 234]; // #667eea - Primary purple-blue
        const secondaryPurple = [118, 75, 162]; // #764ba2 - Secondary purple
        const lightGray = [248, 249, 250]; // #f8f9fa - Light gray background
        const white = [255, 255, 255]; // White
        const textColor = [73, 80, 87]; // #495057 - Dark text
        const secondaryText = [108, 117, 125]; // #6c757d - Gray text
        const borderGray = [222, 226, 230]; // #dee2e6 - Border gray
        const accentColor = [40, 167, 69]; // Green
        const warningColor = [220, 53, 69]; // Red

        // Header function for repeating on each page
        const addRepeatingHeader = function(pdf, pageNumber, margin, width, headerData) {
            if (pageNumber > 1) {
                pdf.setPage(pageNumber);
                const headerY = margin;
                const headerHeight = 12;
                
                // Header background - gradient purple
                pdf.setFillColor(primaryPurple[0], primaryPurple[1], primaryPurple[2]);
                pdf.rect(margin, headerY, width * 0.6, headerHeight, 'F');
                pdf.setFillColor(secondaryPurple[0], secondaryPurple[1], secondaryPurple[2]);
                pdf.rect(margin + width * 0.6, headerY, width * 0.4, headerHeight, 'F');
                
                // Header text
                pdf.setTextColor(white[0], white[1], white[2]);
                pdf.setFontSize(14);
                pdf.setFont(undefined, 'bold');
                pdf.text('Gizi Pro', margin + 10, headerY + 7);
                
                // Date in header
                if (headerData.date) {
                    pdf.setFontSize(7);
                    pdf.setFont(undefined, 'normal');
                    pdf.setTextColor(255, 255, 255);
                    pdf.text('Tanggal: ' + headerData.date, margin + width - 5, headerY + 7, { align: 'right' });
                }
                
                // Divider line
                pdf.setDrawColor(primaryPurple[0], primaryPurple[1], primaryPurple[2]);
                pdf.setLineWidth(0.5);
                pdf.line(margin, headerY + headerHeight, margin + width, headerY + headerHeight);
                
                // Reset text color
                pdf.setTextColor(0, 0, 0);
                
                return headerY + headerHeight + 5;
            }
            return margin;
        };

        // Website Theme Header - Purple Gradient Background
        const headerHeight = 28;
        // Gradient effect with two colors
        pdf.setFillColor(primaryPurple[0], primaryPurple[1], primaryPurple[2]);
        pdf.rect(pdfMargin, yPos, contentWidth * 0.6, headerHeight, 'F');
        pdf.setFillColor(secondaryPurple[0], secondaryPurple[1], secondaryPurple[2]);
        pdf.rect(pdfMargin + contentWidth * 0.6, yPos, contentWidth * 0.4, headerHeight, 'F');
        
        // Main title "Gizi Pro" - Bold and Large
        pdf.setTextColor(white[0], white[1], white[2]);
        pdf.setFontSize(30);
        pdf.setFont(undefined, 'bold');
        pdf.text('Gizi Pro', pdfMargin + 10, yPos + 12);
        
        yPos += headerHeight + 8;

        // Subtitle section with light gray background
        if (data.header.title) {
            pdf.setFillColor(lightGray[0], lightGray[1], lightGray[2]);
            pdf.rect(pdfMargin, yPos, contentWidth, 8, 'F');
            
            pdf.setTextColor(primaryPurple[0], primaryPurple[1], primaryPurple[2]);
            pdf.setFontSize(12);
            pdf.setFont(undefined, 'bold');
            pdf.text(data.header.title, pdfMargin + 5, yPos + 5.5);
            yPos += 10;
        }
        
        // Method and date in white background box
        pdf.setFillColor(white[0], white[1], white[2]);
        pdf.setDrawColor(borderGray[0], borderGray[1], borderGray[2]);
        pdf.setLineWidth(0.5);
        pdf.rect(pdfMargin, yPos, contentWidth, 7, 'FD');
        
        pdf.setFontSize(10);
        pdf.setFont(undefined, 'normal');
        pdf.setTextColor(textColor[0], textColor[1], textColor[2]);
        if (data.header.method) {
            pdf.text(data.header.method, pdfMargin + 5, yPos + 4.5);
        }
        
        if (data.header.date) {
            pdf.setFontSize(9);
            pdf.setTextColor(secondaryText[0], secondaryText[1], secondaryText[2]);
            pdf.text('Tanggal: ' + data.header.date, pdfMargin + contentWidth - 5, yPos + 4.5, { align: 'right' });
        }
        yPos += 9;
        
        // Additional info if available
        if (data.header.stressFactor || data.header.proteinFactor) {
            pdf.setFontSize(9);
            pdf.setFont(undefined, 'normal');
            pdf.setTextColor(secondaryText[0], secondaryText[1], secondaryText[2]);
            if (data.header.stressFactor) {
                pdf.text(data.header.stressFactor, pdfMargin + 5, yPos);
                yPos += lineHeight;
            }
            if (data.header.proteinFactor) {
                pdf.text(data.header.proteinFactor, pdfMargin + 5, yPos);
                yPos += lineHeight;
            }
            yPos += 3;
        }
        
        // Divider line with purple accent
        pdf.setDrawColor(primaryPurple[0], primaryPurple[1], primaryPurple[2]);
        pdf.setLineWidth(1);
        pdf.line(pdfMargin, yPos, pdfMargin + contentWidth, yPos);
        yPos += sectionSpacing;

        // BMI Table
        if (data.bmi.value) {
            // Section title with background
            pdf.setFillColor(primaryPurple[0], primaryPurple[1], primaryPurple[2]);
            pdf.rect(pdfMargin, yPos, contentWidth, 8, 'F');
            // Left border accent
            pdf.setFillColor(secondaryPurple[0], secondaryPurple[1], secondaryPurple[2]);
            pdf.rect(pdfMargin, yPos, 4, 8, 'F');
            
            pdf.setTextColor(white[0], white[1], white[2]);
            pdf.setFontSize(12);
            pdf.setFont(undefined, 'bold');
            // Tentukan label berdasarkan status (hamil atau menyusui)
            const bmiSectionTitle = (data.header.title && data.header.title.includes('Ibu Menyusui')) 
                ? 'Status Gizi' 
                : 'Status Gizi Sebelum Hamil';
            pdf.text(bmiSectionTitle, pdfMargin + 8, yPos + 6);
            yPos += 10;

            pdf.setFontSize(9);
            pdf.setFont(undefined, 'normal');
            pdf.setTextColor(0, 0, 0);
            const bmiTable = [
                ['IMT (Indeks Massa Tubuh)', data.bmi.value || '-'],
                ['Berat Badan Ideal', data.bmi.idealWeight || '-'],
                ['Status Gizi', data.bmi.status || '-']
            ];

            pdf.autoTable({
                startY: yPos,
                head: false,
                body: bmiTable,
                theme: 'striped',
                alternateRowStyles: { fillColor: [248, 249, 250] },
                bodyStyles: { 
                    textColor: [33, 37, 41],
                    fontSize: 9,
                    cellPadding: 3.5,
                    lineColor: [220, 220, 220]
                },
                columnStyles: {
                    0: { 
                        cellWidth: contentWidth * 0.60, 
                        fontStyle: 'bold',
                        fillColor: [245, 247, 250],
                        textColor: [33, 37, 41]
                    },
                    1: { 
                        cellWidth: contentWidth * 0.40,
                        halign: 'right',
                        textColor: [33, 37, 41]
                    }
                },
                margin: { left: pdfMargin, right: pdfMargin },
                styles: { 
                    lineWidth: 0.2,
                    lineColor: [220, 220, 220]
                }
            });
            yPos = pdf.lastAutoTable.finalY + sectionSpacing;
        }

        // BMR and TEE Table - Perhitungan
        if (data.bmrTee && (data.bmrTee.bmr || data.bmrTee.tee)) {
            // Section title with purple background and left border accent
            pdf.setFillColor(primaryPurple[0], primaryPurple[1], primaryPurple[2]);
            pdf.rect(pdfMargin, yPos, contentWidth, 7, 'F');
            // Left border accent
            pdf.setFillColor(secondaryPurple[0], secondaryPurple[1], secondaryPurple[2]);
            pdf.rect(pdfMargin, yPos, 4, 7, 'F');
            
            pdf.setTextColor(white[0], white[1], white[2]);
            pdf.setFontSize(11);
            pdf.setFont(undefined, 'bold');
            pdf.text('Perhitungan', pdfMargin + 8, yPos + 5);
            yPos += 9;

            // Create table with 4 columns: Label, empty, Value, Unit
            const bmrTeeTable = [];
            if (data.bmrTee.idealWeight) {
                const parts = (data.bmrTee.idealWeight || '').split(' ');
                // Tentukan label berdasarkan status (hamil atau menyusui)
                const idealWeightLabel = (data.header.title && data.header.title.includes('Ibu Menyusui')) 
                    ? 'Berat Badan Ideal Ibu Menyusui' 
                    : 'Berat Badan Ideal Ibu Hamil';
                bmrTeeTable.push([idealWeightLabel, '', parts[0] || '-', parts[1] || 'kg']);
            }
            if (data.bmrTee.bmr) {
                const parts = (data.bmrTee.bmr || '').split(' ');
                bmrTeeTable.push(['BMR (Basal Metabolic Rate)', '', parts[0] || '-', parts[1] || 'kkal']);
            }
            if (data.bmrTee.tee) {
                const parts = (data.bmrTee.tee || '').split(' ');
                bmrTeeTable.push(['TEE (Total Energy Expenditure)', '', parts[0] || '-', parts[1] || 'kkal']);
            }
            // Kebutuhan Kalori Trimester Saat Ini hanya untuk ibu hamil, tidak untuk ibu menyusui
            if (data.bmrTee.trimesterCalories && data.header.title && data.header.title.includes('Ibu Hamil')) {
                const parts = (data.bmrTee.trimesterCalories || '').split(' ');
                bmrTeeTable.push(['Kebutuhan Kalori Trimester Saat Ini', '', parts[0] || '-', parts[1] || 'kkal']);
            }

            if (bmrTeeTable.length > 0) {
                pdf.autoTable({
                    startY: yPos,
                    head: [['', '', 'Angka', 'Satuan']],
                    body: bmrTeeTable,
                    theme: 'striped',
                    headStyles: { 
                        fillColor: [primaryPurple[0], primaryPurple[1], primaryPurple[2]], 
                        textColor: [white[0], white[1], white[2]], 
                        fontStyle: 'bold',
                        fontSize: 9,
                        cellPadding: 3,
                        halign: 'center'
                    },
                    alternateRowStyles: { fillColor: [lightGray[0], lightGray[1], lightGray[2]] },
                    bodyStyles: { 
                        textColor: textColor,
                        fontSize: 9,
                        cellPadding: 3,
                        lineColor: [200, 200, 200]
                    },
                    columnStyles: {
                        0: { 
                            cellWidth: contentWidth * 0.50, 
                            fontStyle: 'bold',
                            textColor: textColor
                        },
                        1: { cellWidth: contentWidth * 0.10 },
                        2: { 
                            cellWidth: contentWidth * 0.20,
                            halign: 'center',
                            fontStyle: 'bold',
                            textColor: textColor
                        },
                        3: { 
                            cellWidth: contentWidth * 0.20,
                            halign: 'center',
                            textColor: secondaryText
                        }
                    },
                    margin: { left: pdfMargin, right: pdfMargin },
                    styles: { 
                        lineWidth: 0.3,
                        lineColor: [150, 150, 150]
                    }
                });
                yPos = pdf.lastAutoTable.finalY + sectionSpacing;
            }
        }

        // Weight Gain Table - Hanya untuk ibu hamil, tidak untuk ibu menyusui
        if ((data.header.title && !data.header.title.includes('Ibu Menyusui')) && 
            (data.weightGain.total || (data.weightGain.details && data.weightGain.details.length > 0))) {
            // Check if we need a new page
            if (yPos > pdfHeight - 60) {
                yPos = addRepeatingHeader(pdf, pdf.addPage(), pdfMargin, contentWidth, data.header);
            }
            
            // Section title with purple background and left border accent
            pdf.setFillColor(primaryPurple[0], primaryPurple[1], primaryPurple[2]);
            pdf.rect(pdfMargin, yPos, contentWidth, 7, 'F');
            // Left border accent
            pdf.setFillColor(secondaryPurple[0], secondaryPurple[1], secondaryPurple[2]);
            pdf.rect(pdfMargin, yPos, 4, 7, 'F');
            
            pdf.setTextColor(white[0], white[1], white[2]);
            pdf.setFontSize(11);
            pdf.setFont(undefined, 'bold');
            pdf.text('Rekomendasi Kenaikan Berat Badan Selama Kehamilan', pdfMargin + 8, yPos + 5);
            yPos += 9;

            if (data.weightGain.total) {
                // Extract range if available (format: "11.5 - 16 kg")
                const totalText = data.weightGain.total || '-';
                const totalTable = [
                    ['Total Kenaikan Berat Badan yang Direkomendasikan:', '', totalText, '']
                ];

                pdf.autoTable({
                    startY: yPos,
                    head: false,
                    body: totalTable,
                    theme: 'striped',
                    alternateRowStyles: { fillColor: [lightGray[0], lightGray[1], lightGray[2]] },
                    bodyStyles: { 
                        textColor: textColor,
                        fontSize: 9,
                        cellPadding: 3
                    },
                    columnStyles: {
                        0: { 
                            cellWidth: contentWidth * 0.50, 
                            fontStyle: 'bold',
                            textColor: textColor
                        },
                        1: { cellWidth: contentWidth * 0.10 },
                        2: { 
                            cellWidth: contentWidth * 0.30,
                            halign: 'center',
                            fontStyle: 'bold',
                            textColor: textColor
                        },
                        3: { cellWidth: contentWidth * 0.10 }
                    },
                    margin: { left: pdfMargin, right: pdfMargin },
                    styles: { 
                        lineWidth: 0.3,
                        lineColor: [150, 150, 150]
                    }
                });
                yPos = pdf.lastAutoTable.finalY + sectionSpacing;
            }

            if (data.weightGain.details && data.weightGain.details.length > 0) {
                const detailTable = data.weightGain.details.map(d => [
                    d.period || '-',
                    d.perWeek || '-',
                    d.total || '-'
                ]);

                pdf.autoTable({
                    startY: yPos,
                    head: [['Periode', 'Kenaikan per Minggu', 'Total Kenaikan']],
                    body: detailTable,
                    theme: 'striped',
                headStyles: { 
                    fillColor: [primaryPurple[0], primaryPurple[1], primaryPurple[2]], 
                    textColor: [white[0], white[1], white[2]], 
                    fontStyle: 'bold',
                    fontSize: 9,
                    cellPadding: 3,
                    halign: 'center'
                },
                alternateRowStyles: { fillColor: [lightGray[0], lightGray[1], lightGray[2]] },
                    bodyStyles: { 
                        textColor: textColor,
                        fontSize: 8.5,
                        cellPadding: 3,
                        lineColor: [200, 200, 200],
                        halign: 'center'
                    },
                    columnStyles: {
                        0: { 
                            cellWidth: contentWidth * 0.40, 
                            fontStyle: 'bold',
                            textColor: textColor
                        },
                        1: { 
                            cellWidth: contentWidth * 0.30,
                            halign: 'center',
                            textColor: textColor
                        },
                        2: { 
                            cellWidth: contentWidth * 0.30,
                            halign: 'center',
                            fontStyle: 'bold',
                            textColor: textColor
                        }
                    },
                    margin: { left: pdfMargin, right: pdfMargin },
                    styles: { 
                        lineWidth: 0.3,
                        lineColor: [150, 150, 150]
                    },
                    didDrawPage: function(tableData) {
                        addRepeatingHeader(pdf, tableData.pageNumber, pdfMargin, contentWidth, data.header);
                    }
                });
                yPos = pdf.lastAutoTable.finalY + sectionSpacing;
            }
        }

        // Nutrition Table
        if (data.nutrition.length > 0) {
            // Check if we need a new page
            if (yPos > pdfHeight - 60) {
                yPos = addRepeatingHeader(pdf, pdf.addPage(), pdfMargin, contentWidth, data.header);
            }
            
            // Section title with purple background and left border accent
            pdf.setFillColor(primaryPurple[0], primaryPurple[1], primaryPurple[2]);
            pdf.rect(pdfMargin, yPos, contentWidth, 8, 'F');
            // Left border accent
            pdf.setFillColor(secondaryPurple[0], secondaryPurple[1], secondaryPurple[2]);
            pdf.rect(pdfMargin, yPos, 4, 8, 'F');
            
            pdf.setTextColor(white[0], white[1], white[2]);
            pdf.setFontSize(12);
            pdf.setFont(undefined, 'bold');
            // Tentukan label berdasarkan status (hamil atau menyusui)
            const nutritionSectionTitle = (data.header.title && data.header.title.includes('Ibu Menyusui')) 
                ? 'Kebutuhan Gizi per Bulan' 
                : 'Kebutuhan Gizi per Trimester/Bulan';
            pdf.text(nutritionSectionTitle, pdfMargin + 8, yPos + 6);
            yPos += 10;

            const nutritionTable = data.nutrition.map(n => [
                n.title || '-',
                n.calories || '-',
                n.protein || '-',
                n.fat || '-',
                n.carb || '-'
            ]);

            pdf.autoTable({
                startY: yPos,
                head: [['Periode', 'Kalori (kkal)', 'Protein (g)', 'Lemak (g)', 'Karbohidrat (g)']],
                body: nutritionTable,
                theme: 'striped',
                headStyles: { 
                    fillColor: [primaryPurple[0], primaryPurple[1], primaryPurple[2]], 
                    textColor: [255, 255, 255], 
                    fontStyle: 'bold',
                    fontSize: 9,
                    cellPadding: 4,
                    halign: 'center'
                },
                alternateRowStyles: { fillColor: [248, 249, 250] },
                bodyStyles: { 
                    textColor: [33, 37, 41],
                    fontSize: 8.5,
                    cellPadding: 3,
                    lineColor: [220, 220, 220]
                },
                columnStyles: {
                    0: { 
                        cellWidth: contentWidth * 0.35, 
                        fontStyle: 'bold',
                        textColor: [33, 37, 41]
                    },
                    1: { 
                        cellWidth: contentWidth * 0.16,
                        halign: 'center',
                        textColor: [40, 167, 69]
                    },
                    2: { 
                        cellWidth: contentWidth * 0.16,
                        halign: 'center',
                        textColor: [33, 37, 41]
                    },
                    3: { 
                        cellWidth: contentWidth * 0.16,
                        halign: 'center',
                        textColor: [33, 37, 41]
                    },
                    4: { 
                        cellWidth: contentWidth * 0.17,
                        halign: 'center',
                        textColor: [33, 37, 41]
                    }
                },
                margin: { left: pdfMargin, right: pdfMargin },
                styles: { 
                    lineWidth: 0.2,
                    lineColor: [220, 220, 220]
                },
                didDrawPage: function(tableData) {
                    addRepeatingHeader(pdf, tableData.pageNumber, pdfMargin, contentWidth, data.header);
                }
            });
            yPos = pdf.lastAutoTable.finalY + sectionSpacing;
        }

        // Micronutrients Table
        if (data.micronutrients && data.micronutrients.length > 0) {
            // Check if we need a new page
            if (yPos > pdfHeight - 60) {
                yPos = addRepeatingHeader(pdf, pdf.addPage(), pdfMargin, contentWidth, data.header);
            }
            
            // Section title with purple background and left border accent
            pdf.setFillColor(primaryPurple[0], primaryPurple[1], primaryPurple[2]);
            pdf.rect(pdfMargin, yPos, contentWidth, 7, 'F');
            // Left border accent
            pdf.setFillColor(secondaryPurple[0], secondaryPurple[1], secondaryPurple[2]);
            pdf.rect(pdfMargin, yPos, 4, 7, 'F');
            
            pdf.setTextColor(white[0], white[1], white[2]);
            pdf.setFontSize(11);
            pdf.setFont(undefined, 'bold');
            pdf.text('Kebutuhan Vitamin & Mineral Penting', pdfMargin + 8, yPos + 5);
            yPos += 9;

            // Create grid layout for micronutrients (4 columns)
            const micronutrients = data.micronutrients;
            const itemsPerRow = 4;
            const micronutrientGrid = [];
            
            for (let i = 0; i < micronutrients.length; i += itemsPerRow) {
                const row = [];
                for (let j = 0; j < itemsPerRow; j++) {
                    const item = micronutrients[i + j];
                    if (item) {
                        row.push(item.name + '\n' + item.value);
                    } else {
                        row.push('');
                    }
                }
                micronutrientGrid.push(row);
            }

            if (micronutrientGrid.length > 0) {
                pdf.autoTable({
                    startY: yPos,
                    head: false,
                    body: micronutrientGrid,
                    theme: 'striped',
                    alternateRowStyles: { fillColor: [lightGray[0], lightGray[1], lightGray[2]] },
                    bodyStyles: { 
                        textColor: textColor,
                        fontSize: 8,
                        cellPadding: 4,
                        lineColor: [200, 200, 200],
                        halign: 'center',
                        valign: 'middle'
                    },
                    columnStyles: {
                        0: { cellWidth: contentWidth * 0.25, halign: 'center' },
                        1: { cellWidth: contentWidth * 0.25, halign: 'center' },
                        2: { cellWidth: contentWidth * 0.25, halign: 'center' },
                        3: { cellWidth: contentWidth * 0.25, halign: 'center' }
                    },
                    margin: { left: pdfMargin, right: pdfMargin },
                    styles: { 
                        lineWidth: 0.3,
                        lineColor: [150, 150, 150]
                    },
                    didDrawPage: function(tableData) {
                        addRepeatingHeader(pdf, tableData.pageNumber, pdfMargin, contentWidth, data.header);
                    }
                });
                yPos = pdf.lastAutoTable.finalY + sectionSpacing;
            }
        }

        // Tips & Recommendations with enhanced design
        if (data.tips && data.tips.length > 0) {
            // Check if we need a new page
            if (yPos > pdfHeight - 60) {
                yPos = addRepeatingHeader(pdf, pdf.addPage(), pdfMargin, contentWidth, data.header);
            }
            
            // Section title with purple background and left border accent
            pdf.setFillColor(primaryPurple[0], primaryPurple[1], primaryPurple[2]);
            pdf.rect(pdfMargin, yPos, contentWidth, 7, 'F');
            // Left border accent
            pdf.setFillColor(secondaryPurple[0], secondaryPurple[1], secondaryPurple[2]);
            pdf.rect(pdfMargin, yPos, 4, 7, 'F');
            
            pdf.setTextColor(white[0], white[1], white[2]);
            pdf.setFontSize(11);
            pdf.setFont(undefined, 'bold');
            pdf.text('Tips & Rekomendasi', pdfMargin + 8, yPos + 5);
            yPos += 9;

            // Create tips table with 2 columns: Tips and Rekomendasi
            const tipsTable = [];
            const halfLength = Math.ceil(data.tips.length / 2);
            for (let i = 0; i < halfLength; i++) {
                const tip1 = data.tips[i] ? data.tips[i].replace(/<[^>]*>/g, '').trim() : '';
                const tip2 = data.tips[i + halfLength] ? data.tips[i + halfLength].replace(/<[^>]*>/g, '').trim() : '';
                tipsTable.push([tip1 || '', tip2 || '']);
            }

            if (tipsTable.length > 0) {
                pdf.autoTable({
                    startY: yPos,
                    head: [['Tips', 'Rekomendasi']],
                    body: tipsTable,
                    theme: 'striped',
                    headStyles: { 
                        fillColor: [primaryPurple[0], primaryPurple[1], primaryPurple[2]], 
                        textColor: [white[0], white[1], white[2]], 
                        fontStyle: 'bold',
                        fontSize: 9,
                        cellPadding: 3,
                        halign: 'center'
                    },
                    alternateRowStyles: { fillColor: [lightGray[0], lightGray[1], lightGray[2]] },
                    bodyStyles: { 
                        textColor: textColor,
                        fontSize: 8.5,
                        cellPadding: 3,
                        lineColor: [200, 200, 200]
                    },
                    columnStyles: {
                        0: { 
                            cellWidth: contentWidth * 0.50,
                            textColor: textColor
                        },
                        1: { 
                            cellWidth: contentWidth * 0.50,
                            textColor: textColor
                        }
                    },
                    margin: { left: pdfMargin, right: pdfMargin },
                    styles: { 
                        lineWidth: 0.3,
                        lineColor: [150, 150, 150]
                    },
                    didDrawPage: function(tableData) {
                        addRepeatingHeader(pdf, tableData.pageNumber, pdfMargin, contentWidth, data.header);
                    }
                });
                yPos = pdf.lastAutoTable.finalY + sectionSpacing;
            } else {
                // Fallback to list format if table doesn't work
                pdf.setTextColor(33, 37, 41);
                data.tips.forEach((tip, index) => {
                    // Check if we need a new page
                    if (yPos > pdfHeight - 30) {
                        yPos = addRepeatingHeader(pdf, pdf.addPage(), pdfMargin, contentWidth, data.header);
                    }
                    
                    // Tip box with border
                    pdf.setFillColor(248, 252, 250);
                    pdf.setDrawColor(accentColor[0], accentColor[1], accentColor[2]);
                    pdf.setLineWidth(0.3);
                    const tipHeight = 8;
                    pdf.rect(pdfMargin, yPos, contentWidth, tipHeight, 'FD');
                    
                    // Number badge
                    pdf.setFillColor(accentColor[0], accentColor[1], accentColor[2]);
                    pdf.circle(pdfMargin + 6, yPos + 4, 2.5, 'F');
                    pdf.setTextColor(255, 255, 255);
                    pdf.setFontSize(8);
                    pdf.setFont(undefined, 'bold');
                    pdf.text((index + 1).toString(), pdfMargin + 6, yPos + 5, { align: 'center' });
                    
                    // Tip text
                    pdf.setTextColor(33, 37, 41);
                    pdf.setFontSize(8.5);
                    pdf.setFont(undefined, 'normal');
                    const cleanTip = tip.replace(/<[^>]*>/g, '').trim();
                    if (cleanTip) {
                        const lines = pdf.splitTextToSize(cleanTip, contentWidth - 20);
                        pdf.text(lines, pdfMargin + 12, yPos + 4.5);
                        yPos += Math.max(tipHeight, (lines.length * (lineHeight - 1)) + 2) + 2;
                    } else {
                        yPos += tipHeight + 2;
                    }
                });
                yPos += 3;
            }
        }

        // Avoid Foods
        if (data.avoidFoods && data.avoidFoods.length > 0) {
            // Check if we need a new page
            if (yPos > pdfHeight - 60) {
                pdf.addPage();
                addRepeatingHeader(pdf, pdf.internal.getNumberOfPages(), pdfMargin, contentWidth, data.header);
                yPos = pdfMargin + 20;
            }

            pdf.setFontSize(13);
            pdf.setFont(undefined, 'bold');
            pdf.setTextColor(220, 53, 69); // Red color for warning
            pdf.text('Makanan yang Perlu Dihindari', pdfMargin, yPos);
            yPos += lineHeight + 2;

            pdf.setFontSize(9);
            pdf.setFont(undefined, 'normal');
            pdf.setTextColor(33, 37, 41);

            data.avoidFoods.forEach((category, catIndex) => {
                // Check if we need a new page
                if (yPos > pdfHeight - 50) {
                    yPos = addRepeatingHeader(pdf, pdf.addPage(), pdfMargin, contentWidth, data.header);
                }

                // Category title with subtle background
                pdf.setFillColor(255, 243, 205);
                pdf.rect(pdfMargin, yPos, contentWidth, 6, 'F');
                
                pdf.setFontSize(10);
                pdf.setFont(undefined, 'bold');
                pdf.setTextColor(warningColor[0], warningColor[1], warningColor[2]);
                pdf.text(category.category || 'Kategori ' + (catIndex + 1), pdfMargin + 3, yPos + 4.5);
                yPos += 8;

                // Category items
                pdf.setFontSize(8.5);
                pdf.setFont(undefined, 'normal');
                pdf.setTextColor(33, 37, 41);
                category.items.forEach((item, itemIndex) => {
                    if (yPos > pdfHeight - 15) {
                        yPos = addRepeatingHeader(pdf, pdf.addPage(), pdfMargin, contentWidth, data.header);
                    }
                    
                    const cleanItem = item.replace(/<[^>]*>/g, '').trim();
                    if (cleanItem) {
                        const lines = pdf.splitTextToSize('  • ' + cleanItem, contentWidth - 10);
                        pdf.text(lines, pdfMargin + 5, yPos, { align: 'left' });
                        yPos += (lines.length * (lineHeight - 1)) + 1;
                    }
                });
                yPos += 4;
            });
            yPos += 3;
        }
        
        // Footer
        const totalPages = pdf.internal.getNumberOfPages();
        for (let i = 1; i <= totalPages; i++) {
            pdf.setPage(i);
            pdf.setFontSize(7);
            pdf.setFont(undefined, 'normal');
            pdf.setTextColor(secondaryText[0], secondaryText[1], secondaryText[2]);
            pdf.text(
                'Halaman ' + i + ' dari ' + totalPages,
                pdfMargin + contentWidth / 2,
                pdfHeight - 5,
                { align: 'center' }
            );
        }

        pdf.save('Kalkulator-Gizi-Ibu-Hamil-Menyusui-' + new Date().getTime() + '.pdf');
    } catch (error) {
        console.error('Error generating PDF:', error);
        alert('Terjadi kesalahan saat membuat PDF. Silakan coba lagi.\nError: ' + error.message);
    }
};

// Download PNG (global, called from onclick)
window.downloadPNG = function() {
    const element = document.getElementById('printableContent');

    if (!element) {
        alert('Konten tidak ditemukan. Silakan hitung terlebih dahulu.');
        return;
    }

    // Sembunyikan tombol sebelum capture
    const buttons = element.querySelectorAll('.no-print');
    const originalDisplay = [];
    buttons.forEach((btn, index) => {
        originalDisplay[index] = btn.style.display;
        btn.style.display = 'none';
    });

    // Simpan style asli untuk restore nanti
    const originalWidth = element.style.width || '';
    const originalMaxWidth = element.style.maxWidth || '';
    const originalMargin = element.style.margin || '';
    const originalPadding = element.style.padding || '';
    const originalBackground = element.style.backgroundColor || '';
    const originalBoxSizing = element.style.boxSizing || '';

    // Dapatkan dimensi aktual dari view
    const actualWidth = element.offsetWidth;
    const actualHeight = element.scrollHeight;

    // Set untuk full width export - hapus semua padding/margin yang membuat space
    element.style.width = actualWidth + 'px';
    element.style.maxWidth = actualWidth + 'px';
    element.style.margin = '0';
    element.style.padding = '10px';
    element.style.backgroundColor = '#ffffff';
    element.style.boxSizing = 'border-box';

    // Set parent container juga untuk full width
    const parentContainer = element.closest('.container-fluid, .container');
    const originalParentPadding = parentContainer ? parentContainer.style.padding || '' : '';
    if (parentContainer) {
        parentContainer.style.padding = '0';
    }

    // Wait a bit for layout to adjust
    setTimeout(() => {
        html2canvas(element, {
            scale: 2,
            logging: false,
            useCORS: true,
            backgroundColor: '#ffffff',
            width: actualWidth,
            height: actualHeight,
            windowWidth: actualWidth,
            windowHeight: actualHeight,
            letterRendering: true,
            allowTaint: false,
            removeContainer: false,
            scrollX: 0,
            scrollY: 0,
            onclone: function(clonedDoc) {
                // Ensure cloned element has correct dimensions for full width
                const clonedElement = clonedDoc.getElementById('printableContent');
                if (clonedElement) {
                    clonedElement.style.width = actualWidth + 'px';
                    clonedElement.style.maxWidth = actualWidth + 'px';
                    clonedElement.style.margin = '0';
                    clonedElement.style.padding = '10px';
                    clonedElement.style.height = 'auto';
                    clonedElement.style.overflow = 'visible';
                    clonedElement.style.maxHeight = 'none';
                    clonedElement.style.boxSizing = 'border-box';
                }
                // Remove padding from parent in cloned document
                const clonedParent = clonedElement?.closest('.container-fluid, .container');
                if (clonedParent) {
                    clonedParent.style.padding = '0';
                }
            }
        }).then(canvas => {
            // Crop canvas to remove excess white space at bottom only
            // But be more conservative to avoid cutting content
            const ctx = canvas.getContext('2d');
            const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
            const pixels = imageData.data;

            // Find bottom boundary (last row with non-white pixels)
            // Check from bottom up, sample every 5 rows for better performance
            let bottomBound = canvas.height;
            let consecutiveWhiteRows = 0;
            const whiteRowThreshold = 100; // Increased threshold to be more conservative

            // Start from bottom, but leave at least 50px padding
            for (let y = canvas.height - 50; y >= 0; y -= 5) {
                let hasContent = false;
                // Sample every 30 pixels horizontally for better performance
                for (let x = 0; x < canvas.width; x += 30) {
                    const idx = (y * canvas.width + x) * 4;
                    const r = pixels[idx];
                    const g = pixels[idx + 1];
                    const b = pixels[idx + 2];
                    // Check if pixel is not white (with tolerance for near-white)
                    if (r < 240 || g < 240 || b < 240) {
                        hasContent = true;
                        consecutiveWhiteRows = 0;
                        break;
                    }
                }

                if (!hasContent) {
                    consecutiveWhiteRows += 5;
                    if (consecutiveWhiteRows >= whiteRowThreshold) {
                        // Found enough white space, set boundary
                        bottomBound = Math.min(y + whiteRowThreshold, canvas.height);
                        break;
                    }
                } else {
                    // Reset counter if we found content
                    consecutiveWhiteRows = 0;
                }
            }

            // Ensure we don't crop too much - keep at least 95% of original height
            const minHeight = canvas.height * 0.95;
            bottomBound = Math.max(bottomBound, minHeight);

            // Add padding at bottom (30px)
            bottomBound = Math.min(bottomBound + 30, canvas.height);

            // Only crop if we found significant white space (more than 5% of height)
            let finalCanvas = canvas;
            if (canvas.height - bottomBound > canvas.height * 0.05) {
                // Create new canvas with cropped height
                const croppedCanvas = document.createElement('canvas');
                croppedCanvas.width = canvas.width;
                croppedCanvas.height = bottomBound;
                const croppedCtx = croppedCanvas.getContext('2d');
                croppedCtx.fillStyle = '#ffffff';
                croppedCtx.fillRect(0, 0, croppedCanvas.width, croppedCanvas.height);
                croppedCtx.drawImage(canvas, 0, 0, canvas.width, bottomBound, 0, 0, canvas.width, bottomBound);
                finalCanvas = croppedCanvas;
            }

            // Restore original styles
            element.style.width = originalWidth;
            element.style.maxWidth = originalMaxWidth;
            element.style.margin = originalMargin;
            element.style.padding = originalPadding;
            element.style.backgroundColor = originalBackground;
            element.style.boxSizing = originalBoxSizing;
            if (parentContainer) {
                parentContainer.style.padding = originalParentPadding;
            }
            buttons.forEach((btn, index) => {
                btn.style.display = originalDisplay[index];
            });

            // Create download link with final canvas
            const link = document.createElement('a');
            link.download = 'Kalkulator-Gizi-Ibu-Hamil-Menyusui-' + new Date().getTime() + '.png';
            link.href = finalCanvas.toDataURL('image/png', 1.0);
            link.click();
        }).catch(error => {
            // Restore original styles on error
            element.style.width = originalWidth;
            element.style.maxWidth = originalMaxWidth;
            element.style.margin = originalMargin;
            element.style.padding = originalPadding;
            element.style.backgroundColor = originalBackground;
            element.style.boxSizing = originalBoxSizing;
            if (parentContainer) {
                parentContainer.style.padding = originalParentPadding;
            }
            buttons.forEach((btn, index) => {
                btn.style.display = originalDisplay[index];
            });
            alert('Terjadi kesalahan saat membuat PNG. Silakan coba lagi.');
        });
    }, 100);
};
