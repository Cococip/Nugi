// Kalkulator Gizi Anak & Remaja (5-19 Tahun)
// Berbasis Permenkes Nomor 2 Tahun 2020 tentang Standar Antropometri Anak
// Menggunakan data IMT dari Permenkes Nomor 2 Tahun 2020
// Menggunakan data WHO Growth Reference 2007 untuk BB/U dan TB/U dari database

// Cache untuk data LMS dari database
let WHO_LMS_CACHE = {
    'BB/U': { male: {}, female: {} },
    'TB/U': { male: {}, female: {} }
};

// Function untuk mengambil data LMS dari database
async function loadLMSDataFromDatabase(indicatorType, gender) {
    const cacheKey = indicatorType;
    const genderKey = gender;
    
    // Cek cache dulu
    if (WHO_LMS_CACHE[cacheKey] && WHO_LMS_CACHE[cacheKey][genderKey] && 
        Object.keys(WHO_LMS_CACHE[cacheKey][genderKey]).length > 0) {
        return WHO_LMS_CACHE[cacheKey][genderKey];
    }
    
    try {
        // Map indicator type untuk API
        let typeParam = 'BBU';
        if (indicatorType === 'BB/U') typeParam = 'BBU';
        else if (indicatorType === 'TB/U') typeParam = 'TBU';
        else if (indicatorType === 'IMT/U') typeParam = 'IMTU';
        
        const response = await fetch(
            `${BASE_URL}ajax/get-who-lms-from-database.php?type=${typeParam}&gender=${gender}&age_range=5-19-years`
        );
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const result = await response.json();
        
        if (result.success && result.data && typeof result.data === 'object') {
            // Convert data dari database ke format yang diharapkan
            const lmsData = {};
            let validCount = 0;
            for (const [key, value] of Object.entries(result.data)) {
                // Key dari database: 20000 + age_years (20005-20019)
                // Convert ke age_years untuk digunakan sebagai key
                const ageYears = parseInt(key) - 20000;
                if (ageYears >= 5 && ageYears <= 19) {
                    // Validasi value
                    if (value && typeof value === 'object' && 
                        typeof value.L === 'number' && 
                        typeof value.M === 'number' && 
                        typeof value.S === 'number' &&
                        !isNaN(value.L) && !isNaN(value.M) && !isNaN(value.S)) {
                        lmsData[ageYears] = [value.L, value.M, value.S];
                        validCount++;
                    } else {
                        console.warn(`Data LMS tidak valid untuk usia ${ageYears}:`, value);
                    }
                }
            }
            
            // Validasi: pastikan ada data yang valid
            if (Object.keys(lmsData).length > 0) {
                // Simpan ke cache
                if (!WHO_LMS_CACHE[cacheKey]) {
                    WHO_LMS_CACHE[cacheKey] = { male: {}, female: {} };
                }
                WHO_LMS_CACHE[cacheKey][genderKey] = lmsData;
                
                // Log untuk debugging - menunjukkan bahwa data dari database digunakan
                console.log(`✅ Data LMS dari DATABASE digunakan: ${indicatorType} - ${gender} (${validCount} usia valid: ${Object.keys(lmsData).join(', ')} tahun)`);
                
                return lmsData;
            } else {
                console.warn(`⚠️ Data LMS dari database kosong atau tidak valid untuk ${indicatorType} - ${gender}, menggunakan data fallback`);
                return null;
            }
        } else {
            console.warn(`⚠️ Data LMS tidak ditemukan di database untuk ${indicatorType} - ${gender}, menggunakan data fallback`);
            return null;
        }
    } catch (error) {
        console.error('Error loading LMS data from database:', error);
        return null;
    }
}

// Permenkes Nomor 2 Tahun 2020 LMS parameters (Lambda-Mu-Sigma) untuk perhitungan Z-score IMT
// Data berdasarkan Permenkes Nomor 2 Tahun 2020
// L = Lambda (power), M = Median, S = Coefficient of Variation

// BMI-for-age LMS parameters - Permenkes Nomor 2 Tahun 2020
// TODO: Isi dengan data dari file Excel "Permenkes Nomor 2 Tahun 2020 (1) (4).xlsx" dan "Permenkes Nomor 2 Tahun 2020 (1) (3).xlsx"
const PERMENKES_BMI_LMS = {
    male: {
        // Age in years: [L, M, S] 
        // TODO: Ganti dengan data dari "Permenkes Nomor 2 Tahun 2020 (1) (4).xlsx"
        5: [-0.3053, 15.3, 0.1377], // PLACEHOLDER - Ganti dengan data Permenkes
        6: [-0.2708, 15.2, 0.1377],
        7: [-0.2363, 15.1, 0.1377],
        8: [-0.2018, 15.0, 0.1377],
        9: [-0.1673, 14.9, 0.1377],
        10: [-0.1328, 14.8, 0.1377],
        11: [-0.0983, 14.7, 0.1377],
        12: [-0.0638, 14.6, 0.1377],
        13: [-0.0293, 14.5, 0.1377],
        14: [0.0052, 14.4, 0.1377],
        15: [0.0397, 14.3, 0.1377],
        16: [0.0742, 14.2, 0.1377],
        17: [0.1087, 14.1, 0.1377],
        18: [0.1432, 14.0, 0.1377],
        19: [0.1777, 13.9, 0.1377]
    },
    female: {
        // Age in years: [L, M, S]
        // TODO: Ganti dengan data dari "Permenkes Nomor 2 Tahun 2020 (1) (3).xlsx"
        5: [-0.3053, 15.0, 0.1377], // PLACEHOLDER - Ganti dengan data Permenkes
        6: [-0.2708, 14.9, 0.1377],
        7: [-0.2363, 14.8, 0.1377],
        8: [-0.2018, 14.7, 0.1377],
        9: [-0.1673, 14.6, 0.1377],
        10: [-0.1328, 14.5, 0.1377],
        11: [-0.0983, 14.4, 0.1377],
        12: [-0.0638, 14.3, 0.1377],
        13: [-0.0293, 14.2, 0.1377],
        14: [0.0052, 14.1, 0.1377],
        15: [0.0397, 14.0, 0.1377],
        16: [0.0742, 13.9, 0.1377],
        17: [0.1087, 13.8, 0.1377],
        18: [0.1432, 13.7, 0.1377],
        19: [0.1777, 13.6, 0.1377]
    }
};

// Weight-for-age (BB/U) LMS parameters - WHO Growth Reference 2007
// Data akan diambil dari database, fallback ke data hardcoded jika database tidak tersedia
const WHO_WEIGHT_FOR_AGE_LMS_FALLBACK = {
    male: {
        // Age in years: [L, M (kg), S]
        5: [-0.3833, 18.3, 0.1377],
        6: [-0.3833, 20.5, 0.1377],
        7: [-0.3833, 22.9, 0.1377],
        8: [-0.3833, 25.4, 0.1377],
        9: [-0.3833, 28.1, 0.1377],
        10: [-0.3833, 31.2, 0.1377]
    },
    female: {
        5: [-0.3833, 18.2, 0.1377],
        6: [-0.3833, 20.2, 0.1377],
        7: [-0.3833, 22.4, 0.1377],
        8: [-0.3833, 25.0, 0.1377],
        9: [-0.3833, 28.2, 0.1377],
        10: [-0.3833, 31.9, 0.1377]
    }
};

// Height-for-age (TB/U) LMS parameters - WHO Growth Reference 2007
// Data akan diambil dari database, fallback ke data hardcoded jika database tidak tersedia
// Data lengkap untuk usia 5-19 tahun
const WHO_HEIGHT_FOR_AGE_LMS_FALLBACK = {
    male: {
        // Age in years: [L, M (cm), S]
        5: [1.1636, 110.0, 0.0406],
        6: [1.1636, 116.0, 0.0406],
        7: [1.1636, 121.7, 0.0406],
        8: [1.1636, 127.3, 0.0406],
        9: [1.1636, 132.6, 0.0406],
        10: [1.1636, 137.8, 0.0406],
        11: [1.1636, 143.0, 0.0406],
        12: [1.1636, 149.1, 0.0406],
        13: [1.1636, 156.0, 0.0406],
        14: [1.1636, 163.2, 0.0406],
        15: [1.1636, 169.0, 0.0406],
        16: [1.1636, 173.0, 0.0406],
        17: [1.1636, 175.5, 0.0406],
        18: [1.1636, 176.5, 0.0406],
        19: [1.1636, 177.0, 0.0406]
    },
    female: {
        5: [1.1636, 109.4, 0.0406],
        6: [1.1636, 115.1, 0.0406],
        7: [1.1636, 120.8, 0.0406],
        8: [1.1636, 126.6, 0.0406],
        9: [1.1636, 132.5, 0.0406],
        10: [1.1636, 138.6, 0.0406],
        11: [1.1636, 145.0, 0.0406],
        12: [1.1636, 151.2, 0.0406],
        13: [1.1636, 155.8, 0.0406],
        14: [1.1636, 158.1, 0.0406],
        15: [1.1636, 159.2, 0.0406],
        16: [1.1636, 159.7, 0.0406],
        17: [1.1636, 159.8, 0.0406],
        18: [1.1636, 159.8, 0.0406],
        19: [1.1636, 159.8, 0.0406]
    }
};


// Generic function to calculate Z-score using LMS method
// Rumus Z-Score LMS (Lambda-Mu-Sigma):
// Jika L ≠ 0: Z = ((X/M)^L - 1) / (L × S)
// Jika L = 0: Z = ln(X/M) / S
// dimana:
//   X = nilai yang diukur (BB, TB, atau IMT)
//   M = Median (Mu) untuk usia dan jenis kelamin tertentu
//   L = Lambda (parameter power transformation)
//   S = Sigma (koefisien variasi)
function calculateZScoreLMS(value, ageYears, lmsData, gender) {
    const ageInt = Math.floor(ageYears);
    const ageDecimal = ageYears - ageInt;
    
    const genderData = gender === 'male' ? lmsData.male : lmsData.female;
    
    // Validasi: pastikan genderData adalah object dan tidak kosong
    if (!genderData || typeof genderData !== 'object' || Object.keys(genderData).length === 0) {
        console.error('Error: genderData tidak valid atau kosong', genderData);
        return {
            zScore: 0,
            percentile: 50,
            L: 0,
            M: 0,
            S: 0.1,
            median: 0,
            formulaDetail: 'Error: Data LMS tidak tersedia',
            interpolationNote: 'Error: Data LMS tidak tersedia untuk usia ini'
        };
    }
    
    // Helper function untuk mendapatkan data terdekat yang tersedia
    function getNearestData(age) {
        // Cari data terdekat yang tersedia
        let nearestAge = age;
        if (!genderData[nearestAge]) {
            // Cari usia terdekat yang ada datanya
            const availableAges = Object.keys(genderData).map(Number).sort((a, b) => a - b);
            if (availableAges.length === 0) {
                return null;
            }
            // Cari yang paling dekat
            nearestAge = availableAges.reduce((prev, curr) => {
                return Math.abs(curr - age) < Math.abs(prev - age) ? curr : prev;
            });
        }
        return genderData[nearestAge];
    }
    
    let L, M, S;
    let interpolationNote = '';
    
    // Interpolasi parameter LMS berdasarkan usia
    if (ageInt < 5) {
        const data5 = getNearestData(5);
        if (!data5 || !Array.isArray(data5) || data5.length < 3) {
            console.error('Error: Data untuk usia 5 tahun tidak tersedia');
            return {
                zScore: 0,
                percentile: 50,
                L: 0,
                M: 0,
                S: 0.1,
                median: 0,
                formulaDetail: 'Error: Data LMS tidak tersedia untuk usia < 5 tahun',
                interpolationNote: 'Error: Data LMS tidak tersedia'
            };
        }
        [L, M, S] = data5;
        interpolationNote = `Menggunakan parameter usia 5 tahun (usia < 5 tahun)`;
    } else if (ageInt >= 19) {
        const data19 = getNearestData(19);
        if (!data19 || !Array.isArray(data19) || data19.length < 3) {
            console.error('Error: Data untuk usia 19 tahun tidak tersedia');
            return {
                zScore: 0,
                percentile: 50,
                L: 0,
                M: 0,
                S: 0.1,
                median: 0,
                formulaDetail: 'Error: Data LMS tidak tersedia untuk usia ≥ 19 tahun',
                interpolationNote: 'Error: Data LMS tidak tersedia'
            };
        }
        [L, M, S] = data19;
        interpolationNote = `Menggunakan parameter usia 19 tahun (usia ≥ 19 tahun)`;
    } else {
        // Interpolasi linear antara usia integer
        const data1 = getNearestData(ageInt);
        const data2 = getNearestData(ageInt + 1);
        
        if (!data1 || !Array.isArray(data1) || data1.length < 3 ||
            !data2 || !Array.isArray(data2) || data2.length < 3) {
            console.error('Error: Data untuk interpolasi tidak tersedia', { ageInt, data1, data2 });
            return {
                zScore: 0,
                percentile: 50,
                L: 0,
                M: 0,
                S: 0.1,
                median: 0,
                formulaDetail: 'Error: Data LMS tidak tersedia untuk interpolasi',
                interpolationNote: 'Error: Data LMS tidak tersedia'
            };
        }
        
        const [L1, M1, S1] = data1;
        const [L2, M2, S2] = data2;
        
        L = L1 + (L2 - L1) * ageDecimal;
        M = M1 + (M2 - M1) * ageDecimal;
        S = S1 + (S2 - S1) * ageDecimal;
        
        interpolationNote = `Interpolasi linear: L = ${L1.toFixed(4)} + (${L2.toFixed(4)} - ${L1.toFixed(4)}) × ${ageDecimal.toFixed(2)} = ${L.toFixed(4)}<br>
                            M = ${M1.toFixed(2)} + (${M2.toFixed(2)} - ${M1.toFixed(2)}) × ${ageDecimal.toFixed(2)} = ${M.toFixed(2)}<br>
                            S = ${S1.toFixed(4)} + (${S2.toFixed(4)} - ${S1.toFixed(4)}) × ${ageDecimal.toFixed(2)} = ${S.toFixed(4)}`;
    }
    
    // Hitung Z-score menggunakan rumus LMS
    let zScore;
    let formulaDetail = '';
    
    if (Math.abs(L) < 0.0001) {
        // L ≈ 0, gunakan transformasi logaritma
        const ratio = value / M;
        const logRatio = Math.log(ratio);
        zScore = logRatio / S;
        formulaDetail = `Karena L ≈ 0, menggunakan rumus: Z = ln(X/M) / S<br>
                        Z = ln(${value.toFixed(2)}/${M.toFixed(2)}) / ${S.toFixed(4)}<br>
                        Z = ln(${ratio.toFixed(4)}) / ${S.toFixed(4)}<br>
                        Z = ${logRatio.toFixed(4)} / ${S.toFixed(4)}<br>
                        Z = ${zScore.toFixed(4)}`;
    } else {
        // L ≠ 0, gunakan Box-Cox transformation
        const ratio = value / M;
        const ratioToL = Math.pow(ratio, L);
        const numerator = ratioToL - 1;
        const denominator = L * S;
        zScore = numerator / denominator;
        formulaDetail = `Rumus: Z = ((X/M)^L - 1) / (L × S)<br>
                        Z = ((${value.toFixed(2)}/${M.toFixed(2)})^${L.toFixed(4)} - 1) / (${L.toFixed(4)} × ${S.toFixed(4)})<br>
                        Z = (${ratio.toFixed(4)}^${L.toFixed(4)} - 1) / ${denominator.toFixed(4)}<br>
                        Z = (${ratioToL.toFixed(4)} - 1) / ${denominator.toFixed(4)}<br>
                        Z = ${numerator.toFixed(4)} / ${denominator.toFixed(4)}<br>
                        Z = ${zScore.toFixed(4)}`;
    }
    
    // Hitung percentile
    const percentile = calculatePercentileFromZScore(zScore);
    
    return {
        zScore: parseFloat(zScore.toFixed(2)),
        percentile: percentile,
        L: L,
        M: M,
        S: S,
        median: M,
        formulaDetail: formulaDetail,
        interpolationNote: interpolationNote,
        calculationSteps: {
            value: value,
            ageYears: ageYears,
            ageInt: ageInt,
            ageDecimal: ageDecimal,
            L: L,
            M: M,
            S: S,
            ratio: value / M,
            zScore: zScore
        }
    };
}

