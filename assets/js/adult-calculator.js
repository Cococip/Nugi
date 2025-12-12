// Kalkulator Gizi Dewasa - 2 Step Process
document.addEventListener('DOMContentLoaded', function() {
    // Form 1: Status Gizi
    const statusGiziForm = document.getElementById('statusGiziForm');
    const statusGiziResultsArea = document.getElementById('statusGiziResultsArea');
    const statusGiziResults = document.getElementById('statusGiziResults');
    const statusGiziDate = document.getElementById('statusGiziDate');
    
    // Form 2: Kebutuhan Gizi
    const nutritionForm = document.getElementById('nutritionForm');
    const nutritionFormSection = document.getElementById('nutritionFormSection');
    const nutritionResultsArea = document.getElementById('nutritionResultsArea');
    const nutritionResults = document.getElementById('nutritionResults');
    const resultDate = document.getElementById('resultDate');
    
    // Common elements
    const genderSelect = document.getElementById('adult_gender');
    const specialConditionSection = document.getElementById('special_condition_section');
    const proteinPercentInput = document.getElementById('adult_protein_percent');
    const fatPercentInput = document.getElementById('adult_fat_percent');
    const carbPercentInput = document.getElementById('adult_carb_percent');
    const formulaSelect = document.getElementById('adult_formula');
    const bodyFatInput = document.getElementById('adult_body_fat');
    
    // Store status gizi data for later use
    let statusGiziData = null;


    // Toggle kondisi khusus untuk wanita (untuk form kedua)
    if (genderSelect) {
        genderSelect.addEventListener('change', function() {
            // This will be handled when showing nutrition form
        });
    }
    
    // Show special condition section when nutrition form is shown for female
    function updateSpecialConditionVisibility() {
        if (statusGiziData && statusGiziData.gender === 'female' && specialConditionSection) {
            specialConditionSection.style.display = 'block';
        } else if (specialConditionSection) {
            specialConditionSection.style.display = 'none';
            if (document.getElementById('adult_special_condition')) {
                document.getElementById('adult_special_condition').value = 'none';
            }
        }
    }

    // Auto-calculate carb percentage
    function updateCarbPercent() {
        if (proteinPercentInput && fatPercentInput && carbPercentInput) {
            const protein = parseFloat(proteinPercentInput.value) || 15;
            const fat = parseFloat(fatPercentInput.value) || 30;
            const carb = 100 - protein - fat;
            carbPercentInput.value = carb.toFixed(1);
        }
    }

    if (proteinPercentInput) {
        proteinPercentInput.addEventListener('input', updateCarbPercent);
    }
    if (fatPercentInput) {
        fatPercentInput.addEventListener('input', updateCarbPercent);
    }

    // Validate Katch-McArdle formula - show warning if body fat not available
    if (formulaSelect) {
        formulaSelect.addEventListener('change', function() {
            if (this.value === 'katch') {
                // Check if body fat is available from status gizi
                if (statusGiziData && (!statusGiziData.bodyFat || statusGiziData.bodyFat <= 0)) {
                    alert('Rumus Katch-McArdle memerlukan persentase lemak tubuh. Silakan isi Body Fat % di form Status Gizi atau pilih rumus lain.');
                    this.value = 'mifflin'; // Reset to mifflin
                }
            }
        });
    }

    // Calculate age from birth date
    function calculateAge() {
        const birthDateInput = document.getElementById('adult_birth_date');
        const ageInput = document.getElementById('adult_age');
        const ageError = document.getElementById('adult_age-error');
        
        if (!birthDateInput || !ageInput) return;
        
        const birthDateValue = birthDateInput.value;
        if (!birthDateValue) {
            // Jika tanggal lahir kosong, biarkan usia bisa diisi manual
            return;
        }
        
        const birthDate = new Date(birthDateValue);
        const today = new Date();
        
        // Validasi tanggal lahir tidak boleh di masa depan
        if (birthDate > today) {
            if (ageError) {
                ageError.textContent = 'Tanggal lahir tidak boleh di masa depan';
                ageError.style.display = 'block';
            }
            ageInput.value = '';
            return;
        }
        
        // Hitung usia dalam tahun (dengan desimal)
        let ageYears = today.getFullYear() - birthDate.getFullYear();
        const monthDiff = today.getMonth() - birthDate.getMonth();
        const dayDiff = today.getDate() - birthDate.getDate();
        
        // Adjust jika belum ulang tahun tahun ini
        if (monthDiff < 0 || (monthDiff === 0 && dayDiff < 0)) {
            ageYears--;
        }
        
        // Hitung bulan dan hari untuk usia desimal
        let ageMonths = monthDiff;
        if (dayDiff < 0) {
            ageMonths--;
        }
        if (ageMonths < 0) {
            ageMonths += 12;
        }
        
        const ageDecimal = ageYears + (ageMonths / 12) + (dayDiff / 365.25);
        
        // Validasi usia harus 18-100 tahun
        if (ageYears < 18 || ageYears > 100) {
            if (ageError) {
                ageError.textContent = 'Usia harus antara 18-100 tahun';
                ageError.style.display = 'block';
            }
            ageInput.value = '';
            return;
        }
        
        // Set usia (bulatkan ke tahun)
        ageInput.value = Math.floor(ageDecimal);
        
        // Hapus error jika ada
        if (ageError) {
            ageError.style.display = 'none';
        }
    }
    
    // Auto-calculate age when birth date changes
    const birthDateInput = document.getElementById('adult_birth_date');
    if (birthDateInput) {
        birthDateInput.addEventListener('change', calculateAge);
        birthDateInput.addEventListener('blur', calculateAge);
    }

    // Parse diet goal to get type and adjustment value
    function parseDietGoal(dietGoalValue) {
        if (dietGoalValue === 'maintain') {
            return { type: 'maintain', adjustment: 0 };
        }
        
        const parts = dietGoalValue.split('_');
        if (parts.length === 2) {
            const type = parts[0]; // 'deficit' or 'surplus'
            const adjustment = parseInt(parts[1]); // 100, 200, 300, 400, or 500
            return { type: type, adjustment: adjustment };
        }
        
        return { type: 'maintain', adjustment: 0 };
    }

    // Step 1: Calculate Status Gizi
    if (statusGiziForm) {
        statusGiziForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const name = document.getElementById('adult_name').value || 'Dewasa';
            const gender = document.getElementById('adult_gender').value;
            const age = parseFloat(document.getElementById('adult_age').value);
            const weight = parseFloat(document.getElementById('adult_weight').value);
            const height = parseFloat(document.getElementById('adult_height').value);
            const bodyFat = parseFloat(document.getElementById('adult_body_fat').value) || null;
            // Menggunakan rumus default: Robinson untuk IBW, Deurenberg untuk BF
            const ibwFormula = 'robinson';
            const bfFormula = 'deurenberg';

            // Validasi
            if (!gender || !age || !weight || !height) {
                alert('Mohon lengkapi semua field yang wajib diisi.');
                return;
            }

            if (age < 18 || age > 100) {
                alert('Usia harus antara 18-100 tahun.');
                return;
            }

            // Store data for later use
            statusGiziData = {
                name, gender, age, weight, height, bodyFat, ibwFormula, bfFormula
            };

            // Hitung status gizi
            calculateNutritionStatus(name, gender, age, weight, height, bodyFat, ibwFormula, bfFormula);
        });
    }

    // Button to show nutrition form
    const calculateNutritionBtnFromStatus = document.getElementById('calculateNutritionBtnFromStatus');
    if (calculateNutritionBtnFromStatus) {
        calculateNutritionBtnFromStatus.addEventListener('click', function() {
            if (statusGiziData) {
                nutritionFormSection.style.display = 'block';
                nutritionFormSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                updateSpecialConditionVisibility();
            }
        });
    }

    // Step 2: Calculate Nutrition Requirements
    if (nutritionForm) {
        nutritionForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (!statusGiziData) {
                alert('Silakan hitung status gizi terlebih dahulu.');
                return;
            }

            const activityLevel = document.getElementById('adult_activity_level').value;
            const formula = document.getElementById('adult_formula').value;
            const dietGoalValue = document.getElementById('adult_diet_goal').value;
            const dietGoalData = parseDietGoal(dietGoalValue);
            const dietGoal = dietGoalData.type;
            const dietAdjustment = dietGoalData.adjustment;
            const proteinPercent = parseFloat(document.getElementById('adult_protein_percent').value) || 15;
            const fatPercent = parseFloat(document.getElementById('adult_fat_percent').value) || 30;
            const specialCondition = statusGiziData.gender === 'female' ? document.getElementById('adult_special_condition').value : 'none';

            // Validasi
            if (!activityLevel || !formula || !dietGoal) {
                alert('Mohon lengkapi semua field yang wajib diisi.');
                return;
            }

            if (formula === 'katch' && (!statusGiziData.bodyFat || statusGiziData.bodyFat <= 0 || statusGiziData.bodyFat >= 100)) {
                alert('Untuk rumus Katch-McArdle, persentase lemak tubuh harus diisi (0-100%).');
                return;
            }

            // Hitung kebutuhan gizi dengan data dari status gizi + form kedua
            calculateNutrition(
                statusGiziData.name, 
                statusGiziData.gender, 
                statusGiziData.age, 
                statusGiziData.weight, 
                statusGiziData.height, 
                proteinPercent, 
                fatPercent, 
                activityLevel, 
                formula, 
                dietGoal, 
                dietAdjustment, 
                statusGiziData.bodyFat, 
                specialCondition, 
                statusGiziData.ibwFormula, 
                statusGiziData.bfFormula
            );
        });
    }

    // Calculate BMR using different formulas
    function calculateBMR(weight, height, age, gender, formula, bodyFat = null) {
        const heightInMeters = height / 100;
        let bmr = 0;

        switch (formula) {
            case 'harris':
                // Harris-Benedict Equation (1919)
                if (gender === 'male') {
                    bmr = 66.5 + (13.75 * weight) + (5.003 * height) - (6.755 * age);
                } else {
                    bmr = 655.1 + (9.563 * weight) + (1.850 * height) - (4.676 * age);
                }
                break;

            case 'mifflin':
                // Mifflin-St Jeor Equation (1990) - Most accurate for modern population
                if (gender === 'male') {
                    bmr = 10 * weight + 6.25 * height - 5 * age + 5;
                } else {
                    bmr = 10 * weight + 6.25 * height - 5 * age - 161;
                }
                break;

            case 'katch':
                // Katch-McArdle Equation (requires body fat %)
                if (bodyFat === null || bodyFat <= 0) {
                    throw new Error('Body fat percentage required for Katch-McArdle formula');
                }
                const leanBodyMass = weight * (1 - bodyFat / 100);
                bmr = 370 + (21.6 * leanBodyMass);
                break;
        }

        return Math.round(bmr);
    }

    // Calculate body fat percentage using different formulas (if not provided)
    function estimateBodyFat(age, gender, bmi, weight, height, formula = 'deurenberg') {
        let bodyFat;
        
        switch (formula) {
            case 'jackson_pollock':
                // Jackson-Pollock formula (1978) - requires more parameters but more accurate
                // Simplified version using BMI, age, and gender
                const genderFactor = gender === 'male' ? 1 : 0;
                // Using simplified Jackson-Pollock based on BMI
                if (gender === 'male') {
                    bodyFat = (1.20 * bmi) + (0.23 * age) - 16.2;
                } else {
                    bodyFat = (1.20 * bmi) + (0.23 * age) - 5.4;
                }
                break;
                
            case 'deurenberg':
            default:
                // Deurenberg formula (1991): BF% = (1.20 × BMI) + (0.23 × Age) - (10.8 × Gender) - 5.4
                // Gender: 1 for male, 0 for female
                const genderFactorDeurenberg = gender === 'male' ? 1 : 0;
                bodyFat = (1.20 * bmi) + (0.23 * age) - (10.8 * genderFactorDeurenberg) - 5.4;
                break;
        }
        
        return Math.max(5, Math.min(50, bodyFat)); // Clamp between 5-50%
    }
    
    // Get Body Fat formula name
    function getBFFormulaName(formula) {
        const names = {
            deurenberg: 'Deurenberg (1991)',
            jackson_pollock: 'Jackson-Pollock (1978)'
        };
        return names[formula] || names.deurenberg;
    }

    // Calculate ideal body weight with different formulas
    function calculateIdealWeight(height, gender, formula = 'robinson') {
        const heightInInches = height / 2.54;
        let idealWeight;
        
        switch (formula) {
            case 'devine':
                // Devine formula (1974) - commonly used in clinical settings
                if (gender === 'male') {
                    idealWeight = 50 + (2.3 * (heightInInches - 60));
                } else {
                    idealWeight = 45.5 + (2.3 * (heightInInches - 60));
                }
                break;
                
            case 'broca':
                // Broca/WHO formula - simple height-based
                const heightInMetersBroca = height / 100;
                if (gender === 'male') {
                    idealWeight = (heightInMetersBroca - 1) * 100;
                } else {
                    idealWeight = (heightInMetersBroca - 1) * 100 * 0.9;
                }
                return idealWeight; // Already in kg
                
            case 'robinson':
            default:
                // Robinson formula (1983) - most accurate
                if (gender === 'male') {
                    idealWeight = 52 + (1.9 * (heightInInches - 60));
                } else {
                    idealWeight = 49 + (1.7 * (heightInInches - 60));
                }
                break;
        }
        
        return idealWeight * 0.453592; // Convert to kg (except for Broca)
    }
    
    // Get IBW formula name
    function getIBWFormulaName(formula) {
        const names = {
            robinson: 'Robinson (1983)',
            devine: 'Devine (1974)',
            broca: 'Broca/WHO'
        };
        return names[formula] || names.robinson;
    }

    // Calculate adjusted body weight (for BMI > 25)
    function calculateAdjustedWeight(weight, idealWeight, bmi) {
        if (bmi <= 25) {
            return weight; // No adjustment needed
        }
        // Adjusted weight = ideal weight + 0.25 × (actual weight - ideal weight)
        return idealWeight + 0.25 * (weight - idealWeight);
    }

    // Get BMI category
    function getBMICategory(bmi) {
        if (bmi < 18.5) {
            return { status: 'Kurus (Underweight)', color: 'warning', category: 'Kekurangan Gizi' };
        } else if (bmi < 25) {
            return { status: 'Normal', color: 'success', category: 'Status Gizi Baik' };
        } else if (bmi < 30) {
            return { status: 'Gemuk (Overweight)', color: 'warning', category: 'Kelebihan Berat Badan' };
        } else {
            return { status: 'Obesitas (Obese)', color: 'danger', category: 'Obesitas' };
        }
    }

    // Get body fat category (sesuai spesifikasi)
    function getBodyFatCategory(bodyFat, gender, age) {
        let category, color;
        
        if (gender === 'male') {
            // Pria: <8% Kurang, 8-20% Normal, 21-25% Berlebih, >25% Obesitas
            if (bodyFat < 8) {
                category = 'Kurang';
                color = 'warning';
            } else if (bodyFat <= 20) {
                category = 'Normal';
                color = 'success';
            } else if (bodyFat <= 25) {
                category = 'Berlebih';
                color = 'warning';
            } else {
                category = 'Obesitas';
                color = 'danger';
            }
        } else {
            // Wanita: <21% Kurang, 21-33% Normal, 34-39% Berlebih, >39% Obesitas
            if (bodyFat < 21) {
                category = 'Kurang';
                color = 'warning';
            } else if (bodyFat <= 33) {
                category = 'Normal';
                color = 'success';
            } else if (bodyFat <= 39) {
                category = 'Berlebih';
                color = 'warning';
            } else {
                category = 'Obesitas';
                color = 'danger';
            }
        }
        
        return { category, color };
    }
    
    // Calculate normal weight range from BMI
    function calculateNormalWeightRange(height) {
        const heightInMeters = height / 100;
        const bbMin = 18.5 * (heightInMeters * heightInMeters);
        const bbMax = 24.9 * (heightInMeters * heightInMeters);
        return { min: bbMin, max: bbMax };
    }
    
    // Get PAL value for activity level
    function getPAL(activityLevel) {
        const palValues = {
            sedentary: '1.55',
            light: '1.76',
            moderate: '2.10',
            active: '2.30-2.40'
        };
        return palValues[activityLevel] || '-';
    }
    
    // Get activity level name
    function getActivityLevelName(activityLevel) {
        const names = {
            sedentary: 'Sedentary',
            light: 'Ringan',
            moderate: 'Sedang',
            active: 'Berat'
        };
        return names[activityLevel] || activityLevel;
    }

    // Calculate additional calories for pregnancy/breastfeeding
    function getSpecialConditionCalories(specialCondition) {
        // Additional calories berdasarkan kondisi khusus (sesuai IOM 2005)
        if (specialCondition === 'pregnant_1') {
            return 180; // Trimester 1: +180 kkal/hari
        } else if (specialCondition === 'pregnant_2') {
            return 340; // Trimester 2: +340 kkal/hari (sesuai IOM)
        } else if (specialCondition === 'pregnant_3') {
            return 452; // Trimester 3: +452 kkal/hari (sesuai IOM)
        } else if (specialCondition === 'breastfeeding_0_6') {
            return 330; // Menyusui 0-6 bulan: +330 kkal/hari (range: 330-400)
        } else if (specialCondition === 'breastfeeding_6_12') {
            return 400; // Menyusui 6-12 bulan: +400 kkal/hari
        }
        return 0; // Tidak hamil dan tidak menyusui
    }

    // Calculate additional protein for pregnancy/breastfeeding
    function getSpecialConditionProtein(specialCondition) {
        // Additional protein berdasarkan kondisi khusus (sesuai IOM 2005)
        if (specialCondition === 'pregnant_1') {
            return 0; // Trimester 1: tidak ada tambahan
        } else if (specialCondition === 'pregnant_2') {
            return 9; // Trimester 2: +9 g/hari
        } else if (specialCondition === 'pregnant_3') {
            return 28; // Trimester 3: +28 g/hari
        } else if (specialCondition === 'breastfeeding_0_6') {
            return 19; // Menyusui 0-6 bulan: +19 g/hari
        } else if (specialCondition === 'breastfeeding_6_12') {
            return 13; // Menyusui 6-12 bulan: +13 g/hari
        }
        return 0; // Tidak hamil dan tidak menyusui
    }

    // Get special condition details for display
    function getSpecialConditionDetails(specialCondition) {
        const details = {
            pregnant_1: { calories: 180, protein: 0, message: 'Trimester 1: +180 kkal/hari' },
            pregnant_2: { calories: 340, protein: 9, message: 'Trimester 2: +340 kkal/hari dan +9 g protein/hari' },
            pregnant_3: { calories: 452, protein: 28, message: 'Trimester 3: +452 kkal/hari dan +28 g protein/hari' },
            breastfeeding_0_6: { calories: 330, protein: 19, message: 'Menyusui 0-6 bulan: +330-400 kkal/hari dan +19 g protein/hari' },
            breastfeeding_6_12: { calories: 400, protein: 13, message: 'Menyusui 6-12 bulan: +400 kkal/hari dan +13 g protein/hari' },
            none: { calories: 0, protein: 0, message: 'Tidak ada tambahan' }
        };
        return details[specialCondition] || details.none;
    }

    // Calculate Nutrition Status Only (Step 1)
    function calculateNutritionStatus(name, gender, age, weight, height, bodyFat = null, ibwFormula = 'robinson', bfFormula = 'deurenberg') {
        // Calculate BMI
        const heightInMeters = height / 100;
        const bmi = weight / (heightInMeters * heightInMeters);
        const bmiCategory = getBMICategory(bmi);

        // Calculate or estimate body fat
        let actualBodyFat = bodyFat;
        const hasBodyFatInput = bodyFat && bodyFat > 0;
        const usedBFFormula = bfFormula;
        if (!actualBodyFat || actualBodyFat <= 0) {
            actualBodyFat = estimateBodyFat(age, gender, bmi, weight, height, bfFormula);
        }
        const bodyFatCategory = getBodyFatCategory(actualBodyFat, gender, age);

        // Calculate Lean Body Mass (LBM) if body fat is available
        const leanBodyMass = weight * (1 - actualBodyFat / 100);

        // Calculate ideal and adjusted weight using selected formula
        const idealWeight = calculateIdealWeight(height, gender, ibwFormula);
        const adjustedWeight = calculateAdjustedWeight(weight, idealWeight, bmi);
        const usedIBWFormula = ibwFormula;
        
        // Calculate normal weight range from BMI
        const normalWeightRange = calculateNormalWeightRange(height);

        // Get BMI description
        function getBMIDescription(bmi, category) {
            if (bmi < 18.5) {
                return {
                    description: 'IMT di bawah 18.5 kg/m² menunjukkan berat badan kurang. Hal ini dapat disebabkan oleh asupan nutrisi yang tidak mencukupi, gangguan metabolik, atau kondisi medis tertentu.',
                    recommendation: 'Disarankan untuk meningkatkan asupan kalori secara bertahap dengan makanan bergizi seimbang. Konsultasikan dengan ahli gizi untuk program penambahan berat badan yang sehat.',
                    source: 'WHO (2000). Obesity: preventing and managing the global epidemic. Report of a WHO Consultation.'
                };
            } else if (bmi < 25) {
                return {
                    description: 'IMT dalam rentang normal (18.5-24.9 kg/m²) menunjukkan komposisi tubuh yang sehat. Pertahankan pola makan seimbang dan aktivitas fisik rutin.',
                    recommendation: 'Pertahankan pola makan sehat dan aktivitas fisik rutin untuk menjaga status gizi yang optimal.',
                    source: 'WHO (2000). Obesity: preventing and managing the global epidemic. Report of a WHO Consultation.'
                };
            } else if (bmi < 30) {
                return {
                    description: 'IMT dalam rentang 25-29.9 kg/m² menunjukkan kelebihan berat badan. Kondisi ini meningkatkan risiko penyakit metabolik dan kardiovaskular.',
                    recommendation: 'Disarankan untuk mengurangi asupan kalori dan meningkatkan aktivitas fisik. Konsultasikan dengan ahli gizi untuk program penurunan berat badan yang sehat dan berkelanjutan.',
                    source: 'WHO (2000). Obesity: preventing and managing the global epidemic. Report of a WHO Consultation.'
                };
            } else {
                return {
                    description: 'IMT ≥ 30 kg/m² menunjukkan obesitas. Kondisi ini meningkatkan risiko berbagai penyakit kronis seperti diabetes tipe 2, hipertensi, dan penyakit jantung.',
                    recommendation: 'Sangat disarankan untuk berkonsultasi dengan dokter dan ahli gizi untuk program penurunan berat badan yang terstruktur dan aman.',
                    source: 'WHO (2000). Obesity: preventing and managing the global epidemic. Report of a WHO Consultation.'
                };
            }
        }

        const bmiInfo = getBMIDescription(bmi, bmiCategory);

        // Display date
        if (statusGiziDate) {
            statusGiziDate.textContent = new Date().toLocaleDateString('id-ID', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
        }

        // Display status gizi results
        if (statusGiziResults) {
            const bmiBorderColor = bmiCategory.color === 'success' ? '#10b981' : 
                                   bmiCategory.color === 'warning' ? '#f59e0b' : 
                                   bmiCategory.color === 'danger' ? '#ef4444' : '#3b82f6';
            const bodyFatBorderColor = bodyFatCategory.color === 'success' ? '#10b981' : 
                                      bodyFatCategory.color === 'warning' ? '#f59e0b' : 
                                      bodyFatCategory.color === 'danger' ? '#ef4444' : '#3b82f6';

            // Calculate BB Median (middle of normal range)
            const bbMedian = (normalWeightRange.min + normalWeightRange.max) / 2;

            statusGiziResults.innerHTML = `
                <!-- Penilaian Status Gizi -->
                <div class="result-section">
                    <h5><i class="fas fa-chart-line me-2"></i>Hasil Status Gizi</h5>
                    <div class="row g-3">
                        <!-- Card IMT -->
                        <div class="col-12 col-md-3">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid ${bmiBorderColor} !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color: #ffffff !important; font-weight: 600;">
                                        <i class="fas fa-weight me-2"></i><strong>Indeks Massa Tubuh</strong>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center">
                                        <h3 class="mb-3" style="color: ${bmiBorderColor};">${bmi.toFixed(2)} kg/m²</h3>
                                        <div>
                                            <span class="badge bg-${bmiCategory.color}" style="font-size: 0.9rem; padding: 0.4rem 0.8rem;">
                                                ${bmiCategory.status}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Card Persentase Lemak Tubuh -->
                        <div class="col-12 col-md-3">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid ${bodyFatBorderColor} !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color: #ffffff !important; font-weight: 600;">
                                        <i class="fas fa-percentage me-2"></i><strong>Kategori Lemak Tubuh</strong>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center">
                                        <h3 class="mb-3" style="color: ${bodyFatBorderColor};">${actualBodyFat.toFixed(1)}%</h3>
                                        <div>
                                            <span class="badge bg-${bodyFatCategory.color}" style="font-size: 0.9rem; padding: 0.4rem 0.8rem;">
                                                ${bodyFatCategory.category}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Card BB Median -->
                        <div class="col-12 col-md-3">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid #10b981 !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color: #ffffff; font-weight: 600;">
                                        <i class="fas fa-balance-scale me-2"></i><strong>Berat Badan Median</strong>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center">
                                        <h3 class="mb-0" style="color: #667eea;">${bbMedian.toFixed(2)} kg</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Card Rentang Berat Badan Normal -->
                        <div class="col-12 col-md-3">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid #10b981 !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color: #ffffff; font-weight: 600;">
                                        <i class="fas fa-chart-line me-2"></i><strong>Berat Badan Normal</strong>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center">
                                        <div class="mb-2">
                                            <h4 class="mb-0" style="color: #10b981;">${normalWeightRange.min.toFixed(2)} kg</h4>
                                        </div>
                                        <div class="mb-2">
                                            <small class="d-block text-muted mb-1">s/d</small>
                                            <h4 class="mb-0" style="color: #10b981;">${normalWeightRange.max.toFixed(2)} kg</h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        // Show results
        if (statusGiziResultsArea) {
            statusGiziResultsArea.style.display = 'block';
            statusGiziResultsArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
            
        }
    }

    // Download PNG for Status Gizi
    window.downloadStatusPNG = function() {
        const content = document.getElementById('statusGiziContent');
        if (!content) {
            alert('Konten tidak ditemukan. Silakan hitung status gizi terlebih dahulu.');
            return;
        }
        
        html2canvas(content, {
            scale: 2,
            useCORS: true,
            logging: false,
            onclone: function(clonedDoc) {
                const clonedButtons = clonedDoc.querySelectorAll('button, .btn, [class*="btn"], input[type="button"], input[type="submit"]');
                clonedButtons.forEach(function(btn) {
                    btn.style.display = 'none';
                    btn.style.visibility = 'hidden';
                });
                
                // Sembunyikan elemen dengan class no-print (termasuk Data Inputan Status Gizi)
                const noPrintElements = clonedDoc.querySelectorAll('.no-print');
                noPrintElements.forEach(function(el) {
                    el.style.display = 'none';
                    el.style.visibility = 'hidden';
                    el.style.height = '0';
                    el.style.overflow = 'hidden';
                });
            },
            ignoreElements: function(element) {
                return element.tagName === 'BUTTON' || 
                       element.classList.contains('btn') ||
                       element.classList.contains('no-print') ||
                       element.closest('button') !== null ||
                       element.closest('.btn') !== null ||
                       element.closest('.no-print') !== null ||
                       (element.tagName === 'INPUT' && (element.type === 'button' || element.type === 'submit'));
            }
        }).then(function(canvas) {
            canvas.toBlob(function(blob) {
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = 'status-gizi-dewasa.png';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                URL.revokeObjectURL(url);
            }, 'image/png');
        }).catch(function(error) {
            console.error('Error generating PNG:', error);
            alert('Terjadi kesalahan saat membuat PNG: ' + (error && error.message ? error.message : 'Unknown error'));
        });
    };

    function calculateNutrition(name, gender, age, weight, height, proteinPercent = 15, fatPercent = 30, 
                                activityLevel = 'sedentary', formula = 'mifflin', dietGoal = 'maintain', 
                                dietAdjustment = 0, bodyFat = null, specialCondition = 'none', 
                                ibwFormula = 'robinson', bfFormula = 'deurenberg') {
        // Calculate BMI
        const heightInMeters = height / 100;
        const bmi = weight / (heightInMeters * heightInMeters);
        const bmiCategory = getBMICategory(bmi);

        // Calculate or estimate body fat
        let actualBodyFat = bodyFat;
        const hasBodyFatInput = bodyFat && bodyFat > 0;
        const usedBFFormula = bfFormula; // Store which formula was used
        if (!actualBodyFat || actualBodyFat <= 0) {
            actualBodyFat = estimateBodyFat(age, gender, bmi, weight, height, bfFormula);
        }
        const bodyFatCategory = getBodyFatCategory(actualBodyFat, gender, age);

        // Calculate Lean Body Mass (LBM) if body fat is available
        const leanBodyMass = weight * (1 - actualBodyFat / 100);

        // Calculate ideal and adjusted weight using selected formula
        const idealWeight = calculateIdealWeight(height, gender, ibwFormula);
        const adjustedWeight = calculateAdjustedWeight(weight, idealWeight, bmi);
        const usedIBWFormula = ibwFormula; // Store which formula was used
        
        // Calculate normal weight range from BMI
        const normalWeightRange = calculateNormalWeightRange(height);
        const bbMedian = (normalWeightRange.min + normalWeightRange.max) / 2;

        // PAL (Physical Activity Level) untuk dewasa
        const activityMultipliers = {
            sedentary: 1.55,    // Sedentary (nilai rata-rata WHO: 1.40–1.69)
            light: 1.76,         // Ringan
            moderate: 2.10,      // Sedang
            active: 2.35         // Berat (rata-rata dari 2.30–2.40)
        };

        // Calculate BMR - Prioritize Katch-McArdle if body fat is available
        let bmr;
        let bmrFormula = formula;
        
        // If body fat is available and formula is not katch, suggest using katch for better accuracy
        if (hasBodyFatInput && formula !== 'katch') {
            // Still use selected formula, but calculate katch for comparison
            try {
                bmr = calculateBMR(weight, height, age, gender, formula, bodyFat);
            } catch (error) {
                alert(error.message);
                return;
            }
        } else if (hasBodyFatInput && formula === 'katch') {
            // Use Katch-McArdle if body fat is available
            try {
                bmr = calculateBMR(weight, height, age, gender, 'katch', bodyFat);
                bmrFormula = 'katch';
            } catch (error) {
                alert(error.message);
                return;
            }
        } else {
            // Use selected formula
            try {
                bmr = calculateBMR(weight, height, age, gender, formula, bodyFat);
            } catch (error) {
                alert(error.message);
                return;
            }
        }

        // Calculate BMR with Katch-McArdle for comparison (if body fat available)
        let bmrKatch = null;
        if (hasBodyFatInput) {
            try {
                bmrKatch = calculateBMR(weight, height, age, gender, 'katch', bodyFat);
            } catch (e) {
                // Ignore if can't calculate
            }
        }

        // Calculate BMR with Mifflin-St Jeor for comparison
        const bmrMifflin = calculateBMR(weight, height, age, gender, 'mifflin', null);

        // Calculate total calories with activity (PAL)
        const activityMultiplier = activityMultipliers[activityLevel] || 1.55; // Default: Sedentary
        let totalCalories = Math.round(bmr * activityMultiplier);
        
        // Calculate maintenance calories (before diet adjustment)
        const maintenanceCalories = totalCalories;

        // Add special condition calories and protein
        const specialCalories = getSpecialConditionCalories(specialCondition);
        const specialProtein = getSpecialConditionProtein(specialCondition);
        totalCalories += specialCalories;

        // Apply diet goal adjustment
        let adjustment = 0;
        if (dietGoal === 'deficit') {
            adjustment = -Math.abs(dietAdjustment); // Defisit (negatif)
        } else if (dietGoal === 'surplus') {
            adjustment = Math.abs(dietAdjustment); // Surplus (positif)
        } else {
            adjustment = 0; // Maintenance
        }
        totalCalories += adjustment;

        // Ensure minimum calories
        const minCalories = gender === 'male' ? 1500 : 1200;
        totalCalories = Math.max(minCalories, totalCalories);

        // Calculate macronutrients
        const carbPercent = 100 - proteinPercent - fatPercent;
        let proteinGrams = Math.round((totalCalories * proteinPercent / 100) / 4);
        
        // Add special condition protein (for pregnancy/breastfeeding)
        proteinGrams += specialProtein;
        
        // Recalculate total calories from macros to ensure accuracy
        const proteinCalories = proteinGrams * 4;
        const fatGrams = Math.round((totalCalories * fatPercent / 100) / 9);
        const fatCalories = fatGrams * 9;
        const carbCalories = totalCalories - proteinCalories - fatCalories;
        const carbGrams = Math.round(carbCalories / 4);
        
        // Recalculate actual percentages
        const actualProteinPercent = (proteinCalories / totalCalories * 100);
        const actualFatPercent = (fatCalories / totalCalories * 100);
        const actualCarbPercent = (carbCalories / totalCalories * 100);

        // Calculate safe deficit/surplus ranges (±10-20% of maintenance)
        const safeDeficitMin = Math.round(maintenanceCalories * 0.8); // -20%
        const safeDeficitMax = Math.round(maintenanceCalories * 0.9); // -10%
        const safeSurplusMin = Math.round(maintenanceCalories * 1.1); // +10%
        const safeSurplusMax = Math.round(maintenanceCalories * 1.2); // +20%

        // Calculate fluid requirements (ml/kg body weight)
        // Recommended: 30-35 ml/kg for adults
        const fluidPerKg = 33; // Average
        let fluidTotal = Math.round(weight * fluidPerKg);
        
        // Add extra fluid for breastfeeding (0.3-0.5 L/day = 300-500 ml/day)
        if (specialCondition === 'breastfeeding_0_6' || specialCondition === 'breastfeeding_6_12') {
            const extraFluid = 400; // Average 400 ml (0.4 L)
            fluidTotal += extraFluid;
        }

        // Calculate fiber requirements
        // Recommended: 25-30g/day for women, 30-38g/day for men (IOM)
        const fiberRecommended = gender === 'male' ? 35 : 28;
        const fiberMin = gender === 'male' ? 30 : 25;
        const fiberMax = gender === 'male' ? 38 : 30;

        // Get formula name
        const formulaNames = {
            harris: 'Harris-Benedict (1919)',
            mifflin: 'Mifflin-St Jeor (1990)',
            katch: 'Katch-McArdle (Membutuhkan Body Fat %)'
        };

        // Get diet goal name
        let dietGoalName = '';
        if (dietGoal === 'deficit') {
            dietGoalName = `Defisit ${dietAdjustment} kkal/hari`;
        } else if (dietGoal === 'surplus') {
            dietGoalName = `Surplus ${dietAdjustment} kkal/hari`;
        } else {
            dietGoalName = 'Maintenance';
        }

        // Get special condition name
        const specialConditionNames = {
            none: 'Tidak sedang hamil dan tidak sedang menyusui',
            pregnant_1: 'Ibu hamil trimester 1',
            pregnant_2: 'Ibu hamil trimester 2',
            pregnant_3: 'Ibu hamil trimester 3',
            breastfeeding_0_6: 'Ibu menyusui 0-6 bulan',
            breastfeeding_6_12: 'Ibu menyusui 6-12 bulan'
        };

        // Display date
        if (resultDate) {
            resultDate.textContent = 'Tanggal: ' + new Date().toLocaleDateString('id-ID', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
        }

        // Get BMI description and recommendation
        function getBMIDescription(bmi, category) {
            if (bmi < 18.5) {
                return {
                    description: 'IMT di bawah 18.5 kg/m² menunjukkan berat badan kurang. Hal ini dapat disebabkan oleh asupan nutrisi yang tidak mencukupi, gangguan metabolik, atau kondisi medis tertentu.',
                    recommendation: 'Disarankan untuk meningkatkan asupan kalori secara bertahap dengan makanan bergizi seimbang. Konsultasikan dengan ahli gizi untuk program penambahan berat badan yang sehat.',
                    source: 'WHO (2000). Obesity: preventing and managing the global epidemic. Report of a WHO Consultation.'
                };
            } else if (bmi < 25) {
                return {
                    description: 'IMT dalam rentang normal (18.5-24.9 kg/m²) menunjukkan komposisi tubuh yang sehat. Pertahankan pola makan seimbang dan aktivitas fisik rutin.',
                    recommendation: 'Pertahankan pola makan sehat dan aktivitas fisik rutin untuk menjaga status gizi yang optimal.',
                    source: 'WHO (2000). Obesity: preventing and managing the global epidemic. Report of a WHO Consultation.'
                };
            } else if (bmi < 30) {
                return {
                    description: 'IMT dalam rentang 25-29.9 kg/m² menunjukkan kelebihan berat badan. Kondisi ini meningkatkan risiko penyakit metabolik dan kardiovaskular.',
                    recommendation: 'Disarankan untuk mengurangi asupan kalori dan meningkatkan aktivitas fisik. Konsultasikan dengan ahli gizi untuk program penurunan berat badan yang sehat dan berkelanjutan.',
                    source: 'WHO (2000). Obesity: preventing and managing the global epidemic. Report of a WHO Consultation.'
                };
            } else {
                return {
                    description: 'IMT ≥ 30 kg/m² menunjukkan obesitas. Kondisi ini meningkatkan risiko berbagai penyakit kronis seperti diabetes tipe 2, hipertensi, dan penyakit jantung.',
                    recommendation: 'Sangat disarankan untuk berkonsultasi dengan dokter dan ahli gizi untuk program penurunan berat badan yang terstruktur dan aman.',
                    source: 'WHO (2000). Obesity: preventing and managing the global epidemic. Report of a WHO Consultation.'
                };
            }
        }

        // Get formula details
        function getFormulaDetails(formula) {
            const details = {
                harris: {
                    name: 'Harris-Benedict Equation (1919)',
                    description: 'Rumus klasik yang dikembangkan oleh Harris dan Benedict pada tahun 1919. Meskipun lebih tua, rumus ini masih banyak digunakan.',
                    accuracy: 'Akurasi: ±10-15% untuk populasi modern',
                    source: 'Harris, J. A., & Benedict, F. G. (1919). A biometric study of human basal metabolism. Proceedings of the National Academy of Sciences, 5(12), 370-373.'
                },
                mifflin: {
                    name: 'Mifflin-St Jeor Equation (1990)',
                    description: 'Rumus yang lebih akurat untuk populasi modern. Dikembangkan berdasarkan data yang lebih baru dan dianggap sebagai standar emas untuk perhitungan BMR.',
                    accuracy: 'Akurasi: ±5-10% untuk populasi modern',
                    source: 'Mifflin, M. D., St Jeor, S. T., Hill, L. A., Scott, B. J., Daugherty, S. A., & Koh, Y. O. (1990). A new predictive equation for resting energy expenditure in healthy individuals. The American Journal of Clinical Nutrition, 51(2), 241-247.'
                },
                katch: {
                    name: 'Katch-McArdle Equation',
                    description: 'Rumus yang menggunakan Lean Body Mass (LBM) dan memerlukan persentase lemak tubuh. Lebih akurat untuk individu yang sudah mengetahui komposisi tubuhnya.',
                    accuracy: 'Akurasi: ±3-5% jika persentase lemak tubuh akurat',
                    source: 'Katch, F. I., & McArdle, W. D. (1973). Prediction of body density from simple anthropometric measurements in college-age men and women. Human Biology, 45(3), 445-454.'
                }
            };
            return details[formula] || details.mifflin;
        }

        // Get professional recommendations
        function getProfessionalRecommendations(bmi, bmiCategory, actualBodyFat, bodyFatCategory, dietGoal, dietAdjustment, maintenanceCalories, proteinGrams, proteinPercent, weight, idealWeight, specialCondition, specialCalories, specialProtein) {
            const recommendations = [];
            
            // Special condition recommendations (pregnancy/breastfeeding)
            if (specialCondition !== 'none') {
                const conditionDetails = getSpecialConditionDetails(specialCondition);
                recommendations.push({
                    category: 'Kondisi Khusus',
                    icon: specialCondition.includes('pregnant') ? 'fa-baby' : 'fa-child',
                    color: 'info',
                    title: specialCondition.includes('pregnant') ? 'Kebutuhan Gizi Ibu Hamil' : 'Kebutuhan Gizi Ibu Menyusui',
                    message: conditionDetails.message,
                    action: `Pastikan asupan kalori tambahan ${conditionDetails.calories} kkal/hari dan protein tambahan ${conditionDetails.protein} g/hari terpenuhi untuk mendukung ${specialCondition.includes('pregnant') ? 'pertumbuhan janin' : 'produksi ASI'}. Konsultasikan dengan dokter atau ahli gizi untuk monitoring yang tepat.`
                });
            }
            
            // BMI recommendations
            if (bmi < 18.5) {
                const weightDiff = idealWeight - weight;
                recommendations.push({
                    category: 'Penyesuaian Berat Badan',
                    icon: 'fa-arrow-up',
                    color: 'warning',
                    title: 'Target Penambahan Berat Badan',
                    message: `Untuk mencapai IMT normal, disarankan menambah berat badan sekitar ${Math.abs(weightDiff).toFixed(1)} kg. Target defisit kalori: ${safeDeficitMin}-${safeDeficitMax} kkal/hari (tidak disarankan untuk underweight).`,
                    action: `Tingkatkan asupan kalori secara bertahap sebesar ${Math.round(maintenanceCalories * 0.1)}-${Math.round(maintenanceCalories * 0.2)} kkal/hari untuk penambahan berat badan yang sehat.`
                });
            } else if (bmi >= 25) {
                const weightDiff = weight - idealWeight;
                recommendations.push({
                    category: 'Penyesuaian Berat Badan',
                    icon: 'fa-arrow-down',
                    color: bmi >= 30 ? 'danger' : 'warning',
                    title: 'Target Penurunan Berat Badan',
                    message: `Untuk mencapai IMT normal, disarankan mengurangi berat badan sekitar ${weightDiff.toFixed(1)} kg.`,
                    action: `Gunakan defisit kalori aman: ${safeDeficitMin}-${safeDeficitMax} kkal/hari (${Math.round((maintenanceCalories - safeDeficitMin) / maintenanceCalories * 100)}-${Math.round((maintenanceCalories - safeDeficitMax) / maintenanceCalories * 100)}% dari maintenance).`
                });
            }

            // Body fat recommendations
            if (bodyFatCategory.color === 'danger' || bodyFatCategory.color === 'warning') {
                recommendations.push({
                    category: 'Komposisi Tubuh',
                    icon: 'fa-percentage',
                    color: bodyFatCategory.color,
                    title: 'Optimasi Persentase Lemak Tubuh',
                    message: `Persentase lemak tubuh Anda (${actualBodyFat.toFixed(1)}%) termasuk kategori ${bodyFatCategory.category}.`,
                    action: dietGoal === 'deficit' 
                        ? `Fokus pada defisit kalori ${safeDeficitMin}-${safeDeficitMax} kkal/hari dengan latihan resistance training untuk mempertahankan massa otot.`
                        : `Pertimbangkan defisit kalori ringan (${safeDeficitMin}-${safeDeficitMax} kkal/hari) sambil meningkatkan aktivitas fisik.`
                });
            }

            // Diet goal recommendations
            if (dietGoal === 'deficit') {
                const currentDeficit = Math.abs(dietAdjustment);
                const safeDeficitRange = safeDeficitMax - safeDeficitMin;
                if (currentDeficit > safeDeficitRange) {
                    recommendations.push({
                        category: 'Tujuan Diet',
                        icon: 'fa-exclamation-triangle',
                        color: 'warning',
                        title: 'Defisit Kalori Terlalu Besar',
                        message: `Defisit ${currentDeficit} kkal/hari mungkin terlalu agresif dan dapat menyebabkan kehilangan massa otot.`,
                        action: `Disarankan defisit aman: ${safeDeficitMin}-${safeDeficitMax} kkal/hari (${Math.round((maintenanceCalories - safeDeficitMin) / maintenanceCalories * 100)}-${Math.round((maintenanceCalories - safeDeficitMax) / maintenanceCalories * 100)}% dari maintenance).`
                    });
                }
            } else if (dietGoal === 'surplus') {
                const currentSurplus = Math.abs(dietAdjustment);
                const safeSurplusRange = safeSurplusMax - safeSurplusMin;
                if (currentSurplus > safeSurplusRange) {
                    recommendations.push({
                        category: 'Tujuan Diet',
                        icon: 'fa-exclamation-triangle',
                        color: 'warning',
                        title: 'Surplus Kalori Terlalu Besar',
                        message: `Surplus ${currentSurplus} kkal/hari mungkin terlalu besar dan dapat menyebabkan penambahan lemak berlebih.`,
                        action: `Disarankan surplus aman: ${safeSurplusMin}-${safeSurplusMax} kkal/hari (${Math.round((safeSurplusMin - maintenanceCalories) / maintenanceCalories * 100)}-${Math.round((safeSurplusMax - maintenanceCalories) / maintenanceCalories * 100)}% dari maintenance).`
                    });
                }
            }

            // Protein recommendations for muscle gain / fat loss
            const proteinRecommended = dietGoal === 'surplus' || dietGoal === 'deficit' 
                ? Math.max(proteinGrams, Math.round(weight * 1.6)) // 1.6-2.2 g/kg for active individuals
                : Math.round(weight * 1.0); // 0.8-1.0 g/kg for sedentary
            
            if (proteinGrams < proteinRecommended && (dietGoal === 'surplus' || dietGoal === 'deficit')) {
                const proteinDiff = proteinRecommended - proteinGrams;
                recommendations.push({
                    category: 'Distribusi Makronutrien',
                    icon: 'fa-drumstick-bite',
                    color: 'info',
                    title: 'Optimasi Asupan Protein',
                    message: dietGoal === 'surplus' 
                        ? 'Untuk target muscle gain, asupan protein yang lebih tinggi dapat membantu sintesis protein otot.'
                        : 'Untuk target fat loss, protein yang lebih tinggi dapat membantu mempertahankan massa otot selama defisit kalori.',
                    action: `Tingkatkan asupan protein sebesar ${proteinDiff} g/hari (dari ${proteinGrams} g menjadi ${proteinRecommended} g) untuk hasil optimal.`
                });
            }

            return recommendations;
        }

        // Display results
        if (nutritionResults) {
            // Tentukan warna border berdasarkan kategori
            const bmiBorderColor = bmiCategory.color === 'success' ? '#10b981' : 
                                   bmiCategory.color === 'warning' ? '#f59e0b' : 
                                   bmiCategory.color === 'danger' ? '#ef4444' : '#3b82f6';
            const bodyFatBorderColor = bodyFatCategory.color === 'success' ? '#10b981' : 
                                      bodyFatCategory.color === 'warning' ? '#f59e0b' : 
                                      bodyFatCategory.color === 'danger' ? '#ef4444' : '#3b82f6';
            
            const bmiInfo = getBMIDescription(bmi, bmiCategory);
            const formulaInfo = getFormulaDetails(formula);
            
            nutritionResults.innerHTML = `
                <!-- Data Inputan Status Gizi (Hanya untuk tampilan web, tidak untuk PDF) -->
                <div class="result-section no-print">
                    <h5><i class="fas fa-user me-2"></i>Data Inputan Status Gizi</h5>
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <strong>Nama:</strong>
                            <div class="nutrition-value" style="font-size: 1.1rem;">${name || '-'}</div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <strong>Jenis Kelamin:</strong>
                            <div class="nutrition-value">${gender === 'male' ? 'Laki-laki' : 'Perempuan'}</div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <strong>Usia:</strong>
                            <div class="nutrition-value">${age} tahun</div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <strong>Berat Badan:</strong>
                            <div class="nutrition-value">${weight.toFixed(2)} kg</div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <strong>Tinggi Badan:</strong>
                            <div class="nutrition-value">${height.toFixed(1)} cm</div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <strong>Body Fat:</strong>
                            <div class="nutrition-value">${actualBodyFat ? actualBodyFat.toFixed(1) + '%' : 'Tidak diisi (diestimasi)'}</div>
                        </div>
                    </div>
                </div>

                <!-- Ringkasan Status Gizi Utama -->
                <div class="result-section">
                    <div class="card border-${bmiCategory.color} shadow-lg">
                        <div class="card-header bg-${bmiCategory.color}" style="background-color: ${bmiCategory.color === 'success' ? '#28a745' : bmiCategory.color === 'warning' ? '#ffc107' : bmiCategory.color === 'danger' ? '#dc3545' : '#17a2b8'} !important;">
                            <h5 class="mb-0" style="color: #ffffff !important; font-weight: 600;">
                                <i class="fas ${bmiCategory.color === 'success' ? 'fa-check-circle' : bmiCategory.color === 'warning' ? 'fa-exclamation-triangle' : 'fa-exclamation-circle'} me-2"></i>Status Gizi Utama: ${bmiCategory.status}
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h6 class="mb-2" style="color: ${bmiCategory.color === 'success' ? '#28a745' : bmiCategory.color === 'warning' ? '#856404' : bmiCategory.color === 'danger' ? '#dc3545' : '#17a2b8'} !important; font-weight: 600;">${bmiCategory.category}</h6>
                                    <p class="mb-2" style="color: #495057 !important;">${bmiInfo.description}</p>
                                    <div class="alert alert-${bmiCategory.color === 'danger' ? 'danger' : bmiCategory.color === 'warning' ? 'warning' : 'info'} mb-0 mt-3">
                                        <i class="fas fa-lightbulb me-2"></i><strong>Rekomendasi:</strong> ${bmiInfo.recommendation}
                                    </div>
                                </div>
                                <div class="col-md-4 text-center">
                                    <div class="mb-2">
                                        <small class="d-block" style="color: #6c757d !important; font-weight: 500;">Indeks Massa Tubuh</small>
                                        <span class="display-4 fw-bold" style="color: ${bmiCategory.color === 'success' ? '#28a745' : bmiCategory.color === 'warning' ? '#856404' : bmiCategory.color === 'danger' ? '#dc3545' : '#17a2b8'} !important;">${bmi.toFixed(2)}</span>
                                        <small class="d-block" style="color: #6c757d !important;">kg/m²</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Penilaian Status Gizi -->
                <div class="result-section">
                    <h5><i class="fas fa-chart-line me-2"></i>Penilaian Status Gizi</h5>
                    <div class="row g-3">
                        <!-- Card IMT -->
                        <div class="col-12 col-md-3">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid ${bmiBorderColor} !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color: #ffffff !important; font-weight: 600;">
                                        <i class="fas fa-weight me-2"></i><strong>Indeks Massa Tubuh</strong>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center">
                                        <h3 class="mb-3" style="color: ${bmiBorderColor};">${bmi.toFixed(2)} kg/m²</h3>
                                        <div>
                                            <span class="badge bg-${bmiCategory.color}" style="font-size: 0.9rem; padding: 0.4rem 0.8rem;">
                                                ${bmiCategory.status}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Card Persentase Lemak Tubuh -->
                        <div class="col-12 col-md-3">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid ${bodyFatBorderColor} !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color: #ffffff !important; font-weight: 600;">
                                        <i class="fas fa-percentage me-2"></i><strong>Kategori Lemak Tubuh</strong>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center">
                                        <h3 class="mb-3" style="color: ${bodyFatBorderColor};">${actualBodyFat.toFixed(1)}%</h3>
                                        <div>
                                            <span class="badge bg-${bodyFatCategory.color}" style="font-size: 0.9rem; padding: 0.4rem 0.8rem;">
                                                ${bodyFatCategory.category}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Card BB Median -->
                        <div class="col-12 col-md-3">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid #10b981 !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color: #ffffff; font-weight: 600;">
                                        <i class="fas fa-balance-scale me-2"></i><strong>Berat Badan Median</strong>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center">
                                        <h3 class="mb-0" style="color: #10b981;">${bbMedian.toFixed(2)} kg</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Card Rentang Berat Badan Normal -->
                        <div class="col-12 col-md-3">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid #10b981 !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color: #ffffff; font-weight: 600;">
                                        <i class="fas fa-chart-line me-2"></i><strong>Berat Badan Normal</strong>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center">
                                        <div class="mb-2">
                                            <h4 class="mb-0" style="color: #10b981;">${normalWeightRange.min.toFixed(2)} kg</h4>
                                        </div>
                                        <div class="mb-2">
                                            <small class="d-block text-muted mb-1">s/d</small>
                                            <h4 class="mb-0" style="color: #10b981;">${normalWeightRange.max.toFixed(2)} kg</h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kebutuhan Energi Harian -->
                <div class="result-section">
                    <h5><i class="fas fa-fire me-2"></i>Kebutuhan Energi Harian</h5>
                    <div class="row g-3">
                        <div class="col-12 col-md-3">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid #667eea !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color:rgb(253, 253, 253); font-weight: 600;">
                                        <i class="fas fa-bolt me-2"></i><strong>BMR</strong>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center">
                                        <h3 class="mb-0" style="color: #667eea;">${bmr.toLocaleString('id-ID')} kkal</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-3">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid #667eea !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color:rgb(255, 255, 255); font-weight: 600;">
                                        <i class="fas fa-fire me-2"></i><strong>Total Energi</strong>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center">
                                        <h3 class="mb-0" style="color: #667eea;">${totalCalories.toLocaleString('id-ID')} kkal</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                        ${adjustment !== 0 ? `
                        <div class="col-12 col-md-3">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid #667eea !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color:rgb(255, 255, 255); font-weight: 600;">
                                        <i class="fas fa-chart-line me-2"></i><strong>Energi Diet</strong>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center">
                                        <h3 class="mb-0" style="color: #f59e0b;">${adjustment > 0 ? '+' : ''}${adjustment} kkal</h3>
                                        <small class="text-muted">${dietGoalName}</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        ` : ''}
                        ${specialCalories > 0 ? `
                        <div class="col-12 col-md-3">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid #10b981 !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color: #10b981; font-weight: 600;">
                                        <i class="fas fa-heart me-2"></i><strong>Energi Khusus</strong>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center">
                                        <h3 class="mb-0" style="color: #10b981;">+${specialCalories} kkal</h3>
                                        <small class="text-muted">${specialConditionNames[specialCondition]}</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        ` : ''}
                    </div>
                </div>

                <!-- Distribusi Makronutrien -->
                <div class="result-section pdf-page-1-end">
                    <h5><i class="fas fa-chart-pie me-2"></i>Distribusi Makronutrien</h5>
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid #3b82f6 !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color:rgb(255, 255, 255); font-weight: 600;">
                                        <i class="fas fa-drumstick-bite me-2"></i><strong>Protein</strong>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center mb-3">
                                        <h3 class="text-primary mb-2">${proteinGrams} g</h3>
                                        <p class="mb-1"><small>${Math.round(proteinGrams * 4)} kkal</small></p>
                                        ${specialProtein > 0 ? `<p class="mb-0"><small class="text-info"><i class="fas fa-info-circle me-1"></i>Termasuk +${specialProtein} g untuk ${specialCondition.includes('pregnant') ? 'kehamilan' : 'menyusui'}</small></p>` : ''}
                                    </div>
                                    <div class="border-top pt-2 mt-2">
                                        <small class="text-muted">
                                            <strong>Rekomendasi AKG 2019:</strong> 10-20% dari total energi${specialProtein > 0 ? ` + tambahan untuk ${specialCondition.includes('pregnant') ? 'kehamilan' : 'menyusui'}` : ''}<br>
                                            <strong>Fungsi:</strong> Pertumbuhan, perbaikan jaringan, enzim, hormon${specialCondition.includes('pregnant') ? ', pertumbuhan janin' : specialCondition.includes('breastfeeding') ? ', produksi ASI' : ''}<br>
                                            <strong>Nilai kalori:</strong> 4 kkal/gram<br>
                                            <strong>Sumber:</strong> Kementerian Kesehatan RI (2019). Angka Kecukupan Gizi yang Dianjurkan untuk Masyarakat Indonesia.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid #f59e0b !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color:rgb(255, 255, 255); font-weight: 600;">
                                        <i class="fas fa-oil-can me-2"></i><strong>Lemak</strong>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center mb-3">
                                        <h3 class="mb-2" style="color: #f59e0b;">${fatGrams} g</h3>
                                        <p class="mb-1"><small>${Math.round(fatGrams * 9)} kkal</small></p>
                                    </div>
                                    <div class="border-top pt-2 mt-2">
                                        <small class="text-muted">
                                            <strong>Rekomendasi AKG 2019:</strong> 25-35% dari total energi<br>
                                            <strong>Fungsi:</strong> Sumber energi, penyerapan vitamin larut lemak, isolasi<br>
                                            <strong>Nilai kalori:</strong> 9 kkal/gram<br>
                                            <strong>Sumber:</strong> Kementerian Kesehatan RI (2019). Angka Kecukupan Gizi yang Dianjurkan untuk Masyarakat Indonesia.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid #10b981 !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color:rgb(255, 255, 255); font-weight: 600;">
                                        <i class="fas fa-bread-slice me-2"></i><strong>Karbohidrat</strong>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center mb-3">
                                        <h3 class="mb-2" style="color: #10b981;">${carbGrams} g</h3>
                                        <p class="mb-1"><small>${Math.round(carbGrams * 4)} kkal</small></p>
                                    </div>
                                    <div class="border-top pt-2 mt-2">
                                        <small class="text-muted">
                                            <strong>Rekomendasi AKG 2019:</strong> 45-65% dari total energi<br>
                                            <strong>Fungsi:</strong> Sumber energi utama, fungsi otak, aktivitas fisik<br>
                                            <strong>Nilai kalori:</strong> 4 kkal/gram<br>
                                            <strong>Sumber:</strong> Kementerian Kesehatan RI (2019). Angka Kecukupan Gizi yang Dianjurkan untuk Masyarakat Indonesia.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                ${hasBodyFatInput ? `
                <!-- Lean Body Mass -->
                <div class="result-section pdf-page-2-start">
                    <h5><i class="fas fa-dumbbell me-2"></i>Komposisi Tubuh</h5>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid #8b5cf6 !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color:rgb(255, 255, 255); font-weight: 600;">
                                        <i class="fas fa-dumbbell me-2"></i><strong>Lean Body Mass (LBM)</strong>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center mb-3">
                                        <h3 class="mb-2" style="color: #8b5cf6;">${leanBodyMass.toFixed(2)} kg</h3>
                                        <div class="small text-muted">
                                            ${((leanBodyMass / weight) * 100).toFixed(1)}% dari total berat badan
                                        </div>
                                    </div>
                                    <div class="border-top pt-2 mt-2">
                                        <small class="text-muted">
                                            <strong>Rumus:</strong> LBM = Berat Badan × (1 - BF% / 100)<br>
                                            <strong>Keterangan:</strong> LBM mencakup otot, tulang, organ, dan air tubuh. Penting untuk perhitungan BMR yang akurat.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid ${bodyFatBorderColor} !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color:rgb(255, 255, 255); font-weight: 600;">
                                        <i class="fas fa-weight me-2"></i><strong>Massa Lemak</strong>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center mb-3">
                                        <h3 class="mb-2" style="color: ${bodyFatBorderColor};">${(weight - leanBodyMass).toFixed(2)} kg</h3>
                                        <div class="small text-muted">
                                            ${actualBodyFat.toFixed(1)}% dari total berat badan
                                        </div>
                                    </div>
                                    <div class="border-top pt-2 mt-2">
                                        <small class="text-muted">
                                            <strong>Rumus:</strong> Fat Mass = Berat Badan - LBM<br>
                                            <strong>Keterangan:</strong> Massa lemak esensial dan non-esensial dalam tubuh.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                ` : ''}

                <!-- Range Defisit/Surplus Aman (Hidden in PDF) -->
                <div class="result-section no-print">
                    <h5><i class="fas fa-sliders-h me-2"></i>Range Defisit/Surplus Aman</h5>
                    <div class="card shadow-sm border-0" style="border-top: 4px solid #10b981 !important;">
                        <div class="card-header bg-white border-bottom">
                            <h6 class="mb-0" style="color:rgb(255, 255, 255); font-weight: 600;">
                                <i class="fas fa-shield-alt me-2"></i><strong>Rekomendasi Penyesuaian Kalori yang Aman</strong>
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="mb-3"><strong>Defisit Kalori (Fat Loss)</strong></h6>
                                    <div class="mb-3">
                                        <p class="mb-1"><strong>Range Aman:</strong> ${safeDeficitMin.toLocaleString('id-ID')} - ${safeDeficitMax.toLocaleString('id-ID')} kkal/hari</p>
                                        <p class="mb-1"><small class="text-muted">Penurunan: ${Math.round((maintenanceCalories - safeDeficitMin) / maintenanceCalories * 100)}% - ${Math.round((maintenanceCalories - safeDeficitMax) / maintenanceCalories * 100)}% dari maintenance</small></p>
                                        <p class="mb-0"><small class="text-muted">Defisit ${(maintenanceCalories - safeDeficitMax).toLocaleString('id-ID')} - ${(maintenanceCalories - safeDeficitMin).toLocaleString('id-ID')} kkal/hari</small></p>
                                    </div>
                                    <div class="alert alert-warning mb-0">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        <small><strong>Peringatan:</strong> Defisit lebih dari 20% dapat menyebabkan kehilangan massa otot dan penurunan metabolisme.</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="mb-3"><strong>Surplus Kalori (Muscle Gain)</strong></h6>
                                    <div class="mb-3">
                                        <p class="mb-1"><strong>Range Aman:</strong> ${safeSurplusMin.toLocaleString('id-ID')} - ${safeSurplusMax.toLocaleString('id-ID')} kkal/hari</p>
                                        <p class="mb-1"><small class="text-muted">Peningkatan: ${Math.round((safeSurplusMin - maintenanceCalories) / maintenanceCalories * 100)}% - ${Math.round((safeSurplusMax - maintenanceCalories) / maintenanceCalories * 100)}% dari maintenance</small></p>
                                        <p class="mb-0"><small class="text-muted">Surplus ${(safeSurplusMin - maintenanceCalories).toLocaleString('id-ID')} - ${(safeSurplusMax - maintenanceCalories).toLocaleString('id-ID')} kkal/hari</small></p>
                                    </div>
                                    <div class="alert alert-info mb-0">
                                        <i class="fas fa-info-circle me-2"></i>
                                        <small><strong>Tips:</strong> Surplus lebih dari 20% dapat menyebabkan penambahan lemak berlebih. Kombinasikan dengan latihan resistance training.</small>
                                    </div>
                                </div>
                            </div>
                            <div class="border-top pt-3 mt-3">
                                <p class="mb-0"><strong>Maintenance Kalori:</strong> <span class="text-primary">${maintenanceCalories.toLocaleString('id-ID')} kkal/hari</span></p>
                                <p class="mb-0"><small class="text-muted">Target kalori saat ini: <strong>${totalCalories.toLocaleString('id-ID')} kkal/hari</strong> (${dietGoal === 'deficit' ? 'Defisit' : dietGoal === 'surplus' ? 'Surplus' : 'Maintenance'})</small></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cairan & Serat -->
                <div class="result-section">
                    <h5><i class="fas fa-tint me-2"></i>Cairan & Serat</h5>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid #3b82f6 !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color:rgb(255, 255, 255); font-weight: 600;">
                                        <i class="fas fa-tint me-2"></i><strong>Kebutuhan Cairan</strong>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center mb-3">
                                        <h3 class="text-primary mb-2">${fluidTotal.toLocaleString('id-ID')} ml</h3>
                                        <p class="mb-1"><small>≈ ${(fluidTotal / 1000).toFixed(1)} liter</small></p>
                                        <p class="mb-0"><small class="text-muted">≈ ${Math.round(fluidTotal / 250)} gelas (250 ml/gelas)</small></p>
                                    </div>
                                    <div class="border-top pt-2 mt-2">
                                        <small class="text-muted">
                                            <strong>Rekomendasi:</strong> 30-35 ml/kg berat badan per hari${(specialCondition === 'breastfeeding_0_6' || specialCondition === 'breastfeeding_6_12') ? ' + 0.3-0.5 L/hari untuk menyusui' : ''}<br>
                                            <span class="hide-cairan-keterangan"><strong>Keterangan:</strong> Kebutuhan cairan meningkat dengan aktivitas fisik dan suhu lingkungan${(specialCondition === 'breastfeeding_0_6' || specialCondition === 'breastfeeding_6_12') ? '. Ibu menyusui membutuhkan tambahan cairan untuk produksi ASI' : ''}<br></span>
                                            <strong>Sumber:</strong> Institute of Medicine (2004). Dietary Reference Intakes for Water, Potassium, Sodium, Chloride, and Sulfate.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid #10b981 !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color:rgb(255, 255, 255); font-weight: 600;">
                                        <i class="fas fa-seedling me-2"></i><strong>Kebutuhan Serat</strong>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center mb-3">
                                        <h3 class="mb-2" style="color: #10b981;">${fiberRecommended} g</h3>
                                        <p class="mb-1"><small>Range: ${fiberMin}-${fiberMax} g/hari</small></p>
                                        <p class="mb-0"><small class="text-muted">${gender === 'male' ? 'Pria: 30-38 g/hari' : 'Wanita: 25-30 g/hari'}</small></p>
                                    </div>
                                    <div class="border-top pt-2 mt-2">
                                        <small class="text-muted">
                                            <strong>Rekomendasi IOM:</strong> ${gender === 'male' ? '30-38 g/hari untuk pria' : '25-30 g/hari untuk wanita'}<br>
                                            <span class="hide-cairan-keterangan"><strong>Manfaat:</strong> Kesehatan pencernaan, kontrol gula darah, kolesterol<br></span>
                                            <strong>Sumber:</strong> Institute of Medicine (2005). Dietary Reference Intakes for Energy, Carbohydrate, Fiber, Fat, Fatty Acids, Cholesterol, Protein, and Amino Acids.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabel Ringkas -->
                <div class="result-section pdf-page-2-end">
                    <h5><i class="fas fa-table me-2"></i>Ringkasan Kebutuhan Gizi</h5>
                    <div class="card shadow-sm border-0" style="border-top: 4px solid #6c757d !important;">
                        <div class="card-header bg-white border-bottom">
                            <h6 class="mb-0" style="color:rgb(255, 255, 255); font-weight: 600;">
                                <i class="fas fa-list me-2"></i><strong>Tabel Ringkas</strong>
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Parameter</th>
                                            <th>Nilai</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><strong>BMR</strong></td>
                                            <td>${bmr.toLocaleString('id-ID')} kkal/hari</td>
                                            <td>${formulaInfo.name}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>TDEE (Maintenance)</strong></td>
                                            <td>${maintenanceCalories.toLocaleString('id-ID')} kkal/hari</td>
                                            <td>BMR × PAL (${activityMultiplier})</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Target Kalori</strong></td>
                                            <td><strong class="text-primary">${totalCalories.toLocaleString('id-ID')} kkal/hari</strong></td>
                                            <td>${dietGoalName}${adjustment !== 0 ? ` (${adjustment > 0 ? '+' : ''}${adjustment} kkal)` : ''}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Protein</strong></td>
                                            <td>${proteinGrams} g (${proteinPercent}%)</td>
                                            <td>${Math.round(proteinGrams * 4)} kkal</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Lemak</strong></td>
                                            <td>${fatGrams} g (${fatPercent}%)</td>
                                            <td>${Math.round(fatGrams * 9)} kkal</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Karbohidrat</strong></td>
                                            <td>${carbGrams} g (${carbPercent.toFixed(1)}%)</td>
                                            <td>${Math.round(carbGrams * 4)} kkal</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Cairan</strong></td>
                                            <td>${fluidTotal.toLocaleString('id-ID')} ml</td>
                                            <td>≈ ${(fluidTotal / 1000).toFixed(1)} liter</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Serat</strong></td>
                                            <td>${fiberRecommended} g</td>
                                            <td>Range: ${fiberMin}-${fiberMax} g/hari</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Grafik Distribusi Makronutrien -->
                <div class="result-section pdf-page-3-start">
                    <h5><i class="fas fa-chart-pie me-2"></i>Visualisasi Distribusi Kalori</h5>
                    <div class="card shadow-sm border-0" style="border-top: 4px solid #667eea !important;">
                        <div class="card-header bg-white border-bottom">
                            <h6 class="mb-0" style="color:rgb(255, 255, 255); font-weight: 600;">
                                <i class="fas fa-chart-pie me-2"></i><strong>Distribusi Kalori per Makronutrien</strong>
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <canvas id="macroChart" style="max-height: 300px;"></canvas>
                                </div>
                                <div class="col-md-6">
                                    <div class="mt-3">
                                        <h6 class="mb-3">Distribusi Kalori:</h6>
                                        <div class="mb-2">
                                            <div class="d-flex justify-content-between mb-1">
                                                <span><i class="fas fa-circle text-primary me-2"></i>Protein</span>
                                                <strong>${Math.round(proteinGrams * 4)} kkal (${proteinPercent}%)</strong>
                                            </div>
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar bg-primary" role="progressbar" style="width: ${proteinPercent}%"></div>
                                            </div>
                                        </div>
                                        <div class="mb-2">
                                            <div class="d-flex justify-content-between mb-1">
                                                <span><i class="fas fa-circle" style="color: #f59e0b;" me-2"></i>Lemak</span>
                                                <strong>${Math.round(fatGrams * 9)} kkal (${fatPercent}%)</strong>
                                            </div>
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar" role="progressbar" style="width: ${fatPercent}%; background-color: #f59e0b;"></div>
                                            </div>
                                        </div>
                                        <div class="mb-2">
                                            <div class="d-flex justify-content-between mb-1">
                                                <span><i class="fas fa-circle text-success me-2"></i>Karbohidrat</span>
                                                <strong>${Math.round(carbGrams * 4)} kkal (${carbPercent.toFixed(1)}%)</strong>
                                            </div>
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar bg-success" role="progressbar" style="width: ${carbPercent}%"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Catatan & Saran Profesional -->
                <div class="result-section">
                    <h5><i class="fas fa-user-md me-2"></i>Catatan & Saran<span class="hide-profesional-text"></span></h5>
                    ${(() => {
                        const recommendations = getProfessionalRecommendations(bmi, bmiCategory, actualBodyFat, bodyFatCategory, dietGoal, dietAdjustment, maintenanceCalories, proteinGrams, proteinPercent, weight, idealWeight, specialCondition, specialCalories, specialProtein);
                        if (recommendations.length === 0) {
                            return `
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                <strong>Status Gizi Baik!</strong> Parameter Anda berada dalam rentang yang sehat. Pertahankan pola makan seimbang dan aktivitas fisik rutin.
                            </div>
                            `;
                        }
                        return recommendations.map(rec => `
                            <div class="card shadow-sm border-0 mb-3" style="border-top: 4px solid ${rec.color === 'success' ? '#10b981' : rec.color === 'warning' ? '#f59e0b' : rec.color === 'danger' ? '#ef4444' : '#3b82f6'} !important;">
                                <div class="card-header bg-white border-bottom">
                                    <h6 class="mb-0" style="color: ${rec.color === 'success' ? '#10b981' : rec.color === 'warning' ? '#f59e0b' : rec.color === 'danger' ? '#ef4444' : '#3b82f6'}; font-weight: 600;">
                                        <i class="fas ${rec.icon} me-2"></i><strong>${rec.title}</strong>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <p class="mb-2">${rec.message}</p>
                                    <div class="alert alert-${rec.color} mb-0">
                                        <i class="fas fa-lightbulb me-2"></i><strong>Tindakan yang Disarankan:</strong> ${rec.action}
                                    </div>
                                </div>
                            </div>
                        `).join('');
                    })()}
                </div>

                <!-- Penjelasan dan Referensi -->
                <div class="result-section">
                    <h5><i class="fas fa-book me-2"></i>Penjelasan dan Referensi</h5>
                    <div class="card shadow-sm border-0" style="border-top: 4px solid #6c757d !important;">
                        <div class="card-header bg-white border-bottom">
                            <h6 class="mb-0 text-muted" style="font-weight: 600;">
                                <i class="fas fa-info-circle me-2"></i><strong>Informasi Detail</strong>
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="mb-3"><strong>1. Indeks Massa Tubuh (IMT)</strong></h6>
                                    <p class="small text-muted mb-3">
                                        IMT adalah indikator sederhana untuk menilai status gizi berdasarkan berat badan dan tinggi badan. 
                                        Klasifikasi WHO digunakan sebagai standar internasional untuk menentukan kategori status gizi.
                                    </p>
                                    <p class="small mb-3">
                                        <strong>Klasifikasi WHO:</strong><br>
                                        • < 18.5: Kurus (Underweight)<br>
                                        • 18.5 - 24.9: Normal<br>
                                        • 25.0 - 29.9: Gemuk (Overweight)<br>
                                        • ≥ 30.0: Obesitas (Obese)
                                    </p>
                                    <p class="small text-muted mb-4">
                                        <strong>Referensi:</strong> WHO (2000). Obesity: preventing and managing the global epidemic. 
                                        Report of a WHO Consultation. WHO Technical Report Series, No. 894.
                                    </p>

                                    <h6 class="mb-3"><strong>2. Persentase Lemak Tubuh</strong></h6>
                                    <p class="small text-muted mb-3">
                                        Persentase lemak tubuh menunjukkan proporsi lemak dalam total berat badan. 
                                        Nilai normal bervariasi berdasarkan jenis kelamin dan usia.
                                    </p>
                                    <p class="small text-muted mb-4">
                                        <strong>Referensi:</strong> Deurenberg, P., Weststrate, J. A., & Seidell, J. C. (1991). 
                                        Body mass index as a measure of body fatness: age- and sex-specific prediction formulas. 
                                        British Journal of Nutrition, 65(2), 105-114.
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="mb-3"><strong>3. Basal Metabolic Rate (BMR)</strong></h6>
                                    <p class="small text-muted mb-3">
                                        BMR adalah jumlah energi yang dibutuhkan tubuh untuk fungsi dasar dalam kondisi istirahat total. 
                                        Rumus ${formulaInfo.name} digunakan untuk menghitung BMR dengan akurasi ${formulaInfo.accuracy.toLowerCase()}.
                                    </p>
                                    <p class="small text-muted mb-4">
                                        <strong>Referensi:</strong> ${formulaInfo.source}
                                    </p>

                                    <h6 class="mb-3"><strong>4. Physical Activity Level (PAL)</strong></h6>
                                    <p class="small text-muted mb-3">
                                        PAL adalah faktor pengali untuk menghitung Total Daily Energy Expenditure (TDEE) berdasarkan tingkat aktivitas fisik. 
                                        Nilai PAL yang digunakan mengikuti rekomendasi WHO.
                                    </p>
                                    <p class="small text-muted mb-4">
                                        <strong>Referensi:</strong> WHO (2004). Human energy requirements. Report of a Joint FAO/WHO/UNU Expert Consultation. 
                                        FAO Food and Nutrition Technical Report Series, No. 1.
                                    </p>

                                    <h6 class="mb-3"><strong>5. Distribusi Makronutrien</strong></h6>
                                    <p class="small text-muted mb-3">
                                        Distribusi makronutrien mengikuti rekomendasi Angka Kecukupan Gizi (AKG) Indonesia 2019. 
                                        Distribusi yang seimbang penting untuk kesehatan optimal.
                                    </p>
                                    <p class="small text-muted mb-0">
                                        <strong>Referensi:</strong> Kementerian Kesehatan RI (2019). Peraturan Menteri Kesehatan Republik Indonesia 
                                        Nomor 28 Tahun 2019 tentang Angka Kecukupan Gizi yang Dianjurkan untuk Masyarakat Indonesia.
                                    </p>
                                </div>
                            </div>
                            <div class="alert alert-info mt-4 mb-0">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <strong>Catatan Penting:</strong> Hasil perhitungan ini adalah estimasi berdasarkan data yang dimasukkan. 
                                Untuk kondisi medis tertentu, kehamilan dengan komplikasi, atau kebutuhan gizi khusus, 
                                disarankan untuk berkonsultasi dengan dokter atau ahli gizi terdaftar.
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        // Show results
        if (nutritionResultsArea) {
            nutritionResultsArea.style.display = 'block';
            nutritionResultsArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        
        // Create macro chart after results are displayed
        createMacroChart(proteinGrams, fatGrams, carbGrams);
    }

    // Function to create macro chart (reusable)
    function createMacroChart(proteinGrams, fatGrams, carbGrams) {
        setTimeout(() => {
            const macroChartCanvas = document.getElementById('macroChart');
            if (macroChartCanvas && typeof Chart !== 'undefined') {
                // Destroy existing chart if any
                if (window.macroChartInstance) {
                    window.macroChartInstance.destroy();
                }
                
                const ctx = macroChartCanvas.getContext('2d');
                const proteinCal = Math.round(proteinGrams * 4);
                const fatCal = Math.round(fatGrams * 9);
                const carbCal = Math.round(carbGrams * 4);
                
                window.macroChartInstance = new Chart(ctx, {
                    type: 'pie',
                    data: {
                        labels: ['Protein', 'Lemak', 'Karbohidrat'],
                        datasets: [{
                            data: [proteinCal, fatCal, carbCal],
                            backgroundColor: [
                                '#3b82f6',
                                '#f59e0b',
                                '#10b981'
                            ],
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 15,
                                    font: {
                                        size: 12
                                    }
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const label = context.label || '';
                                        const value = context.parsed || 0;
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const percentage = ((value / total) * 100).toFixed(1);
                                        return label + ': ' + value.toLocaleString('id-ID') + ' kkal (' + percentage + '%)';
                                    }
                                }
                            }
                        }
                    }
                });
            }
        }, 500);
    }

    function getActivityName(level) {
        const names = {
            sedentary: 'Sedentary',
            light: 'Ringan',
            moderate: 'Sedang',
            active: 'Berat'
        };
        return names[level] || level;
    }

    function getPALValue(level) {
        const palRanges = {
            sedentary: '1.40 – 1.69',
            light: '1.76',
            moderate: '2.10',
            active: '2.30 – 2.40'
        };
        return palRanges[level] || '-';
    }

    // Download PDF function
    window.downloadPDF = function() {
        const content = document.getElementById('printableContent');
        if (!content) {
            alert('Konten tidak ditemukan. Silakan hitung kebutuhan gizi terlebih dahulu.');
            return;
        }
        
        html2canvas(content, {
            scale: 2,
            useCORS: true,
            logging: false,
            onclone: function(clonedDoc) {
                // Sembunyikan semua button hanya di clone
                const clonedButtons = clonedDoc.querySelectorAll('button, .btn, [class*="btn"], input[type="button"], input[type="submit"]');
                clonedButtons.forEach(function(btn) {
                    btn.style.display = 'none';
                    btn.style.visibility = 'hidden';
                });
                
                // Sembunyikan elemen dengan class no-print (termasuk Data Inputan Status Gizi)
                const noPrintElements = clonedDoc.querySelectorAll('.no-print');
                noPrintElements.forEach(function(el) {
                    el.style.display = 'none';
                    el.style.visibility = 'hidden';
                    el.style.height = '0';
                    el.style.overflow = 'hidden';
                });
            },
            ignoreElements: function(element) {
                return element.tagName === 'BUTTON' || 
                       element.classList.contains('btn') ||
                       element.classList.contains('no-print') ||
                       element.closest('button') !== null ||
                       element.closest('.btn') !== null ||
                       element.closest('.no-print') !== null ||
                       (element.tagName === 'INPUT' && (element.type === 'button' || element.type === 'submit'));
            }
        }).then(function(canvas) {
            const { jsPDF } = window.jspdf;
            const imgWidth = 210; // A4 width in mm
            const pageHeight = 297; // A4 height in mm
            const margin = 10; // margin in mm
            
            // Buat PDF
            const doc = new jsPDF('p', 'mm', 'a4');
            
            const imgData = canvas.toDataURL('image/jpeg', 0.95);
            const imgHeight = (canvas.height * imgWidth) / canvas.width;
            const usablePageHeight = pageHeight - (margin * 2); // Tinggi halaman yang bisa digunakan (277mm)
            const imgWidthMM = imgWidth - (margin * 2); // Lebar gambar dengan margin (190mm)
            
            let yPosition = 0; // Posisi Y di canvas (dalam pixel)
            let pageNumber = 0;
            const maxPages = 3; // Maksimal 3 halaman
            
            // Potong gambar menjadi beberapa halaman (maksimal 3 halaman)
            while (yPosition < canvas.height && pageNumber < maxPages) {
                if (pageNumber > 0) {
                    doc.addPage();
                }
                
                // Hitung tinggi bagian yang akan ditampilkan di halaman ini
                const remainingHeight = canvas.height - yPosition;
                const pageHeightPx = Math.min(remainingHeight, (usablePageHeight * canvas.width) / imgWidth);
                
                // Buat canvas baru untuk potongan gambar ini
                const pageCanvas = document.createElement('canvas');
                pageCanvas.width = canvas.width;
                pageCanvas.height = pageHeightPx;
                const pageCtx = pageCanvas.getContext('2d');
                
                // Salin bagian gambar yang sesuai
                pageCtx.drawImage(
                    canvas,
                    0, yPosition, // Source: mulai dari yPosition
                    canvas.width, pageHeightPx, // Source: lebar penuh, tinggi sesuai
                    0, 0, // Destination: mulai dari (0,0)
                    canvas.width, pageHeightPx // Destination: ukuran sama
                );
                
                const pageImgData = pageCanvas.toDataURL('image/jpeg', 0.95);
                const pageImgHeight = (pageHeightPx * imgWidthMM) / canvas.width;
                
                // Tambahkan gambar ke PDF
                doc.addImage(pageImgData, 'JPEG', margin, margin, imgWidthMM, pageImgHeight);
                
                // Pindah ke bagian berikutnya
                yPosition += pageHeightPx;
                pageNumber++;
            }
            
            // Simpan PDF
            doc.save('kebutuhan-gizi-dewasa.pdf');
        }).catch(function(error) {
            console.error('Error generating PDF:', error);
            const errorMessage = error && error.message ? error.message : (error && error.toString ? error.toString() : 'Unknown error');
            alert('Terjadi kesalahan saat membuat PDF: ' + errorMessage + '\n\nSilakan coba lagi atau gunakan download PNG.');
        });
    };

    // Download PNG function
    window.downloadPNG = function() {
        const content = document.getElementById('printableContent');
        if (!content) {
            alert('Konten tidak ditemukan. Silakan hitung kebutuhan gizi terlebih dahulu.');
            return;
        }
        
        // JANGAN sembunyikan di DOM asli, hanya di clone untuk html2canvas
        html2canvas(content, {
            scale: 2,
            useCORS: true,
            logging: false,
            onclone: function(clonedDoc) {
                // Sembunyikan semua button hanya di clone
                const clonedButtons = clonedDoc.querySelectorAll('button, .btn, [class*="btn"], input[type="button"], input[type="submit"]');
                clonedButtons.forEach(function(btn) {
                    btn.style.display = 'none';
                    btn.style.visibility = 'hidden';
                });
                
                // Sembunyikan elemen dengan class no-print (termasuk Data Inputan Status Gizi)
                const noPrintElements = clonedDoc.querySelectorAll('.no-print');
                noPrintElements.forEach(function(el) {
                    el.style.display = 'none';
                    el.style.visibility = 'hidden';
                    el.style.height = '0';
                    el.style.overflow = 'hidden';
                });
            },
            ignoreElements: function(element) {
                return element.tagName === 'BUTTON' || 
                       element.classList.contains('btn') ||
                       element.classList.contains('no-print') ||
                       element.closest('button') !== null ||
                       element.closest('.btn') !== null ||
                       element.closest('.no-print') !== null ||
                       (element.tagName === 'INPUT' && (element.type === 'button' || element.type === 'submit'));
            }
        }).then(function(canvas) {
            // Konversi canvas ke blob dan download
            canvas.toBlob(function(blob) {
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = 'kebutuhan-gizi-dewasa.png';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                URL.revokeObjectURL(url);
            }, 'image/png');
        }).catch(function(error) {
            console.error('Error generating PNG:', error);
            const errorMessage = error && error.message ? error.message : (error && error.toString ? error.toString() : 'Unknown error');
            alert('Terjadi kesalahan saat membuat PNG: ' + errorMessage);
        });
    };
});