// Calculate Weight-for-age (BB/U) Z-score
async function calculateWeightForAgeZScore(weight, ageYears, gender) {
    // Load data dari database dengan prioritas tertinggi
    const lmsData = await loadLMSDataFromDatabase('BB/U', gender);
    
    // Gunakan data dari database jika tersedia dan valid, jika tidak gunakan fallback
    let lmsDataToUse;
    let dataSource = 'fallback'; // Track sumber data untuk logging
    
    if (lmsData && Object.keys(lmsData).length > 0) {
        // Validasi: pastikan data untuk usia yang diminta tersedia
        const ageInt = Math.floor(ageYears);
        const hasDataForAge = lmsData[ageInt] || lmsData[ageInt + 1] || lmsData[Math.min(ageInt, 19)] || lmsData[Math.min(ageInt + 1, 19)];
        
        if (hasDataForAge) {
            lmsDataToUse = { male: lmsData, female: lmsData };
            dataSource = 'database';
        } else {
            console.warn(`⚠️ Data database tidak tersedia untuk usia ${ageYears} tahun, menggunakan fallback`);
            const fallback = gender === 'male' ? WHO_WEIGHT_FOR_AGE_LMS_FALLBACK.male : WHO_WEIGHT_FOR_AGE_LMS_FALLBACK.female;
            lmsDataToUse = { male: fallback, female: fallback };
        }
    } else {
        // Gunakan fallback data jika database tidak tersedia
        const fallback = gender === 'male' ? WHO_WEIGHT_FOR_AGE_LMS_FALLBACK.male : WHO_WEIGHT_FOR_AGE_LMS_FALLBACK.female;
        lmsDataToUse = { male: fallback, female: fallback };
    }
    
    const result = calculateZScoreLMS(weight, ageYears, lmsDataToUse, gender);
    
    // Tambahkan informasi sumber data ke result
    if (result) {
        result.dataSource = dataSource;
    }
    
    return result;
}

// Calculate Height-for-age (TB/U) Z-score
async function calculateHeightForAgeZScore(height, ageYears, gender) {
    // Load data dari database dengan prioritas tertinggi
    const lmsData = await loadLMSDataFromDatabase('TB/U', gender);
    
    // Gunakan data dari database jika tersedia dan valid, jika tidak gunakan fallback
    let lmsDataToUse;
    let dataSource = 'fallback'; // Track sumber data untuk logging
    
    if (lmsData && Object.keys(lmsData).length > 0) {
        // Validasi: pastikan data untuk usia yang diminta tersedia
        const ageInt = Math.floor(ageYears);
        const hasDataForAge = lmsData[ageInt] || lmsData[ageInt + 1] || lmsData[Math.min(ageInt, 19)] || lmsData[Math.min(ageInt + 1, 19)];
        
        if (hasDataForAge) {
            lmsDataToUse = { male: lmsData, female: lmsData };
            dataSource = 'database';
        } else {
            console.warn(`⚠️ Data database tidak tersedia untuk usia ${ageYears} tahun, menggunakan fallback`);
            const fallback = gender === 'male' ? WHO_HEIGHT_FOR_AGE_LMS_FALLBACK.male : WHO_HEIGHT_FOR_AGE_LMS_FALLBACK.female;
            lmsDataToUse = { male: fallback, female: fallback };
        }
    } else {
        // Gunakan fallback data jika database tidak tersedia
        const fallback = gender === 'male' ? WHO_HEIGHT_FOR_AGE_LMS_FALLBACK.male : WHO_HEIGHT_FOR_AGE_LMS_FALLBACK.female;
        lmsDataToUse = { male: fallback, female: fallback };
    }
    
    const result = calculateZScoreLMS(height, ageYears, lmsDataToUse, gender);
    
    // Tambahkan informasi sumber data ke result
    if (result) {
        result.dataSource = dataSource;
    }
    
    return result;
}

// Calculate BMI-for-age Z-score using LMS method
// Prioritas: Database (WHO) > Fallback (Permenkes)
async function calculateBMIForAgeZScore(bmi, ageYears, gender) {
    const ageInt = Math.floor(ageYears);
    const ageDecimal = ageYears - ageInt;
    
    // Load data dari database dengan prioritas tertinggi (WHO)
    const lmsData = await loadLMSDataFromDatabase('IMT/U', gender);
    
    // Gunakan data dari database jika tersedia dan valid, jika tidak gunakan fallback Permenkes
    let genderData;
    let dataSource = 'fallback'; // Track sumber data untuk logging
    
    if (lmsData && Object.keys(lmsData).length > 0) {
        // Data dari database tersedia - SELALU gunakan database jika ada data
        // Convert format dari database ke format yang diharapkan
        genderData = {};
        for (const [age, lms] of Object.entries(lmsData)) {
            genderData[parseInt(age)] = lms;
        }
        dataSource = 'database';
        
        // Log detail data yang tersedia
        const availableAges = Object.keys(lmsData).map(a => parseInt(a)).sort((a, b) => a - b);
        console.log(`✅ Data IMT/U dari DATABASE tersedia untuk ${gender}: usia ${availableAges.join(', ')} tahun`);
        
        // Validasi: pastikan data untuk usia yang diminta tersedia atau bisa diinterpolasi
        const hasDataForAge = lmsData[ageInt] || lmsData[ageInt + 1] || lmsData[Math.min(ageInt, 19)] || lmsData[Math.min(ageInt + 1, 19)];
        
        if (!hasDataForAge) {
            // Jika tidak ada data untuk usia tertentu, gunakan data terdekat yang tersedia
            const availableAgesSorted = availableAges;
            const nearestAge = availableAgesSorted.reduce((prev, curr) => {
                return Math.abs(curr - ageInt) < Math.abs(prev - ageInt) ? curr : prev;
            });
            console.warn(`⚠️ Data database tidak tersedia untuk usia ${ageYears} tahun, menggunakan data terdekat usia ${nearestAge} tahun`);
        }
    } else {
        // Gunakan fallback data Permenkes jika database tidak tersedia
        console.warn(`⚠️ Data IMT/U dari database tidak tersedia untuk ${gender}, menggunakan fallback Permenkes`);
        genderData = gender === 'male' ? PERMENKES_BMI_LMS.male : PERMENKES_BMI_LMS.female;
    }
    
    // Interpolate between ages if needed
    let L, M, S;
    let interpolationNote = '';
    
    if (ageInt < 5) {
        // Use age 5 parameters
        [L, M, S] = genderData[5];
        interpolationNote = `Menggunakan parameter usia 5 tahun (usia < 5 tahun)`;
    } else if (ageInt >= 19) {
        // Use age 19 parameters
        [L, M, S] = genderData[19];
        interpolationNote = `Menggunakan parameter usia 19 tahun (usia ≥ 19 tahun)`;
    } else {
        // Interpolate between ageInt and ageInt + 1
        const [L1, M1, S1] = genderData[ageInt] || genderData[Math.min(ageInt, 19)];
        const [L2, M2, S2] = genderData[ageInt + 1] || genderData[Math.min(ageInt + 1, 19)];
        
        L = L1 + (L2 - L1) * ageDecimal;
        M = M1 + (M2 - M1) * ageDecimal;
        S = S1 + (S2 - S1) * ageDecimal;
        
        interpolationNote = `Interpolasi linear: L = ${L1.toFixed(4)} + (${L2.toFixed(4)} - ${L1.toFixed(4)}) × ${ageDecimal.toFixed(2)} = ${L.toFixed(4)}<br>
                            M = ${M1.toFixed(2)} + (${M2.toFixed(2)} - ${M1.toFixed(2)}) × ${ageDecimal.toFixed(2)} = ${M.toFixed(2)}<br>
                            S = ${S1.toFixed(4)} + (${S2.toFixed(4)} - ${S1.toFixed(4)}) × ${ageDecimal.toFixed(2)} = ${S.toFixed(4)}`;
    }
    
    // Calculate Z-score using LMS formula
    // Z = ((X/M)^L - 1) / (L * S) if L != 0
    // Z = ln(X/M) / S if L == 0
    let zScore;
    let formulaDetail = '';
    
    if (Math.abs(L) < 0.0001) {
        // L ≈ 0, use log transformation
        const ratio = bmi / M;
        const logRatio = Math.log(ratio);
        zScore = logRatio / S;
        formulaDetail = `Karena L ≈ 0, menggunakan rumus: Z = ln(IMT/M) / S<br>
                        Z = ln(${bmi.toFixed(2)}/${M.toFixed(2)}) / ${S.toFixed(4)}<br>
                        Z = ln(${ratio.toFixed(4)}) / ${S.toFixed(4)}<br>
                        Z = ${logRatio.toFixed(4)} / ${S.toFixed(4)}<br>
                        Z = ${zScore.toFixed(4)}`;
    } else {
        // Use Box-Cox transformation
        const ratio = bmi / M;
        const ratioToL = Math.pow(ratio, L);
        const numerator = ratioToL - 1;
        const denominator = L * S;
        zScore = numerator / denominator;
        formulaDetail = `Rumus: Z = ((IMT/M)^L - 1) / (L × S)<br>
                        Z = ((${bmi.toFixed(2)}/${M.toFixed(2)})^${L.toFixed(4)} - 1) / (${L.toFixed(4)} × ${S.toFixed(4)})<br>
                        Z = (${ratio.toFixed(4)}^${L.toFixed(4)} - 1) / ${denominator.toFixed(4)}<br>
                        Z = (${ratioToL.toFixed(4)} - 1) / ${denominator.toFixed(4)}<br>
                        Z = ${numerator.toFixed(4)} / ${denominator.toFixed(4)}<br>
                        Z = ${zScore.toFixed(4)}`;
    }
    
    // Calculate percentile
    const percentile = calculatePercentileFromZScore(zScore);
    
    const result = {
        zScore: parseFloat(zScore.toFixed(2)),
        percentile: percentile,
        L: L,
        M: M,
        S: S,
        median: M,
        medianBMI: M,  // Backward compatibility
        formulaDetail: formulaDetail,
        interpolationNote: interpolationNote,
        dataSource: dataSource, // Tambahkan informasi sumber data
        calculationSteps: {
            bmi: bmi,
            ageYears: ageYears,
            ageInt: ageInt,
            ageDecimal: ageDecimal,
            L: L,
            M: M,
            S: S,
            ratio: bmi / M,
            zScore: zScore
        }
    };
    
    // Log untuk debugging
    if (dataSource === 'database') {
        console.log(`✅ Data BMI LMS dari DATABASE digunakan: IMT/U - ${gender} (usia ${ageYears} tahun)`);
    }
    
    return result;
}

// Calculate percentile from Z-score
function calculatePercentileFromZScore(zScore) {
    // Using standard normal distribution approximation
    if (zScore <= -3) return 0.1;
    if (zScore <= -2) return 2.3;
    if (zScore <= -1.5) return 6.7;
    if (zScore <= -1) return 15.9;
    if (zScore <= -0.5) return 30.9;
    if (zScore <= 0) return 50.0;
    if (zScore <= 0.5) return 69.1;
    if (zScore <= 1) return 84.1;
    if (zScore <= 1.5) return 93.3;
    if (zScore <= 2) return 97.7;
    if (zScore <= 3) return 99.9;
    return 99.9;
}

// Get status gizi based on Z-score (WHO 2007 classification)
function getNutritionStatusFromZScore(zScore, indicatorType = 'BMI') {
    let status, classification, category, color, icon, description;
    
    // Khusus untuk TB/U (Tinggi Badan per Umur) - kategori berbeda
    if (indicatorType === 'TB/U') {
        if (zScore < -3) {
            status = 'Sangat Pendek';
            classification = 'Severely Stunted';
            category = 'Stunting Berat';
            color = 'danger';
            icon = 'fa-exclamation-triangle';
            description = 'Tinggi badan sangat rendah untuk usia (Z-score < -3). Stunting berat.';
        } else if (zScore >= -3 && zScore < -2) {
            status = 'Pendek';
            classification = 'Stunted';
            category = 'Stunting';
            color = 'warning';
            icon = 'fa-exclamation-circle';
            description = 'Tinggi badan di bawah normal untuk usia (Z-score -3 hingga -2). Stunting.';
        } else if (zScore >= -2 && zScore <= 2) {
            status = 'Normal';
            classification = 'Normal';
            category = 'Tinggi Badan Normal';
            color = 'success';
            icon = 'fa-check-circle';
            description = 'Tinggi badan dalam rentang normal untuk usia (Z-score -2 hingga +2).';
        } else {
            status = 'Tinggi';
            classification = 'Tall';
            category = 'Tinggi Badan di Atas Normal';
            color = 'info';
            icon = 'fa-info-circle';
            description = 'Tinggi badan di atas normal untuk usia (Z-score > +2).';
        }
    } else if (indicatorType === 'BB/U') {
        // Khusus untuk BB/U (Berat Badan per Umur) - kategori berbeda
        if (zScore < -3) {
            status = 'Berat Badan Sangat Kurang';
            classification = 'Severely Underweight';
            category = 'Kekurangan Gizi Berat';
            color = 'danger';
            icon = 'fa-exclamation-triangle';
            description = 'Berat badan sangat rendah untuk usia (Z-score < -3). Kekurangan gizi berat.';
        } else if (zScore >= -3 && zScore < -2) {
            status = 'Berat Badan Kurang';
            classification = 'Underweight';
            category = 'Kekurangan Gizi Ringan-Sedang';
            color = 'warning';
            icon = 'fa-exclamation-circle';
            description = 'Berat badan di bawah normal untuk usia (Z-score -3 hingga -2). Kekurangan gizi.';
        } else if (zScore >= -2 && zScore <= 1) {
            status = 'Berat Badan Normal';
            classification = 'Normal';
            category = 'Status Gizi Baik';
            color = 'success';
            icon = 'fa-check-circle';
            description = 'Berat badan dalam rentang normal untuk usia (Z-score -2 hingga +1). Status gizi baik.';
        } else if (zScore > 1 && zScore <= 2) {
            status = 'Resiko Berat Badan Berlebih';
            classification = 'Overweight';
            category = 'Kelebihan Berat Badan';
            color = 'warning';
            icon = 'fa-info-circle';
            description = 'Berat badan di atas normal untuk usia (Z-score +1 hingga +2). Resiko berat badan berlebih.';
        } else {
            status = 'Resiko Berat Badan Berlebih';
            classification = 'Obese';
            category = 'Obesitas';
            color = 'danger';
            icon = 'fa-exclamation-triangle';
            description = 'Berat badan sangat tinggi untuk usia (Z-score > +2). Resiko berat badan berlebih.';
        }
    } else {
        // Untuk BB/U dan indikator lainnya
        if (zScore < -3) {
            status = 'Sangat Kurus';
            classification = 'Severely Underweight';
            category = 'Kekurangan Gizi Berat';
            color = 'danger';
            icon = 'fa-exclamation-triangle';
            description = `${indicatorType}-for-age sangat rendah (Z-score < -3). Risiko tinggi kekurangan gizi berat.`;
        } else if (zScore >= -3 && zScore < -2) {
            status = 'Kurus';
            classification = 'Underweight';
            category = 'Kekurangan Gizi Ringan-Sedang';
            color = 'warning';
            icon = 'fa-exclamation-circle';
            description = `${indicatorType}-for-age di bawah normal (Z-score -3 hingga -2). Perlu peningkatan asupan gizi.`;
        } else if (zScore >= -2 && zScore <= 1) {
            status = 'Normal';
            classification = 'Normal';
            category = 'Status Gizi Baik';
            color = 'success';
            icon = 'fa-check-circle';
            description = `${indicatorType}-for-age dalam rentang normal (Z-score -2 hingga +1). Status gizi baik.`;
        } else if (zScore > 1 && zScore <= 2) {
            status = 'Gemuk';
            classification = 'Overweight';
            category = 'Kelebihan Berat Badan';
            color = 'warning';
            icon = 'fa-info-circle';
            description = `${indicatorType}-for-age di atas normal (Z-score +1 hingga +2). Perlu perhatian.`;
        } else {
            status = 'Obesitas';
            classification = 'Obese';
            category = 'Obesitas';
            color = 'danger';
            icon = 'fa-exclamation-triangle';
            description = `${indicatorType}-for-age menunjukkan obesitas (Z-score > +2). Risiko penyakit meningkat.`;
        }
    }
    
    return {
        status: status,
        classification: classification,
        category: category,
        color: color,
        icon: icon,
        description: description,
        class: `bg-${color} text-white`
    };
}

// Get detailed BMI-for-age status with Z-score classification
// Based on Permenkes Nomor 2 Tahun 2020
async function getBMIForAgeStatusDetailed(bmi, ageYears, gender) {
    const zScoreData = await calculateBMIForAgeZScore(bmi, ageYears, gender);
    const zScore = zScoreData.zScore;
    const percentile = zScoreData.percentile;
    
    let status, classification, category, color, icon, description, recommendation;
    
    // WHO BMI-for-age classification (5-19 years) - Kemenkes 2020
    if (zScore < -3) {
        status = 'Gizi Buruk';
        classification = 'Severely Thin';
        category = 'Kekurangan Gizi Berat';
        color = 'danger';
        icon = 'fa-exclamation-triangle';
        description = 'BMI-for-age sangat rendah (Z-score < -3). Gizi buruk. Risiko tinggi kekurangan gizi berat. Perlu perhatian medis segera.';
        recommendation = 'Konsultasi segera dengan dokter dan ahli gizi. Perlu program peningkatan gizi yang intensif dan monitoring ketat.';
    } else if (zScore >= -3 && zScore < -2) {
        status = 'Gizi Kurang';
        classification = 'Thin';
        category = 'Kekurangan Gizi Ringan-Sedang';
        color = 'warning';
        icon = 'fa-exclamation-circle';
        description = 'BMI-for-age di bawah normal (Z-score -3 hingga -2). Gizi kurang. Perlu peningkatan asupan gizi untuk mencapai status gizi normal.';
        recommendation = 'Konsultasi dengan ahli gizi. Perlu peningkatan asupan kalori dan protein. Monitoring pertumbuhan secara berkala.';
    } else if (zScore >= -2 && zScore <= 1) {
        status = 'Gizi Baik';
        classification = 'Normal';
        category = 'Status Gizi Baik';
        color = 'success';
        icon = 'fa-check-circle';
        description = 'BMI-for-age dalam rentang normal (Z-score -2 hingga +1). Gizi baik. Status gizi baik dan sehat.';
        recommendation = 'Pertahankan pola makan seimbang dan aktivitas fisik rutin. Monitoring pertumbuhan secara berkala.';
    } else if (zScore > 1 && zScore <= 1.5) {
        status = 'Beresiko Gizi Berlebih';
        classification = 'At Risk of Overweight';
        category = 'Resiko Kelebihan Berat Badan';
        color = 'info';
        icon = 'fa-info-circle';
        description = 'BMI-for-age menunjukkan resiko gizi berlebih (Z-score +1 hingga +1.5). Perlu perhatian untuk mencegah peningkatan berat badan.';
        recommendation = 'Konsultasi dengan ahli gizi. Perlu pengaturan pola makan dan peningkatan aktivitas fisik. Monitoring berat badan secara berkala.';
    } else if (zScore > 1.5 && zScore <= 2) {
        status = 'Gizi Lebih';
        classification = 'Overweight';
        category = 'Kelebihan Berat Badan';
        color = 'warning';
        icon = 'fa-exclamation-circle';
        description = 'BMI-for-age di atas normal (Z-score +1.5 hingga +2). Gizi lebih. Perlu perhatian untuk mencegah peningkatan berat badan lebih lanjut.';
        recommendation = 'Konsultasi dengan ahli gizi. Perlu pengaturan pola makan dan peningkatan aktivitas fisik. Monitoring berat badan secara berkala.';
    } else {
        status = 'Obesitas';
        classification = 'Obese';
        category = 'Obesitas';
        color = 'danger';
        icon = 'fa-exclamation-triangle';
        description = 'BMI-for-age menunjukkan obesitas (Z-score > +2). Risiko penyakit metabolik dan kardiovaskular meningkat.';
        recommendation = 'Konsultasi segera dengan dokter dan ahli gizi. Perlu program penurunan berat badan yang terstruktur dan monitoring ketat.';
    }
    
    return {
        status: status,
        classification: classification,
        category: category,
        color: color,
        icon: icon,
        description: description,
        recommendation: recommendation,
        zScore: zScore,
        percentile: percentile,
        zScoreData: zScoreData,
        class: `bg-${color} text-white`
    };
}

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('childAdolescentCalculatorForm');
    const birthDateInput = document.getElementById('birth_date');
    const measurementDateInput = document.getElementById('measurement_date');
    const ageYearsInput = document.getElementById('age_years');
    const calculateBtn = document.getElementById('calculateBtn');
    const resultsArea = document.getElementById('resultsArea');
    const nutritionResults = document.getElementById('nutritionResults');
    const resultDate = document.getElementById('resultDate');
    
    // Validasi input persentase protein dan lemak
    const proteinPercentEl = document.getElementById('protein_percent');
    const fatPercentEl = document.getElementById('fat_percent');
    
    function validateMacronutrientPercent(proteinEl, fatEl, errorId) {
        if (!proteinEl || !fatEl) return;
        
        const proteinValue = parseFloat(proteinEl.value) || 0;
        const fatValue = parseFloat(fatEl.value) || 0;
        const totalPercent = proteinValue + fatValue;
        
        // Hapus error sebelumnya
        const existingError = document.getElementById(errorId);
        if (existingError) {
            existingError.remove();
        }
        
        // Validasi
        if (proteinValue < 10 || proteinValue > 40) {
            proteinEl.classList.add('is-invalid');
        } else {
            proteinEl.classList.remove('is-invalid');
        }
        
        if (fatValue < 20 || fatValue > 40) {
            fatEl.classList.add('is-invalid');
        } else {
            fatEl.classList.remove('is-invalid');
        }
        
        // Validasi total persentase
        if (totalPercent > 100) {
            const errorDiv = document.createElement('div');
            errorDiv.id = errorId;
            errorDiv.className = 'alert alert-warning mt-2';
            errorDiv.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>Total persentase protein dan lemak (' + totalPercent.toFixed(1) + '%) melebihi 100%. Sistem akan menyesuaikan secara proporsional.';
            
            const parent = fatEl.parentElement;
            const existingErrorEl = parent.querySelector('#' + errorId);
            if (existingErrorEl) {
                existingErrorEl.remove();
            }
            
            parent.appendChild(errorDiv);
            proteinEl.classList.add('is-invalid');
            fatEl.classList.add('is-invalid');
        } else {
            const existingErrorEl = document.getElementById(errorId);
            if (existingErrorEl) {
                existingErrorEl.remove();
            }
            if (totalPercent <= 100 && proteinValue >= 10 && proteinValue <= 40 && fatValue >= 20 && fatValue <= 40) {
                proteinEl.classList.remove('is-invalid');
                fatEl.classList.remove('is-invalid');
            }
        }
    }
    
    if (proteinPercentEl && fatPercentEl) {
        proteinPercentEl.addEventListener('input', function() {
            validateMacronutrientPercent(proteinPercentEl, fatPercentEl, 'macronutrient-error-child');
        });
        fatPercentEl.addEventListener('input', function() {
            validateMacronutrientPercent(proteinPercentEl, fatPercentEl, 'macronutrient-error-child');
        });
    }

    // Set default dates
    const today = new Date();
    const todayStr = today.toISOString().split('T')[0];
    if (measurementDateInput) {
        measurementDateInput.value = todayStr;
        measurementDateInput.max = todayStr;
    }

    // Calculate age from birth date
    function calculateAge() {
        if (birthDateInput.value && measurementDateInput.value) {
            const birthDate = new Date(birthDateInput.value);
            const measurementDate = new Date(measurementDateInput.value);
            
            if (birthDate > measurementDate) {
                ageYearsInput.value = '';
                return;
            }

            const years = measurementDate.getFullYear() - birthDate.getFullYear();
            const months = measurementDate.getMonth() - birthDate.getMonth();
            const days = measurementDate.getDate() - birthDate.getDate();
            
            let ageInYears = years;
            if (months < 0 || (months === 0 && days < 0)) {
                ageInYears--;
            }
            
            // Calculate decimal age
            const totalDays = Math.floor((measurementDate - birthDate) / (1000 * 60 * 60 * 24));
            const ageInYearsDecimal = totalDays / 365.25;
            
            if (ageInYearsDecimal >= 5 && ageInYearsDecimal <= 19) {
                ageYearsInput.value = ageInYearsDecimal.toFixed(2);
            } else {
                ageYearsInput.value = '';
                if (ageInYearsDecimal < 5) {
                    alert('Usia harus minimal 5 tahun. Gunakan Kalkulator Status Gizi Balita untuk usia di bawah 5 tahun.');
                } else if (ageInYearsDecimal > 19) {
                    alert('Usia maksimal 19 tahun.');
                }
            }
        }
    }

    birthDateInput.addEventListener('change', calculateAge);
    measurementDateInput.addEventListener('change', calculateAge);

    // Form submission
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const childName = document.getElementById('child_name').value || 'Anak/Remaja';
        const gender = document.getElementById('gender').value;
        const weight = parseFloat(document.getElementById('weight').value);
        const height = parseFloat(document.getElementById('height').value);
        const ageYears = parseFloat(ageYearsInput.value);

        // Validation
        if (!ageYears || ageYears < 5 || ageYears > 19) {
            alert('Usia harus antara 5-19 tahun');
            return;
        }

        if (!gender) {
            alert('Harap pilih jenis kelamin');
            return;
        }

        if (!weight || weight <= 0) {
            alert('Berat badan harus valid');
            return;
        }

        if (!height || height <= 0) {
            alert('Tinggi badan harus valid');
            return;
        }

        const activityLevel = document.getElementById('activity_level').value;
        if (!activityLevel) {
            alert('Harap pilih tingkat aktivitas fisik');
            return;
        }

        // Show loading
        calculateBtn.disabled = true;
        calculateBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Menghitung...';

        // Get protein and fat percentage from form
        const proteinPercent = proteinPercentEl ? parseFloat(proteinPercentEl.value) || 15 : 15;
        const fatPercent = fatPercentEl ? parseFloat(fatPercentEl.value) || 30 : 30;

        // Calculate results (async)
        setTimeout(async () => {
            await calculateNutrition(childName, gender, ageYears, weight, height, proteinPercent, fatPercent, activityLevel);
            calculateBtn.disabled = false;
            calculateBtn.innerHTML = '<i class="fas fa-calculator me-2"></i>Hitung Status Gizi';
        }, 500);
    });

    // Activity level multipliers
    // PAL (Physical Activity Level) untuk anak 5-19 tahun
    // Menggunakan nilai praktis WHO/FAO/UNU yang dipakai di pedoman Kemenkes
    // Nilai praktis: sama untuk laki-laki dan perempuan
    const activityMultipliers = {
        sedentary: 1.55,    // Sedentary (rentang 1.40-1.69, nilai praktis 1.55)
        light: 1.70,         // Light (rentang 1.70-1.99, nilai praktis 1.70)
        moderate: 2.00,      // Moderate (rentang 2.00-2.39, nilai praktis 2.00)
        active: 2.40          // Vigorous (rentang 2.40-2.80, nilai praktis 2.40)
    };

    // Calculate daily calorie needs for children and adolescents (5-19 years)
    // Menggunakan rumus WHO Growth Reference + PMK Kemenkes 2020
    // Method: BMR (Schofield) × PAL (Physical Activity Level) = TEE (Total Energy Requirement)
    function calculateDailyCalorieNeeds(ageYears, gender, weight, height, activityLevel = 'sedentary') {
        // 1. Calculate BMR (Basal Metabolic Rate) - Schofield / WHO-compatible
        let bmr = 0;
        let bmrFormula = '';
        
        if (ageYears >= 5 && ageYears < 10) {
            // Usia 5-9 tahun
            if (gender === 'male') {
                bmr = 22.7 * weight + 495;
                bmrFormula = `22.7 × ${weight.toFixed(1)} + 495`;
            } else {
                bmr = 22.5 * weight + 499;
                bmrFormula = `22.5 × ${weight.toFixed(1)} + 499`;
            }
        } else if (ageYears >= 10 && ageYears < 18) {
            // Usia 10-17 tahun
            if (gender === 'male') {
                bmr = 17.5 * weight + 651;
                bmrFormula = `17.5 × ${weight.toFixed(1)} + 651`;
            } else {
                bmr = 12.2 * weight + 746;
                bmrFormula = `12.2 × ${weight.toFixed(1)} + 746`;
            }
        } else if (ageYears >= 18 && ageYears <= 19) {
            // Usia 18-19 tahun (dewasa muda)
            if (gender === 'male') {
                bmr = 15.3 * weight + 679;
                bmrFormula = `15.3 × ${weight.toFixed(1)} + 679`;
            } else {
                bmr = 14.7 * weight + 496;
                bmrFormula = `14.7 × ${weight.toFixed(1)} + 496`;
            }
        } else {
            // Fallback untuk usia di luar range (seharusnya tidak terjadi untuk 5-19 tahun)
            if (gender === 'male') {
                bmr = 17.5 * weight + 651;
                bmrFormula = `17.5 × ${weight.toFixed(1)} + 651`;
            } else {
                bmr = 12.2 * weight + 746;
                bmrFormula = `12.2 × ${weight.toFixed(1)} + 746`;
            }
        }
        
        // 2. Get PAL (Physical Activity Level) - nilai praktis WHO/FAO/UNU
        const pal = activityMultipliers[activityLevel] || activityMultipliers.sedentary;
        
        // 3. Calculate Total Energy Requirement (TEE) = BMR × PAL
        let tee = bmr * pal;
        
        // 4. Tambahan untuk pertumbuhan (opsional)
        // Anak kecil / pra-remaja (5-12 th): + ~100 kcal/hari bila pertumbuhan aktif
        // Remaja (13-19 th, growth spurt): + ~200-500 kcal/hari sesuai kondisi
        let growthAddition = 0;
        let growthNote = '';
        
        if (ageYears >= 5 && ageYears < 13) {
            // Pra-remaja: pertumbuhan aktif
            growthAddition = 100;
            growthNote = 'Tambahan pertumbuhan (pra-remaja): +100 kcal/hari';
        } else if (ageYears >= 13 && ageYears <= 19) {
            // Remaja: growth spurt
            growthAddition = 200;
            growthNote = 'Tambahan pertumbuhan (remaja): +200 kcal/hari';
        }
        
        const totalCalories = Math.round(tee + growthAddition);
        
        return {
            baseCalories: Math.round(bmr), // BMR
            totalCalories: totalCalories, // TEE (Total Energy Requirement)
            activityMultiplier: pal, // PAL value
            activityLevel: activityLevel,
            bmr: Math.round(bmr),
            pal: pal,
            tee: Math.round(tee), // TEE sebelum tambahan pertumbuhan
            growthAddition: growthAddition,
            growthNote: growthNote,
            bmrFormula: bmrFormula
        };
    }

    // Calculate macronutrients based on percentage
    function calculateMacronutrients(totalCalories, proteinPercent, fatPercent, weight, ageYears) {
        // Validasi: pastikan total persentase tidak melebihi 100%
        const totalPercent = proteinPercent + fatPercent;
        let adjustedProteinPercent = proteinPercent;
        let adjustedFatPercent = fatPercent;
        
        if (totalPercent > 100) {
            // Jika melebihi, sesuaikan proporsional
            const scale = 100 / totalPercent;
            adjustedProteinPercent = proteinPercent * scale;
            adjustedFatPercent = fatPercent * scale;
        }
        
        // Calculate protein: minimum requirement untuk anak (1.0-1.2 g/kg BB)
        const minProteinPerKg = ageYears < 10 ? 1.0 : 1.2;
        const minProteinGrams = weight * minProteinPerKg;
        const proteinFromPercent = Math.round(totalCalories * adjustedProteinPercent / 100 / 4);
        const proteinGrams = Math.max(proteinFromPercent, Math.round(minProteinGrams));
        
        // Calculate fat dari persentase
        const fatGrams = Math.round(totalCalories * adjustedFatPercent / 100 / 9);
        
        // Calculate carb dari sisa kalori
        const carbGrams = Math.round((totalCalories - (proteinGrams * 4) - (fatGrams * 9)) / 4);
        
        return {
            protein: proteinGrams,
            fat: fatGrams,
            carbohydrate: carbGrams,
            proteinPercent: adjustedProteinPercent,
            fatPercent: adjustedFatPercent,
            carbPercent: 100 - adjustedProteinPercent - adjustedFatPercent
        };
    }

    async function calculateNutrition(name, gender, ageYears, weight, height, proteinPercent = 15, fatPercent = 30, activityLevel = 'sedentary') {
        // Calculate BMI
        const heightInMeters = height / 100;
        const bmi = weight / (heightInMeters * heightInMeters);

        // Tentukan indikator yang akan ditampilkan berdasarkan usia
        // Usia 5-10 tahun: gunakan semua indikator (BB/U, TB/U, IMT/U)
        // Usia 10-19 tahun: gunakan TB/U dan IMT/U (tanpa BB/U)
        const showBBU = ageYears >= 5 && ageYears < 10; // 5-9.99 tahun (BB/U hanya untuk 5-10 tahun)
        const showTBU = ageYears >= 5 && ageYears <= 19; // 5-19 tahun (TB/U untuk semua)
        const showIMT = true; // IMT/U untuk semua usia 5-19 tahun
        
        // Calculate all Z-scores (await untuk async functions)
        const bmiZScoreData = await calculateBMIForAgeZScore(bmi, ageYears, gender) || {};
        
        let weightZScoreData = null;
        let weightStatus = null;
        let heightZScoreData = null;
        let heightStatus = null;
        
        // Hitung BB/U hanya untuk usia 5-10 tahun
        if (showBBU) {
            try {
                weightZScoreData = await calculateWeightForAgeZScore(weight, ageYears, gender);
                if (!weightZScoreData || typeof weightZScoreData !== 'object') {
                    console.warn('weightZScoreData tidak valid, menggunakan default');
                    weightZScoreData = { zScore: 0, percentile: 50, L: 0, M: 0, S: 0.1, median: 0 };
                }
                weightStatus = getNutritionStatusFromZScore(weightZScoreData.zScore || 0, 'BB/U');
            } catch (error) {
                console.error('Error calculating BB/U:', error);
                weightZScoreData = { zScore: 0, percentile: 50, L: 0, M: 0, S: 0.1, median: 0 };
                weightStatus = getNutritionStatusFromZScore(0, 'BB/U');
            }
        }
        
        // Hitung TB/U untuk semua usia 5-19 tahun
        if (showTBU) {
            try {
                heightZScoreData = await calculateHeightForAgeZScore(height, ageYears, gender);
                if (!heightZScoreData || typeof heightZScoreData !== 'object') {
                    console.warn('heightZScoreData tidak valid, menggunakan default');
                    heightZScoreData = { zScore: 0, percentile: 50, L: 0, M: 0, S: 0.1, median: 0 };
                }
                heightStatus = getNutritionStatusFromZScore(heightZScoreData.zScore || 0, 'TB/U');
            } catch (error) {
                console.error('Error calculating TB/U:', error);
                heightZScoreData = { zScore: 0, percentile: 50, L: 0, M: 0, S: 0.1, median: 0 };
                heightStatus = getNutritionStatusFromZScore(0, 'TB/U');
            }
        }
        
        // Get status for BMI (selalu dihitung untuk semua usia)
        const bmiStatusDetailed = await getBMIForAgeStatusDetailed(bmi, ageYears, gender);
        const bmiZScore = bmiStatusDetailed.zScore || 0; // Extract zScore untuk digunakan di template
        
        // Calculate daily calorie needs with activity level
        const calorieData = calculateDailyCalorieNeeds(ageYears, gender, weight, height, activityLevel);
        const dailyCalories = calorieData.totalCalories;
        
        // Calculate macronutrients based on percentage
        const macronutrients = calculateMacronutrients(dailyCalories, proteinPercent, fatPercent, weight, ageYears);

        // Display date
        if (resultDate) {
            resultDate.textContent = new Date().toLocaleDateString('id-ID', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
        }

        // Display results
        if (nutritionResults) {
            // Tentukan status gizi utama berdasarkan IMT/U
            const mainStatus = bmiStatusDetailed;
            
            nutritionResults.innerHTML = `
                <!-- Ringkasan Status Gizi Utama -->
                <div class="result-section">
                    <div class="card border-${mainStatus.color} shadow-lg">
                        <div class="card-header bg-${mainStatus.color}" style="background-color: ${mainStatus.color === 'success' ? '#28a745' : mainStatus.color === 'warning' ? '#ffc107' : mainStatus.color === 'danger' ? '#dc3545' : '#17a2b8'} !important;">
                            <h5 class="mb-0" style="color: #ffffff !important; font-weight: 600;">
                                <i class="fas ${mainStatus.icon} me-2"></i>Status Gizi Utama: ${mainStatus.status}
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h6 class="mb-2" style="color: ${mainStatus.color === 'success' ? '#28a745' : mainStatus.color === 'warning' ? '#856404' : mainStatus.color === 'danger' ? '#dc3545' : '#17a2b8'} !important; font-weight: 600;">${mainStatus.category}</h6>
                                    <p class="mb-2" style="color: #495057 !important;">${mainStatus.description}</p>
                                    ${mainStatus.recommendation ? `
                                    <div class="alert alert-${mainStatus.color === 'danger' ? 'danger' : mainStatus.color === 'warning' ? 'warning' : 'info'} mb-0 mt-3">
                                        <i class="fas fa-lightbulb me-2"></i><strong>Rekomendasi:</strong> ${mainStatus.recommendation}
                                    </div>
                                    ` : ''}
                                </div>
                                <div class="col-md-4 text-center">
                                    <div class="mb-2">
                                        <small class="d-block" style="color: #6c757d !important; font-weight: 500;">Z-Score IMT/U</small>
                                        <span class="display-4 fw-bold" style="color: ${mainStatus.color === 'success' ? '#28a745' : mainStatus.color === 'warning' ? '#856404' : mainStatus.color === 'danger' ? '#dc3545' : '#17a2b8'} !important;">${mainStatus.zScore.toFixed(2)}</span>
                                    </div>
                                    <div>
                                        <small class="d-block" style="color: #6c757d !important; font-weight: 500;">Percentile</small>
                                        <span class="h4" style="color: ${mainStatus.color === 'success' ? '#28a745' : mainStatus.color === 'warning' ? '#856404' : mainStatus.color === 'danger' ? '#dc3545' : '#17a2b8'} !important; font-weight: 600;">${mainStatus.percentile.toFixed(1)}%</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Informasi Anak/Remaja -->
                <div class="result-section">
                    <h5><i class="fas fa-user me-2"></i>Informasi Anak/Remaja</h5>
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
                            <div class="nutrition-value">${ageYears.toFixed(2)} tahun</div>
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
                            <strong>IMT (BMI):</strong>
                            <div class="nutrition-value">${bmi.toFixed(2)} kg/m²</div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <strong>Tanggal Analisis:</strong>
                            <div class="nutrition-value" style="font-size: 1rem;">${new Date().toLocaleDateString('id-ID', {
                                weekday: 'long',
                                year: 'numeric',
                                month: 'long',
                                day: 'numeric'
                            })}</div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <strong>Sumber Data:</strong>
                            <div>
                                ${(weightZScoreData && weightZScoreData.dataSource === 'database') || 
                                   (heightZScoreData && heightZScoreData.dataSource === 'database') || 
                                   (bmiStatusDetailed && bmiStatusDetailed.dataSource === 'database') ? 
                                   '<span class="badge bg-success"><i class="fas fa-database me-1"></i>Database</span>' : 
                                   '<span class="badge bg-secondary"><i class="fas fa-file-alt me-1"></i>Fallback</span>'}
                            </div>
                        </div>
                    </div>
                    ${!showBBU && showTBU ? `
                    <div class="alert alert-info mt-3 mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Catatan:</strong> Untuk usia 10-19 tahun, indikator yang digunakan adalah <strong>TB/U (Height-for-Age)</strong> dan <strong>IMT/U (BMI-for-Age)</strong> 
                        sesuai dengan standar WHO Growth Reference 2007 dan Permenkes Nomor 2 Tahun 2020. 
                        BB/U tidak tersedia untuk usia > 10 tahun karena WHO tidak menyediakan data tersebut.
                    </div>
                    ` : ''}
                </div>

                <!-- Status Gizi -->
                <div class="result-section">
                    <h5><i class="fas fa-chart-line me-2"></i>Status Gizi</h5>
                    <div class="row g-3 ${!showBBU ? 'justify-content-center' : ''}">
                                ${showBBU ? `
                                <!-- BB/U (Berat Badan per Umur) - Hanya untuk usia 5-10 tahun -->
                                <div class="col-12 col-md-4">
                                    <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid #667eea !important;">
                                        <div class="card-header bg-white border-bottom">
                                            <h6 class="mb-0" style="color: #667eea; font-weight: 600;">
                                                <i class="fas fa-weight me-2"></i><strong>BB/U</strong>
                                            </h6>
                                            <small style="color: #495057 !important; font-weight: 500; display: block; margin-top: 4px;">Berat Badan menurut Umur</small>
                                        </div>
                                        <div class="card-body">
                                            <!-- Z-Score -->
                                            <div class="mb-3 text-center">
                                                <div class="mb-2">
                                                    <span class="badge" style="background-color: #667eea !important; color: #ffffff !important; font-size: 1rem; padding: 0.5rem 1rem; font-weight: 600;">
                                                        Z-Score: <span class="nutrition-value" style="color: #ffffff !important;">${weightZScoreData.zScore >= 0 ? '+' + weightZScoreData.zScore.toFixed(2) : weightZScoreData.zScore.toFixed(2)}</span>
                                                    </span>
                                                </div>
                                                <div class="small" style="color: #495057 !important; font-weight: 500;">
                                                    X = ${weight.toFixed(2)} kg (Berat Badan)
                                                </div>
                                            </div>
                                            
                                            <!-- Status Gizi -->
                                            <div class="mb-3 text-center">
                                                <span class="badge ${weightStatus.color === 'danger' ? 'bg-danger' : weightStatus.color === 'warning' ? 'bg-warning' : weightStatus.color === 'success' ? 'bg-success' : 'bg-primary'}" style="font-size: 0.95rem; padding: 0.5rem 1rem; border-radius: 0.5rem;">${weightStatus.status}</span>
                                            </div>
                                            
                                            <!-- Parameter LMS -->
                                            <div class="mb-3">
                                                <h6 class="text-muted small mb-2"><strong>Parameter LMS:</strong></h6>
                                                <div class="small">
                                                    <strong>L (Lambda):</strong> ${weightZScoreData.L.toFixed(4)}<br>
                                                    <strong>M (Median):</strong> ${weightZScoreData.M.toFixed(2)} kg<br>
                                                    <strong>S (Sigma):</strong> ${weightZScoreData.S.toFixed(4)}
                                                </div>
                                            </div>
                                            
                                            <!-- Rumus Perhitungan -->
                                            <div class="border-top pt-2 mt-2">
                                                <small class="text-muted">
                                                    <strong>Rumus:</strong> 
                                                    <span style="font-family: 'Courier New', monospace;">
                                                        ${Math.abs(weightZScoreData.L) < 0.0001 ? 
                                                            'Z = ln(BB/M) / S' : 
                                                            'Z = ((BB/M)^L - 1) / (L × S)'}
                                                    </span>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                ` : ''}
                                
                                ${showTBU ? `
                                <!-- TB/U (Tinggi Badan per Umur) - Untuk usia 5-19 tahun -->
                                <div class="col-12 ${showBBU ? 'col-md-4' : 'col-md-6'}">
                                    <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid #764ba2 !important;">
                                        <div class="card-header bg-white border-bottom">
                                            <h6 class="mb-0" style="color: #764ba2; font-weight: 600;">
                                                <i class="fas fa-ruler-vertical me-2"></i><strong>TB/U</strong>
                                            </h6>
                                            <small style="color: #495057 !important; font-weight: 500; display: block; margin-top: 4px;">Tinggi Badan menurut Umur</small>
                                        </div>
                                        <div class="card-body">
                                            <!-- Z-Score -->
                                            <div class="mb-3 text-center">
                                                <div class="mb-2">
                                                    <span class="badge" style="background-color: #764ba2 !important; color: #ffffff !important; font-size: 1rem; padding: 0.5rem 1rem; font-weight: 600;">
                                                        Z-Score: <span class="nutrition-value" style="color: #ffffff !important;">${heightZScoreData.zScore >= 0 ? '+' + heightZScoreData.zScore.toFixed(2) : heightZScoreData.zScore.toFixed(2)}</span>
                                                    </span>
                                                </div>
                                                <div class="small" style="color: #495057 !important; font-weight: 500;">
                                                    X = ${height.toFixed(1)} cm (Tinggi Badan)
                                                </div>
                                            </div>
                                            
                                            <!-- Status Gizi -->
                                            <div class="mb-3 text-center">
                                                <span class="badge ${heightStatus.color === 'danger' ? 'bg-danger' : heightStatus.color === 'warning' ? 'bg-warning' : heightStatus.color === 'success' ? 'bg-success' : 'bg-primary'}" style="font-size: 0.95rem; padding: 0.5rem 1rem; border-radius: 0.5rem;">${heightStatus.status}</span>
                                            </div>
                                            
                                            <!-- Parameter SD -->
                                            <div class="mb-3">
                                                <h6 class="text-muted small mb-2"><strong>Parameter SD:</strong></h6>
                                                <div class="small">
                                                    <strong>SD0 (Median):</strong> ${(heightZScoreData.median || heightZScoreData.M || 0).toFixed(1)} cm<br>
                                                    <strong>L (Lambda):</strong> ${heightZScoreData.L.toFixed(4)}<br>
                                                    <strong>S (Sigma):</strong> ${heightZScoreData.S.toFixed(4)}
                                                </div>
                                            </div>
                                            
                                            <!-- Rumus Perhitungan -->
                                            <div class="border-top pt-2 mt-2">
                                                <small class="text-muted">
                                                    <strong>Rumus:</strong> 
                                                    <span style="font-family: 'Courier New', monospace;">
                                                        ${Math.abs(heightZScoreData.L) < 0.0001 ? 
                                                            'Z = ln(TB/M) / S' : 
                                                            'Z = ((TB/M)^L - 1) / (L × S)'}
                                                    </span>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                ` : ''}
                                
                                <!-- IMT/U (Indeks Massa Tubuh per Umur) - Untuk semua usia 5-19 tahun -->
                                <div class="col-12 ${showBBU && showTBU ? 'col-md-4' : (showTBU ? 'col-md-6' : 'col-md-12')}">
                                    <div class="card h-100 shadow-sm border-0" style="border-top: 4px solid #f093fb !important;">
                                        <div class="card-header bg-white border-bottom">
                                            <h6 class="mb-0" style="color: #f093fb; font-weight: 600;">
                                                <i class="fas fa-chart-line me-2"></i><strong>IMT/U</strong>
                                            </h6>
                                            <small style="color: #495057 !important; font-weight: 500; display: block; margin-top: 4px;">Indeks Massa Tubuh menurut Umur</small>
                                        </div>
                                        <div class="card-body">
                                            <!-- Z-Score -->
                                            <div class="mb-3 text-center">
                                                <div class="mb-2">
                                                    <span class="badge" style="background-color: #f093fb !important; color: #ffffff !important; font-size: 1rem; padding: 0.5rem 1rem; font-weight: 600;">
                                                        Z-Score: <span class="nutrition-value" style="color: #ffffff !important;">${bmiStatusDetailed.zScore >= 0 ? '+' + bmiStatusDetailed.zScore.toFixed(2) : bmiStatusDetailed.zScore.toFixed(2)}</span>
                                                    </span>
                                                </div>
                                                <div class="small" style="color: #495057 !important; font-weight: 500;">
                                                    X = ${bmi.toFixed(2)} kg/m² (IMT)
                                                </div>
                                            </div>
                                            
                                            <!-- Status Gizi -->
                                            <div class="mb-3 text-center">
                                                <span class="badge ${bmiStatusDetailed.color === 'danger' ? 'bg-danger' : bmiStatusDetailed.color === 'warning' ? 'bg-warning' : bmiStatusDetailed.color === 'success' ? 'bg-success' : 'bg-primary'}" style="font-size: 0.95rem; padding: 0.5rem 1rem; border-radius: 0.5rem;">${bmiStatusDetailed.status}</span>
                                            </div>
                                            
                                            <!-- Parameter LMS -->
                                            <div class="mb-3">
                                                <h6 class="text-muted small mb-2"><strong>Parameter LMS:</strong></h6>
                                                <div class="small">
                                                    <strong>L (Lambda):</strong> ${bmiZScoreData.L.toFixed(4)}<br>
                                                    <strong>M (Median):</strong> ${bmiZScoreData.M.toFixed(2)} kg/m²<br>
                                                    <strong>S (Sigma):</strong> ${bmiZScoreData.S.toFixed(4)}
                                                </div>
                                            </div>
                                            
                                            <!-- Rumus Perhitungan -->
                                            <div class="border-top pt-2 mt-2">
                                                <small class="text-muted">
                                                    <strong>Rumus:</strong> 
                                                    <span style="font-family: 'Courier New', monospace;">
                                                        ${Math.abs(bmiZScoreData.L) < 0.0001 ? 
                                                            'Z = ln(IMT/M) / S' : 
                                                            'Z = ((IMT/M)^L - 1) / (L × S)'}
                                                    </span>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Interpretasi Z-Score IMT/U (hanya untuk PDF) -->
                            <div class="row mt-4 pdf-only-interpretasi" style="display: none;">
                                <div class="col-12">
                                    <div class="alert alert-info mt-3 mb-0">
                                        <h6 class="mb-2"><i class="fas fa-info-circle me-2"></i>Interpretasi Z-Score IMT/U (WHO 2007 + Kemenkes 2020):</h6>
                                        <ul class="mb-0 small">
                                            <li><strong>Z &lt; -3:</strong> Gizi Buruk (Severely Thin) - Kekurangan Gizi Berat</li>
                                            <li><strong>-3 ≤ Z &lt; -2:</strong> Gizi Kurang (Thin) - Kekurangan Gizi Ringan-Sedang</li>
                                            <li><strong>-2 ≤ Z ≤ 1:</strong> Gizi Baik (Normal) - Status Gizi Baik</li>
                                            <li><strong>1 &lt; Z ≤ 1.5:</strong> Beresiko Gizi Berlebih (At Risk of Overweight) - Resiko Kelebihan Berat Badan</li>
                                            <li><strong>1.5 &lt; Z ≤ 2:</strong> Gizi Lebih (Overweight) - Kelebihan Berat Badan</li>
                                            <li><strong>Z &gt; 2:</strong> Obesitas (Obese) - Kelebihan Gizi</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Tabel M/L/S untuk BB/U, TB/U, IMT/U -->
                            <div class="row mt-4">
                                <div class="col-12">
                                    <div class="card border-secondary shadow-sm">
                                        <div class="card-header bg-secondary text-white">
                                            <h6 class="mb-0"><i class="fas fa-table me-2"></i>Tabel Parameter LMS (Lambda, Mu, Sigma) Berdasarkan Inputan</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="table-responsive">
                                                <table class="table table-bordered table-hover">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th>Indikator</th>
                                                            <th>Lambda (L)</th>
                                                            <th>Mu/Median (M)</th>
                                                            <th>Sigma (S)</th>
                                                            <th>Standar</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        ${showBBU ? `
                                                        <tr>
                                                            <td><strong>BB/U</strong><br><small class="text-muted">Berat Badan per Umur</small></td>
                                                            <td>${weightZScoreData.L.toFixed(4)}</td>
                                                            <td>${weightZScoreData.M.toFixed(2)} kg</td>
                                                            <td>${weightZScoreData.S.toFixed(4)}</td>
                                                            <td><small>WHO Growth Reference 2007<br>(5-10 tahun)</small></td>
                                                        </tr>
                                                        ` : ''}
                                                        ${showTBU ? `
                                                        <tr>
                                                            <td><strong>TB/U</strong><br><small class="text-muted">Tinggi Badan per Umur</small></td>
                                                            <td>${heightZScoreData.L.toFixed(4)}</td>
                                                            <td>${heightZScoreData.M.toFixed(1)} cm</td>
                                                            <td>${heightZScoreData.S.toFixed(4)}</td>
                                                            <td><small>WHO Growth Reference 2007<br>(5-19 tahun)</small></td>
                                                        </tr>
                                                        ` : ''}
                                                        <tr>
                                                            <td><strong>IMT/U</strong><br><small class="text-muted">Indeks Massa Tubuh per Umur</small></td>
                                                            <td>${bmiZScoreData.L.toFixed(4)}</td>
                                                            <td>${bmiZScoreData.M.toFixed(2)} kg/m²</td>
                                                            <td>${bmiZScoreData.S.toFixed(4)}</td>
                                                            <td><small>WHO Growth Reference 2007<br>(5-19 tahun)</small></td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div class="mt-3">
                                                <small class="text-muted">
                                                    <strong>Keterangan:</strong><br>
                                                    • <strong>Lambda (L):</strong> Parameter power transformation untuk normalisasi distribusi<br>
                                                    • <strong>Mu/Median (M):</strong> Nilai median untuk usia ${ageYears.toFixed(2)} tahun, jenis kelamin ${gender === 'male' ? 'Laki-laki' : 'Perempuan'}<br>
                                                    • <strong>Sigma (S):</strong> Koefisien variasi untuk menghitung deviasi standar<br>
                                                    • Nilai L, M, S dihitung berdasarkan usia ${ageYears.toFixed(2)} tahun dengan interpolasi jika diperlukan
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ringkasan Status Gizi -->
                <div class="result-section">
                    <div class="card border-primary">
                        <div class="card-header bg-primary text-white">
                            <h6 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Ringkasan Status Gizi Berdasarkan Z-Score</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Indikator</th>
                                            <th>Nilai</th>
                                            <th>Z-Score</th>
                                            <th>Percentile</th>
                                            <th>Status Gizi</th>
                                            <th>Klasifikasi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${showBBU ? `
                                        <tr>
                                            <td><strong>BB/U</strong><br><small class="text-muted">Berat Badan per Umur</small></td>
                                            <td>${weight.toFixed(2)} kg</td>
                                            <td><span class="text-${weightStatus.color} fw-bold">${weightZScoreData.zScore.toFixed(2)}</span></td>
                                            <td>${weightZScoreData.percentile.toFixed(1)}%</td>
                                            <td><span class="badge bg-${weightStatus.color}">${weightStatus.status}</span></td>
                                            <td><small>${weightStatus.category}</small></td>
                                        </tr>
                                        ` : ''}
                                        ${showTBU ? `
                                        <tr>
                                            <td><strong>TB/U</strong><br><small class="text-muted">Tinggi Badan per Umur</small></td>
                                            <td>${height.toFixed(1)} cm</td>
                                            <td><span class="text-${heightStatus.color} fw-bold">${heightZScoreData.zScore.toFixed(2)}</span></td>
                                            <td>${heightZScoreData.percentile.toFixed(1)}%</td>
                                            <td><span class="badge bg-${heightStatus.color}">${heightStatus.status}</span></td>
                                            <td><small>${heightStatus.category}</small></td>
                                        </tr>
                                        ` : ''}
                                        <tr class="table-warning">
                                            <td><strong>IMT/U</strong><br><small class="text-muted">Indeks Massa Tubuh per Umur</small></td>
                                            <td>${bmi.toFixed(2)} kg/m²</td>
                                            <td><span class="text-${bmiStatusDetailed.color} fw-bold">${bmiStatusDetailed.zScore.toFixed(2)}</span></td>
                                            <td>${bmiStatusDetailed.percentile.toFixed(1)}%</td>
                                            <td><span class="badge bg-${bmiStatusDetailed.color}">${bmiStatusDetailed.status}</span></td>
                                            <td><small>${bmiStatusDetailed.category}</small></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="alert alert-info mt-3 mb-0">
                                <h6 class="mb-2"><i class="fas fa-info-circle me-2"></i>Interpretasi Z-Score IMT/U (WHO 2007 + Kemenkes 2020):</h6>
                                <ul class="mb-0 small">
                                    <li><strong>Z &lt; -3:</strong> Gizi Buruk (Severely Thin) - Kekurangan Gizi Berat</li>
                                    <li><strong>-3 ≤ Z &lt; -2:</strong> Gizi Kurang (Thin) - Kekurangan Gizi Ringan-Sedang</li>
                                    <li><strong>-2 ≤ Z ≤ 1:</strong> Gizi Baik (Normal) - Status Gizi Baik</li>
                                    <li><strong>1 &lt; Z ≤ 1.5:</strong> Beresiko Gizi Berlebih (At Risk of Overweight) - Resiko Kelebihan Berat Badan</li>
                                    <li><strong>1.5 &lt; Z ≤ 2:</strong> Gizi Lebih (Overweight) - Kelebihan Berat Badan</li>
                                    <li><strong>Z &gt; 2:</strong> Obesitas (Obese) - Kelebihan Gizi</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Grafik Status Gizi -->
                <div class="result-section">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-chart-area me-2"></i>Grafik BMI-for-Age (Z-Score Distribution)</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="bmiForAgeChart" style="max-height: 400px;"></canvas>
                            <div class="mt-3">
                                <div class="alert alert-light">
                                    <h6 class="mb-2"><i class="fas fa-info-circle me-2"></i>Penjelasan Grafik:</h6>
                                    <ul class="mb-0 small">
                                        <li><strong>Kurva Biru:</strong> Distribusi normal populasi untuk usia ${ageYears.toFixed(1)} tahun, jenis kelamin ${gender === 'male' ? 'Laki-laki' : 'Perempuan'}</li>
                                        <li><strong>Titik Merah:</strong> Posisi BMI-for-age anak/remaja (${bmi.toFixed(1)} kg/m²) dengan Z-Score ${bmiZScore.toFixed(2)}</li>
                                        <li><strong>Zona Warna:</strong> Area pada grafik menunjukkan zona status gizi berbeda (Gizi Buruk, Gizi Kurang, Gizi Baik, dll.)</li>
                                        <li><strong>Median (Z=0):</strong> Garis putus-putus menunjukkan nilai median populasi untuk usia dan jenis kelamin tersebut</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kebutuhan Gizi Harian -->
                <div class="result-section">
                    <div class="card border-success">
                        <div class="card-header bg-success text-white">
                            <h6 class="mb-0"><i class="fas fa-utensils me-2"></i>Kebutuhan Gizi Harian</h6>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <h6>Total Kebutuhan Kalori:</h6>
                                    <div class="nutrition-value text-primary" style="font-size: 1.8rem; font-weight: bold;">${dailyCalories} kcal/hari</div>
                                    <div class="mt-2">
                                        <small class="text-muted">
                                            <strong>Perhitungan:</strong><br>
                                            <strong>1. BMR (Basal Metabolic Rate):</strong> ${calorieData.bmr} kcal/hari<br>
                                            ${ageYears >= 5 && ageYears < 10 ? 
                                                (gender === 'male' ? 
                                                    `<small class="text-muted">Rumus: BMR = 22.7 × BB(${weight.toFixed(1)} kg) + 495 = ${calorieData.bmr} kcal/hari</small>` :
                                                    `<small class="text-muted">Rumus: BMR = 22.5 × BB(${weight.toFixed(1)} kg) + 499 = ${calorieData.bmr} kcal/hari</small>`
                                                ) :
                                                ageYears >= 10 && ageYears < 18 ?
                                                (gender === 'male' ?
                                                    `<small class="text-muted">Rumus: BMR = 17.5 × BB(${weight.toFixed(1)} kg) + 651 = ${calorieData.bmr} kcal/hari</small>` :
                                                    `<small class="text-muted">Rumus: BMR = 12.2 × BB(${weight.toFixed(1)} kg) + 746 = ${calorieData.bmr} kcal/hari</small>`
                                                ) :
                                                (gender === 'male' ?
                                                    `<small class="text-muted">Rumus: BMR = 15.3 × BB(${weight.toFixed(1)} kg) + 679 = ${calorieData.bmr} kcal/hari</small>` :
                                                    `<small class="text-muted">Rumus: BMR = 14.7 × BB(${weight.toFixed(1)} kg) + 496 = ${calorieData.bmr} kcal/hari</small>`
                                                )
                                            }<br>
                                            <strong>2. PAL (Physical Activity Level) - Nilai Praktis WHO/FAO/UNU:</strong> ${getPALDescription(activityLevel)}<br>
                                            <small class="text-muted">Rentang PAL: ${getPALRange(activityLevel)} | Kategori: ${getActivityName(activityLevel)}</small><br>
                                            <strong>3. TEE (Total Energy Requirement):</strong> BMR × PAL = ${calorieData.bmr} × ${calorieData.pal} = ${calorieData.tee} kcal/hari<br>
                                            ${calorieData.growthAddition > 0 ? `<strong>4. Tambahan Pertumbuhan:</strong> ${calorieData.growthNote}<br>` : ''}
                                            <strong>Total Kebutuhan Energi:</strong> ${dailyCalories} kcal/hari<br>
                                            <small class="text-muted">Berdasarkan Permenkes Nomor 2 Tahun 2020 (IMT) dan WHO Growth Reference (BB/U, TB/U)</small>
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <div class="card">
                                        <div class="card-header bg-success text-white">
                                            <h6 class="mb-0"><i class="fas fa-drumstick-bite me-2"></i>Protein</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="nutrition-value" style="font-size: 1.5rem; font-weight: bold;">${macronutrients.protein} g</div>
                                            <small class="text-muted d-block mt-2">${macronutrients.proteinPercent.toFixed(1)}% dari kalori (${(macronutrients.protein * 4).toFixed(0)} kcal)</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="card">
                                        <div class="card-header bg-warning text-white">
                                            <h6 class="mb-0"><i class="fas fa-oil-can me-2"></i>Lemak</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="nutrition-value" style="font-size: 1.5rem; font-weight: bold;">${macronutrients.fat} g</div>
                                            <small class="text-muted d-block mt-2">${macronutrients.fatPercent.toFixed(1)}% dari kalori (${(macronutrients.fat * 9).toFixed(0)} kcal)</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="card">
                                        <div class="card-header bg-info text-white">
                                            <h6 class="mb-0"><i class="fas fa-bread-slice me-2"></i>Karbohidrat</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="nutrition-value" style="font-size: 1.5rem; font-weight: bold;">${macronutrients.carbohydrate} g</div>
                                            <small class="text-muted d-block mt-2">${macronutrients.carbPercent.toFixed(1)}% dari kalori (${(macronutrients.carbohydrate * 4).toFixed(0)} kcal)</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="alert alert-light mt-3 mb-0">
                                <small>
                                    <strong>Distribusi Makronutrien:</strong> Protein ${macronutrients.proteinPercent.toFixed(1)}% | Lemak ${macronutrients.fatPercent.toFixed(1)}% | Karbohidrat ${macronutrients.carbPercent.toFixed(1)}%
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Informasi Edukatif Z-Score -->
                <div class="result-section">
                    <div class="card border-info">
                        <div class="card-header bg-info text-white">
                            <h6 class="mb-0"><i class="fas fa-graduation-cap me-2"></i>Pembelajaran: Metode LMS dan Z-Score</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <h6><i class="fas fa-calculator me-2"></i>Metode LMS (Lambda-Mu-Sigma):</h6>
                                    <p class="mb-2 small">
                                        Metode LMS adalah pendekatan statistik untuk menghitung Z-score berdasarkan distribusi data pertumbuhan. 
                                        Setiap indikator (BB/U, TB/U, IMT/U) memiliki parameter LMS tersendiri yang berbeda untuk setiap usia dan jenis kelamin.
                                    </p>
                                    <p class="mb-2 small">
                                        <strong>Rumus Z-Score:</strong><br>
                                        <code class="d-block p-2 bg-light rounded">Z = ((X/M)^L - 1) / (L × S)</code> jika L ≠ 0<br>
                                        <code class="d-block p-2 bg-light rounded mt-1">Z = ln(X/M) / S</code> jika L ≈ 0
                                    </p>
                                    <p class="mb-0 small">
                                        <strong>Keterangan:</strong><br>
                                        • <strong>X</strong> = Nilai pengukuran (BB, TB, atau IMT)<br>
                                        • <strong>M</strong> = Median (nilai tengah populasi)<br>
                                        • <strong>L</strong> = Lambda (power transformation)<br>
                                        • <strong>S</strong> = Coefficient of Variation (Sigma)
                                    </p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <h6><i class="fas fa-chart-line me-2"></i>Indikator Status Gizi:</h6>
                                    <ul class="mb-3 small">
                                        <li><strong>BB/U (Berat Badan per Umur):</strong> Menilai status gizi berdasarkan berat badan terhadap usia (usia 5-10 tahun)</li>
                                        <li><strong>TB/U (Tinggi Badan per Umur):</strong> Menilai status gizi berdasarkan tinggi badan terhadap usia (stunting) - usia 5-19 tahun</li>
                                        <li><strong>IMT/U (BMI-for-Age):</strong> Menilai status gizi berdasarkan IMT terhadap usia (indikator utama untuk 5-19 tahun)</li>
                                    </ul>
                                    <h6><i class="fas fa-info-circle me-2"></i>Interpretasi Z-Score IMT/U:</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered small mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Z-Score</th>
                                                    <th>Status Gizi</th>
                                                    <th>Klasifikasi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr class="table-danger">
                                                    <td>Z < -3</td>
                                                    <td>Gizi Buruk</td>
                                                    <td>Severely Thin</td>
                                                </tr>
                                                <tr class="table-warning">
                                                    <td>-3 ≤ Z < -2</td>
                                                    <td>Gizi Kurang</td>
                                                    <td>Thin</td>
                                                </tr>
                                                <tr class="table-success">
                                                    <td>-2 ≤ Z ≤ 1</td>
                                                    <td>Gizi Baik</td>
                                                    <td>Normal</td>
                                                </tr>
                                                <tr class="table-info">
                                                    <td>1 < Z ≤ 1.5</td>
                                                    <td>Beresiko Gizi Berlebih</td>
                                                    <td>At Risk of Overweight</td>
                                                </tr>
                                                <tr class="table-warning">
                                                    <td>1.5 < Z ≤ 2</td>
                                                    <td>Gizi Lebih</td>
                                                    <td>Overweight</td>
                                                </tr>
                                                <tr class="table-danger">
                                                    <td>Z > 2</td>
                                                    <td>Obesitas</td>
                                                    <td>Obese</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-md-12 mt-3">
                                    <h6><i class="fas fa-book me-2"></i>Referensi Standar:</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="card bg-light mb-2">
                                                <div class="card-body p-2">
                                                    <strong>Permenkes Nomor 2 Tahun 2020</strong>
                                                    <p class="mb-0 small">Standar resmi Kementerian Kesehatan RI untuk penilaian status gizi anak Indonesia usia 5-19 tahun. Menggunakan metode LMS (Lambda-Mu-Sigma) untuk menghitung Z-score IMT berdasarkan data antropometri Indonesia.</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="card bg-light mb-2">
                                                <div class="card-body p-2">
                                                    <strong>WHO Growth Reference 2007</strong>
                                                    <p class="mb-0 small">Digunakan untuk penilaian BB/U (Berat Badan menurut Umur) dan TB/U (Tinggi Badan menurut Umur). Standar internasional yang menggunakan data dari 6 negara dengan metode LMS.</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Create chart after DOM is updated
            setTimeout(() => {
                createBMIForAgeChart(bmiStatusDetailed, bmi, ageYears, gender);
            }, 100);
        }

        // Show results
        if (resultsArea) {
            resultsArea.style.display = 'block';
            // Tambahkan sedikit delay untuk animasi smooth
            setTimeout(() => {
                resultsArea.scrollIntoView({ behavior: 'smooth', block: 'start', inline: 'nearest' });
            }, 100);
        }
    }

    // Create BMI-for-Age Chart using Chart.js
    let bmiForAgeChartInstance = null;
    
    function createBMIForAgeChart(bmiStatusDetailed, bmi, ageYears, gender) {
        const chartCanvas = document.getElementById('bmiForAgeChart');
        
        if (!chartCanvas) {
            return;
        }
        
        // Check if Chart.js is available
        if (typeof Chart === 'undefined') {
            console.warn('Chart.js is not loaded');
            return;
        }
        
        // Destroy existing chart if any
        if (bmiForAgeChartInstance) {
            bmiForAgeChartInstance.destroy();
        }
        
        // Get Z-score data
        const zScore = bmiStatusDetailed.zScore;
        const medianBMI = bmiStatusDetailed.zScoreData.median || bmiStatusDetailed.zScoreData.medianBMI;
        const S = bmiStatusDetailed.zScoreData.S || 0.15; // Use actual S value if available
        
        // Generate data points for normal distribution curve with zones
        const labels = [];
        const normalDistribution = [];
        const userBMI = [];
        
        // Range: -4 SD to +4 SD around median
        const step = 0.1;
        for (let i = -4; i <= 4; i += step) {
            // Calculate BMI from Z-score using actual S value (more accurate)
            const bmiValue = medianBMI * Math.exp(i * S);
            const bmiRounded = parseFloat(bmiValue.toFixed(1));
            labels.push(bmiRounded);
            
            // Normal distribution probability density
            const probability = Math.exp(-0.5 * i * i) / (S * Math.sqrt(2 * Math.PI));
            normalDistribution.push(probability * 1000); // Scale for visibility
            
            // User's BMI position (marker)
            if (Math.abs(bmiValue - bmi) < 0.5) {
                userBMI.push(probability * 1000);
            } else {
                userBMI.push(null);
            }
        }
        
        // Create chart
        const ctx = chartCanvas.getContext('2d');
        
        try {
            bmiForAgeChartInstance = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Distribusi Normal Populasi (Usia ' + ageYears.toFixed(1) + ' tahun)',
                            data: normalDistribution,
                            borderColor: 'rgba(54, 162, 235, 0.8)',
                            backgroundColor: 'rgba(54, 162, 235, 0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4,
                            pointRadius: 0,
                            pointHoverRadius: 0
                        },
                        {
                            label: 'Posisi BMI-for-Age (' + bmi.toFixed(1) + ', Z: ' + zScore.toFixed(2) + ')',
                            data: userBMI,
                            borderColor: 'rgba(255, 99, 132, 1)',
                            backgroundColor: 'rgba(255, 99, 132, 0.8)',
                            borderWidth: 3,
                            pointRadius: 10,
                            pointHoverRadius: 12,
                            pointStyle: 'circle',
                            showLine: false
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    interaction: {
                        intersect: false,
                        mode: 'index'
                    },
                    plugins: {
                        title: {
                            display: true,
                            text: 'Distribusi Z-Score BMI-for-Age dengan Zona Status Gizi',
                            font: {
                                size: 16,
                                weight: 'bold'
                            },
                            padding: {
                                top: 10,
                                bottom: 20
                            }
                        },
                        subtitle: {
                            display: true,
                            text: 'Standar WHO Growth Reference 2007 & Permenkes Nomor 2 Tahun 2020',
                            font: {
                                size: 12
                            },
                            padding: {
                                bottom: 20
                            }
                        },
                        legend: {
                            display: true,
                            position: 'top',
                            labels: {
                                usePointStyle: true,
                                padding: 15,
                                font: {
                                    size: 11
                                }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                title: function(context) {
                                    return 'BMI: ' + context[0].label + ' kg/m²';
                                },
                                label: function(context) {
                                    if (context.datasetIndex === 0) {
                                        return 'Distribusi Normal Populasi (Usia ' + ageYears.toFixed(1) + ' tahun)';
                                    } else {
                                        const status = bmiStatusDetailed.status;
                                        return 'Status: ' + status + ' | Z-Score: ' + zScore.toFixed(2) + ' | Percentile: ' + bmiStatusDetailed.percentile.toFixed(1) + '%';
                                    }
                                },
                                afterBody: function(context) {
                                    if (context[0].datasetIndex === 1) {
                                        return [
                                            'Klasifikasi: ' + bmiStatusDetailed.classification,
                                            'Kategori: ' + bmiStatusDetailed.category
                                        ];
                                    }
                                    return [];
                                }
                            }
                        },
                        annotation: {
                            annotations: {
                                line1: {
                                    type: 'line',
                                    xMin: medianBMI,
                                    xMax: medianBMI,
                                    borderColor: 'rgba(0, 0, 0, 0.5)',
                                    borderWidth: 2,
                                    borderDash: [5, 5],
                                    label: {
                                        content: 'Median (Z=0)',
                                        enabled: true,
                                        position: 'top'
                                    }
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            title: {
                                display: true,
                                text: 'BMI (Indeks Massa Tubuh)',
                                font: {
                                    size: 14,
                                    weight: 'bold'
                                },
                                padding: {
                                    top: 10
                                }
                            },
                            grid: {
                                display: true,
                                color: 'rgba(0, 0, 0, 0.1)'
                            },
                            ticks: {
                                maxRotation: 0,
                                autoSkip: true,
                                maxTicksLimit: 15
                            }
                        },
                        y: {
                            title: {
                                display: true,
                                text: 'Kepadatan Probabilitas (Scaled)',
                                font: {
                                    size: 14,
                                    weight: 'bold'
                                },
                                padding: {
                                    bottom: 10
                                }
                            },
                            beginAtZero: true,
                            grid: {
                                display: true,
                                color: 'rgba(0, 0, 0, 0.1)'
                            }
                        }
                    }
                }
            });
        } catch (error) {
            console.error('Error creating chart:', error);
        }
    }

    // Helper functions for activity level
    function getActivityName(level) {
        const names = {
            sedentary: 'Sedentary',
            light: 'Ringan',
            moderate: 'Sedang',
            active: 'Berat'
        };
        return names[level] || level;
    }

    function getPALRange(level) {
        // PAL values dengan rentang WHO/FAO/UNU
        const palRanges = {
            sedentary: '1.40 – 1.69',
            light: '1.70 – 1.99',
            moderate: '2.00 – 2.39',
            active: '2.40 – 2.80'
        };
        return palRanges[level] || '-';
    }
    
    function getPALValue(level) {
        // Nilai praktis PAL yang digunakan
        return activityMultipliers[level] || activityMultipliers.sedentary;
    }
    
    function getPALDescription(level) {
        // Deskripsi PAL dengan nilai praktis
        const descriptions = {
            sedentary: '1.55 (nilai praktis dari rentang 1.40-1.69)',
            light: '1.70 (nilai praktis dari rentang 1.70-1.99)',
            moderate: '2.00 (nilai praktis dari rentang 2.00-2.39)',
            active: '2.40 (nilai praktis dari rentang 2.40-2.80)'
        };
        return descriptions[level] || '-';
    }

    // Download functions
    window.downloadPDF = function() {
        const resultsArea = document.getElementById('resultsArea');
        
        if (!resultsArea || resultsArea.style.display === 'none') {
            alert('Tidak ada hasil yang dapat diunduh. Silakan hitung status gizi terlebih dahulu.');
            return;
        }

        // Show loading indicator
        const downloadBtn = document.querySelector('button[onclick="downloadPDF()"]');
        const originalText = downloadBtn ? downloadBtn.innerHTML : '';
        if (downloadBtn) {
            downloadBtn.disabled = true;
            downloadBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Mengunduh...';
        }

        // Get child name for filename
        const childName = document.getElementById('child_name')?.value || 'Anak';
        const sanitizedName = childName.replace(/[^a-z0-9]/gi, '_').toLowerCase();
        const timestamp = new Date().toISOString().slice(0, 10).replace(/-/g, '');
        const filename = `status_gizi_${sanitizedName}_${timestamp}.pdf`;

        const { jsPDF } = window.jspdf;
        const pdf = new jsPDF('p', 'mm', 'a4');
        const pdfWidth = 210; // A4 width in mm
        const pdfHeight = 297; // A4 height in mm
        const margin = 10; // Margin in mm (sama di semua sisi)
        const contentWidth = pdfWidth - (margin * 2); // 190mm
        const contentHeight = pdfHeight - (margin * 2); // 277mm

        // Function to capture sections and add to PDF
        function capturePage(hideFunction, pageNumber) {
            return new Promise((resolve, reject) => {
                html2canvas(resultsArea, {
                    backgroundColor: '#ffffff',
                    scale: 2,
                    logging: false,
                    useCORS: true,
                    allowTaint: true,
                    onclone: function(clonedDoc) {
                        const clonedResultsArea = clonedDoc.getElementById('resultsArea');
                        if (clonedResultsArea) {
                            // Hide download buttons
                            const noPrintElements = clonedResultsArea.querySelectorAll('.no-print');
                            noPrintElements.forEach(el => {
                                el.style.display = 'none';
                            });

                            // Apply hide function to hide/show specific sections
                            if (hideFunction) {
                                hideFunction(clonedResultsArea);
                            }
                        }
                    }
                }).then(canvas => {
                    const imgData = canvas.toDataURL('image/png');
                    const imgWidth = canvas.width;
                    const imgHeight = canvas.height;
                    const imgHeightMM = (imgHeight * contentWidth) / imgWidth;

                    if (pageNumber > 1) {
                        pdf.addPage();
                    }

                    // Add image to PDF with margin (sama di semua halaman)
                    // Jika tinggi gambar melebihi tinggi konten, sesuaikan skalanya
                    let finalWidth = contentWidth;
                    let finalHeight = imgHeightMM;
                    let finalX = margin;
                    let finalY = margin;

                    // Jika gambar terlalu tinggi, skala ulang agar muat dalam satu halaman
                    if (imgHeightMM > contentHeight) {
                        finalHeight = contentHeight;
                        finalWidth = (imgWidth * contentHeight) / imgHeight;
                        // Center horizontally jika lebih kecil dari contentWidth
                        if (finalWidth < contentWidth) {
                            finalX = margin + (contentWidth - finalWidth) / 2;
                        }
                    }

                    pdf.addImage(imgData, 'PNG', finalX, finalY, finalWidth, finalHeight);
                    resolve();
                }).catch(reject);
            });
        }

        // Page 1: Header + Status Gizi Utama + Informasi Anak/Remaja + Card Status Gizi (tampilkan catatan usia 10-19, hide Tabel Parameter LMS)
        capturePage((clonedArea) => {
            // Show header (printable-header)
            const header = clonedArea.querySelector('.printable-header');
            if (header) {
                header.style.display = 'block';
            }
            
            // Tampilkan bagian interpretasi Z-Score IMT/U untuk PDF
            const interpretasiSection = clonedArea.querySelector('.pdf-only-interpretasi');
            if (interpretasiSection) {
                interpretasiSection.style.display = 'block';
            }
            
            const allSections = clonedArea.querySelectorAll('.result-section');
            allSections.forEach((section, index) => {
                // Show first 2 sections (Status Gizi Utama, Informasi Anak/Remaja)
                if (index === 0 || index === 1) {
                    section.style.display = 'block';
                    // Tampilkan catatan usia 10-19 tahun di section Informasi Anak/Remaja (untuk PDF)
                    // Catatan tetap ditampilkan di halaman 1
                }
                // Show Status Gizi section (card BB/U, TB/U, IMT/U)
                else {
                    const heading = section.querySelector('h5');
                    if (heading && heading.textContent.includes('Status Gizi') && !heading.textContent.includes('Status Gizi Utama')) {
                        section.style.display = 'block';
                        // Hide Tabel Parameter LMS di halaman 1
                        const tabelLMS = section.querySelector('.card.border-secondary');
                        if (tabelLMS) {
                            const tabelLMSHeading = tabelLMS.querySelector('h6');
                            if (tabelLMSHeading && tabelLMSHeading.textContent.includes('Tabel Parameter LMS')) {
                                tabelLMS.closest('.row')?.style.setProperty('display', 'none', 'important');
                            }
                        }
                    } else {
                        section.style.display = 'none';
                    }
                }
            });
        }, 1)
        .then(() => {
            // Page 2: Tabel Parameter LMS + Ringkasan Status Gizi Berdasarkan Z-Score + Grafik BMI-for-Age
            return capturePage((clonedArea) => {
                // Hide header
                const header = clonedArea.querySelector('.printable-header');
                if (header) {
                    header.style.display = 'none';
                }
                
                const allSections = clonedArea.querySelectorAll('.result-section');
                allSections.forEach((section) => {
                    // Check for Tabel Parameter LMS - look for card.border-secondary with heading containing "Tabel Parameter LMS"
                    const cardSecondary = section.querySelector('.card.border-secondary');
                    const headingSecondary = cardSecondary ? cardSecondary.querySelector('h6') : null;
                    
                    // Check for Ringkasan Status Gizi - look for card.border-primary with heading containing "Ringkasan Status Gizi"
                    const cardPrimary = section.querySelector('.card.border-primary');
                    const headingPrimary = cardPrimary ? cardPrimary.querySelector('h6') : null;
                    
                    // Check for Grafik BMI-for-Age
                    const chartCanvas = section.querySelector('canvas#bmiForAgeChart');
                    
                    // Show section if it contains Tabel Parameter LMS
                    if (cardSecondary && headingSecondary && headingSecondary.textContent.includes('Tabel Parameter LMS')) {
                        section.style.display = 'block';
                        // Hide card status gizi (BB/U, TB/U, IMT/U) - hanya tampilkan Tabel Parameter LMS
                        // Hide heading "Status Gizi" dan row yang berisi card status gizi
                        const statusGiziHeading = section.querySelector('h5');
                        if (statusGiziHeading && statusGiziHeading.textContent.includes('Status Gizi') && !statusGiziHeading.textContent.includes('Status Gizi Utama')) {
                            const statusGiziRow = statusGiziHeading.closest('.result-section').querySelector('.row.g-3');
                            if (statusGiziRow) {
                                statusGiziRow.style.display = 'none';
                            }
                            statusGiziHeading.style.display = 'none';
                        }
                    }
                    // Show Ringkasan Status Gizi (card.border-primary)
                    else if (cardPrimary && headingPrimary && headingPrimary.textContent.includes('Ringkasan Status Gizi Berdasarkan Z-Score')) {
                        section.style.display = 'block';
                        // Hide interpretasi Z-Score IMT/U (untuk PDF) - karena sudah ada di halaman 1
                        const alertInfos = section.querySelectorAll('.alert.alert-info');
                        alertInfos.forEach(alertInfo => {
                            const alertHeading = alertInfo.querySelector('h6');
                            if (alertHeading && alertHeading.textContent.includes('Interpretasi Z-Score IMT/U')) {
                                alertInfo.style.display = 'none';
                            }
                        });
                    }
                    // Show Grafik BMI-for-Age
                    else if (chartCanvas) {
                        section.style.display = 'block';
                    } else {
                        section.style.display = 'none';
                    }
                });
            }, 2);
        })
        .then(() => {
            // Page 3: Kebutuhan Gizi Harian + Pembelajaran: Metode LMS dan Z-Score
            return capturePage((clonedArea) => {
                // Hide header
                const header = clonedArea.querySelector('.printable-header');
                if (header) {
                    header.style.display = 'none';
                }
                
                const allSections = clonedArea.querySelectorAll('.result-section');
                allSections.forEach((section) => {
                    const cardSuccess = section.querySelector('.card.border-success');
                    const heading = section.querySelector('h6');
                    const infoCard = section.querySelector('.card.border-info');
                    
                    // Show Kebutuhan Gizi Harian
                    if (cardSuccess && heading && heading.textContent.includes('Kebutuhan Gizi Harian')) {
                        section.style.display = 'block';
                        // Hide detail perhitungan (div.mt-2 yang berisi "Perhitungan:")
                        const calculationDivs = section.querySelectorAll('div.mt-2');
                        calculationDivs.forEach(div => {
                            if (div.textContent.includes('Perhitungan:') && 
                                (div.textContent.includes('BMR') || div.textContent.includes('PAL') || div.textContent.includes('TEE'))) {
                                div.style.display = 'none';
                            }
                        });
                    }
                    // Show Pembelajaran: Metode LMS dan Z-Score
                    else if (infoCard) {
                        const infoHeading = infoCard.querySelector('h6');
                        if (infoHeading && infoHeading.textContent.includes('Pembelajaran: Metode LMS dan Z-Score')) {
                            section.style.display = 'block';
                        } else {
                            section.style.display = 'none';
                        }
                    } else {
                        section.style.display = 'none';
                    }
                });
            }, 3);
        })
        .then(() => {
            // Save PDF
            pdf.save(filename);

            // Restore button
            if (downloadBtn) {
                downloadBtn.disabled = false;
                downloadBtn.innerHTML = originalText;
            }
        })
        .catch(function(error) {
            console.error('Error generating PDF:', error);
            alert('Terjadi kesalahan saat mengunduh PDF. Silakan coba lagi.');
            
            // Restore button
            if (downloadBtn) {
                downloadBtn.disabled = false;
                downloadBtn.innerHTML = originalText;
            }
        });
    };

    window.downloadPNG = function() {
        const resultsArea = document.getElementById('resultsArea');
        
        if (!resultsArea || resultsArea.style.display === 'none') {
            alert('Tidak ada hasil yang dapat diunduh. Silakan hitung status gizi terlebih dahulu.');
            return;
        }

        // Show loading indicator
        const downloadBtn = document.querySelector('button[onclick="downloadPNG()"]');
        const originalText = downloadBtn ? downloadBtn.innerHTML : '';
        if (downloadBtn) {
            downloadBtn.disabled = true;
            downloadBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Mengunduh...';
        }

        // Get child name for filename
        const childName = document.getElementById('child_name')?.value || 'Anak';
        const sanitizedName = childName.replace(/[^a-z0-9]/gi, '_').toLowerCase();
        const timestamp = new Date().toISOString().slice(0, 10).replace(/-/g, '');
        const filename = `status_gizi_${sanitizedName}_${timestamp}.png`;

        // Use html2canvas to capture the results area
        html2canvas(resultsArea, {
            backgroundColor: '#ffffff',
            scale: 2, // Higher quality
            logging: false,
            useCORS: true,
            allowTaint: true,
            windowWidth: resultsArea.scrollWidth,
            windowHeight: resultsArea.scrollHeight,
            onclone: function(clonedDoc) {
                // Ensure all images and charts are loaded
                const clonedResultsArea = clonedDoc.getElementById('resultsArea');
                if (clonedResultsArea) {
                    // Hide download buttons in the capture
                    const noPrintElements = clonedResultsArea.querySelectorAll('.no-print');
                    noPrintElements.forEach(el => {
                        el.style.display = 'none';
                    });
                    
                    // Hide sections that should not be in the download
                    const resultSections = clonedResultsArea.querySelectorAll('.result-section');
                    resultSections.forEach(section => {
                        // Hide "Pembelajaran: Metode LMS dan Z-Score" section
                        const infoCard = section.querySelector('.card.border-info');
                        if (infoCard) {
                            const cardHeader = infoCard.querySelector('.card-header');
                            if (cardHeader) {
                                const heading = cardHeader.querySelector('h6');
                                if (heading && heading.textContent.includes('Pembelajaran: Metode LMS dan Z-Score')) {
                                    section.style.display = 'none';
                                }
                            }
                        }
                        
                        // Hide Grafik BMI-for-Age section (chart section)
                        const chartCanvas = section.querySelector('canvas#bmiForAgeChart');
                        if (chartCanvas) {
                            section.style.display = 'none';
                        }
                        
                        // Hide "Ringkasan Status Gizi Berdasarkan Z-Score" section
                        const cardHeader = section.querySelector('.card-header');
                        if (cardHeader) {
                            const heading = cardHeader.querySelector('h6');
                            if (heading && heading.textContent.includes('Ringkasan Status Gizi Berdasarkan Z-Score')) {
                                section.style.display = 'none';
                            }
                        }
                        
                        // Hide "Interpretasi Z-Score IMT/U" alert in Ringkasan Status Gizi
                        const alertInfo = section.querySelector('.alert.alert-info');
                        if (alertInfo) {
                            const heading = alertInfo.querySelector('h6');
                            if (heading) {
                                if (heading.textContent.includes('Pembelajaran: Metode LMS dan Z-Score')) {
                                    section.style.display = 'none';
                                } else if (heading.textContent.includes('Interpretasi Z-Score IMT/U')) {
                                    alertInfo.style.display = 'none';
                                }
                            }
                        }
                    });
                    
                    // Hide detailed calculation (BMR, PAL, TEE) in Kebutuhan Gizi Harian
                    const calorieSections = clonedResultsArea.querySelectorAll('.result-section');
                    calorieSections.forEach(section => {
                        const cardHeader = section.querySelector('.card-header');
                        if (cardHeader && cardHeader.textContent.includes('Kebutuhan Gizi Harian')) {
                            // Find all div.mt-2 elements and check if they contain "Perhitungan:"
                            const calculationDivs = section.querySelectorAll('div.mt-2');
                            calculationDivs.forEach(div => {
                                if (div.textContent.includes('Perhitungan:') && 
                                    (div.textContent.includes('BMR') || div.textContent.includes('PAL') || div.textContent.includes('TEE'))) {
                                    div.style.display = 'none';
                                }
                            });
                        }
                    });
                }
            }
        }).then(function(canvas) {
            // Convert canvas to blob and download
            canvas.toBlob(function(blob) {
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = filename;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                URL.revokeObjectURL(url);

                // Restore button
                if (downloadBtn) {
                    downloadBtn.disabled = false;
                    downloadBtn.innerHTML = originalText;
                }
            }, 'image/png');
        }).catch(function(error) {
            console.error('Error generating PNG:', error);
            alert('Terjadi kesalahan saat mengunduh PNG. Silakan coba lagi.');
            
            // Restore button
            if (downloadBtn) {
                downloadBtn.disabled = false;
                downloadBtn.innerHTML = originalText;
            }
        });
    };
});

