// Kalkulator Status Gizi Balita
// Berdasarkan WHO Child Growth Standards dan Standar Antropometri Anak Kemenkes 2020

document.addEventListener('DOMContentLoaded', function() {
    
    // Data WHO Child Growth Standards
    // Data akan dimuat dari file Excel (0-13 minggu dan 0-60 bulan)
    let WHO_DATA = {
        // BB/U (Berat Badan menurut Umur) - Laki-laki
        male_BBU: {},
        // BB/U - Perempuan
        female_BBU: {},
        // TB/U (Tinggi Badan menurut Umur) - Laki-laki
        male_TBU: generateWHOData('TBU', 'male'),
        // TB/U - Perempuan
        female_TBU: generateWHOData('TBU', 'female'),
        // BB/TB (Berat Badan menurut Tinggi Badan) - Laki-laki
        male_BBTB: generateWHOData('BBTB', 'male'),
        // BB/TB - Perempuan
        female_BBTB: generateWHOData('BBTB', 'female'),
    };
    
    // Fungsi untuk memuat data LMS dari Database
    async function loadLMSFromDatabase(gender, ageRange, type = 'BBU', lengthCm = null) {
        try {
            let url = `${BASE_URL}ajax/get-who-lms-from-database.php?gender=${gender}&type=${type}&age_range=${ageRange}`;
            if (lengthCm !== null && (type === 'BBPB' || type === 'BBTB')) {
                url += `&length_cm=${lengthCm}`;
            }
            const response = await fetch(url);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const text = await response.text();
            
            // Check if response is HTML (error)
            if (text.trim().startsWith('<')) {
                throw new Error('Server mengembalikan HTML, bukan JSON. Kemungkinan ada error PHP.');
            }
            
            const result = JSON.parse(text);
            
            if (result.success && result.data) {
                // Data dari database sudah dalam format yang benar
                // Key adalah age_days (0-30) atau age_months (1-60)
                // Validasi dan normalisasi data
                const validatedData = {};
                for (const [key, lms] of Object.entries(result.data)) {
                    // Pastikan L, M, S adalah angka yang valid
                    if (lms && typeof lms === 'object') {
                        const L = parseFloat(lms.L);
                        const M = parseFloat(lms.M);
                        const S = parseFloat(lms.S);
                        
                        // Validasi nilai
                        if (!isNaN(L) && !isNaN(M) && !isNaN(S) && isFinite(L) && isFinite(M) && isFinite(S) && M > 0 && S > 0) {
                            validatedData[key] = {
                                L: L,
                                M: M,
                                S: S
                            };
                        } else {
                        }
                    }
                }
                return validatedData;
            } else {
                console.error('Error loading LMS data:', result.error);
                return {};
            }
        } catch (error) {
            console.error('Error fetching LMS data from Excel:', error);
            return {};
        }
    }
    
    // Memuat data BB/U dan TB/U dari Database untuk kedua gender
    async function initializeWHOData() {
        try {
            // Load data BB/U 0-13 minggu (data harian 0-30 hari dan bulanan 1-3 bulan)
            const maleBBU_0_13 = await loadLMSFromDatabase('male', '0-13-weeks', 'BBU');
            const femaleBBU_0_13 = await loadLMSFromDatabase('female', '0-13-weeks', 'BBU');
            
            // Load data BB/U 0-60 bulan (expanded tables dengan data harian 0-1825 hari)
            const maleBBU_0_60 = await loadLMSFromDatabase('male', '0-60-months', 'BBU');
            const femaleBBU_0_60 = await loadLMSFromDatabase('female', '0-60-months', 'BBU');
            
            // Load data TB/U 0-13 minggu
            const maleTBU_0_13 = await loadLMSFromDatabase('male', '0-13-weeks', 'TBU');
            const femaleTBU_0_13 = await loadLMSFromDatabase('female', '0-13-weeks', 'TBU');
            
            // Load data TB/U 0-60 bulan (expanded tables dengan data harian 0-1825 hari)
            const maleTBU_0_60 = await loadLMSFromDatabase('male', '0-60-months', 'TBU');
            const femaleTBU_0_60 = await loadLMSFromDatabase('female', '0-60-months', 'TBU');
            
            // Gabungkan data BB/U
            // Data 0-13 minggu berisi: age_days (0-91) atau age_months (0-3)
            // Data 0-60 bulan berisi: age_days (0-1825) atau age_months (0-60)
            // IMPORTANT: Urutan merge harus benar - data 0-13 weeks harus override data 0-60 months
            // Untuk usia 0-91 hari (0-13 weeks), data 0-13 weeks lebih detail dan akurat
            // Merge dengan prioritas: data 0-13 weeks override untuk usia 0-91 hari
            WHO_DATA.male_BBU = { ...maleBBU_0_60, ...maleBBU_0_13 }; // 0-13 weeks override untuk overlap (0-91 hari)
            WHO_DATA.female_BBU = { ...femaleBBU_0_60, ...femaleBBU_0_13 };
            
            // Log untuk debugging - verifikasi data untuk usia 7 hari
            if (WHO_DATA.male_BBU[7]) {
                console.log('BB/U Data untuk 7 hari:', WHO_DATA.male_BBU[7]);
            }
            
            // Log untuk debugging (opsional, bisa dihapus di production)
            console.log('BB/U Data loaded:', {
                male: Object.keys(WHO_DATA.male_BBU).length + ' keys',
                female: Object.keys(WHO_DATA.female_BBU).length + ' keys'
            });
            
            // Gabungkan data TB/U
            WHO_DATA.male_TBU = { ...maleTBU_0_60, ...maleTBU_0_13 };
            WHO_DATA.female_TBU = { ...femaleTBU_0_60, ...femaleTBU_0_13 };
        } catch (error) {
            console.error('Error initializing WHO data:', error);
            // Fallback ke data hardcoded jika gagal
            WHO_DATA.male_BBU = generateWHOData('BBU', 'male');
            WHO_DATA.female_BBU = generateWHOData('BBU', 'female');
            WHO_DATA.male_TBU = generateWHOData('TBU', 'male');
            WHO_DATA.female_TBU = generateWHOData('TBU', 'female');
        }
    }
    
    // Initialize data saat halaman dimuat
    initializeWHOData();

    // Fungsi untuk generate data WHO (menggunakan interpolasi)
    function generateWHOData(type, gender) {
        // Data WHO menggunakan formula Box-Cox transformation
        // Z = ((X/M)^L - 1) / (L * S)
        // Untuk implementasi, kita akan menggunakan lookup table dengan interpolasi
        
        const data = {};
        const genderPrefix = gender === 'male' ? 'M' : 'F';
        
        // Generate data untuk setiap bulan (0-60 bulan)
        for (let age = 0; age <= 60; age++) {
            // Menggunakan formula interpolasi berdasarkan data WHO standar
            // Data ini diambil dari WHO Child Growth Standards
            let M, L, S;
            
            if (type === 'BBU') {
                // Berat Badan menurut Umur
                if (gender === 'male') {
                    M = getBBU_Male_Median(age);
                    L = getBBU_Male_L(age);
                    S = getBBU_Male_S(age);
                } else {
                    M = getBBU_Female_Median(age);
                    L = getBBU_Female_L(age);
                    S = getBBU_Female_S(age);
                }
            } else if (type === 'TBU') {
                // Tinggi Badan menurut Umur
                if (gender === 'male') {
                    M = getTBU_Male_Median(age);
                    L = getTBU_Male_L(age);
                    S = getTBU_Male_S(age);
                } else {
                    M = getTBU_Female_Median(age);
                    L = getTBU_Female_L(age);
                    S = getTBU_Female_S(age);
                }
            } else if (type === 'BBTB') {
                // Berat Badan menurut Tinggi Badan (perlu tinggi badan sebagai parameter)
                // Akan dihitung secara dinamis
                M = 1; // Placeholder
                L = 1;
                S = 1;
            }
            
            data[age] = { M, L, S };
        }
        
        return data;
    }

    // Fungsi untuk mendapatkan nilai median, L, dan S berdasarkan usia
    // Data diambil dari WHO Child Growth Standards
    
    // BB/U - Laki-laki
    function getBBU_Male_Median(age) {
        // Data WHO untuk BB/U laki-laki (kg)
        const data = {
            0: 3.3, 1: 4.5, 2: 5.6, 3: 6.4, 4: 7.0, 5: 7.5, 6: 7.9, 7: 8.3, 8: 8.6, 9: 8.9,
            10: 9.2, 11: 9.4, 12: 9.6, 13: 9.9, 14: 10.1, 15: 10.3, 16: 10.5, 17: 10.7, 18: 10.9, 19: 11.1,
            20: 11.3, 21: 11.5, 22: 11.7, 23: 11.9, 24: 12.1, 30: 13.0, 36: 13.9, 42: 14.8, 48: 15.7, 54: 16.6, 60: 17.5
        };
        return interpolate(age, data);
    }
    
    function getBBU_Male_L(age) {
        const data = {
            0: 0.1739, 1: 0.1739, 2: 0.1648, 3: 0.1557, 4: 0.1466, 5: 0.1375, 6: 0.1284, 7: 0.1193, 8: 0.1102, 9: 0.1011,
            10: 0.0920, 11: 0.0829, 12: 0.0738, 13: 0.0647, 14: 0.0556, 15: 0.0465, 16: 0.0374, 17: 0.0283, 18: 0.0192, 19: 0.0101,
            20: 0.0010, 21: -0.0081, 22: -0.0172, 23: -0.0263, 24: -0.0354, 30: -0.0354, 36: -0.0354, 42: -0.0354, 48: -0.0354, 54: -0.0354, 60: -0.0354
        };
        return interpolate(age, data);
    }
    
    function getBBU_Male_S(age) {
        const data = {
            0: 0.14602, 1: 0.13395, 2: 0.12385, 3: 0.11727, 4: 0.11316, 5: 0.11080, 6: 0.10958, 7: 0.10902, 8: 0.10882, 9: 0.10881,
            10: 0.10891, 11: 0.10906, 12: 0.10925, 13: 0.10949, 14: 0.10976, 15: 0.11007, 16: 0.11041, 17: 0.11079, 18: 0.11119, 19: 0.11164,
            20: 0.11211, 21: 0.11261, 22: 0.11314, 23: 0.11370, 24: 0.11426, 30: 0.11578, 36: 0.11727, 42: 0.11876, 48: 0.12020, 54: 0.12157, 60: 0.12285
        };
        return interpolate(age, data);
    }
    
    // BB/U - Perempuan
    function getBBU_Female_Median(age) {
        const data = {
            0: 3.2, 1: 4.2, 2: 5.1, 3: 5.8, 4: 6.4, 5: 6.9, 6: 7.3, 7: 7.6, 8: 7.9, 9: 8.2,
            10: 8.5, 11: 8.7, 12: 8.9, 13: 9.2, 14: 9.4, 15: 9.6, 16: 9.8, 17: 10.0, 18: 10.2, 19: 10.4,
            20: 10.6, 21: 10.8, 22: 11.0, 23: 11.2, 24: 11.4, 30: 12.3, 36: 13.2, 42: 14.1, 48: 15.0, 54: 15.8, 60: 16.6
        };
        return interpolate(age, data);
    }
    
    function getBBU_Female_L(age) {
        const data = {
            0: 0.1739, 1: 0.1739, 2: 0.1648, 3: 0.1557, 4: 0.1466, 5: 0.1375, 6: 0.1284, 7: 0.1193, 8: 0.1102, 9: 0.1011,
            10: 0.0920, 11: 0.0829, 12: 0.0738, 13: 0.0647, 14: 0.0556, 15: 0.0465, 16: 0.0374, 17: 0.0283, 18: 0.0192, 19: 0.0101,
            20: 0.0010, 21: -0.0081, 22: -0.0172, 23: -0.0263, 24: -0.0354, 30: -0.0354, 36: -0.0354, 42: -0.0354, 48: -0.0354, 54: -0.0354, 60: -0.0354
        };
        return interpolate(age, data);
    }
    
    function getBBU_Female_S(age) {
        const data = {
            0: 0.14602, 1: 0.13395, 2: 0.12385, 3: 0.11727, 4: 0.11316, 5: 0.11080, 6: 0.10958, 7: 0.10902, 8: 0.10882, 9: 0.10881,
            10: 0.10891, 11: 0.10906, 12: 0.10925, 13: 0.10949, 14: 0.10976, 15: 0.11007, 16: 0.11041, 17: 0.11079, 18: 0.11119, 19: 0.11164,
            20: 0.11211, 21: 0.11261, 22: 0.11314, 23: 0.11370, 24: 0.11426, 30: 0.11578, 36: 0.11727, 42: 0.11876, 48: 0.12020, 54: 0.12157, 60: 0.12285
        };
        return interpolate(age, data);
    }
    
    // TB/U - Laki-laki
    // Data WHO Length-for-Age Boys (0-60 months)
    // Untuk usia 0-30 hari, data dalam hari
    // Untuk usia 1-60 bulan, data dalam bulan
    function getTBU_Male_Median(age) {
        // Data untuk usia dalam hari (0-30 hari) - WHO Length-for-Age Boys
        const dailyData = {
            0: 49.8842, 1: 50.1030, 2: 50.3211, 3: 50.5386, 4: 50.7554, 5: 50.9715,
            6: 51.1869, 7: 51.4016, 8: 51.6156, 9: 51.8289, 10: 52.0415,
            11: 52.2534, 12: 52.4646, 13: 52.6751, 14: 52.8849, 15: 53.0940,
            16: 53.3024, 17: 53.5101, 18: 53.7171, 19: 53.9234, 20: 54.1290,
            21: 54.3339, 22: 54.5381, 23: 54.7416, 24: 54.9444, 25: 55.1465,
            26: 55.3479, 27: 55.5486, 28: 55.7486, 29: 55.9479, 30: 56.1465
        };
        
        // Data untuk usia dalam bulan (1-60 bulan)
        const monthlyData = {
            1: 54.7, 2: 58.4, 3: 61.4, 4: 63.9, 5: 65.9, 6: 67.6, 7: 69.2, 8: 70.6, 9: 72.0,
            10: 73.3, 11: 74.5, 12: 75.7, 13: 76.9, 14: 78.0, 15: 79.1, 16: 80.2, 17: 81.2, 18: 82.2, 19: 83.2,
            20: 84.2, 21: 85.1, 22: 86.0, 23: 86.9, 24: 87.8, 30: 91.9, 36: 96.1, 42: 99.9, 48: 103.3, 54: 106.7, 60: 110.0
        };
        
        // Jika age < 1 (dalam bulan), berarti usia dalam hari
        if (age < 1) {
            // Konversi ke hari (age * 30.4375 untuk mendapatkan hari)
            const days = Math.round(age * 30.4375);
            if (days <= 30 && dailyData[days] !== undefined) {
                return dailyData[days];
            }
            // Interpolasi untuk hari
            return interpolate(days, dailyData);
        } else {
            // Usia dalam bulan
            return interpolate(age, monthlyData);
        }
    }
    
    function getTBU_Male_L(age) {
        return 1.0; // TB/U biasanya menggunakan L = 1
    }
    
    function getTBU_Male_S(age) {
        // Data untuk usia dalam hari (0-30 hari) - WHO Length-for-Age Boys
        const dailyData = {
            0: 0.03795, 1: 0.03798, 2: 0.03802, 3: 0.03805, 4: 0.03809, 5: 0.03812,
            6: 0.03816, 7: 0.03819, 8: 0.03823, 9: 0.03826, 10: 0.03830,
            11: 0.03833, 12: 0.03837, 13: 0.03840, 14: 0.03844, 15: 0.03847,
            16: 0.03851, 17: 0.03854, 18: 0.03858, 19: 0.03861, 20: 0.03865,
            21: 0.03868, 22: 0.03872, 23: 0.03875, 24: 0.03879, 25: 0.03882,
            26: 0.03886, 27: 0.03889, 28: 0.03893, 29: 0.03896, 30: 0.03900
        };
        
        // Data untuk usia dalam bulan (1-60 bulan)
        const monthlyData = {
            1: 0.03557, 2: 0.03424, 3: 0.03328, 4: 0.03257, 5: 0.03204, 6: 0.03165, 7: 0.03139, 8: 0.03124, 9: 0.03117,
            10: 0.03118, 11: 0.03125, 12: 0.03137, 13: 0.03154, 14: 0.03174, 15: 0.03197, 16: 0.03222, 17: 0.03250, 18: 0.03279, 19: 0.03310,
            20: 0.03342, 21: 0.03376, 22: 0.03410, 23: 0.03445, 24: 0.03479, 30: 0.03615, 36: 0.03727, 42: 0.03820, 48: 0.03896, 54: 0.03954, 60: 0.03994
        };
        
        // Jika age < 1 (dalam bulan), berarti usia dalam hari
        if (age < 1) {
            // Konversi ke hari (age * 30.4375 untuk mendapatkan hari)
            const days = Math.round(age * 30.4375);
            if (days <= 30 && dailyData[days] !== undefined) {
                return dailyData[days];
            }
            // Interpolasi untuk hari
            return interpolate(days, dailyData);
        } else {
            // Usia dalam bulan
            return interpolate(age, monthlyData);
        }
    }
    
    // TB/U - Perempuan
    function getTBU_Female_Median(age) {
        const data = {
            0: 49.1, 1: 53.7, 2: 57.1, 3: 59.8, 4: 62.1, 5: 64.0, 6: 65.7, 7: 67.3, 8: 68.7, 9: 70.1,
            10: 71.4, 11: 72.8, 12: 74.0, 13: 75.2, 14: 76.4, 15: 77.5, 16: 78.6, 17: 79.7, 18: 80.7, 19: 81.7,
            20: 82.7, 21: 83.7, 22: 84.6, 23: 85.5, 24: 86.4, 30: 90.7, 36: 95.0, 42: 98.9, 48: 102.5, 54: 106.0, 60: 109.2
        };
        return interpolate(age, data);
    }
    
    function getTBU_Female_L(age) {
        return 1.0;
    }
    
    function getTBU_Female_S(age) {
        const data = {
            0: 0.03795, 1: 0.03557, 2: 0.03424, 3: 0.03328, 4: 0.03257, 5: 0.03204, 6: 0.03165, 7: 0.03139, 8: 0.03124, 9: 0.03117,
            10: 0.03118, 11: 0.03125, 12: 0.03137, 13: 0.03154, 14: 0.03174, 15: 0.03197, 16: 0.03222, 17: 0.03250, 18: 0.03279, 19: 0.03310,
            20: 0.03342, 21: 0.03376, 22: 0.03410, 23: 0.03445, 24: 0.03479, 30: 0.03615, 36: 0.03727, 42: 0.03820, 48: 0.03896, 54: 0.03954, 60: 0.03994
        };
        return interpolate(age, data);
    }
    
    // Fungsi interpolasi linear
    function interpolate(age, data) {
        if (data[age] !== undefined) {
            return data[age];
        }
        
        const ages = Object.keys(data).map(Number).sort((a, b) => a - b);
        let lower = ages[0];
        let upper = ages[ages.length - 1];
        
        for (let i = 0; i < ages.length - 1; i++) {
            if (age >= ages[i] && age <= ages[i + 1]) {
                lower = ages[i];
                upper = ages[i + 1];
                break;
            }
        }
        
        if (age < lower) return data[lower];
        if (age > upper) return data[upper];
        
        // Linear interpolation
        const ratio = (age - lower) / (upper - lower);
        return data[lower] + (data[upper] - data[lower]) * ratio;
    }
    
    // Fungsi perhitungan Z-Score menggunakan formula Box-Cox transformation
    // Fungsi untuk menghitung Z-Score menggunakan rumus LMS WHO
    // Jika L ≠ 0: Z = ((X/M)^L − 1) / (L × S)
    // Jika L = 0: Z = ln(X/M) / S
    /**
     * Fungsi perhitungan Z-Score menggunakan WHO LMS Method (Box-Cox transformation)
     * Berdasarkan WHO Child Growth Standards
     * 
     * Formula WHO LMS:
     * - Jika L ≠ 0: Z = ((X/M)^L − 1) / (L × S)
     * - Jika L = 0: Z = ln(X/M) / S
     * 
     * Dimana:
     * - X = nilai pengukuran (berat badan, tinggi badan, atau BMI)
     * - M = Median (nilai median untuk usia/panjang tertentu)
     * - L = Lambda (parameter transformasi Box-Cox)
     * - S = Sigma (koefisien variasi)
     * 
     * Referensi: WHO Child Growth Standards (2006)
     * 
     * @param {number} value - Nilai pengukuran (X)
     * @param {number} M - Median (M)
     * @param {number} L - Lambda (L)
     * @param {number} S - Sigma (S)
     * @returns {number} Z-score dengan presisi penuh
     */
    function calculateZScore(value, M, L, S) {
        // Validasi input
        if (!value || !M || M === 0 || !S || S === 0) {
            console.error('Invalid parameters for Z-score calculation:', { value, M, L, S });
            return 0;
        }
        
        let zScore;
        
        // Validasi nilai M harus positif
        if (!M || M <= 0 || isNaN(M) || !isFinite(M)) {
            console.error('Invalid M (Median) value:', { value, M, L, S });
            return 0;
        }
        
        // Validasi nilai value harus positif
        if (!value || value <= 0 || isNaN(value) || !isFinite(value)) {
            console.error('Invalid value for Z-score calculation:', { value, M, L, S });
            return 0;
        }
        
        // Validasi nilai S harus positif
        if (!S || S <= 0 || isNaN(S) || !isFinite(S)) {
            console.error('Invalid S (Sigma) value:', { value, M, L, S });
            return 0;
        }
        
        // Pengecekan L = 0 (dengan toleransi untuk floating point)
        // Jika L sangat kecil (< 0.0001), anggap L = 0
        // Formula WHO untuk L = 0: Z = ln(X/M) / S
        if (Math.abs(L) < 0.0001) {
            const ratio = value / M;
            if (ratio <= 0) {
                console.error('Invalid ratio (value/M) for log calculation:', { value, M, ratio });
                return 0;
            }
            // Z = ln(X/M) / S (WHO formula untuk L = 0)
            zScore = Math.log(ratio) / S;
        } else {
            // Formula Box-Cox untuk L ≠ 0: Z = ((X/M)^L − 1) / (L × S)
            // Ini adalah formula standar WHO LMS Method
            const ratio = value / M;
            if (ratio <= 0) {
                console.error('Invalid ratio (value/M) for power calculation:', { value, M, ratio });
                return 0;
            }
            
            // Hitung (X/M)^L dengan presisi penuh
            const powered = Math.pow(ratio, L);
            
            // Validasi powered
            if (!isFinite(powered) || isNaN(powered)) {
                console.error('Invalid powered value:', { ratio, L, powered });
                return 0;
            }
            
            // Hitung (powered - 1) / (L × S)
            const denominator = L * S;
            if (Math.abs(denominator) < 0.0001) {
                console.error('Denominator too small:', { L, S, denominator });
                return 0;
            }
            
            // Z = ((X/M)^L − 1) / (L × S) (WHO formula untuk L ≠ 0)
            zScore = (powered - 1) / denominator;
        }
        
        // Validasi hasil
        if (!isFinite(zScore) || isNaN(zScore)) {
            console.error('Invalid Z-score result:', { value, M, L, S, zScore });
            return 0;
        }
        
        // Return Z-score dengan presisi penuh (tidak dibulatkan)
        // Pembulatan hanya dilakukan saat display, bukan pada perhitungan
        return zScore;
    }
    
    // Fungsi untuk mendapatkan status gizi berdasarkan Z-Score
    // Berdasarkan WHO Child Growth Standards dan Standar Antropometri Anak Kemenkes 2020 (Permenkes No.2 Tahun 2020)
    function getNutritionStatus(zScore, type) {
        // Validasi Z-score
        if (zScore === null || zScore === undefined || isNaN(zScore) || !isFinite(zScore)) {
            return { status: 'Tidak Diketahui', class: 'bg-secondary', color: '#6c757d' };
        }
        
        if (type === 'BBU') {
            // BB/U (Weight-for-Age) - Berat Badan menurut Umur
            // Klasifikasi sesuai Permenkes No.2 Tahun 2020:
            // - Gizi Buruk (Severely Underweight): Z < -3 SD
            // - Gizi Kurang (Underweight): -3 SD ≤ Z < -2 SD
            // - Gizi Baik (Normal): -2 SD ≤ Z ≤ +1 SD
            // - Risiko Lebih (At Risk of Overweight): +1 SD < Z ≤ +2 SD
            // - Gizi Lebih (Overweight): +2 SD < Z ≤ +3 SD
            // - Obesitas (Obese): Z > +3 SD
            if (zScore < -3) {
                return { status: 'Gizi Buruk', class: 'bg-danger', color: '#dc3545', description: 'Z < -3 SD (Severely Underweight)' };
            }
            if (zScore < -2) {
                return { status: 'Gizi Kurang', class: 'bg-warning', color: '#ffc107', description: '-3 SD ≤ Z < -2 SD (Underweight)' };
            }
            if (zScore <= 1) {
                return { status: 'Gizi Baik', class: 'bg-success', color: '#28a745', description: '-2 SD ≤ Z ≤ +1 SD (Normal)' };
            }
            if (zScore <= 2) {
                return { status: 'Risiko Lebih', class: 'bg-info', color: '#17a2b8', description: '+1 SD < Z ≤ +2 SD (At Risk of Overweight)' };
            }
            if (zScore <= 3) {
                return { status: 'Gizi Lebih', class: 'bg-warning', color: '#ffc107', description: '+2 SD < Z ≤ +3 SD (Overweight)' };
            }
            return { status: 'Obesitas', class: 'bg-danger', color: '#dc3545', description: 'Z > +3 SD (Obese)' };
            
        } else if (type === 'TBU' || type === 'PBU') {
            // PB/U atau TB/U (Length/Height-for-Age) - Panjang/Tinggi Badan menurut Umur
            // Klasifikasi sesuai Permenkes No.2 Tahun 2020:
            // - Sangat Pendek (Severely Stunted): Z < -3 SD
            // - Pendek (Stunted): -3 SD ≤ Z < -2 SD
            // - Normal: -2 SD ≤ Z ≤ +2 SD
            // - Tinggi (Tall): Z > +2 SD
            if (zScore < -3) {
                return { status: 'Sangat Pendek', class: 'bg-danger', color: '#dc3545', description: 'Z < -3 SD (Severely Stunted)' };
            }
            if (zScore < -2) {
                return { status: 'Pendek', class: 'bg-warning', color: '#ffc107', description: '-3 SD ≤ Z < -2 SD (Stunted)' };
            }
            if (zScore <= 2) {
                return { status: 'Normal', class: 'bg-success', color: '#28a745', description: '-2 SD ≤ Z ≤ +2 SD (Normal)' };
            }
            return { status: 'Tinggi', class: 'bg-info', color: '#17a2b8', description: 'Z > +2 SD (Tall)' };
            
        } else if (type === 'BBTB' || type === 'BBPB') {
            // BB/PB atau BB/TB (Weight-for-Length/Height) - Berat Badan menurut Panjang/Tinggi Badan
            // Klasifikasi sesuai Permenkes No.2 Tahun 2020:
            // - Sangat Kurus (Severely Wasted): Z < -3 SD
            // - Kurus (Wasted): -3 SD ≤ Z < -2 SD
            // - Normal: -2 SD ≤ Z < +1 SD
            // - Risiko Lebih (At Risk of Overweight): +1 SD ≤ Z < +2 SD
            // - Gemuk (Overweight): +2 SD ≤ Z < +3 SD
            // - Obesitas (Obese): Z ≥ +3 SD
            if (zScore < -3) {
                return { status: 'Sangat Kurus', class: 'bg-danger', color: '#dc3545', description: 'Z < -3 SD (Severely Wasted)' };
            }
            if (zScore < -2) {
                return { status: 'Kurus', class: 'bg-warning', color: '#ffc107', description: '-3 SD ≤ Z < -2 SD (Wasted)' };
            }
            if (zScore < 1) {
                return { status: 'Normal', class: 'bg-success', color: '#28a745', description: '-2 SD ≤ Z < +1 SD (Normal)' };
            }
            if (zScore < 2) {
                return { status: 'Risiko Lebih', class: 'bg-info', color: '#17a2b8', description: '+1 SD ≤ Z < +2 SD (At Risk of Overweight)' };
            }
            if (zScore < 3) {
                return { status: 'Gemuk', class: 'bg-warning', color: '#ffc107', description: '+2 SD ≤ Z < +3 SD (Overweight)' };
            }
            return { status: 'Obesitas', class: 'bg-danger', color: '#dc3545', description: 'Z ≥ +3 SD (Obese)' };
            
        } else if (type === 'IMTU') {
            // BMI/U (BMI-for-Age) - Indeks Massa Tubuh menurut Umur
            // Klasifikasi sesuai Permenkes No.2 Tahun 2020:
            // - Sangat Kurus (Severely Thin): Z < -3 SD
            // - Kurus (Thin): -3 SD ≤ Z < -2 SD
            // - Normal: -2 SD ≤ Z ≤ +1 SD
            // - Risiko Gemuk (At Risk of Overweight): +1 SD < Z ≤ +2 SD
            // - Gemuk (Overweight): +2 SD < Z ≤ +3 SD
            // - Obesitas (Obese): Z > +3 SD
            if (zScore < -3) {
                return { status: 'Sangat Kurus', class: 'bg-danger', color: '#dc3545', description: 'Z < -3 SD (Severely Thin)' };
            }
            if (zScore < -2) {
                return { status: 'Kurus', class: 'bg-warning', color: '#ffc107', description: '-3 SD ≤ Z < -2 SD (Thin)' };
            }
            if (zScore <= 1) {
                return { status: 'Normal', class: 'bg-success', color: '#28a745', description: '-2 SD ≤ Z ≤ +1 SD (Normal)' };
            }
            if (zScore <= 2) {
                return { status: 'Risiko Gemuk', class: 'bg-info', color: '#17a2b8', description: '+1 SD < Z ≤ +2 SD (At Risk of Overweight)' };
            }
            if (zScore <= 3) {
                return { status: 'Gemuk', class: 'bg-warning', color: '#ffc107', description: '+2 SD < Z ≤ +3 SD (Overweight)' };
            }
            return { status: 'Obesitas', class: 'bg-danger', color: '#dc3545', description: 'Z > +3 SD (Obese)' };
        }
        
        return { status: 'Tidak Diketahui', class: 'bg-secondary', color: '#6c757d' };
    }
    
    // Fungsi untuk menghitung IMT
    function calculateBMI(weight, height) {
        const heightInMeters = height / 100;
        return weight / (heightInMeters * heightInMeters);
    }
    
    // Fungsi untuk menghitung umur dalam hari dan bulan dari tanggal lahir dan tanggal ukur
    // Sesuai standar: umur_hari = tanggal_ukur - tanggal_lahir, umur_bulan = umur_hari / 30.4375
    function calculateAge(birthDate, measurementDate) {
        if (!birthDate || !measurementDate) {
            return null;
        }
        
        const birth = new Date(birthDate);
        const measurement = new Date(measurementDate);
        
        if (isNaN(birth.getTime()) || isNaN(measurement.getTime())) {
            return null;
        }
        
        if (measurement < birth) {
            return null; // Tanggal ukur tidak boleh lebih kecil dari tanggal lahir
        }
        
        // Hitung selisih dalam milidetik, kemudian konversi ke hari
        const diffTime = measurement - birth;
        const ageDays = Math.floor(diffTime / (1000 * 60 * 60 * 24));
        
        // Hitung umur dalam bulan: umur_bulan = umur_hari / 30.4375
        const ageMonths = ageDays / 30.4375;
        
        // Tentukan tabel yang digunakan sesuai standar:
        // • Jika umur_hari ≤ 30 → gunakan WHO Age-in-Days (1–30 hari)
        // • Jika umur_bulan ≥ 1 → gunakan WHO Age-in-Months (1–60 bulan)
        // • Jika umur ≥ 60 bulan → gunakan WHO Growth Reference 5–19 tahun
        const useAgeInDays = ageDays >= 1 && ageDays <= 30; // Gunakan WHO Age-in-Days jika 1-30 hari
        const useAgeInMonths = ageMonths >= 1 && ageMonths < 60; // Gunakan WHO Age-in-Months jika 1-60 bulan
        const useWHO519 = ageMonths >= 60; // Gunakan WHO Growth Reference 5-19 tahun jika ≥ 60 bulan
        
        return {
            days: ageDays,
            months: ageMonths,
            useAgeInDays: useAgeInDays,
            useAgeInMonths: useAgeInMonths,
            useWHO519: useWHO519
        };
    }
    
    // Fungsi untuk menghitung umur dalam bulan (backward compatibility)
    function calculateAgeInMonths(birthDate, measurementDate) {
        const ageData = calculateAge(birthDate, measurementDate);
        return ageData ? ageData.months : null;
    }
    
    // Event listener untuk menghitung umur otomatis
    const birthDateEl = document.getElementById('birth_date');
    const measurementDateEl = document.getElementById('measurement_date');
    const ageDaysEl = document.getElementById('age_days');
    const ageMonthsEl = document.getElementById('age_months');
    const ageDaysContainerEl = document.getElementById('ageDaysContainer');
    const ageMonthsContainerEl = document.getElementById('ageMonthsContainer');
    
    // Fungsi untuk menghitung dan menampilkan umur
    function updateAgeDisplay() {
        const birthDate = birthDateEl ? birthDateEl.value : '';
        const measurementDate = measurementDateEl ? measurementDateEl.value : '';
        
        if (!birthDate || !measurementDate) {
            // Sembunyikan kedua input jika tanggal belum lengkap
            if (ageDaysContainerEl) ageDaysContainerEl.style.display = 'none';
            if (ageMonthsContainerEl) ageMonthsContainerEl.style.display = 'none';
            return;
        }
        
        const ageData = calculateAge(birthDate, measurementDate);
        if (!ageData) {
            if (ageDaysContainerEl) ageDaysContainerEl.style.display = 'none';
            if (ageMonthsContainerEl) ageMonthsContainerEl.style.display = 'none';
            return;
        }
        
        const ageDays = ageData.days;
        const ageMonths = ageData.months;
        const useAgeInDays = ageData.useAgeInDays;
        
        // Jika umur < 30 hari, tampilkan input hari
        if (useAgeInDays && ageDays < 30) {
            if (ageDaysEl) {
                ageDaysEl.value = ageDays;
            }
            if (ageMonthsEl) {
                ageMonthsEl.value = ageMonths.toFixed(1);
            }
            // Tampilkan input hari, sembunyikan input bulan
            if (ageDaysContainerEl) ageDaysContainerEl.style.display = '';
            if (ageMonthsContainerEl) ageMonthsContainerEl.style.display = 'none';
        } else {
            // Jika umur >= 30 hari, tampilkan input bulan
            if (ageDaysEl) {
                ageDaysEl.value = ageDays;
            }
            if (ageMonthsEl) {
                ageMonthsEl.value = ageMonths.toFixed(1);
            }
            // Sembunyikan input hari, tampilkan input bulan
            if (ageDaysContainerEl) ageDaysContainerEl.style.display = 'none';
            if (ageMonthsContainerEl) ageMonthsContainerEl.style.display = '';
        }
    }
    
    // Event listener untuk menghitung umur saat tanggal berubah
    if (birthDateEl) {
        birthDateEl.addEventListener('change', updateAgeDisplay);
        birthDateEl.addEventListener('input', updateAgeDisplay);
    }
    
    if (measurementDateEl) {
        measurementDateEl.addEventListener('change', updateAgeDisplay);
        measurementDateEl.addEventListener('input', updateAgeDisplay);
    }
    
    // Hitung umur saat halaman dimuat jika tanggal sudah terisi
    if (birthDateEl && measurementDateEl && birthDateEl.value && measurementDateEl.value) {
        updateAgeDisplay();
    }
    
    function updateAge() {
        const birthDate = birthDateEl ? birthDateEl.value : null;
        const measurementDate = measurementDateEl ? measurementDateEl.value : null;
        
        if (birthDate && measurementDate) {
            const ageMonths = calculateAgeInMonths(birthDate, measurementDate);
            if (ageMonths !== null) {
                if (ageMonths < 0) {
                    alert('Tanggal ukur tidak boleh lebih kecil dari tanggal lahir!');
                    if (ageMonthsEl) ageMonthsEl.value = '';
                    return;
                }
                if (ageMonths > 60) {
                    alert('Usia melebihi 60 bulan (5 tahun). Kalkulator ini untuk balita 0-60 bulan.');
                    if (ageMonthsEl) ageMonthsEl.value = '';
                    return;
                }
                if (ageMonthsEl) {
                    ageMonthsEl.value = ageMonths.toFixed(1);
                }
            }
        }
    }
    
    if (birthDateEl) {
        birthDateEl.addEventListener('change', updateAge);
    }
    
    if (measurementDateEl) {
        measurementDateEl.addEventListener('change', updateAge);
        // Set default tanggal ukur ke hari ini
        const today = new Date().toISOString().split('T')[0];
        measurementDateEl.value = today;
    }
    
    // Event listener untuk menampilkan/menyembunyikan activity level berdasarkan rumus
    const formulaEl = document.getElementById('formula');
    const activityLevelContainer = document.getElementById('activityLevelContainer');
    const proteinPercentEl = document.getElementById('protein_percent');
    const fatPercentEl = document.getElementById('fat_percent');
    const carbPercentEl = document.getElementById('carb_percent');
    
    // Fungsi untuk menghitung karbohidrat otomatis
    function updateCarbPercent() {
        if (!proteinPercentEl || !fatPercentEl || !carbPercentEl) return;
        
        const proteinPct = parseFloat(proteinPercentEl.value) || 0;
        const fatPct = parseFloat(fatPercentEl.value) || 0;
        const total = proteinPct + fatPct;
        const carbPct = Math.max(0, 100 - total);
        
        carbPercentEl.value = carbPct.toFixed(1);
        
        // Validasi: jika total > 100%, tampilkan peringatan
        if (total > 100) {
            proteinPercentEl.classList.add('is-invalid');
            fatPercentEl.classList.add('is-invalid');
        } else {
            proteinPercentEl.classList.remove('is-invalid');
            fatPercentEl.classList.remove('is-invalid');
        }
    }
    
    // Event listener untuk menghitung karbohidrat otomatis
    if (proteinPercentEl) {
        proteinPercentEl.addEventListener('input', updateCarbPercent);
        proteinPercentEl.addEventListener('change', updateCarbPercent);
    }
    
    if (fatPercentEl) {
        fatPercentEl.addEventListener('input', updateCarbPercent);
        fatPercentEl.addEventListener('change', updateCarbPercent);
    }
    
    // Hitung karbohidrat saat halaman dimuat
    if (proteinPercentEl && fatPercentEl && carbPercentEl) {
        updateCarbPercent();
    }
    
    if (formulaEl && activityLevelContainer) {
        formulaEl.addEventListener('change', function() {
            const selectedFormula = formulaEl.value;
            // Tampilkan activity level untuk rumus yang memerlukan PAL
            const formulasWithPAL = ['iom_eer', 'pal', 'schofield', 'oxford', 'who_bmr'];
            if (formulasWithPAL.includes(selectedFormula)) {
                activityLevelContainer.style.display = 'block';
            } else {
                activityLevelContainer.style.display = 'none';
            }
        });
    }
    
    // Form submission handler
    const form = document.getElementById('toddlerCalculatorForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const childName = document.getElementById('child_name') ? document.getElementById('child_name').value : '';
            const birthDate = document.getElementById('birth_date') ? document.getElementById('birth_date').value : '';
            const measurementDate = document.getElementById('measurement_date') ? document.getElementById('measurement_date').value : '';
            const gender = document.getElementById('gender').value;
            const ageMonths = parseFloat(document.getElementById('age_months').value);
            const weight = parseFloat(document.getElementById('weight').value);
            const height = parseFloat(document.getElementById('height').value);
            const formula = document.getElementById('formula') ? document.getElementById('formula').value : '';
            const activityLevel = document.getElementById('activity_level') ? document.getElementById('activity_level').value : 'moderate';
            const proteinPercent = parseFloat(document.getElementById('protein_percent') ? document.getElementById('protein_percent').value : 15);
            const fatPercent = parseFloat(document.getElementById('fat_percent') ? document.getElementById('fat_percent').value : 30);
            
            // Validasi
            if (!birthDate || !measurementDate) {
                alert('Harap isi tanggal lahir dan tanggal ukur!');
                return;
            }
            
            if (!gender || isNaN(ageMonths) || !weight || !height) {
                alert('Harap isi semua field yang wajib!');
                return;
            }
            
            if (!formula) {
                alert('Harap pilih rumus perhitungan!');
                return;
            }
            
            if (ageMonths < 0 || ageMonths > 60) {
                alert('Usia harus antara 0-60 bulan!');
                return;
            }
            
            // Show loading
            const loadingSpinner = document.getElementById('loadingSpinner');
            const calculateBtn = document.getElementById('calculateBtn');
            if (loadingSpinner) loadingSpinner.classList.add('active');
            if (calculateBtn) calculateBtn.disabled = true;
            
            // Calculate after short delay
            setTimeout(function() {
                calculateNutritionStatus(gender, ageMonths, weight, height, childName, birthDate, measurementDate, formula, activityLevel);
                if (loadingSpinner) loadingSpinner.classList.remove('active');
                if (calculateBtn) calculateBtn.disabled = false;
            }, 500);
        });
    }
    
    // ============================================
    // FUNGSI PERHITUNGAN KEBUTUHAN GIZI BALITA
    // ============================================
    
    // Fungsi untuk mendapatkan nilai PAL berdasarkan activity level
    function getPALValue(activityLevel) {
        const palValues = {
            'sedentary': 1.2,
            'low': 1.5,
            'moderate': 1.75,
            'high': 2.2
        };
        return palValues[activityLevel] || 1.75;
    }
    
    // 1. AKG 2019 – Kemenkes RI
    function calculateAKG2019(gender, ageMonths, weight, height) {
        const ageYears = ageMonths / 12;
        let energy = 0, protein = 0, fat = 0, carbohydrate = 0;
        
        // Tabel AKG 2019 untuk balita (0-5 tahun)
        // Untuk bayi baru lahir (0-1 bulan), gunakan nilai yang lebih rendah
        if (ageMonths < 1) {
            // 0-1 bulan (bayi baru lahir)
            energy = 450; // kkal/hari (lebih rendah untuk bayi baru lahir)
            protein = 8; // g/hari
            fat = 28; // g/hari
            carbohydrate = 48; // g/hari
        } else if (ageMonths < 3) {
            // 1-3 bulan
            energy = 500; // kkal/hari
            protein = 8.5; // g/hari
            fat = 30; // g/hari
            carbohydrate = 53; // g/hari
        } else if (ageMonths < 6) {
            // 3-6 bulan
            energy = 550; // kkal/hari
            protein = 9; // g/hari
            fat = 31; // g/hari (55% dari energi)
            carbohydrate = 59; // g/hari
        } else if (ageMonths < 12) {
            // 6-11 bulan
            energy = 725;
            protein = 15;
            fat = 36;
            carbohydrate = 105;
        } else if (ageMonths < 24) {
            // 1-2 tahun
            energy = gender === 'male' ? 1125 : 1050;
            protein = 20;
            fat = 44;
            carbohydrate = gender === 'male' ? 155 : 145;
        } else if (ageMonths < 36) {
            // 2-3 tahun
            energy = gender === 'male' ? 1400 : 1300;
            protein = 25;
            fat = 50;
            carbohydrate = gender === 'male' ? 200 : 185;
        } else if (ageMonths < 48) {
            // 3-4 tahun
            energy = gender === 'male' ? 1600 : 1500;
            protein = 30;
            fat = 56;
            carbohydrate = gender === 'male' ? 230 : 215;
        } else {
            // 4-5 tahun
            energy = gender === 'male' ? 1800 : 1700;
            protein = 35;
            fat = 63;
            carbohydrate = gender === 'male' ? 260 : 245;
        }
        
        return {
            energy: energy,
            protein: protein,
            fat: fat,
            carbohydrate: carbohydrate,
            bmr: null,
            tee: null,
            formula: 'AKG 2019 – Kemenkes RI',
            detail: `Berdasarkan Angka Kecukupan Gizi Indonesia 2019 untuk usia ${ageMonths.toFixed(1)} bulan`
        };
    }
    
    // 2. WHO/FAO Human Energy Requirements (2004–2014)
    function calculateWHOFAOEnergy(gender, ageMonths, weight, height) {
        const ageYears = ageMonths / 12;
        let bmr = 0;
        
        // WHO/FAO BMR untuk anak-anak
        // Untuk bayi baru lahir, gunakan rumus yang lebih akurat
        if (ageMonths < 1) {
            // 0-1 bulan: BMR lebih tinggi untuk bayi baru lahir
            // BMR = weight * 0.255 * 1.2 (faktor koreksi untuk bayi baru lahir)
            bmr = (weight * 0.255 * 1.2) - 0.3;
        } else if (ageMonths < 3) {
            // 1-3 bulan: BMR = (weight * 0.255) - (ageYears * 0.141) - 0.4
            bmr = (weight * 0.255) - (ageYears * 0.141) - 0.4;
        } else if (ageMonths < 12) {
            // 3-12 bulan: BMR = (weight * 0.255) - (ageYears * 0.141) - 0.533
            bmr = (weight * 0.255) - (ageYears * 0.141) - 0.533;
        } else if (ageMonths < 24) {
            // 1-2 tahun
            bmr = gender === 'male' ? (weight * 0.249) - 0.127 : (weight * 0.244) - 0.130;
        } else if (ageMonths < 36) {
            // 2-3 tahun
            bmr = gender === 'male' ? (weight * 0.095) + 2.110 : (weight * 0.085) + 2.033;
        } else {
            // 3-5 tahun
            bmr = gender === 'male' ? (weight * 0.094) + 2.290 : (weight * 0.092) + 2.037;
        }
        
        bmr = bmr * 1000; // Convert to kcal/day
        
        // TEE = BMR * PAL (default 1.6 untuk anak aktif)
        const pal = 1.6;
        const tee = bmr * pal;
        
        // Protein: 1.2-1.5 g/kg BB untuk balita
        const protein = weight * 1.3;
        
        // Fat: 30-40% dari energi
        const fat = (tee * 0.35) / 9; // 35% dari energi, 9 kkal/g
        
        // Carbohydrate: sisa dari energi
        const carbohydrate = (tee - (protein * 4) - (fat * 9)) / 4;
        
        return {
            energy: tee,
            protein: protein,
            fat: fat,
            carbohydrate: carbohydrate,
            bmr: bmr,
            tee: tee,
            formula: 'WHO/FAO Human Energy Requirements (2004–2014)',
            detail: `BMR = ${bmr.toFixed(0)} kkal/hari, TEE = BMR × PAL (${pal}) = ${tee.toFixed(0)} kkal/hari`
        };
    }
    
    // 3. IOM EER – Estimated Energy Requirement
    function calculateIOMEER(gender, ageMonths, weight, height, activityLevel) {
        const ageYears = ageMonths / 12;
        const ageDays = ageMonths * 30.44; // Konversi bulan ke hari (rata-rata)
        const pal = getPALValue(activityLevel);
        let eer = 0;
        
        // IOM EER untuk anak-anak (Institute of Medicine)
        // Untuk bayi baru lahir (0-3 bulan), gunakan rumus khusus
        if (ageMonths < 3) {
            // 0-3 bulan: EER = (89 × weight - 100) + 175
            // Atau alternatif: EER = (89 × weight) + 75
            // Menggunakan rumus yang lebih akurat untuk bayi baru lahir
            eer = (89 * weight - 100) + 175;
        } else if (ageMonths < 12) {
            // 3-12 bulan: EER = (89 × weight - 100) + 20
            eer = (89 * weight - 100) + 20;
        } else if (ageMonths < 24) {
            // 1-2 tahun
            eer = gender === 'male' ? (89 * weight - 100) + 20 : (89 * weight - 100) + 20;
        } else if (ageMonths < 36) {
            // 2-3 tahun
            eer = gender === 'male' ? (89 * weight - 100) + 20 : (89 * weight - 100) + 20;
        } else {
            // 3-5 tahun
            if (gender === 'male') {
                eer = 88.5 - (61.9 * ageYears) + pal * (26.7 * weight + 903 * height / 100) + 20;
            } else {
                eer = 135.3 - (30.8 * ageYears) + pal * (10 * weight + 934 * height / 100) + 20;
            }
        }
        
        // Protein: 1.2 g/kg BB
        const protein = weight * 1.2;
        
        // Fat: 30-40% dari energi
        const fat = (eer * 0.35) / 9;
        
        // Carbohydrate: sisa
        const carbohydrate = (eer - (protein * 4) - (fat * 9)) / 4;
        
        return {
            energy: eer,
            protein: protein,
            fat: fat,
            carbohydrate: carbohydrate,
            bmr: null,
            tee: eer,
            formula: 'IOM EER – Estimated Energy Requirement',
            detail: `EER = ${eer.toFixed(0)} kkal/hari (PAL = ${pal})`
        };
    }
    
    // 4. RDA – Recommended Dietary Allowance (USA)
    function calculateRDA(gender, ageMonths, weight, height) {
        let energy = 0, protein = 0;
        
        // RDA untuk balita
        // Untuk bayi baru lahir, gunakan nilai yang lebih spesifik
        if (ageMonths < 1) {
            // 0-1 bulan (bayi baru lahir)
            energy = 450;
            protein = 8.5;
        } else if (ageMonths < 3) {
            // 1-3 bulan
            energy = 490;
            protein = 9;
        } else if (ageMonths < 6) {
            // 3-6 bulan
            energy = 520;
            protein = 9.1;
        } else if (ageMonths < 12) {
            energy = 676;
            protein = 11;
        } else if (ageMonths < 24) {
            energy = gender === 'male' ? 1046 : 992;
            protein = 13;
        } else if (ageMonths < 36) {
            energy = gender === 'male' ? 1162 : 1046;
            protein = 13;
        } else if (ageMonths < 48) {
            energy = gender === 'male' ? 1312 : 1205;
            protein = 13;
        } else {
            energy = gender === 'male' ? 1462 : 1325;
            protein = 13;
        }
        
        const fat = (energy * 0.3) / 9;
        const carbohydrate = (energy - (protein * 4) - (fat * 9)) / 4;
        
        return {
            energy: energy,
            protein: protein,
            fat: fat,
            carbohydrate: carbohydrate,
            bmr: null,
            tee: energy,
            formula: 'RDA – Recommended Dietary Allowance (USA)',
            detail: `Berdasarkan RDA USA untuk usia ${ageMonths.toFixed(1)} bulan`
        };
    }
    
    // 5. DRI – Dietary Reference Intake
    function calculateDRI(gender, ageMonths, weight, height) {
        // DRI mirip dengan RDA, dengan beberapa penyesuaian
        const rda = calculateRDA(gender, ageMonths, weight, height);
        rda.formula = 'DRI – Dietary Reference Intake';
        rda.detail = `Berdasarkan DRI untuk usia ${ageMonths.toFixed(1)} bulan`;
        return rda;
    }
    
    // 6. FAO/WHO/UNU Protein and Energy Requirements
    function calculateFAOWHOUNU(gender, ageMonths, weight, height) {
        const ageYears = ageMonths / 12;
        let energy = 0, protein = 0;
        
        // FAO/WHO/UNU untuk balita
        // Untuk bayi baru lahir, gunakan nilai yang lebih spesifik
        if (ageMonths < 1) {
            // 0-1 bulan (bayi baru lahir)
            energy = 500;
            protein = weight * 1.8; // 1.8 g/kg BB untuk bayi baru lahir
        } else if (ageMonths < 3) {
            // 1-3 bulan
            energy = 575;
            protein = weight * 1.7; // 1.7 g/kg BB
        } else if (ageMonths < 6) {
            // 3-6 bulan
            energy = 600;
            protein = weight * 1.65; // 1.65 g/kg BB
        } else if (ageMonths < 12) {
            // 6-12 bulan
            energy = 650;
            protein = weight * 1.6; // 1.6 g/kg BB
        } else if (ageMonths < 24) {
            energy = gender === 'male' ? 1100 : 1050;
            protein = weight * 1.2;
        } else if (ageMonths < 36) {
            energy = gender === 'male' ? 1350 : 1300;
            protein = weight * 1.1;
        } else {
            energy = gender === 'male' ? 1550 : 1500;
            protein = weight * 1.0;
        }
        
        const fat = (energy * 0.3) / 9;
        const carbohydrate = (energy - (protein * 4) - (fat * 9)) / 4;
        
        return {
            energy: energy,
            protein: protein,
            fat: fat,
            carbohydrate: carbohydrate,
            bmr: null,
            tee: energy,
            formula: 'FAO/WHO/UNU Protein and Energy Requirements',
            detail: `Berdasarkan FAO/WHO/UNU untuk usia ${ageMonths.toFixed(1)} bulan`
        };
    }
    
    // 7. Schofield Equation (BMR anak)
    function calculateSchofield(gender, ageMonths, weight, height, activityLevel) {
        const ageYears = ageMonths / 12;
        const pal = getPALValue(activityLevel);
        let bmr = 0;
        
        // Schofield untuk anak-anak (dalam MJ/hari, kemudian dikonversi ke kcal)
        // Untuk bayi baru lahir, gunakan rumus khusus
        if (ageMonths < 1) {
            // 0-1 bulan: BMR lebih tinggi untuk bayi baru lahir
            if (gender === 'male') {
                bmr = (0.167 * weight + 15.174 * height / 100 - 617.6) / 1000 * 1.15; // MJ/hari dengan faktor koreksi
            } else {
                bmr = (0.174 * weight + 5.545 * height / 100 - 184.0) / 1000 * 1.15; // MJ/hari dengan faktor koreksi
            }
        } else if (ageMonths < 3) {
            // 1-3 bulan
            if (gender === 'male') {
                bmr = (0.167 * weight + 15.174 * height / 100 - 617.6) / 1000 * 1.08; // MJ/hari dengan faktor koreksi
            } else {
                bmr = (0.174 * weight + 5.545 * height / 100 - 184.0) / 1000 * 1.08; // MJ/hari dengan faktor koreksi
            }
        } else if (ageMonths < 36) {
            // 3-36 bulan (0-3 tahun)
            if (gender === 'male') {
                bmr = (0.167 * weight + 15.174 * height / 100 - 617.6) / 1000; // MJ/hari
            } else {
                bmr = (0.174 * weight + 5.545 * height / 100 - 184.0) / 1000; // MJ/hari
            }
        } else {
            // 3-10 tahun
            if (gender === 'male') {
                bmr = (0.095 * weight + 2.110 * height / 100 - 0.127) / 1000; // MJ/hari
            } else {
                bmr = (0.085 * weight + 2.033 * height / 100 - 0.130) / 1000; // MJ/hari
            }
        }
        
        // Konversi dari MJ ke kcal (1 MJ = 239 kcal)
        bmr = bmr * 239;
        
        const tee = bmr * pal;
        const protein = weight * 1.2;
        const fat = (tee * 0.3) / 9;
        const carbohydrate = (tee - (protein * 4) - (fat * 9)) / 4;
        
        return {
            energy: tee,
            protein: protein,
            fat: fat,
            carbohydrate: carbohydrate,
            bmr: bmr,
            tee: tee,
            formula: 'Schofield Equation (BMR anak)',
            detail: `BMR = ${bmr.toFixed(0)} kkal/hari, TEE = BMR × PAL (${pal}) = ${tee.toFixed(0)} kkal/hari`
        };
    }
    
    // 8. Oxford Equation (BMR alternatif)
    function calculateOxford(gender, ageMonths, weight, height, activityLevel) {
        const ageYears = ageMonths / 12;
        const pal = getPALValue(activityLevel);
        let bmr = 0;
        
        // Oxford untuk anak-anak (dalam MJ/hari, kemudian dikonversi ke kcal)
        // Rumus Oxford untuk anak 0-3 tahun dan 3-10 tahun berbeda
        // Untuk bayi baru lahir, gunakan rumus khusus
        if (ageMonths < 1) {
            // 0-1 bulan: BMR lebih tinggi untuk bayi baru lahir
            if (gender === 'male') {
                bmr = (0.249 * weight - 0.127) / 1000 * 1.15; // MJ/hari dengan faktor koreksi
            } else {
                bmr = (0.244 * weight - 0.130) / 1000 * 1.15; // MJ/hari dengan faktor koreksi
            }
        } else if (ageMonths < 3) {
            // 1-3 bulan
            if (gender === 'male') {
                bmr = (0.249 * weight - 0.127) / 1000 * 1.08; // MJ/hari dengan faktor koreksi
            } else {
                bmr = (0.244 * weight - 0.130) / 1000 * 1.08; // MJ/hari dengan faktor koreksi
            }
        } else if (ageMonths < 36) {
            // 3-36 bulan (0-3 tahun)
            if (gender === 'male') {
                bmr = (0.249 * weight - 0.127) / 1000; // MJ/hari
            } else {
                bmr = (0.244 * weight - 0.130) / 1000; // MJ/hari
            }
        } else {
            // 3-10 tahun
            if (gender === 'male') {
                bmr = (0.095 * weight + 2.110 * height / 100 - 0.127) / 1000; // MJ/hari
            } else {
                bmr = (0.085 * weight + 2.033 * height / 100 - 0.130) / 1000; // MJ/hari
            }
        }
        
        // Konversi dari MJ ke kcal (1 MJ = 239 kcal)
        bmr = bmr * 239;
        
        const tee = bmr * pal;
        const protein = weight * 1.2;
        const fat = (tee * 0.3) / 9;
        const carbohydrate = (tee - (protein * 4) - (fat * 9)) / 4;
        
        return {
            energy: tee,
            protein: protein,
            fat: fat,
            carbohydrate: carbohydrate,
            bmr: bmr,
            tee: tee,
            formula: 'Oxford Equation (BMR alternatif)',
            detail: `BMR = ${bmr.toFixed(0)} kkal/hari, TEE = BMR × PAL (${pal}) = ${tee.toFixed(0)} kkal/hari`
        };
    }
    
    // 9. WHO BMR Equation (anak 0–10 tahun)
    function calculateWHOBMR(gender, ageMonths, weight, height, activityLevel) {
        const ageYears = ageMonths / 12;
        const pal = getPALValue(activityLevel);
        let bmr = 0;
        
        // WHO BMR untuk anak-anak
        // Untuk bayi baru lahir, gunakan rumus khusus
        if (ageMonths < 1) {
            // 0-1 bulan: BMR lebih tinggi untuk bayi baru lahir
            // BMR = (0.255 * weight - 0.141 * ageYears - 0.4) * 1000 * 1.1
            bmr = (0.255 * weight - 0.4) * 1000 * 1.1;
        } else if (ageMonths < 3) {
            // 1-3 bulan: BMR dengan faktor koreksi
            bmr = (0.255 * weight - 0.141 * ageYears - 0.45) * 1000 * 1.05;
        } else if (ageMonths < 12) {
            // 3-12 bulan: rumus standar
            bmr = (0.255 * weight - 0.141 * ageYears - 0.533) * 1000;
        } else if (ageMonths < 24) {
            bmr = gender === 'male' ? (0.249 * weight - 0.127) * 1000 : (0.244 * weight - 0.130) * 1000;
        } else if (ageMonths < 36) {
            bmr = gender === 'male' ? (0.095 * weight + 2.110) * 1000 : (0.085 * weight + 2.033) * 1000;
        } else {
            bmr = gender === 'male' ? (0.094 * weight + 2.290) * 1000 : (0.092 * weight + 2.037) * 1000;
        }
        
        const tee = bmr * pal;
        const protein = weight * 1.2;
        const fat = (tee * 0.3) / 9;
        const carbohydrate = (tee - (protein * 4) - (fat * 9)) / 4;
        
        return {
            energy: tee,
            protein: protein,
            fat: fat,
            carbohydrate: carbohydrate,
            bmr: bmr,
            tee: tee,
            formula: 'WHO BMR Equation (anak 0–10 tahun)',
            detail: `BMR = ${bmr.toFixed(0)} kkal/hari, TEE = BMR × PAL (${pal}) = ${tee.toFixed(0)} kkal/hari`
        };
    }
    
    // 10. PAL (Physical Activity Level – WHO)
    function calculatePAL(gender, ageMonths, weight, height, activityLevel) {
        const pal = getPALValue(activityLevel);
        
        // Hitung BMR menggunakan WHO
        const whoBMR = calculateWHOBMR(gender, ageMonths, weight, height, activityLevel);
        
        return {
            energy: whoBMR.tee,
            protein: whoBMR.protein,
            fat: whoBMR.fat,
            carbohydrate: whoBMR.carbohydrate,
            bmr: whoBMR.bmr,
            tee: whoBMR.tee,
            formula: 'PAL (Physical Activity Level – WHO)',
            detail: `BMR = ${whoBMR.bmr.toFixed(0)} kkal/hari, TEE = BMR × PAL (${pal}) = ${whoBMR.tee.toFixed(0)} kkal/hari`
        };
    }
    
    // Fungsi utama untuk menghitung kebutuhan gizi berdasarkan rumus yang dipilih
    function calculateNutritionRequirement(gender, ageMonths, weight, height, formula, activityLevel, proteinPercent = 15, fatPercent = 30) {
        // Validasi dan normalisasi persentase
        let proteinPct = Math.max(0, Math.min(100, proteinPercent || 15));
        let fatPct = Math.max(0, Math.min(100, fatPercent || 30));
        
        // Jika total melebihi 100%, sesuaikan secara proporsional
        if (proteinPct + fatPct > 100) {
            const total = proteinPct + fatPct;
            proteinPct = (proteinPct / total) * 100;
            fatPct = (fatPct / total) * 100;
        }
        
        const carbPct = 100 - proteinPct - fatPct;
        
        let result;
        switch(formula) {
            case 'akg2019':
                result = calculateAKG2019(gender, ageMonths, weight, height);
                break;
            case 'who_fao_energy':
                result = calculateWHOFAOEnergy(gender, ageMonths, weight, height);
                break;
            case 'iom_eer':
                result = calculateIOMEER(gender, ageMonths, weight, height, activityLevel);
                break;
            case 'rda':
                result = calculateRDA(gender, ageMonths, weight, height);
                break;
            case 'dri':
                result = calculateDRI(gender, ageMonths, weight, height);
                break;
            case 'fao_who_unu':
                result = calculateFAOWHOUNU(gender, ageMonths, weight, height);
                break;
            case 'schofield':
                result = calculateSchofield(gender, ageMonths, weight, height, activityLevel);
                break;
            case 'oxford':
                result = calculateOxford(gender, ageMonths, weight, height, activityLevel);
                break;
            case 'who_bmr':
                result = calculateWHOBMR(gender, ageMonths, weight, height, activityLevel);
                break;
            case 'pal':
                result = calculatePAL(gender, ageMonths, weight, height, activityLevel);
                break;
            default:
                return null;
        }
        
        // Jika hasil ada, hitung ulang makronutrien berdasarkan persentase yang dipilih
        if (result && result.energy) {
            const energy = result.energy;
            const protein = (energy * proteinPct / 100) / 4; // 1g protein = 4 kkal
            const fat = (energy * fatPct / 100) / 9; // 1g fat = 9 kkal
            const carbohydrate = (energy * carbPct / 100) / 4; // 1g carb = 4 kkal
            
            result.protein = protein;
            result.fat = fat;
            result.carbohydrate = carbohydrate;
            result.proteinPercent = proteinPct;
            result.fatPercent = fatPct;
            result.carbPercent = carbPct;
        }
        
        return result;
    }
    
    // Fungsi untuk mendapatkan data LMS dengan interpolasi linear
    // Jika umur tidak ada di tabel → interpolasi linear M dan S
    function getLMSData(dataTable, ageValue, useDays = false) {
        // Validasi dataTable
        if (!dataTable || Object.keys(dataTable).length === 0) {
            return null; // Return null agar bisa ditangkap oleh validasi dan menggunakan hardcoded
        }
        
        // Jika menggunakan Age-in-Days, ageValue adalah hari (0-91 untuk 0-13 weeks, atau 0-30 untuk data harian)
        // Jika menggunakan Age-in-Months, ageValue adalah bulan (0-60)
        let ageInt = Math.floor(ageValue);
        const ageDecimal = ageValue - ageInt;
        
        // Pastikan usia dalam range
        if (useDays) {
            // Age-in-Days: 0-1825 hari (0-5 tahun) untuk expanded tables
            if (ageInt < 0) ageInt = 0;
            if (ageInt > 1825) ageInt = 1825; // Support hingga 5 tahun (1825 hari)
        } else {
            // Age-in-Months: 0-60 bulan
            if (ageInt < 0) ageInt = 0;
            if (ageInt > 60) ageInt = 60;
        }
        
        // Untuk data expanded tables yang disimpan dengan age_days (0-1825) atau age_months (0-60)
        // Prioritas lookup:
        // 1. Jika useDays = true: cari dengan age_days terlebih dahulu (lebih presisi)
        // 2. Jika useDays = false: cari dengan age_months terlebih dahulu
        // 3. Fallback ke alternatif jika tidak ditemukan
        let lookupKeys = [];
        
        if (useDays) {
            // Untuk Age-in-Days, prioritas: age_days langsung
            // IMPORTANT: Data dari database menggunakan age_days sebagai key, bukan week number
            lookupKeys.push(ageInt); // age_days (prioritas utama)
            
            // Fallback: coba dengan age_months yang setara
            const equivalentMonths = Math.round(ageInt / 30.4375);
            if (equivalentMonths >= 0 && equivalentMonths <= 60) {
                lookupKeys.push(equivalentMonths);
            }
        } else {
            // Untuk Age-in-Months, PRIORITAS: cari data harian yang setara terlebih dahulu (lebih akurat)
            // Data harian (age_days) lebih presisi dan akurat dibanding data bulanan
            // Karena data bulanan di database mungkin tidak konsisten, gunakan data harian sebagai prioritas
            const equivalentDays = Math.round(ageInt * 30.4375);
            if (equivalentDays <= 1825 && equivalentDays >= 0) {
                lookupKeys.push(equivalentDays); // Prioritas 1: data harian (lebih akurat)
            }
            lookupKeys.push(ageInt); // Prioritas 2: data bulanan (fallback jika data harian tidak ada)
        }
        
        // Hapus duplikat dan urutkan (prioritas pertama tetap di depan)
        lookupKeys = [...new Set(lookupKeys)];
        
        // Ambil data untuk usia integer - coba beberapa key
        let L1, M1, S1;
        let foundData = null;
        let foundKey = null;
        
        // Coba akses dengan berbagai key
        for (const key of lookupKeys) {
            if (dataTable[key]) {
                foundData = dataTable[key];
                foundKey = key;
                break;
            }
        }
        
        if (foundData) {
            // Handle both array format [L, M, S] and object format {L, M, S}
            if (Array.isArray(foundData)) {
                [L1, M1, S1] = foundData;
            } else if (foundData && typeof foundData === 'object') {
                L1 = parseFloat(foundData.L);
                M1 = parseFloat(foundData.M);
                S1 = parseFloat(foundData.S);
                
                // Validasi nilai
                if (isNaN(L1) || isNaN(M1) || isNaN(S1) || !isFinite(L1) || !isFinite(M1) || !isFinite(S1) || M1 <= 0 || S1 <= 0) {
                    // Cari data terdekat yang valid
                    const keys = Object.keys(dataTable).map(Number).sort((a, b) => a - b);
                    const validKey = keys.find(k => {
                        const data = dataTable[k];
                        if (!data || typeof data !== 'object') return false;
                        const M = parseFloat(data.M);
                        const S = parseFloat(data.S);
                        return !isNaN(M) && !isNaN(S) && isFinite(M) && isFinite(S) && M > 0 && S > 0;
                    });
                    if (validKey !== undefined && dataTable[validKey]) {
                        if (Array.isArray(dataTable[validKey])) {
                            [L1, M1, S1] = dataTable[validKey];
                        } else {
                            L1 = parseFloat(dataTable[validKey].L);
                            M1 = parseFloat(dataTable[validKey].M);
                            S1 = parseFloat(dataTable[validKey].S);
                        }
                    } else {
                        return null; // Return null untuk trigger fallback hardcoded
                    }
                }
            } else {
                // Data tidak valid, cari data terdekat
                const keys = Object.keys(dataTable).map(Number).sort((a, b) => a - b);
                const nearestKey = keys.reduce((prev, curr) => Math.abs(curr - ageInt) < Math.abs(prev - ageInt) ? curr : prev);
                if (dataTable[nearestKey] && typeof dataTable[nearestKey] === 'object') {
                    L1 = parseFloat(dataTable[nearestKey].L);
                    M1 = parseFloat(dataTable[nearestKey].M);
                    S1 = parseFloat(dataTable[nearestKey].S);
                } else {
                    return null; // Return null untuk trigger fallback hardcoded
                }
            }
        } else {
            // Data tidak ditemukan dengan key langsung, cari data terdekat dari semua key yang mungkin
            const keys = Object.keys(dataTable).map(Number).sort((a, b) => a - b);
            if (keys.length === 0) {
                // Jika tidak ada data, return null untuk trigger fallback hardcoded
                return null;
            }
            
            // Cari key terdekat dari lookupKeys dengan prioritas
            // Prioritas: cari yang paling dekat dengan lookupKeys pertama (prioritas tertinggi)
            let nearestKey = null;
            let minDistance = Infinity;
            let bestLookupKey = lookupKeys[0]; // Prioritas tertinggi
            
            // Cari dari semua lookupKeys, mulai dari yang prioritas tertinggi
            for (const lookupKey of lookupKeys) {
                for (const key of keys) {
                    const distance = Math.abs(key - lookupKey);
                    // Prioritaskan lookupKey pertama (prioritas tertinggi)
                    const priority = (lookupKey === bestLookupKey) ? 0 : 1;
                    const adjustedDistance = distance + (priority * 1000); // Prioritas tinggi = distance lebih kecil
                    
                    if (adjustedDistance < minDistance) {
                        minDistance = adjustedDistance;
                        nearestKey = key;
                    }
                }
                // Jika sudah menemukan yang sangat dekat (distance <= 1) dengan prioritas tertinggi, gunakan itu
                if (nearestKey !== null) {
                    const actualDistance = Math.abs(nearestKey - bestLookupKey);
                    if (actualDistance <= 1) {
                        break;
                    }
                }
            }
            
            if (nearestKey !== null && dataTable[nearestKey]) {
                if (Array.isArray(dataTable[nearestKey])) {
                    [L1, M1, S1] = dataTable[nearestKey];
                } else if (typeof dataTable[nearestKey] === 'object') {
                    L1 = parseFloat(dataTable[nearestKey].L);
                    M1 = parseFloat(dataTable[nearestKey].M);
                    S1 = parseFloat(dataTable[nearestKey].S);
                    
                    // Validasi data yang ditemukan
                    if (isNaN(L1) || isNaN(M1) || isNaN(S1) || 
                        !isFinite(L1) || !isFinite(M1) || !isFinite(S1) || 
                        M1 <= 0 || S1 <= 0) {
                        // Data tidak valid, cari yang valid terdekat
                        const validKey = keys.find(k => {
                            const data = dataTable[k];
                            if (!data || typeof data !== 'object') return false;
                            const M = parseFloat(data.M);
                            const S = parseFloat(data.S);
                            return !isNaN(M) && !isNaN(S) && isFinite(M) && isFinite(S) && M > 0 && S > 0;
                        });
                        if (validKey !== undefined && dataTable[validKey]) {
                            if (Array.isArray(dataTable[validKey])) {
                                [L1, M1, S1] = dataTable[validKey];
                            } else {
                                L1 = parseFloat(dataTable[validKey].L);
                                M1 = parseFloat(dataTable[validKey].M);
                                S1 = parseFloat(dataTable[validKey].S);
                            }
                        } else {
                            return null;
                        }
                    }
                } else {
                    return null; // Return null untuk trigger fallback hardcoded
                }
            } else {
                return null; // Return null untuk trigger fallback hardcoded
            }
        }
        
        // Validasi data yang sudah diambil
        if (isNaN(L1) || !isFinite(L1)) L1 = 1;
        
        // Validasi M (Median) - fleksibel untuk semua indikator
        // BB/U: 2.0-30.0 kg
        // TB/U: 40-120 cm
        // BB/PB: 2.0-30.0 kg
        // IMT/U: 10-25 kg/m²
        // Validasi dasar: M harus positif dan finite
        // Validasi range akan dilakukan di fungsi pemanggil sesuai indikator
        if (isNaN(M1) || !isFinite(M1) || M1 <= 0) {
            // M tidak valid, return null untuk trigger fallback
            return null;
        }
        
        // Validasi S (Sigma) - fleksibel untuk semua indikator
        // Range umum: 0.01-5.0 (cukup fleksibel untuk semua indikator)
        if (isNaN(S1) || !isFinite(S1) || S1 <= 0 || S1 > 5.0) {
            // S tidak valid atau tidak masuk akal
            return null;
        }
        
        // Interpolasi jika ada usia desimal
        // Support untuk expanded tables: 0-1825 hari atau 0-60 bulan
        if (ageDecimal > 0.001 && ageInt < (useDays ? 1825 : 60)) {
            const nextAge = ageInt + 1;
            let L2, M2, S2;
            if (dataTable[nextAge]) {
                if (Array.isArray(dataTable[nextAge])) {
                    [L2, M2, S2] = dataTable[nextAge];
                } else if (dataTable[nextAge] && typeof dataTable[nextAge] === 'object') {
                    L2 = parseFloat(dataTable[nextAge].L);
                    M2 = parseFloat(dataTable[nextAge].M);
                    S2 = parseFloat(dataTable[nextAge].S);
                } else {
                    L2 = L1;
                    M2 = M1;
                    S2 = S1;
                }
            } else {
                // Cari data terdekat berikutnya
                const keys = Object.keys(dataTable).map(Number).sort((a, b) => a - b);
                const nextKey = keys.find(k => k > ageInt);
                if (nextKey && dataTable[nextKey]) {
                    if (Array.isArray(dataTable[nextKey])) {
                        [L2, M2, S2] = dataTable[nextKey];
                    } else if (dataTable[nextKey] && typeof dataTable[nextKey] === 'object') {
                        L2 = parseFloat(dataTable[nextKey].L);
                        M2 = parseFloat(dataTable[nextKey].M);
                        S2 = parseFloat(dataTable[nextKey].S);
                    } else {
                        L2 = L1;
                        M2 = M1;
                        S2 = S1;
                    }
                } else {
                    // Gunakan data yang sama jika tidak ada
                    L2 = L1;
                    M2 = M1;
                    S2 = S1;
                }
            }
            
            // Validasi data interpolasi
            if (isNaN(L2) || !isFinite(L2)) L2 = L1;
            if (isNaN(M2) || !isFinite(M2) || M2 <= 0) M2 = M1;
            if (isNaN(S2) || !isFinite(S2) || S2 <= 0) S2 = S1;
            
            // Interpolasi linear sesuai formula: t = (X - X1) / (X2 - X1)
            // L = L1 + t*(L2 - L1)
            // M = M1 + t*(M2 - M1)
            // S = S1 + t*(S2 - S1)
            const X1 = ageInt;
            const X2 = ageInt + 1;
            const X = ageValue; // Gunakan ageValue, bukan age
            const t = (X - X1) / (X2 - X1);
            
            const L = L1 + t * (L2 - L1);
            const M = M1 + t * (M2 - M1);
            const S = S1 + t * (S2 - S1);
            
            // Validasi hasil interpolasi
            if (isNaN(M) || !isFinite(M) || M <= 0 || isNaN(S) || !isFinite(S) || S <= 0) {
                return { L: L1, M: M1, S: S1 };
            }
            
            return { L, M, S };
        }
        
        return { L: L1, M: M1, S: S1 };
    }
    
    // Fungsi utama untuk menghitung status gizi
    async function calculateNutritionStatus(gender, ageMonths, weight, height, childName = '', birthDate = '', measurementDate = '', formula = '', activityLevel = 'moderate') {
        // Hitung umur dalam hari dan bulan
        const ageData = calculateAge(birthDate, measurementDate);
        if (!ageData) {
            alert('Tanggal lahir dan tanggal ukur harus valid!');
            return;
        }
        
        const ageDays = ageData.days;
        const ageMonthsCalculated = ageData.months;
        const useAgeInDays = ageData.useAgeInDays;
        const useAgeInMonths = ageData.useAgeInMonths;
        const useWHO519 = ageData.useWHO519;
        
        // Gunakan umur yang dihitung dari tanggal jika tersedia
        const finalAgeMonths = ageMonthsCalculated || ageMonths;
        const ageRounded = Math.round(finalAgeMonths);
        const genderKey = gender === 'male' ? 'male' : 'female';
        
        // Tentukan indikator yang digunakan berdasarkan umur sesuai standar:
        // A. Usia 1–30 hari (Age in Days): BB/U, PB/U (length), BB/PB (tidak memakai BMI/U)
        // B. Usia ≥1 bulan – <24 bulan: BB/U, PB/U, BB/PB, BMI/U opsional
        // C. Usia ≥24 bulan – <60 bulan: BB/U, TB/U, BB/TB, BMI/U
        // D. Usia ≥5 tahun (≥60 bulan): BB/U, TB/U, BMI/U (tidak memakai BB/TB)
        
        const usePB = finalAgeMonths < 24; // Gunakan Panjang Badan jika < 24 bulan
        // BB/TB: untuk semua usia (termasuk di bawah 1 bulan), dan tidak digunakan untuk bayi <45 cm (WHO)
        // Untuk bayi di bawah 1 bulan, gunakan BB/PB (Berat Badan menurut Panjang Badan)
        const useBBTB = !useWHO519 && (finalAgeMonths >= 1 || (useAgeInDays && ageDays >= 1)) && height >= 45; // BB/TB untuk semua usia (termasuk <1 bulan) dan tinggi ≥45 cm
        // BMI/U: opsional untuk ≥1 bulan, tidak digunakan untuk 1-30 hari
        const useIMTU = false; // IMT/U disembunyikan sesuai permintaan user
        
        // Hitung IMT jika diperlukan
        let bmi = null;
        if (useIMTU) {
            bmi = calculateBMI(weight, height);
        }
        
        // Hitung Z-Score untuk BB/U (selalu digunakan)
        // X = Berat Badan (kg)
        // M, L, S diambil berdasarkan umur dari tabel Weight-for-Age
        const bbuAgeValue = useAgeInDays ? ageDays : finalAgeMonths;
        const bbuDataTable = WHO_DATA[genderKey + '_BBU'];
        
        // Validasi data table
        if (!bbuDataTable || Object.keys(bbuDataTable).length === 0) {
            console.error('Data BB/U tidak tersedia di WHO_DATA. Pastikan data sudah di-load dari database.');
            alert('Data BB/U tidak tersedia. Silakan refresh halaman dan coba lagi.');
            return;
        }
        
        let bbuData = getLMSData(bbuDataTable, bbuAgeValue, useAgeInDays);
        
        // Validasi data BB/U - jika tidak valid, gunakan fallback hardcoded
        if (!bbuData || !bbuData.M || bbuData.M <= 0 || !bbuData.S || bbuData.S <= 0 || 
            !isFinite(bbuData.M) || !isFinite(bbuData.S) || !isFinite(bbuData.L)) {
            console.warn('Data BB/U tidak valid dari database, menggunakan fallback hardcoded:', bbuData, 'Age:', bbuAgeValue, 'useDays:', useAgeInDays);
            
            // Fallback dengan hardcoded data
            const ageForHardcoded = useAgeInDays ? (ageDays / 30.4375) : finalAgeMonths;
            let fallbackData = null;
            
            if (gender === 'male') {
                fallbackData = {
                    L: getBBU_Male_L(ageForHardcoded),
                    M: getBBU_Male_Median(ageForHardcoded),
                    S: getBBU_Male_S(ageForHardcoded)
                };
            } else {
                fallbackData = {
                    L: getBBU_Female_L(ageForHardcoded),
                    M: getBBU_Female_Median(ageForHardcoded),
                    S: getBBU_Female_S(ageForHardcoded)
                };
            }
            
            if (fallbackData && fallbackData.M && fallbackData.M > 0 && fallbackData.S && fallbackData.S > 0) {
                bbuData = fallbackData;
            } else {
                alert('Data BB/U tidak ditemukan untuk usia ini. Silakan coba lagi atau refresh halaman.');
                return;
            }
        }
        
        // Validasi berat badan
        if (!weight || weight <= 0 || !isFinite(weight)) {
            alert('Berat badan tidak valid. Harap masukkan berat badan yang benar.');
            return;
        }
        
        // Hitung Z-score: Z = ((X/M)^L - 1) / (L × S) untuk L ≠ 0
        // atau Z = LN(X/M) / S untuk L = 0
        // IMPORTANT: Gunakan presisi penuh untuk perhitungan (tidak dibulatkan dini)
        const zScoreBBU = calculateZScore(weight, bbuData.M, bbuData.L, bbuData.S);
        
        // Bulatkan hanya untuk display (2 desimal)
        const zScoreBBURounded = Math.round(zScoreBBU * 100) / 100;
        
        // Hitung Z-Score untuk PB/U atau TB/U
        // X = Panjang/Tinggi (cm)
        const lengthHeightAgeValue = useAgeInDays ? ageDays : finalAgeMonths;
        // Cek apakah data TB/U tersedia di WHO_DATA
        const tbuDataTable = WHO_DATA[genderKey + '_TBU'];
        if (!tbuDataTable || Object.keys(tbuDataTable).length === 0) {
            console.warn('WHO_DATA TB/U kosong, langsung menggunakan hardcoded');
        }
        let lengthHeightData = getLMSData(tbuDataTable, lengthHeightAgeValue, useAgeInDays);
        
        // Validasi data TB/U - M harus masuk akal untuk panjang badan (minimal 40 cm untuk bayi baru lahir)
        // Jika M terlalu kecil (< 40 cm) atau tidak valid, gunakan hardcoded
        if (!lengthHeightData || !lengthHeightData.M || lengthHeightData.M <= 0 || lengthHeightData.M < 40 || !lengthHeightData.L || !lengthHeightData.S || lengthHeightData.S <= 0) {
            console.warn('Data TB/U tidak ditemukan di database atau tidak valid (M=' + (lengthHeightData?.M || 'null') + '), menggunakan data hardcoded:', lengthHeightAgeValue, 'useDays:', useAgeInDays);
            // Gunakan data hardcoded sebagai fallback
            // Untuk usia dalam hari, konversi ke bulan untuk fungsi hardcoded
            const ageForHardcoded = useAgeInDays ? (ageDays / 30.4375) : finalAgeMonths;
            if (gender === 'male') {
                lengthHeightData = {
                    L: getTBU_Male_L(ageForHardcoded),
                    M: getTBU_Male_Median(ageForHardcoded),
                    S: getTBU_Male_S(ageForHardcoded)
                };
            } else {
                lengthHeightData = {
                    L: getTBU_Female_L(ageForHardcoded),
                    M: getTBU_Female_Median(ageForHardcoded),
                    S: getTBU_Female_S(ageForHardcoded)
                };
            }
            
            // Validasi lagi setelah menggunakan hardcoded
            if (!lengthHeightData || !lengthHeightData.M || lengthHeightData.M <= 0 || !lengthHeightData.L || !lengthHeightData.S || lengthHeightData.S <= 0) {
                console.error('Data TB/U hardcoded juga tidak valid:', lengthHeightData);
                alert('Data TB/U tidak ditemukan untuk usia ini. Silakan coba lagi atau refresh halaman.');
                return;
            }
        }
        
        // Hitung Z-score dengan presisi penuh (tidak dibulatkan dini)
        const zScoreTBU = calculateZScore(height, lengthHeightData.M, lengthHeightData.L, lengthHeightData.S);
        
        // Bulatkan hanya untuk display (2 desimal)
        const zScoreTBURounded = Math.round(zScoreTBU * 100) / 100;
        
        
        // Hitung Z-Score untuk BB/TB atau BB/PB (jika diperlukan)
        // BB/TB (Weight-for-Length) menggunakan panjang badan sebagai referensi, bukan umur
        // WHO menggunakan tabel Weight-for-Length berdasarkan panjang badan (cm)
        // Formula: Z = ((BB / M_wfl)^L_wfl - 1) / (L_wfl * S_wfl)
        let zScoreBBTB = null;
        let bbtbData = null;
        if (useBBTB) {
            // Catatan: BB/TB tidak digunakan untuk bayi <45 cm (WHO)
            if (height >= 45) {
                // Untuk BB/PB (Weight-for-Length), WHO menggunakan:
                // X = Berat Badan (kg) - BUKAN ratio
                // M, L, S diambil berdasarkan Panjang Badan (cm) dari tabel Weight-for-Length
                
                // Load data BB/PB berdasarkan length/height dari database
                try {
                    const bbpbResponse = await fetch(`${BASE_URL}ajax/get-who-lms-from-database.php?gender=${gender}&type=BBPB&age_range=0-60-months&length_cm=${height}`);
                    
                    if (bbpbResponse.ok) {
                        const bbpbResult = await bbpbResponse.json();
                        
                        if (bbpbResult.success && bbpbResult.data && Object.keys(bbpbResult.data).length > 0) {
                            // Data BB/PB dari database (key adalah length dalam cm)
                            const lengthKeys = Object.keys(bbpbResult.data).map(Number).sort((a, b) => a - b);
                            const nearestLengthKey = lengthKeys.reduce((prev, curr) => {
                                return Math.abs(curr - height) < Math.abs(prev - height) ? curr : prev;
                            });
                            
                            const bbpbLMS = bbpbResult.data[nearestLengthKey];
                            
                            if (bbpbLMS && bbpbLMS.M && bbpbLMS.M > 0 && bbpbLMS.S && bbpbLMS.S > 0) {
                                const M_wfl = bbpbLMS.M; // Median weight untuk length tertentu (kg)
                                const L_wfl = bbpbLMS.L; // L dari BB/PB
                                const S_wfl = bbpbLMS.S; // S dari BB/PB
                                
                                // X = Berat Badan (kg) untuk perhitungan Z-score
                                const X = weight; // Berat badan aktual dalam kg
                                
                                bbtbData = { 
                                    M: M_wfl, // Median berat badan untuk panjang tertentu (kg)
                                    L: L_wfl, 
                                    S: S_wfl,
                                    actualWeight: weight, // X = berat badan (kg)
                                    expectedWeight: M_wfl, // M = expected weight (kg)
                                    length: height // Panjang badan yang digunakan untuk lookup
                                };
                                
                                // Hitung Z-score menggunakan formula: Z = ((X / M_wfl)^L_wfl - 1) / (L_wfl * S_wfl)
                                // Dimana: X = Berat Badan (kg), M_wfl = Expected weight untuk panjang tertentu (kg)
                                zScoreBBTB = calculateZScore(X, M_wfl, L_wfl, S_wfl);
                                // Bulatkan hanya untuk display (2 desimal)
                                zScoreBBTB = Math.round(zScoreBBTB * 100) / 100;
                            } else {
                                throw new Error('Data BB/PB tidak valid dari database');
                            }
                        } else {
                            throw new Error('Data BB/PB tidak ditemukan di database');
                        }
                    } else {
                        throw new Error('Gagal memuat data BB/PB dari database');
                    }
                } catch (error) {
                    console.warn('BB/PB: Error loading data dari database, menggunakan fallback:', error);
                    // Fallback: gunakan data BB/U untuk umur yang sama (tidak ideal tapi lebih baik dari error)
                    if (bbuData && bbuData.M && bbuData.M > 0) {
                        const M_wfl = bbuData.M;
                        const L_wfl = bbuData.L;
                        const S_wfl = bbuData.S;
                        
                        bbtbData = { 
                            M: M_wfl,
                            L: L_wfl, 
                            S: S_wfl,
                            actualWeight: weight,
                            expectedWeight: M_wfl,
                            length: height
                        };
                        
                        // Hitung dengan presisi penuh (tidak dibulatkan dini)
                        zScoreBBTB = calculateZScore(weight, M_wfl, L_wfl, S_wfl);
                        
                        // Bulatkan hanya untuk display (2 desimal)
                        zScoreBBTB = Math.round(zScoreBBTB * 100) / 100;
                    } else {
                        console.warn('BB/TB: Data tidak valid untuk perhitungan');
                        useBBTB = false;
                    }
                }
            } else {
                // Bayi <45 cm, tidak gunakan BB/TB
                console.warn('BB/TB tidak digunakan untuk tinggi <45 cm');
                useBBTB = false;
            }
        }
        
        // Hitung Z-Score untuk IMT/U (jika diperlukan)
        // X = BMI (kg/m²)
        let zScoreIMTU = null;
        let imtuData = null;
        if (useIMTU && bmi !== null) {
            imtuData = getLMSData(WHO_DATA[genderKey + '_IMTU'], finalAgeMonths, false);
            // Hitung dengan presisi penuh (tidak dibulatkan dini)
            zScoreIMTU = calculateZScore(bmi, imtuData.M, imtuData.L, imtuData.S);
            
            // Bulatkan hanya untuk display (2 desimal)
            zScoreIMTU = Math.round(zScoreIMTU * 100) / 100;
        }
        
        // Hitung kebutuhan gizi berdasarkan rumus yang dipilih
        let nutritionRequirement = null;
        if (formula && formula !== 'who_growth') {
            // Baca persentase protein dan lemak dari form
            const proteinPercentEl = document.getElementById('protein_percent');
            const fatPercentEl = document.getElementById('fat_percent');
            const proteinPercent = proteinPercentEl ? parseFloat(proteinPercentEl.value) || 15 : 15;
            const fatPercent = fatPercentEl ? parseFloat(fatPercentEl.value) || 30 : 30;
            
            nutritionRequirement = calculateNutritionRequirement(gender, finalAgeMonths, weight, height, formula, activityLevel, proteinPercent, fatPercent);
        }
        
        // Tampilkan hasil dengan data perhitungan
        // Pastikan tbuData menggunakan data yang sama dengan perhitungan Z-score
        const tbuData = lengthHeightData;
        
        displayResults(gender, finalAgeMonths, weight, height, zScoreBBURounded, zScoreTBURounded, zScoreBBTB, zScoreIMTU, 
                      bbuData, tbuData, bbtbData, imtuData, bmi, childName, birthDate, measurementDate, nutritionRequirement, activityLevel, ageDays, usePB);
    }
    
    // Fungsi untuk menghitung Z-Score BB/TB berdasarkan tinggi badan
    // CATATAN: Fungsi ini sudah tidak digunakan lagi, diganti dengan perhitungan langsung di calculateNutritionStatus
    // Tapi tetap dipertahankan untuk backward compatibility
    function calculateBBTBZScore(weight, height, gender, age, bbuData, tbuData) {
        // Validasi input
        if (!bbuData || !tbuData || !bbuData.M || !tbuData.M || !bbuData.S || !bbuData.L) {
            console.error('Invalid data for BB/TB calculation:', { bbuData, tbuData });
            return 0;
        }
        
        // Validasi nilai M harus positif
        if (bbuData.M <= 0 || tbuData.M <= 0 || !isFinite(bbuData.M) || !isFinite(tbuData.M)) {
            console.error('Invalid M values for BB/TB:', { bbuM: bbuData.M, tbuM: tbuData.M });
            return 0;
        }
        
        // Validasi weight dan height
        if (!weight || weight <= 0 || !height || height <= 0) {
            console.error('Invalid weight or height for BB/TB:', { weight, height });
            return 0;
        }
        
        // BB/PB (Weight-for-Length) menggunakan panjang badan sebagai referensi, bukan umur
        // WHO menggunakan: X = Berat Badan (kg), M, L, S diambil berdasarkan Panjang Badan (cm)
        // Formula: Z = ((X / M)^L - 1) / (L × S)
        // Dimana: X = Berat Badan (kg), M = Expected weight untuk panjang tertentu (kg)
        
        // Untuk BB/PB, kita menggunakan:
        // 1. X = weight (Berat Badan dalam kg) - BUKAN ratio
        // 2. M = expected weight untuk panjang tertentu (dari BB/U untuk umur yang memiliki expected TB/U ≈ tinggi aktual)
        // 3. L dan S dari BB/U
        
        // Expected weight untuk panjang tertentu = expected BB/U untuk umur yang sama
        // (Ini adalah pendekatan ketika tabel Weight-for-Length tidak tersedia)
        const M = bbuData.M; // Median BB untuk umur tertentu (kg)
        const L = bbuData.L;
        const S = bbuData.S;
        
        // X = Berat Badan (kg), bukan ratio
        const X = weight;
        
        // Hitung Z-Score menggunakan formula LMS standar
        // Z = ((X/M)^L - 1) / (L × S) jika L ≠ 0
        // Z = ln(X/M) / S jika L = 0
        return calculateZScore(X, M, L, S);
    }
    
    // Fungsi untuk menampilkan hasil
    function displayResults(gender, ageMonths, weight, height, zScoreBBU, zScoreTBU, zScoreBBTB, zScoreIMTU, 
                           bbuData, tbuData, bbtbData, imtuData, bmi, childName = '', birthDate = '', measurementDate = '', nutritionRequirement = null, activityLevel = 'moderate', ageDays = null, usePB = false) {
        // Display informasi anak
        const resultChildNameEl = document.getElementById('resultChildName');
        const resultGenderEl = document.getElementById('resultGender');
        const resultBirthDateEl = document.getElementById('resultBirthDate');
        const resultMeasurementDateEl = document.getElementById('resultMeasurementDate');
        const resultAgeEl = document.getElementById('resultAge');
        const resultWeightEl = document.getElementById('resultWeight');
        const resultHeightEl = document.getElementById('resultHeight');
        const resultDateEl = document.getElementById('resultDate');
        
        if (resultChildNameEl) {
            resultChildNameEl.textContent = childName || '-';
        }
        if (resultGenderEl) resultGenderEl.textContent = gender === 'male' ? 'Laki-laki' : 'Perempuan';
        if (resultBirthDateEl && birthDate) {
            const birthDateObj = new Date(birthDate);
            resultBirthDateEl.textContent = birthDateObj.toLocaleDateString('id-ID', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
        }
        if (resultMeasurementDateEl && measurementDate) {
            const measurementDateObj = new Date(measurementDate);
            resultMeasurementDateEl.textContent = measurementDateObj.toLocaleDateString('id-ID', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
        }
        // Hitung usia dalam hari
        function calculateAgeInDays(birthDate, measurementDate) {
            if (!birthDate || !measurementDate) {
                return null;
            }
            const birth = new Date(birthDate);
            const measurement = new Date(measurementDate);
            const diffTime = measurement - birth;
            const diffDays = Math.floor(diffTime / (1000 * 60 * 60 * 24));
            return diffDays;
        }
        
        // Tampilkan usia dalam format: X bulan (Y hari)
        if (resultAgeEl) {
            const ageDays = calculateAgeInDays(birthDate, measurementDate);
            if (ageDays !== null && ageDays >= 0) {
                resultAgeEl.textContent = ageMonths.toFixed(1) + ' bulan (' + ageDays + ' hari)';
            } else {
                resultAgeEl.textContent = ageMonths.toFixed(1) + ' bulan';
            }
        }
        if (resultWeightEl) resultWeightEl.textContent = weight.toFixed(2) + ' kg';
        if (resultHeightEl) resultHeightEl.textContent = height.toFixed(1) + ' cm';
        if (resultDateEl) {
            resultDateEl.textContent = new Date().toLocaleDateString('id-ID', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
        }
        
        // Display Z-Score dalam format card
        
        // Pastikan data terdefinisi
        if (typeof zScoreBBU === 'undefined' || isNaN(zScoreBBU) || !bbuData) {
            console.error('Data BB/U tidak valid:', { zScoreBBU, bbuData });
        }
        if (typeof zScoreTBU === 'undefined' || isNaN(zScoreTBU) || !tbuData) {
            console.error('Data TB/U tidak valid:', { zScoreTBU, tbuData });
        }
        if (zScoreBBTB !== null && (typeof zScoreBBTB === 'undefined' || isNaN(zScoreBBTB))) {
            console.error('Data BB/TB tidak valid:', { zScoreBBTB });
        }
        if (zScoreIMTU !== null && (typeof zScoreIMTU === 'undefined' || isNaN(zScoreIMTU))) {
            console.error('Data IMT/U tidak valid:', { zScoreIMTU });
        }
        
        const statusBBU = getNutritionStatus(zScoreBBU, 'BBU');
        const statusTBU = getNutritionStatus(zScoreTBU, usePB ? 'PBU' : 'TBU');
        const statusBBTB = zScoreBBTB !== null ? getNutritionStatus(zScoreBBTB, 'BBTB') : null;
        const statusIMTU = null; // IMT/U disembunyikan sesuai permintaan user
        
        
        // Fungsi untuk menghitung nilai dari Z-score (inverse LMS)
        function calculateValueFromZScore(zScore, M, L, S) {
            if (Math.abs(L) < 0.0001) {
                // L ≈ 0, gunakan log transformation
                return M * Math.exp(zScore * S);
            } else {
                // Box-Cox transformation
                return M * Math.pow(1 + L * S * zScore, 1 / L);
            }
        }
        
        // Fungsi untuk generate rumus Z-Score
        function generateZScoreFormula(X, M, L, S, indicatorName) {
            // Validasi input
            if (!X || !M || M === 0 || !S || S === 0 || isNaN(X) || isNaN(M) || isNaN(L) || isNaN(S)) {
                return 'Data tidak valid untuk perhitungan';
            }
            
            try {
                if (Math.abs(L) < 0.0001) {
                    // L ≈ 0, gunakan log transformation
                    const zValue = (Math.log(X / M) / S);
                    return `Z = ln(${X.toFixed(2)}/${M}) / ${S}\nZ = ${zValue.toFixed(2)}`;
                } else {
                    // Box-Cox transformation
                    const ratio = X / M;
                    const powered = Math.pow(ratio, L);
                    const numerator = powered - 1;
                    const denominator = L * S;
                    const zValue = numerator / denominator;
                    
                    // Untuk TB/U (PB/U), jika L = 1, tampilkan rumus yang lebih sederhana
                    if (Math.abs(L - 1) < 0.001) {
                        // L = 1: Z = (X/M - 1) / S = (X - M) / (M × S)
                        // IMPORTANT: Gunakan nilai M yang tepat (tidak dibulatkan) untuk konsistensi
                        return `Z = ((${X.toFixed(2)}/${M})^1 - 1) / (1 × ${S})\nZ = (${ratio.toFixed(4)} - 1) / ${S}\nZ = ${zValue.toFixed(2)}`;
                    } else {
                        // L ≠ 1: Z = ((X/M)^L - 1) / (L × S)
                        // IMPORTANT: Gunakan nilai M yang tepat (tidak dibulatkan) untuk konsistensi
                        return `Z = ((${X.toFixed(2)}/${M})^${L} - 1) / (${L} × ${S})\nZ = (${powered.toFixed(4)} - 1) / ${denominator.toFixed(5)}\nZ = ${zValue.toFixed(2)}`;
                    }
                }
            } catch (error) {
                console.error('Error generating formula:', error);
                return 'Error dalam perhitungan rumus';
            }
        }
        
        // ========== CARD BB/U ==========
        if (bbuData && !isNaN(zScoreBBU)) {
            const bbuZScoreValueEl = document.getElementById('bbuZScoreValue');
            const bbuZScoreDetailEl = document.getElementById('bbuZScoreDetail');
            const bbuStatusBadgeEl = document.getElementById('bbuStatusBadge');
            const bbuLMSParamsEl = document.getElementById('bbuLMSParams');
            const bbuFormulaEl = document.getElementById('bbuFormula');
            
            if (bbuZScoreValueEl) {
                bbuZScoreValueEl.textContent = zScoreBBU >= 0 ? `+${zScoreBBU.toFixed(2)}` : zScoreBBU.toFixed(2);
            }
            
            if (bbuZScoreDetailEl) {
                bbuZScoreDetailEl.innerHTML = `<small>X = ${weight.toFixed(2)} kg (Berat Badan)</small>`;
            }
            
            if (bbuStatusBadgeEl && statusBBU) {
                bbuStatusBadgeEl.innerHTML = `<span class="badge ${statusBBU.class}" style="font-size: 0.95rem; padding: 0.5rem 1rem; border-radius: 0.5rem;">${statusBBU.status}</span>`;
            }
            
            if (bbuLMSParamsEl) {
                bbuLMSParamsEl.innerHTML = `
                    <div class="small">
                        <strong>L (Lambda):</strong> ${bbuData.L}<br>
                        <strong>M (Median):</strong> ${bbuData.M} kg<br>
                        <strong>S (Sigma):</strong> ${bbuData.S}
                </div>
            `;
        }
        
            if (bbuFormulaEl) {
                bbuFormulaEl.innerHTML = `<pre style="font-size: 0.75rem; margin: 0; white-space: pre-wrap;">${generateZScoreFormula(weight, bbuData.M, bbuData.L, bbuData.S, 'BB/U')}</pre>`;
            }
        }
        
        // ========== CARD TB/U atau PB/U ==========
        // Update label TB/U atau PB/U berdasarkan umur
        const tbuCardLabelEl = document.getElementById('tbuCardLabel');
        const tbuCardSubLabelEl = document.getElementById('tbuCardSubLabel');
        if (tbuCardLabelEl && tbuCardSubLabelEl) {
            if (usePB) {
                tbuCardLabelEl.textContent = 'PB/U';
                tbuCardSubLabelEl.textContent = 'Panjang Badan menurut Umur';
            } else {
                tbuCardLabelEl.textContent = 'TB/U';
                tbuCardSubLabelEl.textContent = 'Tinggi Badan menurut Umur';
            }
        }
        
        if (tbuData && !isNaN(zScoreTBU)) {
            // Untuk TB/U (PB/U), WHO menggunakan L ≈ 1, jadi rumus bisa disederhanakan
            // Untuk L = 1: Z = (X/M - 1) / S = (X - M) / (M × S)
            // Jadi: X = M + Z × M × S
            // Untuk Z = -1: X = M - M × S = M × (1 - S)
            // Untuk Z = +1: X = M + M × S = M × (1 + S)
            // Simpangan Baku = M × S (untuk L = 1)
            
            // IMPORTANT: Gunakan nilai M, L, S yang sama persis dengan yang digunakan untuk perhitungan Z-score
            // Pastikan tidak ada pembulatan atau modifikasi nilai
            const M = tbuData.M; // Median (nilai penuh, tidak dibulatkan)
            const L = tbuData.L; // Lambda
            const S = tbuData.S; // Sigma
            
            // Gunakan rumus yang tepat berdasarkan nilai L
            let minus1SD, plus1SD, simpangBaku;
            
            // Jika L sangat mendekati 1 (untuk TB/U biasanya L = 1)
            if (Math.abs(L - 1) < 0.001) {
                // Rumus sederhana untuk L = 1
                simpangBaku = M * S; // Simpangan Baku = M × S
                minus1SD = M - simpangBaku; // -1 SD = M - (M × S)
                plus1SD = M + simpangBaku; // +1 SD = M + (M × S)
            } else {
                // Gunakan rumus umum untuk L ≠ 1
                minus1SD = calculateValueFromZScore(-1, M, L, S);
                plus1SD = calculateValueFromZScore(1, M, L, S);
                // Simpangan Baku = (plus1SD - minus1SD) / 2
                simpangBaku = (plus1SD - minus1SD) / 2;
            }
            
            const sd0 = M; // SD0 = Median (gunakan nilai M yang sama)
            
            const tbuZScoreValueEl = document.getElementById('tbuZScoreValue');
            const tbuZScoreDetailEl = document.getElementById('tbuZScoreDetail');
            const tbuStatusBadgeEl = document.getElementById('tbuStatusBadge');
            const tbuSDParamsEl = document.getElementById('tbuSDParams');
            const tbuFormulaEl = document.getElementById('tbuFormula');
            
            if (tbuZScoreValueEl) {
                tbuZScoreValueEl.textContent = zScoreTBU >= 0 ? `+${zScoreTBU.toFixed(2)}` : zScoreTBU.toFixed(2);
            }
            
            if (tbuZScoreDetailEl) {
                tbuZScoreDetailEl.innerHTML = `<small>X = ${height.toFixed(1)} cm (${usePB ? 'Panjang' : 'Tinggi'} Badan)</small>`;
            }
            
            if (tbuStatusBadgeEl && statusTBU) {
                tbuStatusBadgeEl.innerHTML = `<span class="badge ${statusTBU.class}" style="font-size: 0.95rem; padding: 0.5rem 1rem; border-radius: 0.5rem;">${statusTBU.status}</span>`;
            }
            
            if (tbuSDParamsEl) {
                // IMPORTANT: Pastikan nilai yang ditampilkan konsisten dengan yang digunakan untuk perhitungan Z-score
                // Gunakan nilai M, L, S yang sama persis dengan yang digunakan untuk calculateZScore
                tbuSDParamsEl.innerHTML = `
                    <div class="small">
                        <strong>-1 SD:</strong> ${minus1SD.toFixed(2)} cm<br>
                        <strong>SD0 (Median):</strong> ${sd0} cm<br>
                        <strong>+1 SD:</strong> ${plus1SD.toFixed(2)} cm<br>
                        <strong>Simpangan Baku:</strong> ${simpangBaku.toFixed(2)} cm
                    </div>
                `;
            }
        
            if (tbuFormulaEl) {
                tbuFormulaEl.innerHTML = `<pre style="font-size: 0.75rem; margin: 0; white-space: pre-wrap;">${generateZScoreFormula(height, tbuData.M, tbuData.L, tbuData.S, usePB ? 'PB/U' : 'TB/U')}</pre>`;
            }
        }
        
        // ========== CARD BB/TB atau BB/PB ==========
        const bbtbCardContainerEl = document.getElementById('bbtbCardContainer');
        const bbtbCardLabelEl = document.getElementById('bbtbCardLabel');
        const bbtbCardSubLabelEl = document.getElementById('bbtbCardSubLabel');
        
        if (zScoreBBTB !== null && bbuData && tbuData && bbtbData && !isNaN(zScoreBBTB)) {
            // Tampilkan card BB/TB
            if (bbtbCardContainerEl) bbtbCardContainerEl.style.display = '';
            
            if (bbtbCardLabelEl && bbtbCardSubLabelEl) {
                if (usePB) {
                    bbtbCardLabelEl.textContent = 'BB/PB';
                    bbtbCardSubLabelEl.textContent = 'Berat Badan menurut Panjang Badan';
                } else {
                    bbtbCardLabelEl.textContent = 'BB/TB';
                    bbtbCardSubLabelEl.textContent = 'Berat Badan menurut Tinggi Badan';
                }
            }
            
            const bbtbL = bbtbData.L;
            const bbtbM = bbtbData.M;
            const bbtbS = bbtbData.S;
            
            const bbtbZScoreValueEl = document.getElementById('bbtbZScoreValue');
            const bbtbZScoreDetailEl = document.getElementById('bbtbZScoreDetail');
            const bbtbStatusBadgeEl = document.getElementById('bbtbStatusBadge');
            const bbtbLMSParamsEl = document.getElementById('bbtbLMSParams');
            const bbtbFormulaEl = document.getElementById('bbtbFormula');
            
            if (bbtbZScoreValueEl) {
                bbtbZScoreValueEl.textContent = zScoreBBTB >= 0 ? `+${zScoreBBTB.toFixed(2)}` : zScoreBBTB.toFixed(2);
            }
            
            if (bbtbZScoreDetailEl) {
                bbtbZScoreDetailEl.innerHTML = `<small>X = ${weight.toFixed(2)} kg (Berat Badan)</small>`;
            }
            
            if (bbtbStatusBadgeEl && statusBBTB) {
                bbtbStatusBadgeEl.innerHTML = `<span class="badge ${statusBBTB.class}" style="font-size: 0.95rem; padding: 0.5rem 1rem; border-radius: 0.5rem;">${statusBBTB.status}</span>`;
            }
            
            if (bbtbLMSParamsEl) {
                bbtbLMSParamsEl.innerHTML = `
                    <div class="small">
                        <strong>L (Lambda):</strong> ${bbtbL}<br>
                        <strong>M (Median):</strong> ${bbtbM} kg<br>
                        <strong>S (Sigma):</strong> ${bbtbS}
                </div>
            `;
        }
        
            if (bbtbFormulaEl) {
                // Untuk BB/TB, X adalah berat badan (kg), bukan ratio
                bbtbFormulaEl.innerHTML = `<pre style="font-size: 0.75rem; margin: 0; white-space: pre-wrap;">${generateZScoreFormula(weight, bbtbM, bbtbL, bbtbS, usePB ? 'BB/PB' : 'BB/TB')}</pre>`;
            }
        } else {
            // Sembunyikan card BB/TB jika tidak digunakan
            if (bbtbCardContainerEl) bbtbCardContainerEl.style.display = 'none';
        }
        
        // ========== CARD IMT/U (DISEMBUNYIKAN) ==========
        const imtuCardContainerEl = document.getElementById('imtuCardContainer');
        // Selalu sembunyikan card IMT/U sesuai permintaan user
        if (imtuCardContainerEl) imtuCardContainerEl.style.display = 'none';
        
        // Kode di bawah ini tidak akan dieksekusi karena IMT/U selalu disembunyikan
        if (false && zScoreIMTU !== null && imtuData && !isNaN(zScoreIMTU) && bmi !== null && imtuData.M && imtuData.L !== undefined && imtuData.S) {
            try {
                // Tampilkan card IMT/U (tidak akan dieksekusi)
                if (imtuCardContainerEl) imtuCardContainerEl.style.display = '';
                
                const imtuZScoreValueEl = document.getElementById('imtuZScoreValue');
                const imtuZScoreDetailEl = document.getElementById('imtuZScoreDetail');
                const imtuStatusBadgeEl = document.getElementById('imtuStatusBadge');
                const imtuLMSParamsEl = document.getElementById('imtuLMSParams');
                const imtuFormulaEl = document.getElementById('imtuFormula');
                
                if (imtuZScoreValueEl) {
                    imtuZScoreValueEl.textContent = zScoreIMTU >= 0 ? `+${zScoreIMTU.toFixed(2)}` : zScoreIMTU.toFixed(2);
                }
                
                if (imtuZScoreDetailEl && bmi) {
                    imtuZScoreDetailEl.innerHTML = `<small>X = ${bmi.toFixed(2)} kg/m² (IMT)</small>`;
                }
                
                if (imtuStatusBadgeEl && statusIMTU) {
                    imtuStatusBadgeEl.innerHTML = `<span class="badge ${statusIMTU.class}" style="font-size: 0.95rem; padding: 0.5rem 1rem; border-radius: 0.5rem;">${statusIMTU.status}</span>`;
                }
                
                if (imtuLMSParamsEl && imtuData.L !== undefined && imtuData.M && imtuData.S) {
                    imtuLMSParamsEl.innerHTML = `
                        <div class="small">
                            <strong>L (Lambda):</strong> ${imtuData.L}<br>
                            <strong>M (Median):</strong> ${imtuData.M} kg/m²<br>
                            <strong>S (Sigma):</strong> ${imtuData.S}
                </div>
            `;
                }
                
                if (imtuFormulaEl && bmi && imtuData.M && imtuData.L !== undefined && imtuData.S) {
                    try {
                        imtuFormulaEl.innerHTML = `<pre style="font-size: 0.75rem; margin: 0; white-space: pre-wrap;">${generateZScoreFormula(bmi, imtuData.M, imtuData.L, imtuData.S, 'IMT/U')}</pre>`;
                    } catch (error) {
                        console.error('Error generating IMT/U formula:', error);
                        imtuFormulaEl.innerHTML = '<small class="text-danger">Error dalam perhitungan rumus</small>';
                    }
                }
            } catch (error) {
                console.error('Error processing IMT/U data:', error);
            }
        } else {
            // Sembunyikan card IMT/U jika tidak digunakan
            if (imtuCardContainerEl) imtuCardContainerEl.style.display = 'none';
        }
        
        // Show results area first before filling content
        const resultsAreaEl = document.getElementById('resultsArea');
        if (resultsAreaEl) {
            resultsAreaEl.style.display = 'block';
            // Remove d-none class if exists
            resultsAreaEl.classList.remove('d-none');
            // Force reflow to ensure DOM is updated
            void resultsAreaEl.offsetHeight;
        }
        
            // Display kebutuhan gizi jika ada
            if (nutritionRequirement) {
                displayNutritionRequirement(nutritionRequirement, gender, ageMonths, weight, height, activityLevel);
            } else {
                const formulaValue = document.getElementById('formula') ? document.getElementById('formula').value : 'not selected';
            }
            
            // Display status keseluruhan
        // displayOverallStatus(zScoreBBU, zScoreTBU, zScoreBBTB, zScoreIMTU, usePB); // Dihapus sesuai permintaan user
            
        // Display pembelajaran (mengganti rekomendasi)
        displayPembelajaran(zScoreBBU, zScoreTBU, zScoreBBTB, zScoreIMTU, bbuData, tbuData, bbtbData, imtuData, weight, height, bmi, nutritionRequirement, ageMonths);
            
            // Scroll to results
            if (resultsAreaEl) {
            setTimeout(function() {
                resultsAreaEl.scrollIntoView({ behavior: 'smooth' });
            }, 100);
        }
    }
    
    // Fungsi untuk menampilkan hasil perhitungan kebutuhan gizi
    function displayNutritionRequirement(nutritionRequirement, gender = 'male', ageMonths = 0, weight = 0, height = 0, activityLevel = 'moderate') {
        const nutritionSection = document.getElementById('nutritionRequirementSection');
        const resultFormulaEl = document.getElementById('resultFormula');
        const resultEnergyEl = document.getElementById('resultEnergy');
        const resultEnergyDetailEl = document.getElementById('resultEnergyDetail');
        const resultProteinEl = document.getElementById('resultProtein');
        const resultProteinDetailEl = document.getElementById('resultProteinDetail');
        const resultFatEl = document.getElementById('resultFat');
        const resultFatDetailEl = document.getElementById('resultFatDetail');
        const resultCarbohydrateEl = document.getElementById('resultCarbohydrate');
        const resultCarbohydrateDetailEl = document.getElementById('resultCarbohydrateDetail');
        const resultBMREl = document.getElementById('resultBMR');
        const resultBMRDetailEl = document.getElementById('resultBMRDetail');
        const resultTEEEl = document.getElementById('resultTEE');
        const resultTEEDetailEl = document.getElementById('resultTEEDetail');
        const nutritionRequirementDetailEl = document.getElementById('nutritionRequirementDetail');
        
        if (!nutritionSection) {
            console.error('nutritionRequirementSection element not found');
            return;
        }
        
        if (!nutritionRequirement) {
            console.error('nutritionRequirement is null or undefined');
            return;
        }
        
        // Tampilkan section
        nutritionSection.classList.remove('d-none');
        nutritionSection.style.setProperty('display', 'block', 'important');
        nutritionSection.style.visibility = 'visible';
        
        
        // Tampilkan rumus
        if (resultFormulaEl) {
            resultFormulaEl.textContent = nutritionRequirement.formula;
        }
        
        // Tampilkan kalimat "berdasarkan [nama rumus]" di judul
        const formulaBasedOnEl = document.getElementById('formulaBasedOn');
        if (formulaBasedOnEl) {
            formulaBasedOnEl.textContent = `(berdasarkan ${nutritionRequirement.formula})`;
        }
        
        // Tampilkan energi
        if (resultEnergyEl) {
            resultEnergyEl.textContent = nutritionRequirement.energy.toFixed(0) + ' kkal/hari';
        }
        if (resultEnergyDetailEl) {
            resultEnergyDetailEl.textContent = nutritionRequirement.detail;
        }
        
        // Tampilkan protein
        if (resultProteinEl) {
            resultProteinEl.textContent = nutritionRequirement.protein.toFixed(1) + ' g/hari';
        }
        if (resultProteinDetailEl) {
            const proteinPercent = nutritionRequirement.proteinPercent || ((nutritionRequirement.protein * 4 / nutritionRequirement.energy) * 100);
            resultProteinDetailEl.textContent = `≈ ${proteinPercent.toFixed(1)}% dari total energi (${nutritionRequirement.protein.toFixed(1)} g)`;
        }
        
        // Tampilkan lemak
        if (resultFatEl) {
            resultFatEl.textContent = nutritionRequirement.fat.toFixed(1) + ' g/hari';
        }
        if (resultFatDetailEl) {
            const fatPercent = nutritionRequirement.fatPercent || ((nutritionRequirement.fat * 9 / nutritionRequirement.energy) * 100);
            resultFatDetailEl.textContent = `≈ ${fatPercent.toFixed(1)}% dari total energi (${nutritionRequirement.fat.toFixed(1)} g)`;
        }
        
        // Tampilkan karbohidrat
        if (resultCarbohydrateEl) {
            resultCarbohydrateEl.textContent = nutritionRequirement.carbohydrate.toFixed(1) + ' g/hari';
        }
        if (resultCarbohydrateDetailEl) {
            const carbPercent = nutritionRequirement.carbPercent || ((nutritionRequirement.carbohydrate * 4 / nutritionRequirement.energy) * 100);
            resultCarbohydrateDetailEl.textContent = `≈ ${carbPercent.toFixed(1)}% dari total energi (${nutritionRequirement.carbohydrate.toFixed(1)} g)`;
        }
        
        // Tampilkan BMR jika ada
        if (nutritionRequirement.bmr !== null && nutritionRequirement.bmr !== undefined) {
            if (resultBMREl) {
                resultBMREl.textContent = nutritionRequirement.bmr.toFixed(0) + ' kkal/hari';
            }
            if (resultBMRDetailEl) {
                resultBMRDetailEl.textContent = 'Basal Metabolic Rate (Metabolisme Basal)';
            }
        } else {
            if (resultBMREl) resultBMREl.textContent = '-';
            if (resultBMRDetailEl) resultBMRDetailEl.textContent = 'Tidak dihitung dalam rumus ini';
        }
        
        // Tampilkan TEE jika ada
        if (nutritionRequirement.tee !== null && nutritionRequirement.tee !== undefined) {
            if (resultTEEEl) {
                resultTEEEl.textContent = nutritionRequirement.tee.toFixed(0) + ' kkal/hari';
            }
            if (resultTEEDetailEl) {
                resultTEEDetailEl.textContent = 'Total Energy Expenditure';
            }
        } else {
            if (resultTEEEl) resultTEEEl.textContent = '-';
            if (resultTEEDetailEl) resultTEEDetailEl.textContent = 'Tidak dihitung dalam rumus ini';
        }
        
        // Pastikan section sudah ditampilkan sebelum mencari element di dalamnya
        nutritionSection.style.display = 'block';
        nutritionSection.style.visibility = 'visible';
        nutritionSection.classList.remove('d-none');
        // Force reflow untuk memastikan DOM ter-update
        void nutritionSection.offsetHeight;
        
        // Function untuk mencari dan menampilkan detail
        function findAndDisplayDetail(retryCount = 0) {
            // Ambil data inputan dari form jika tersedia
            const currentGender = document.getElementById('gender') ? document.getElementById('gender').value : gender;
            const currentAgeMonths = document.getElementById('age_months') ? parseFloat(document.getElementById('age_months').value) : ageMonths;
            const currentWeight = document.getElementById('weight') ? parseFloat(document.getElementById('weight').value) : weight;
            const currentHeight = document.getElementById('height') ? parseFloat(document.getElementById('height').value) : height;
            const currentActivityLevel = document.getElementById('activity_level') ? document.getElementById('activity_level').value : activityLevel;
            const maxRetries = 5;
            
            // Pastikan section masih terlihat
            nutritionSection.style.display = 'block';
            nutritionSection.style.visibility = 'visible';
            nutritionSection.classList.remove('d-none');
            
            // Coba beberapa cara untuk menemukan element
            let nutritionRequirementDetailEl = null;
            
            // Method 1: getElementById
            nutritionRequirementDetailEl = document.getElementById('nutritionRequirementDetail');
            
            // Method 2: querySelector pada section
            if (!nutritionRequirementDetailEl && nutritionSection) {
                nutritionRequirementDetailEl = nutritionSection.querySelector('#nutritionRequirementDetail');
            }
            
            // Method 3: querySelector pada resultsArea
            if (!nutritionRequirementDetailEl) {
                const resultsArea = document.getElementById('resultsArea');
                if (resultsArea) {
                    nutritionRequirementDetailEl = resultsArea.querySelector('#nutritionRequirementDetail');
                }
            }
            
            // Method 4: querySelector pada document
            if (!nutritionRequirementDetailEl) {
                nutritionRequirementDetailEl = document.querySelector('#nutritionRequirementDetail');
            }
            
            // Method 5: querySelector dengan selector yang lebih spesifik
            if (!nutritionRequirementDetailEl) {
                nutritionRequirementDetailEl = document.querySelector('#nutritionRequirementSection #nutritionRequirementDetail');
            }
            
            // Jika ditemukan, tampilkan konten
            if (nutritionRequirementDetailEl) {
                displayNutritionDetailContent(nutritionRequirementDetailEl, nutritionRequirement, currentGender, currentAgeMonths, currentWeight, currentHeight, currentActivityLevel);
            } else if (retryCount < maxRetries) {
                // Retry dengan delay yang lebih lama
                console.warn(`nutritionRequirementDetailEl not found, retry ${retryCount + 1}/${maxRetries}...`);
                setTimeout(function() {
                    // Force reflow lagi
                    void nutritionSection.offsetHeight;
                    findAndDisplayDetail(retryCount + 1);
                }, 500);
            } else {
                // Jika masih tidak ditemukan setelah semua retry, log warning tapi tidak crash
                // Coba sekali lagi dengan querySelector yang lebih luas sebagai last resort
                const lastTry = document.querySelector('[id="nutritionRequirementDetail"]');
                if (lastTry) {
                    // Ambil data inputan dari form jika tersedia
                    const currentGender = document.getElementById('gender') ? document.getElementById('gender').value : gender;
                    const currentAgeMonths = document.getElementById('age_months') ? parseFloat(document.getElementById('age_months').value) : ageMonths;
                    const currentWeight = document.getElementById('weight') ? parseFloat(document.getElementById('weight').value) : weight;
                    const currentHeight = document.getElementById('height') ? parseFloat(document.getElementById('height').value) : height;
                    const currentActivityLevel = document.getElementById('activity_level') ? document.getElementById('activity_level').value : activityLevel;
                    displayNutritionDetailContent(lastTry, nutritionRequirement, currentGender, currentAgeMonths, currentWeight, currentHeight, currentActivityLevel);
                }
            }
        }
        
        // Mulai mencari element menggunakan requestAnimationFrame untuk timing yang lebih baik
        requestAnimationFrame(function() {
            requestAnimationFrame(function() {
                setTimeout(function() {
                    findAndDisplayDetail();
                }, 200);
            });
        });
    }
    
    // Helper function untuk menampilkan konten detail
    function displayNutritionDetailContent(nutritionRequirementDetailEl, nutritionRequirement, gender = 'male', ageMonths = 0, weight = 0, height = 0, activityLevel = 'moderate') {
        // Tampilkan detail tambahan dengan langkah-langkah perhitungan
        if (nutritionRequirementDetailEl) {
                
                // Tampilkan data inputan
                const genderText = gender === 'male' ? 'Laki-laki' : 'Perempuan';
                const ageYears = (ageMonths / 12).toFixed(1);
                
                let detailHTML = `<h6 class="mb-3"><strong>Detail Perhitungan Rumus:</strong></h6>`;
                detailHTML += `<div class="alert alert-info mb-3">`;
                detailHTML += `<p class="mb-2"><strong>${nutritionRequirement.formula}</strong></p>`;
                detailHTML += `<p class="mb-1">${nutritionRequirement.detail}</p>`;
                detailHTML += `<p class="mb-0"><small><strong>Data Inputan:</strong> ${genderText}, Usia ${ageMonths.toFixed(1)} bulan (${ageYears} tahun), Berat Badan ${weight.toFixed(2)} kg, Tinggi Badan ${height.toFixed(1)} cm${activityLevel ? ', Aktivitas: ' + activityLevel : ''}</small></p>`;
                detailHTML += `</div>`;
                
                detailHTML += `<h6 class="mb-2"><strong>Langkah-langkah Perhitungan:</strong></h6>`;
                detailHTML += `<ol class="mb-3">`;
                
                let stepNumber = 1;
            
            // Tampilkan perhitungan BMR jika ada
            if (nutritionRequirement.bmr !== null && nutritionRequirement.bmr !== undefined) {
                detailHTML += `<li class="mb-2">`;
                detailHTML += `<strong>${stepNumber}. Perhitungan BMR (Basal Metabolic Rate):</strong><br>`;
                detailHTML += `<code>BMR = ${nutritionRequirement.bmr.toFixed(0)} kkal/hari</code><br>`;
                detailHTML += `<small class="text-muted">${nutritionRequirement.detail}</small>`;
                detailHTML += `</li>`;
                stepNumber++;
            }
            
            // Tampilkan perhitungan TEE jika ada
            if (nutritionRequirement.tee !== null && nutritionRequirement.tee !== undefined && nutritionRequirement.bmr !== null) {
                const pal = nutritionRequirement.tee / nutritionRequirement.bmr;
                detailHTML += `<li class="mb-2">`;
                detailHTML += `<strong>${stepNumber}. Perhitungan TEE (Total Energy Expenditure):</strong><br>`;
                detailHTML += `<code>TEE = BMR × PAL</code><br>`;
                detailHTML += `<code>TEE = ${nutritionRequirement.bmr.toFixed(0)} × ${pal.toFixed(2)}</code><br>`;
                detailHTML += `<code>TEE = ${nutritionRequirement.tee.toFixed(0)} kkal/hari</code>`;
                detailHTML += `</li>`;
                stepNumber++;
            } else if (nutritionRequirement.energy && !nutritionRequirement.bmr) {
                detailHTML += `<li class="mb-2">`;
                detailHTML += `<strong>${stepNumber}. Kebutuhan Energi (Energi):</strong><br>`;
                
                // Tampilkan rumus berdasarkan formula yang digunakan
                if (nutritionRequirement.formula === 'DRI – Dietary Reference Intake' || nutritionRequirement.formula === 'RDA – Recommended Dietary Allowance (USA)') {
                    detailHTML += `<p class="mb-1"><strong>Rumus DRI:</strong> Menggunakan nilai referensi tetap berdasarkan usia dan jenis kelamin</p>`;
                    detailHTML += `<p class="mb-1"><small>Berdasarkan data inputan:</small></p>`;
                    detailHTML += `<ul class="mb-2" style="font-size: 0.85rem;">`;
                    detailHTML += `<li>Jenis Kelamin: <strong>${genderText}</strong></li>`;
                    detailHTML += `<li>Usia: <strong>${ageMonths.toFixed(1)} bulan</strong> (${ageYears} tahun)</li>`;
                    if (ageMonths < 6) {
                        detailHTML += `<li>Kategori: <strong>0-6 bulan</strong> → Energi = 520 kkal/hari, Protein = 9.1 g/hari</li>`;
                    } else if (ageMonths < 12) {
                        detailHTML += `<li>Kategori: <strong>6-12 bulan</strong> → Energi = 676 kkal/hari, Protein = 11 g/hari</li>`;
                    } else if (ageMonths < 24) {
                        const energyValue = gender === 'male' ? 1046 : 992;
                        detailHTML += `<li>Kategori: <strong>12-24 bulan</strong> → Energi = ${energyValue} kkal/hari (${genderText}), Protein = 13 g/hari</li>`;
                    } else if (ageMonths < 36) {
                        const energyValue = gender === 'male' ? 1162 : 1046;
                        detailHTML += `<li>Kategori: <strong>24-36 bulan</strong> → Energi = ${energyValue} kkal/hari (${genderText}), Protein = 13 g/hari</li>`;
                    } else if (ageMonths < 48) {
                        const energyValue = gender === 'male' ? 1312 : 1205;
                        detailHTML += `<li>Kategori: <strong>36-48 bulan</strong> → Energi = ${energyValue} kkal/hari (${genderText}), Protein = 13 g/hari</li>`;
                    } else {
                        const energyValue = gender === 'male' ? 1462 : 1325;
                        detailHTML += `<li>Kategori: <strong>48-60 bulan</strong> → Energi = ${energyValue} kkal/hari (${genderText}), Protein = 13 g/hari</li>`;
                    }
                    detailHTML += `</ul>`;
                    detailHTML += `<code>Energi = ${nutritionRequirement.energy.toFixed(0)} kkal/hari</code><br>`;
                    detailHTML += `<small class="text-muted">${nutritionRequirement.detail}</small>`;
                } else {
                    detailHTML += `<code>Energi = ${nutritionRequirement.energy.toFixed(0)} kkal/hari</code>`;
                }
                detailHTML += `</li>`;
                stepNumber++;
            }
            
            // Tampilkan perhitungan makronutrien
            detailHTML += `<li class="mb-2">`;
            detailHTML += `<strong>${stepNumber}. Perhitungan Makronutrien:</strong><br>`;
            
            // Protein
            const proteinKcal = nutritionRequirement.protein * 4;
            const proteinPercent = (proteinKcal / nutritionRequirement.energy * 100).toFixed(1);
            detailHTML += `<strong>Protein:</strong><br>`;
            
            // Tampilkan rumus khusus untuk DRI/RDA
            if (nutritionRequirement.formula === 'DRI – Dietary Reference Intake' || nutritionRequirement.formula === 'RDA – Recommended Dietary Allowance (USA)') {
                detailHTML += `<p class="mb-1"><small>DRI menggunakan nilai referensi tetap berdasarkan usia:</small></p>`;
                detailHTML += `<code>Protein = ${nutritionRequirement.protein.toFixed(1)} g/hari</code><br>`;
            } else {
                detailHTML += `<code>Protein = ${nutritionRequirement.protein.toFixed(1)} g/hari</code><br>`;
            }
            detailHTML += `<code>Protein = ${nutritionRequirement.protein.toFixed(1)} × 4 kkal/g = ${proteinKcal.toFixed(0)} kkal (${proteinPercent}%)</code><br>`;
            detailHTML += `<code>≈ ${(nutritionRequirement.protein / (nutritionRequirement.energy / 100)).toFixed(2)} g per 100 kkal</code><br><br>`;
            
            // Lemak
            const fatKcal = nutritionRequirement.fat * 9;
            const fatPercent = (fatKcal / nutritionRequirement.energy * 100).toFixed(1);
            detailHTML += `<strong>Lemak:</strong><br>`;
            
            // Tampilkan rumus khusus untuk DRI/RDA
            if (nutritionRequirement.formula === 'DRI – Dietary Reference Intake' || nutritionRequirement.formula === 'RDA – Recommended Dietary Allowance (USA)') {
                detailHTML += `<p class="mb-1"><small>Lemak dihitung sebagai 30% dari total energi:</small></p>`;
                detailHTML += `<code>Lemak = (Energi × 30%) ÷ 9 kkal/g</code><br>`;
                detailHTML += `<code>Lemak = (${nutritionRequirement.energy.toFixed(0)} × 0.30) ÷ 9</code><br>`;
                detailHTML += `<code>Lemak = ${(nutritionRequirement.energy * 0.3).toFixed(1)} ÷ 9 = ${nutritionRequirement.fat.toFixed(1)} g/hari</code><br>`;
            } else {
                detailHTML += `<code>Lemak = ${nutritionRequirement.fat.toFixed(1)} g/hari</code><br>`;
            }
            detailHTML += `<code>Lemak = ${nutritionRequirement.fat.toFixed(1)} × 9 kkal/g = ${fatKcal.toFixed(0)} kkal (${fatPercent}%)</code><br><br>`;
            
            // Karbohidrat
            const carbKcal = nutritionRequirement.carbohydrate * 4;
            const carbPercent = (carbKcal / nutritionRequirement.energy * 100).toFixed(1);
            detailHTML += `<strong>Karbohidrat:</strong><br>`;
            
            // Tampilkan rumus khusus untuk DRI/RDA
            if (nutritionRequirement.formula === 'DRI – Dietary Reference Intake' || nutritionRequirement.formula === 'RDA – Recommended Dietary Allowance (USA)') {
                detailHTML += `<p class="mb-1"><small>Karbohidrat dihitung dari sisa energi setelah protein dan lemak:</small></p>`;
                detailHTML += `<code>Karbohidrat = (Energi - (Protein × 4) - (Lemak × 9)) ÷ 4 kkal/g</code><br>`;
                detailHTML += `<code>Karbohidrat = (${nutritionRequirement.energy.toFixed(0)} - (${nutritionRequirement.protein.toFixed(1)} × 4) - (${nutritionRequirement.fat.toFixed(1)} × 9)) ÷ 4</code><br>`;
                detailHTML += `<code>Karbohidrat = (${nutritionRequirement.energy.toFixed(0)} - ${proteinKcal.toFixed(0)} - ${fatKcal.toFixed(0)}) ÷ 4</code><br>`;
                detailHTML += `<code>Karbohidrat = ${(nutritionRequirement.energy - proteinKcal - fatKcal).toFixed(1)} ÷ 4 = ${nutritionRequirement.carbohydrate.toFixed(1)} g/hari</code><br>`;
            } else {
                detailHTML += `<code>Karbohidrat = ${nutritionRequirement.carbohydrate.toFixed(1)} g/hari</code><br>`;
            }
            detailHTML += `<code>Karbohidrat = ${nutritionRequirement.carbohydrate.toFixed(1)} × 4 kkal/g = ${carbKcal.toFixed(0)} kkal (${carbPercent}%)</code><br><br>`;
            
            // Total
            const totalKcal = proteinKcal + fatKcal + carbKcal;
            detailHTML += `<strong>Total Energi:</strong><br>`;
            detailHTML += `<code>Total = ${proteinKcal.toFixed(0)} + ${fatKcal.toFixed(0)} + ${carbKcal.toFixed(0)} = ${totalKcal.toFixed(0)} kkal/hari</code>`;
            detailHTML += `</li>`;
            
            detailHTML += `</ol>`;
            
            nutritionRequirementDetailEl.innerHTML = detailHTML;
            nutritionRequirementDetailEl.style.display = 'block';
        }
    }
    
    // Fungsi untuk menampilkan detail perhitungan
    function displayCalculationDetail(gender, ageMonths, weight, height, zScoreBBU, zScoreTBU, zScoreBBTB, zScoreIMTU,
                                      bbuData, tbuData, bbtbData, imtuData, bmi, nutritionRequirement = null) {
        const calculationDetailSection = document.getElementById('calculationDetailSection');
        
        if (!calculationDetailSection) {
            console.error('calculationDetailSection element not found');
            return;
        }
        
        // Tampilkan section terlebih dahulu
        calculationDetailSection.style.display = 'block';
        calculationDetailSection.style.visibility = 'visible';
        calculationDetailSection.classList.remove('d-none');
        
        // Force reflow
        void calculationDetailSection.offsetHeight;
        
        // Tunggu sebentar untuk memastikan DOM ter-update, lalu cari element
        setTimeout(function() {
            // Coba beberapa cara untuk menemukan element
            let calculationDetailEl = document.getElementById('calculationDetail');
            
            // Jika tidak ditemukan, coba querySelector pada section
            if (!calculationDetailEl) {
                calculationDetailEl = calculationDetailSection.querySelector('#calculationDetail');
            }
            
            // Jika masih tidak ditemukan, coba querySelector pada resultsArea
            if (!calculationDetailEl) {
                const resultsArea = document.getElementById('resultsArea');
                if (resultsArea) {
                    calculationDetailEl = resultsArea.querySelector('#calculationDetail');
                }
            }
            
            // Jika masih tidak ditemukan, coba querySelector pada document
            if (!calculationDetailEl) {
                calculationDetailEl = document.querySelector('#calculationDetail');
            }
            
            // Jika masih tidak ditemukan, coba lagi setelah delay lebih lama
            if (!calculationDetailEl) {
                setTimeout(function() {
                    calculationDetailEl = document.getElementById('calculationDetail') ||
                                        document.querySelector('#calculationDetail') ||
                                        calculationDetailSection.querySelector('#calculationDetail');
                    if (calculationDetailEl && calculationDetailSection) {
                        displayCalculationDetailContent(gender, ageMonths, weight, height, zScoreBBU, zScoreTBU, zScoreBBTB, zScoreIMTU,
                                                      bbuData, tbuData, bbtbData, imtuData, bmi, nutritionRequirement, 
                                                      calculationDetailEl, calculationDetailSection);
                    } else {
                        console.error('calculationDetail still not found after second retry');
                    }
                }, 300);
                return;
            }
            
            // Panggil fungsi helper dengan element yang sudah ditemukan
            displayCalculationDetailContent(gender, ageMonths, weight, height, zScoreBBU, zScoreTBU, zScoreBBTB, zScoreIMTU,
                                          bbuData, tbuData, bbtbData, imtuData, bmi, nutritionRequirement, 
                                          calculationDetailEl, calculationDetailSection);
        }, 200);
    }
    
    // Fungsi helper untuk menampilkan konten detail perhitungan
    function displayCalculationDetailContent(gender, ageMonths, weight, height, zScoreBBU, zScoreTBU, zScoreBBTB, zScoreIMTU,
                                            bbuData, tbuData, bbtbData, imtuData, bmi, nutritionRequirement, 
                                            calculationDetailEl, calculationDetailSection) {
        
        const ageRounded = Math.round(ageMonths);
        const genderText = gender === 'male' ? 'Laki-laki' : 'Perempuan';
        
        // Validasi data
        if (!bbuData || !tbuData || !bbtbData) {
            console.error('Missing WHO data:', { bbuData, tbuData, bbtbData });
            calculationDetailEl.innerHTML = '<p class="text-danger">Error: Data WHO tidak ditemukan untuk perhitungan ini.</p>';
            calculationDetailSection.style.display = 'block';
            return;
        }
        
        // IMT/U data is optional (not used anymore, but keep for compatibility)
        if (!imtuData) {
            imtuData = { M: 0, L: 0, S: 0 };
        }
        
        let detailHTML = `
            <h6 class="mb-3"><strong>Rumus Perhitungan Z-Score (Box-Cox Transformation):</strong></h6>
            <div class="alert alert-info mb-3">
                <code>Z = ((X/M)^L - 1) / (L × S)</code>
                <br><small class="text-muted">
                    Dimana:<br>
                    X = Nilai pengukuran (BB, TB, BB/TB, atau IMT)<br>
                    M = Median (nilai referensi WHO)<br>
                    L = Power (Box-Cox transformation parameter)<br>
                    S = Coefficient of variation (SD)
                </small>
            </div>
            
            <h6 class="mb-3"><strong>Langkah-langkah Perhitungan:</strong></h6>
            <ol class="mb-0">
                <li class="mb-3">
                    <strong>1. Perhitungan IMT (Indeks Massa Tubuh):</strong><br>
                    <code>IMT = Berat Badan (kg) / (Tinggi Badan (m))²</code><br>
                    <code>IMT = ${weight.toFixed(2)} / (${(height/100).toFixed(2)})²</code><br>
                    <code>IMT = ${weight.toFixed(2)} / ${((height/100)*(height/100)).toFixed(4)}</code><br>
                    <strong>IMT = ${bmi.toFixed(2)} kg/m²</strong>
                </li>
                
                <li class="mb-3">
                    <strong>2. Perhitungan Z-Score BB/U (Berat Badan menurut Umur):</strong><br>
                    <small class="text-muted">Data WHO untuk ${genderText}, usia ${ageRounded} bulan:</small><br>
                    <code>M (Median) = ${bbuData.M} kg</code><br>
                    <code>L (Power) = ${bbuData.L}</code><br>
                    <code>S (SD) = ${bbuData.S}</code><br>
                    <code>Z-Score = ((${weight.toFixed(2)} / ${bbuData.M})^${bbuData.L} - 1) / (${bbuData.L} × ${bbuData.S})</code><br>
                    <code>Z-Score = (${Math.pow(weight / bbuData.M, bbuData.L).toFixed(6)} - 1) / ${(bbuData.L * bbuData.S)}</code><br>
                    <code>Z-Score = ${(Math.pow(weight / bbuData.M, bbuData.L) - 1).toFixed(6)} / ${(bbuData.L * bbuData.S)}</code><br>
                    <code>Z-Score = ${zScoreBBU.toFixed(4)}</code><br>
                    <strong>Z-Score BB/U = ${zScoreBBU.toFixed(2)}</strong>
                </li>
                
                <li class="mb-3">
                    <strong>3. Perhitungan Z-Score TB/U (Tinggi Badan menurut Umur):</strong><br>
                    <small class="text-muted">Data WHO untuk ${genderText}, usia ${ageRounded} bulan:</small><br>
                    <code>M (Median) = ${tbuData.M} cm</code><br>
                    <code>L (Power) = ${tbuData.L}</code><br>
                    <code>S (SD) = ${tbuData.S}</code><br>
                    <code>Z-Score = ((${height.toFixed(1)} / ${tbuData.M})^${tbuData.L} - 1) / (${tbuData.L} × ${tbuData.S})</code><br>
                    <code>Z-Score = (${Math.pow(height / tbuData.M, tbuData.L).toFixed(6)} - 1) / ${(tbuData.L * tbuData.S)}</code><br>
                    <code>Z-Score = ${(Math.pow(height / tbuData.M, tbuData.L) - 1).toFixed(6)} / ${(tbuData.L * tbuData.S)}</code><br>
                    <code>Z-Score = ${zScoreTBU.toFixed(4)}</code><br>
                    <strong>Z-Score TB/U = ${zScoreTBU.toFixed(2)}</strong>
                </li>
                
                <li class="mb-3">
                    <strong>4. Perhitungan Z-Score BB/PB (Berat Badan menurut Panjang Badan):</strong><br>
                    <small class="text-muted">Data WHO untuk ${genderText}, menggunakan formula LMS dengan berat badan sebagai X:</small><br>
                    <code>X = ${weight.toFixed(2)} kg (Berat Badan)</code><br>
                    <code>M (Median) = ${bbtbData.M} kg</code><br>
                    <code>L (Lambda) = ${bbtbData.L}</code><br>
                    <code>S (Sigma) = ${bbtbData.S}</code><br>
                    <code>Z-Score = ((${weight.toFixed(2)} / ${bbtbData.M})^${bbtbData.L} - 1) / (${bbtbData.L} × ${bbtbData.S})</code><br>
                    <code>Z-Score = (${Math.pow(weight / bbtbData.M, bbtbData.L).toFixed(6)} - 1) / ${(bbtbData.L * bbtbData.S)}</code><br>
                    <code>Z-Score = ${(Math.pow(weight / bbtbData.M, bbtbData.L) - 1).toFixed(6)} / ${(bbtbData.L * bbtbData.S)}</code><br>
                    <code>Z-Score = ${zScoreBBTB.toFixed(4)}</code><br>
                    <strong>Z-Score BB/PB = ${zScoreBBTB.toFixed(2)}</strong>
                </li>
                
                ${(imtuData && imtuData.M && imtuData.L !== undefined && imtuData.S && zScoreIMTU !== null && !isNaN(zScoreIMTU) && bmi) ? `
                <li class="mb-3">
                    <strong>5. Perhitungan Z-Score IMT/U (Indeks Massa Tubuh menurut Umur):</strong><br>
                    <small class="text-muted">Data WHO untuk ${genderText}, usia ${ageRounded} bulan:</small><br>
                    <code>M (Median) = ${imtuData.M.toFixed(2)} kg/m²</code><br>
                    <code>L (Power) = ${imtuData.L.toFixed(4)}</code><br>
                    <code>S (SD) = ${imtuData.S.toFixed(5)}</code><br>
                    <code>Z-Score = ((${bmi.toFixed(2)} / ${imtuData.M.toFixed(2)})^${imtuData.L.toFixed(4)} - 1) / (${imtuData.L.toFixed(4)} × ${imtuData.S.toFixed(5)})</code><br>
                    <code>Z-Score = (${Math.pow(bmi / imtuData.M, imtuData.L).toFixed(6)} - 1) / ${(imtuData.L * imtuData.S).toFixed(6)}</code><br>
                    <code>Z-Score = ${(Math.pow(bmi / imtuData.M, imtuData.L) - 1).toFixed(6)} / ${(imtuData.L * imtuData.S).toFixed(6)}</code><br>
                    <code>Z-Score = ${zScoreIMTU.toFixed(4)}</code><br>
                    <strong>Z-Score IMT/U = ${zScoreIMTU.toFixed(2)}</strong>
                </li>
                ` : ''}
            </ol>
            
            <div class="alert alert-warning mt-3 mb-0">
                <small><strong>Catatan:</strong> Data WHO Child Growth Standards digunakan untuk perhitungan. 
                Untuk BB/PB, perhitungan menggunakan X = Berat Badan (kg) dengan M, L, S berdasarkan Panjang Badan (cm).</small>
            </div>
        `;
        
        // Tambahkan perhitungan kebutuhan gizi jika ada
        if (nutritionRequirement) {
            detailHTML += `
                <hr class="my-4">
                <h6 class="mb-3"><strong>Perhitungan Kebutuhan Gizi (${nutritionRequirement.formula}):</strong></h6>
            `;
            
            if (nutritionRequirement.bmr !== null && nutritionRequirement.bmr !== undefined) {
                const pal = nutritionRequirement.tee / nutritionRequirement.bmr;
                detailHTML += `
                    <div class="mb-3">
                        <strong>1. Perhitungan BMR (Basal Metabolic Rate):</strong><br>
                        <code>BMR = ${nutritionRequirement.bmr.toFixed(0)} kkal/hari</code><br>
                        <small class="text-muted">${nutritionRequirement.detail}</small>
                    </div>
                    <div class="mb-3">
                        <strong>2. Perhitungan TEE (Total Energy Expenditure):</strong><br>
                        <code>TEE = BMR × PAL</code><br>
                        <code>TEE = ${nutritionRequirement.bmr.toFixed(0)} × ${pal.toFixed(2)}</code><br>
                        <code>TEE = ${nutritionRequirement.tee.toFixed(0)} kkal/hari</code>
                    </div>
                `;
            } else {
                detailHTML += `
                    <div class="mb-3">
                        <strong>Kebutuhan Energi:</strong><br>
                        <code>Energi = ${nutritionRequirement.energy.toFixed(0)} kkal/hari</code><br>
                        <small class="text-muted">${nutritionRequirement.detail}</small>
                    </div>
                `;
            }
            
            detailHTML += `
                <div class="mb-3">
                    <strong>3. Perhitungan Makronutrien:</strong><br>
                    <code>Protein = ${nutritionRequirement.protein.toFixed(1)} g/hari (${(nutritionRequirement.protein * 4).toFixed(0)} kkal)</code><br>
                    <code>Lemak = ${nutritionRequirement.fat.toFixed(1)} g/hari (${(nutritionRequirement.fat * 9).toFixed(0)} kkal)</code><br>
                    <code>Karbohidrat = ${nutritionRequirement.carbohydrate.toFixed(1)} g/hari (${(nutritionRequirement.carbohydrate * 4).toFixed(0)} kkal)</code><br>
                    <code>Total = ${(nutritionRequirement.protein * 4 + nutritionRequirement.fat * 9 + nutritionRequirement.carbohydrate * 4).toFixed(0)} kkal/hari</code>
                </div>
            `;
        }
        
        calculationDetailEl.innerHTML = detailHTML;
        calculationDetailSection.style.display = 'block';
        calculationDetailSection.style.visibility = 'visible';
    }
    
    // Fungsi untuk interpretasi Z-Score
    function getZScoreInterpretation(zScore) {
        if (zScore < -3) return 'Sangat Jauh di Bawah Normal';
        if (zScore < -2) return 'Jauh di Bawah Normal';
        if (zScore < -1) return 'Di Bawah Normal';
        if (zScore <= 1) return 'Normal';
        if (zScore <= 2) return 'Di Atas Normal';
        if (zScore <= 3) return 'Jauh di Atas Normal';
        return 'Sangat Jauh di Atas Normal';
    }
    
    // Fungsi untuk menampilkan status keseluruhan
    // Fungsi displayOverallStatus dihapus karena tidak digunakan lagi
    // Fungsi untuk menampilkan pembelajaran (mengganti rekomendasi)
    function displayPembelajaran(zScoreBBU, zScoreTBU, zScoreBBTB, zScoreIMTU, bbuData, tbuData, bbtbData, imtuData, weight, height, bmi, nutritionRequirement, ageMonths = 0) {
        const pembelajaranEl = document.getElementById('pembelajaran');
        if (!pembelajaranEl) {
            console.error('Element pembelajaran not found');
            return;
        }
        
        let pembelajaranHTML = '';
        
        // ========== BAGIAN 1: PENJELASAN RUMUS Z-SCORE ==========
        pembelajaranHTML += `
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="fas fa-calculator me-2"></i>Rumus Z-Score (Metode LMS WHO)</h6>
                </div>
                <div class="card-body">
                    <p class="mb-3">Z-Score adalah metode statistik untuk menilai status gizi dengan membandingkan nilai pengukuran anak terhadap nilai referensi WHO. Metode ini menggunakan transformasi Box-Cox dengan parameter LMS (Lambda, Mu, Sigma).</p>
                    
                    <h6 class="mb-2"><strong>Rumus Umum Z-Score:</strong></h6>
                    <div class="alert alert-light mb-3">
                        <p class="mb-1"><strong>Jika L ≠ 0:</strong></p>
                        <pre class="mb-2" style="font-size: 0.9rem;">Z = ((X/M)^L - 1) / (L × S)</pre>
                        <p class="mb-1"><strong>Jika L = 0:</strong></p>
                        <pre style="font-size: 0.9rem;">Z = ln(X/M) / S</pre>
                    </div>
                    
                    <p class="mb-2"><strong>Keterangan:</strong></p>
                    <ul class="mb-3">
                        <li><strong>X</strong> = Nilai pengukuran (berat badan, tinggi badan, atau IMT)</li>
                        <li><strong>M (Mu/Median)</strong> = Nilai median untuk usia dan jenis kelamin tertentu</li>
                        <li><strong>L (Lambda)</strong> = Parameter transformasi Box-Cox</li>
                        <li><strong>S (Sigma)</strong> = Koefisien variasi</li>
                    </ul>
                    
                    <h6 class="mb-2"><strong>Contoh Perhitungan:</strong></h6>
                    <div class="row">
        `;
        
        // Contoh perhitungan BB/U
        if (bbuData && weight && !isNaN(zScoreBBU)) {
            const X = weight;
            const M = bbuData.M;
            const L = bbuData.L;
            const S = bbuData.S;
            let formulaDetail = '';
            if (Math.abs(L) < 0.0001) {
                formulaDetail = `Z = ln(${X.toFixed(2)}/${M.toFixed(2)}) / ${S.toFixed(5)} = ${zScoreBBU.toFixed(2)}`;
            } else {
                const ratio = X / M;
                const powered = Math.pow(ratio, L);
                formulaDetail = `Z = ((${X.toFixed(2)}/${M.toFixed(2)})^${L.toFixed(4)} - 1) / (${L.toFixed(4)} × ${S.toFixed(5)}) = ${zScoreBBU.toFixed(2)}`;
            }
            pembelajaranHTML += `
                <div class="col-md-6 mb-3">
                    <div class="card border-primary">
                        <div class="card-header bg-light">
                            <strong>BB/U (Berat Badan menurut Umur)</strong>
                        </div>
                        <div class="card-body">
                            <p class="small mb-1"><strong>X =</strong> ${X.toFixed(2)} kg</p>
                            <p class="small mb-1"><strong>M =</strong> ${M.toFixed(2)} kg</p>
                            <p class="small mb-1"><strong>L =</strong> ${L.toFixed(4)}</p>
                            <p class="small mb-2"><strong>S =</strong> ${S.toFixed(5)}</p>
                            <pre class="small mb-0" style="font-size: 0.75rem;">${formulaDetail}</pre>
                        </div>
                    </div>
                </div>
            `;
        }
        
        // Contoh perhitungan TB/U
        if (tbuData && height && !isNaN(zScoreTBU)) {
            const X = height;
            const M = tbuData.M;
            const L = tbuData.L;
            const S = tbuData.S;
            let formulaDetail = '';
            if (Math.abs(L) < 0.0001) {
                formulaDetail = `Z = ln(${X.toFixed(1)}/${M.toFixed(1)}) / ${S.toFixed(5)} = ${zScoreTBU.toFixed(2)}`;
            } else {
                const ratio = X / M;
                const powered = Math.pow(ratio, L);
                formulaDetail = `Z = ((${X.toFixed(1)}/${M.toFixed(1)})^${L.toFixed(4)} - 1) / (${L.toFixed(4)} × ${S.toFixed(5)}) = ${zScoreTBU.toFixed(2)}`;
            }
            pembelajaranHTML += `
                <div class="col-md-6 mb-3">
                    <div class="card border-info">
                        <div class="card-header bg-light">
                            <strong>TB/U (Tinggi Badan menurut Umur)</strong>
                        </div>
                        <div class="card-body">
                            <p class="small mb-1"><strong>X =</strong> ${X.toFixed(1)} cm</p>
                            <p class="small mb-1"><strong>M =</strong> ${M.toFixed(1)} cm</p>
                            <p class="small mb-1"><strong>L =</strong> ${L.toFixed(4)}</p>
                            <p class="small mb-2"><strong>S =</strong> ${S.toFixed(5)}</p>
                            <pre class="small mb-0" style="font-size: 0.75rem;">${formulaDetail}</pre>
                        </div>
                    </div>
                </div>
            `;
        }
        
        pembelajaranHTML += `
                    </div>
                </div>
            </div>
        `;
        
        // ========== BAGIAN 2: PENJELASAN RUMUS KEBUTUHAN GIZI ==========
        if (nutritionRequirement && nutritionRequirement.formula) {
            pembelajaranHTML += `
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h6 class="mb-0"><i class="fas fa-utensils me-2"></i>Rumus Perhitungan Kebutuhan Gizi</h6>
                    </div>
                    <div class="card-body">
                        <h6 class="mb-2"><strong>Rumus yang Digunakan: ${nutritionRequirement.formula}</strong></h6>
            `;
            
            // Penjelasan rumus berdasarkan jenis formula
            switch(nutritionRequirement.formula) {
                case 'AKG 2019 – Kemenkes RI':
                    pembelajaranHTML += `
                        <p class="mb-3">Rumus ini menggunakan standar <strong>Angka Kecukupan Gizi (AKG) 2019</strong> yang ditetapkan oleh Kementerian Kesehatan Republik Indonesia.</p>
                        <p class="mb-2"><strong>Karakteristik:</strong></p>
                        <ul class="mb-3">
                            <li>Menggunakan nilai tetap berdasarkan kelompok usia dan jenis kelamin</li>
                            <li>Nilai disesuaikan dengan kondisi dan kebutuhan gizi populasi Indonesia</li>
                            <li>Cocok untuk penggunaan praktis dalam konseling gizi</li>
                        </ul>
                        <p class="mb-0"><strong>Hasil Perhitungan:</strong></p>
                        <ul class="mb-0">
                            <li>Energi: ${nutritionRequirement.energy ? nutritionRequirement.energy.toFixed(0) : '-'} kkal/hari</li>
                            <li>Protein: ${nutritionRequirement.protein ? nutritionRequirement.protein.toFixed(1) : '-'} g/hari</li>
                            <li>Lemak: ${nutritionRequirement.fat ? nutritionRequirement.fat.toFixed(1) : '-'} g/hari</li>
                            <li>Karbohidrat: ${nutritionRequirement.carbohydrate ? nutritionRequirement.carbohydrate.toFixed(1) : '-'} g/hari</li>
                        </ul>
                    `;
                    break;
                    
                case 'EER (Estimated Energy Requirement)':
                    pembelajaranHTML += `
                        <p class="mb-3">Rumus <strong>EER (Estimated Energy Requirement)</strong> berdasarkan Institute of Medicine (IOM) untuk menghitung kebutuhan energi harian.</p>
                        <p class="mb-2"><strong>Rumus EER:</strong></p>
                        <div class="alert alert-light mb-3">
                            <p class="mb-1"><strong>Bayi 0-3 bulan:</strong></p>
                            <pre class="mb-2" style="font-size: 0.9rem;">EER = (89 × BB - 100) + 175</pre>
                            <p class="mb-1"><strong>Bayi 3-12 bulan:</strong></p>
                            <pre style="font-size: 0.9rem;">EER = (89 × BB - 100) + 20</pre>
                        </div>
                        <p class="mb-0"><strong>Hasil Perhitungan:</strong></p>
                        <ul class="mb-0">
                            <li>Energi: ${nutritionRequirement.energy ? nutritionRequirement.energy.toFixed(0) : '-'} kkal/hari</li>
                        </ul>
                    `;
                    break;
                    
                default:
                    pembelajaranHTML += `
                        <p class="mb-3">Rumus ini menggunakan perhitungan khusus untuk menentukan kebutuhan gizi harian berdasarkan usia, jenis kelamin, berat badan, dan tinggi badan.</p>
                        <p class="mb-0"><strong>Hasil Perhitungan:</strong></p>
                        <ul class="mb-0">
                            <li>Energi: ${nutritionRequirement.energy ? nutritionRequirement.energy.toFixed(0) : '-'} kkal/hari</li>
                            <li>Protein: ${nutritionRequirement.protein ? nutritionRequirement.protein.toFixed(1) : '-'} g/hari</li>
                            <li>Lemak: ${nutritionRequirement.fat ? nutritionRequirement.fat.toFixed(1) : '-'} g/hari</li>
                            <li>Karbohidrat: ${nutritionRequirement.carbohydrate ? nutritionRequirement.carbohydrate.toFixed(1) : '-'} g/hari</li>
                        </ul>
                    `;
            }
            
            pembelajaranHTML += `
                    </div>
                </div>
            `;
        } else {
            pembelajaranHTML += `
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>Tidak ada rumus kebutuhan gizi yang dipilih. Silakan pilih rumus di form input untuk melihat penjelasan perhitungan.
                </div>
            `;
        }
        
        pembelajaranEl.innerHTML = pembelajaranHTML;
    }
    
    // Fungsi untuk menampilkan penjelasan detail rumus
    function displayFormulaExplanation(nutritionRequirement, gender, ageMonths, weight, height, activityLevel) {
        const formulaExplanationSection = document.getElementById('formulaExplanationSection');
        
        if (!formulaExplanationSection) {
            console.error('formulaExplanationSection not found');
            return;
        }
        
        // Tampilkan section terlebih dahulu
        formulaExplanationSection.classList.remove('d-none');
        formulaExplanationSection.style.display = 'block';
        formulaExplanationSection.style.visibility = 'visible';
        
        // Force reflow
        void formulaExplanationSection.offsetHeight;
        
        // Tunggu sebentar untuk memastikan DOM ter-update, lalu cari element
        setTimeout(function() {
            // Coba beberapa cara untuk menemukan element
            let formulaExplanationEl = document.getElementById('formulaExplanation');
            
            // Jika tidak ditemukan, coba querySelector pada section
            if (!formulaExplanationEl) {
                formulaExplanationEl = formulaExplanationSection.querySelector('#formulaExplanation');
            }
            
            // Jika masih tidak ditemukan, coba querySelector pada resultsArea
            if (!formulaExplanationEl) {
                const resultsArea = document.getElementById('resultsArea');
                if (resultsArea) {
                    formulaExplanationEl = resultsArea.querySelector('#formulaExplanation');
                }
            }
            
            // Jika masih tidak ditemukan, coba querySelector pada document
            if (!formulaExplanationEl) {
                formulaExplanationEl = document.querySelector('#formulaExplanation');
            }
            
            // Jika masih tidak ditemukan, coba lagi setelah delay lebih lama
            if (!formulaExplanationEl) {
                setTimeout(function() {
                    formulaExplanationEl = document.getElementById('formulaExplanation') ||
                                         document.querySelector('#formulaExplanation') ||
                                         formulaExplanationSection.querySelector('#formulaExplanation');
                    if (formulaExplanationEl) {
                        displayFormulaExplanationContent(formulaExplanationEl, formulaExplanationSection, nutritionRequirement, gender, ageMonths, weight, height, activityLevel);
                    } else {
                        console.error('formulaExplanationEl still not found after second retry');
                    }
                }, 300);
                return;
            }
            
            displayFormulaExplanationContent(formulaExplanationEl, formulaExplanationSection, nutritionRequirement, gender, ageMonths, weight, height, activityLevel);
        }, 200);
    }
    
    // Helper function untuk menampilkan konten penjelasan rumus
    function displayFormulaExplanationContent(formulaExplanationEl, formulaExplanationSection, nutritionRequirement, gender, ageMonths, weight, height, activityLevel) {
        if (!formulaExplanationEl) {
            console.error('formulaExplanationEl is null');
            return;
        }
        
        const ageYears = ageMonths / 12;
        const genderText = gender === 'male' ? 'Laki-laki' : 'Perempuan';
        let explanationHTML = '';
        
        switch(nutritionRequirement.formula) {
            case 'AKG 2019 – Kemenkes RI':
                explanationHTML = `
                    <h6 class="mb-3"><strong>AKG 2019 – Kemenkes RI (Angka Kecukupan Gizi Indonesia)</strong></h6>
                    <p class="mb-3">Rumus ini menggunakan standar Angka Kecukupan Gizi yang ditetapkan oleh Kementerian Kesehatan Republik Indonesia tahun 2019. 
                    AKG 2019 disusun berdasarkan kebutuhan gizi rata-rata untuk populasi Indonesia dengan mempertimbangkan faktor usia, jenis kelamin, dan kondisi fisiologis.</p>
                    <p class="mb-2"><strong>Karakteristik:</strong></p>
                    <ul class="mb-3">
                        <li>Menggunakan nilai tetap berdasarkan kelompok usia dan jenis kelamin</li>
                        <li>Tidak memerlukan perhitungan BMR atau TEE</li>
                        <li>Nilai disesuaikan dengan kondisi dan kebutuhan gizi populasi Indonesia</li>
                        <li>Cocok untuk penggunaan praktis dalam konseling gizi</li>
                    </ul>
                `;
                break;
                
            case 'WHO/FAO Human Energy Requirements (2004–2014)':
                explanationHTML = `
                    <h6 class="mb-3"><strong>WHO/FAO Human Energy Requirements (2004–2014)</strong></h6>
                    <p class="mb-3">Rumus ini berdasarkan rekomendasi WHO dan FAO untuk kebutuhan energi manusia yang diterbitkan antara tahun 2004-2014. 
                    Menggunakan perhitungan BMR (Basal Metabolic Rate) yang disesuaikan dengan usia dan jenis kelamin, kemudian dikalikan dengan PAL (Physical Activity Level).</p>
                    <p class="mb-2"><strong>Rumus BMR untuk anak:</strong></p>
                    <ul class="mb-3">
                        <li>0-12 bulan: BMR = (weight × 0.255) - (ageYears × 0.141) - 0.533</li>
                        <li>1-2 tahun: BMR = weight × 0.249 - 0.127 (Laki-laki) atau weight × 0.244 - 0.130 (Perempuan)</li>
                        <li>2-3 tahun: BMR = weight × 0.095 + 2.110 (Laki-laki) atau weight × 0.085 + 2.033 (Perempuan)</li>
                        <li>3-5 tahun: BMR = weight × 0.094 + 2.290 (Laki-laki) atau weight × 0.092 + 2.037 (Perempuan)</li>
                    </ul>
                    <p class="mb-0"><strong>TEE = BMR × PAL</strong> (default PAL = 1.6 untuk anak aktif)</p>
                `;
                break;
                
            case 'IOM EER – Estimated Energy Requirement':
                explanationHTML = `
                    <h6 class="mb-3"><strong>IOM EER – Estimated Energy Requirement</strong></h6>
                    <p class="mb-3">Rumus ini dikembangkan oleh Institute of Medicine (IOM) untuk memperkirakan kebutuhan energi harian. 
                    EER mempertimbangkan usia, jenis kelamin, berat badan, tinggi badan, dan tingkat aktivitas fisik.</p>
                    <p class="mb-2"><strong>Rumus EER untuk anak:</strong></p>
                    <ul class="mb-3">
                        <li>0-3 bulan: EER = (89 × weight - 100) + 175</li>
                        <li>3-12 bulan: EER = (89 × weight - 100) + 20</li>
                        <li>1-3 tahun: EER = (89 × weight - 100) + 20</li>
                        <li>3-5 tahun: EER = 88.5 - (61.9 × ageYears) + PAL × (26.7 × weight + 903 × height/100) + 20 (Laki-laki)</li>
                        <li>3-5 tahun: EER = 135.3 - (30.8 × ageYears) + PAL × (10 × weight + 934 × height/100) + 20 (Perempuan)</li>
                    </ul>
                    <p class="mb-0"><strong>PAL (Physical Activity Level):</strong> ${getPALValue(activityLevel).toFixed(2)} (${activityLevel})</p>
                `;
                break;
                
            case 'RDA – Recommended Dietary Allowance (USA)':
                explanationHTML = `
                    <h6 class="mb-3"><strong>RDA – Recommended Dietary Allowance (USA)</strong></h6>
                    <p class="mb-3">RDA adalah standar kebutuhan gizi yang dikembangkan oleh Food and Nutrition Board (FNB) di Amerika Serikat. 
                    RDA mewakili tingkat asupan harian yang cukup untuk memenuhi kebutuhan nutrisi hampir semua (97-98%) individu sehat dalam kelompok usia dan jenis kelamin tertentu.</p>
                    <p class="mb-2"><strong>Karakteristik:</strong></p>
                    <ul class="mb-0">
                        <li>Berdasarkan penelitian ilmiah ekstensif</li>
                        <li>Menggunakan nilai tetap berdasarkan kelompok usia dan jenis kelamin</li>
                        <li>Diperbarui secara berkala berdasarkan penelitian terbaru</li>
                        <li>Digunakan sebagai referensi standar di banyak negara</li>
                    </ul>
                `;
                break;
                
            case 'DRI – Dietary Reference Intake':
                explanationHTML = `
                    <h6 class="mb-3"><strong>DRI – Dietary Reference Intake</strong></h6>
                    <p class="mb-3">DRI adalah sistem referensi nutrisi yang lebih komprehensif yang menggantikan RDA. 
                    DRI mencakup beberapa nilai referensi termasuk RDA, AI (Adequate Intake), UL (Tolerable Upper Intake Level), dan EAR (Estimated Average Requirement).</p>
                    <p class="mb-2"><strong>Karakteristik:</strong></p>
                    <ul class="mb-0">
                        <li>Lebih komprehensif daripada RDA</li>
                        <li>Mempertimbangkan berbagai tingkat kebutuhan individu</li>
                        <li>Menggunakan pendekatan berbasis bukti ilmiah</li>
                        <li>Diperbarui berdasarkan penelitian terkini</li>
                    </ul>
                `;
                break;
                
            case 'FAO/WHO/UNU Protein and Energy Requirements':
                explanationHTML = `
                    <h6 class="mb-3"><strong>FAO/WHO/UNU Protein and Energy Requirements</strong></h6>
                    <p class="mb-3">Rumus ini berdasarkan rekomendasi gabungan dari Food and Agriculture Organization (FAO), 
                    World Health Organization (WHO), dan United Nations University (UNU) untuk kebutuhan protein dan energi.</p>
                    <p class="mb-2"><strong>Karakteristik:</strong></p>
                    <ul class="mb-3">
                        <li>Menggunakan nilai tetap berdasarkan kelompok usia</li>
                        <li>Protein dihitung berdasarkan berat badan (g/kg BB)</li>
                        <li>Energi disesuaikan dengan kebutuhan pertumbuhan anak</li>
                        <li>Mengikuti standar internasional yang diakui secara global</li>
                    </ul>
                    <p class="mb-0"><strong>Kebutuhan Protein:</strong> 1.0-1.6 g/kg BB (tergantung usia)</p>
                `;
                break;
                
            case 'Schofield Equation (BMR anak)':
                explanationHTML = `
                    <h6 class="mb-3"><strong>Schofield Equation (BMR anak)</strong></h6>
                    <p class="mb-3">Rumus Schofield adalah salah satu rumus yang paling banyak digunakan untuk menghitung BMR. 
                    Dikembangkan berdasarkan data dari berbagai populasi dan telah divalidasi secara luas.</p>
                    <p class="mb-2"><strong>Rumus BMR (dalam MJ/hari, dikonversi ke kkal):</strong></p>
                    <ul class="mb-3">
                        <li>0-3 tahun: BMR = (0.167 × weight + 15.174 × height/100 - 617.6) / 1000 × 239 (Laki-laki)</li>
                        <li>0-3 tahun: BMR = (0.174 × weight + 5.545 × height/100 - 184.0) / 1000 × 239 (Perempuan)</li>
                        <li>3-10 tahun: BMR = (0.095 × weight + 2.110 × height/100 - 0.127) / 1000 × 239 (Laki-laki)</li>
                        <li>3-10 tahun: BMR = (0.085 × weight + 2.033 × height/100 - 0.130) / 1000 × 239 (Perempuan)</li>
                    </ul>
                    <p class="mb-0"><strong>TEE = BMR × PAL</strong> (PAL = ${getPALValue(activityLevel).toFixed(2)})</p>
                `;
                break;
                
            case 'Oxford Equation (BMR alternatif)':
                explanationHTML = `
                    <h6 class="mb-3"><strong>Oxford Equation (BMR alternatif)</strong></h6>
                    <p class="mb-3">Rumus Oxford adalah alternatif untuk menghitung BMR yang dikembangkan oleh tim peneliti dari University of Oxford. 
                    Rumus ini menggunakan pendekatan yang sedikit berbeda dari Schofield.</p>
                    <p class="mb-2"><strong>Rumus BMR (dalam MJ/hari, dikonversi ke kkal):</strong></p>
                    <ul class="mb-3">
                        <li>0-3 tahun: BMR = (0.249 × weight - 0.127) / 1000 × 239 (Laki-laki)</li>
                        <li>0-3 tahun: BMR = (0.244 × weight - 0.130) / 1000 × 239 (Perempuan)</li>
                        <li>3-10 tahun: BMR = (0.095 × weight + 2.110 × height/100 - 0.127) / 1000 × 239 (Laki-laki)</li>
                        <li>3-10 tahun: BMR = (0.085 × weight + 2.033 × height/100 - 0.130) / 1000 × 239 (Perempuan)</li>
                    </ul>
                    <p class="mb-0"><strong>TEE = BMR × PAL</strong> (PAL = ${getPALValue(activityLevel).toFixed(2)})</p>
                `;
                break;
                
            case 'WHO BMR Equation (anak 0–10 tahun)':
                explanationHTML = `
                    <h6 class="mb-3"><strong>WHO BMR Equation (anak 0–10 tahun)</strong></h6>
                    <p class="mb-3">Rumus BMR khusus untuk anak-anak yang dikembangkan oleh WHO berdasarkan penelitian ekstensif pada populasi anak.</p>
                    <p class="mb-2"><strong>Rumus BMR:</strong></p>
                    <ul class="mb-3">
                        <li>0-12 bulan: BMR = (0.255 × weight - 0.141 × ageYears - 0.533) × 1000</li>
                        <li>1-2 tahun: BMR = (0.249 × weight - 0.127) × 1000 (Laki-laki) atau (0.244 × weight - 0.130) × 1000 (Perempuan)</li>
                        <li>2-3 tahun: BMR = (0.095 × weight + 2.110) × 1000 (Laki-laki) atau (0.085 × weight + 2.033) × 1000 (Perempuan)</li>
                        <li>3-5 tahun: BMR = (0.094 × weight + 2.290) × 1000 (Laki-laki) atau (0.092 × weight + 2.037) × 1000 (Perempuan)</li>
                    </ul>
                    <p class="mb-0"><strong>TEE = BMR × PAL</strong> (PAL = ${getPALValue(activityLevel).toFixed(2)})</p>
                `;
                break;
                
            case 'PAL (Physical Activity Level – WHO)':
                explanationHTML = `
                    <h6 class="mb-3"><strong>PAL (Physical Activity Level – WHO)</strong></h6>
                    <p class="mb-3">Rumus ini menggunakan pendekatan PAL (Physical Activity Level) yang direkomendasikan oleh WHO. 
                    BMR dihitung menggunakan rumus WHO, kemudian dikalikan dengan PAL untuk mendapatkan TEE.</p>
                    <p class="mb-2"><strong>Nilai PAL berdasarkan tingkat aktivitas:</strong></p>
                    <ul class="mb-3">
                        <li>Sedentary: 1.0-1.4 (Aktivitas minimal)</li>
                        <li>Low Active: 1.4-1.6 (Aktivitas ringan)</li>
                        <li>Moderate: 1.6-1.9 (Aktivitas sedang) - <strong>Digunakan: ${getPALValue(activityLevel).toFixed(2)}</strong></li>
                        <li>High Active: 1.9-2.5 (Aktivitas tinggi)</li>
                    </ul>
                    <p class="mb-0"><strong>Rumus: TEE = BMR (WHO) × PAL</strong></p>
                `;
                break;
                
            default:
                explanationHTML = `
                    <h6 class="mb-3"><strong>${nutritionRequirement.formula}</strong></h6>
                    <p class="mb-0">${nutritionRequirement.detail}</p>
                `;
        }
        
        formulaExplanationEl.innerHTML = explanationHTML;
        formulaExplanationSection.style.display = 'block';
    }
    
    // Reset form function
    window.resetForm = function() {
        document.getElementById('toddlerCalculatorForm').reset();
        document.getElementById('resultsArea').style.display = 'none';
        document.querySelectorAll('.validation-error').forEach(el => {
            el.classList.remove('show');
        });
        document.querySelectorAll('.form-control').forEach(el => {
            el.classList.remove('is-invalid');
        });
        
        // Set default tanggal ukur ke hari ini
        const measurementDateEl = document.getElementById('measurement_date');
        if (measurementDateEl) {
            const today = new Date().toISOString().split('T')[0];
            measurementDateEl.value = today;
        }
        
        // Reset field umur
        const ageMonthsEl = document.getElementById('age_months');
        if (ageMonthsEl) {
            ageMonthsEl.value = '';
        }
        
        // Sembunyikan activity level container
        const activityLevelContainer = document.getElementById('activityLevelContainer');
        if (activityLevelContainer) {
            activityLevelContainer.style.display = 'none';
        }
        
        // Sembunyikan section kebutuhan gizi
        const nutritionSection = document.getElementById('nutritionRequirementSection');
        if (nutritionSection) {
            nutritionSection.classList.add('d-none');
            nutritionSection.style.display = 'none';
        }
        
        // Sembunyikan section penjelasan rumus
        const formulaExplanationSection = document.getElementById('formulaExplanationSection');
        if (formulaExplanationSection) {
            formulaExplanationSection.classList.add('d-none');
            formulaExplanationSection.style.display = 'none';
        }
    };
    
    // Download PDF function - bagian Pembelajaran di halaman terpisah
    window.downloadPDF = function() {
        const content = document.getElementById('printableContent');
        if (!content) {
            alert('Konten tidak ditemukan. Silakan hitung status gizi terlebih dahulu.');
            return;
        }
        
        const pembelajaranSection = content.querySelector('#pembelajaranSection') || content.querySelector('#pembelajaran')?.closest('.result-section');
        
        // Capture konten utama (tanpa Pembelajaran)
        html2canvas(content, {
            scale: 2,
            useCORS: true,
            logging: false,
            onclone: function(clonedDoc) {
                // Sembunyikan bagian Pembelajaran hanya di clone
                const clonedPembelajaran = clonedDoc.querySelector('#pembelajaranSection') || clonedDoc.querySelector('#pembelajaran')?.closest('.result-section');
                if (clonedPembelajaran) {
                    clonedPembelajaran.style.display = 'none';
                }
                
                // Sembunyikan semua button hanya di clone
                const clonedButtons = clonedDoc.querySelectorAll('button, .btn, [class*="btn"], input[type="button"], input[type="submit"]');
                clonedButtons.forEach(function(btn) {
                    btn.style.display = 'none';
                    btn.style.visibility = 'hidden';
                });
            },
            ignoreElements: function(element) {
                return element.tagName === 'BUTTON' || 
                       element.classList.contains('btn') ||
                       element.closest('button') !== null ||
                       element.closest('.btn') !== null ||
                       (element.tagName === 'INPUT' && (element.type === 'button' || element.type === 'submit'));
            }
        }).then(function(mainCanvas) {
            const { jsPDF } = window.jspdf;
            const imgWidth = 210; // A4 width in mm
            const pageHeight = 297; // A4 height in mm
            
            // Buat PDF
            const doc = new jsPDF('p', 'mm', 'a4');
            
            // Halaman 1: Konten utama (tanpa Pembelajaran)
            const mainImgData = mainCanvas.toDataURL('image/jpeg', 0.95);
            const mainImgHeight = (mainCanvas.height * imgWidth) / mainCanvas.width;
            let heightLeft = mainImgHeight;
            let position = 0;
            
            // Tambahkan gambar konten utama
            doc.addImage(mainImgData, 'JPEG', 0, position, imgWidth, mainImgHeight);
            heightLeft -= pageHeight;
            
            // Jika gambar lebih tinggi dari satu halaman, tambahkan halaman baru
            while (heightLeft >= 0) {
                position = heightLeft - mainImgHeight;
                doc.addPage();
                doc.addImage(mainImgData, 'JPEG', 0, position, imgWidth, mainImgHeight);
                heightLeft -= pageHeight;
            }
            
            // Halaman terpisah: Bagian Pembelajaran (jika ada)
            if (pembelajaranSection && pembelajaranSection.style.display !== 'none') {
                // Capture hanya bagian Pembelajaran
                html2canvas(pembelajaranSection, {
                    scale: 2,
                    useCORS: true,
                    logging: false,
                    onclone: function(clonedDoc) {
                        // Sembunyikan button jika ada
                        const clonedButtons = clonedDoc.querySelectorAll('button, .btn, [class*="btn"], input[type="button"], input[type="submit"]');
                        clonedButtons.forEach(function(btn) {
                            btn.style.display = 'none';
                            btn.style.visibility = 'hidden';
                        });
                    }
                }).then(function(pembelajaranCanvas) {
                    // Tambahkan halaman baru untuk Pembelajaran
                    doc.addPage();
                    
                    const pembelajaranImgData = pembelajaranCanvas.toDataURL('image/jpeg', 0.95);
                    const pembelajaranImgHeight = (pembelajaranCanvas.height * imgWidth) / pembelajaranCanvas.width;
                    let pembelajaranHeightLeft = pembelajaranImgHeight;
                    let pembelajaranPosition = 0;
                    
                    // Tambahkan gambar Pembelajaran
                    doc.addImage(pembelajaranImgData, 'JPEG', 0, pembelajaranPosition, imgWidth, pembelajaranImgHeight);
                    pembelajaranHeightLeft -= pageHeight;
                    
                    // Jika gambar Pembelajaran lebih tinggi dari satu halaman, tambahkan halaman baru
                    while (pembelajaranHeightLeft >= 0) {
                        pembelajaranPosition = pembelajaranHeightLeft - pembelajaranImgHeight;
                        doc.addPage();
                        doc.addImage(pembelajaranImgData, 'JPEG', 0, pembelajaranPosition, imgWidth, pembelajaranImgHeight);
                        pembelajaranHeightLeft -= pageHeight;
                    }
                    
                    // Simpan PDF
                    doc.save('status-gizi-balita.pdf');
                }).catch(function(error) {
                    console.error('Error capturing Pembelajaran:', error);
                    // Jika error capture Pembelajaran, tetap simpan PDF tanpa Pembelajaran
                    doc.save('status-gizi-balita.pdf');
                });
            } else {
                // Jika tidak ada Pembelajaran, langsung simpan PDF
                doc.save('status-gizi-balita.pdf');
            }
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
            alert('Konten tidak ditemukan. Silakan hitung status gizi terlebih dahulu.');
            return;
        }
        
        // JANGAN sembunyikan di DOM asli, hanya di clone untuk html2canvas
        // Gunakan onclone callback untuk menyembunyikan elemen hanya di canvas
        
        // Langsung jalankan html2canvas tanpa menyembunyikan di DOM asli
        html2canvas(content, {
            scale: 2,
            useCORS: true,
            logging: false,
            onclone: function(clonedDoc) {
                // Sembunyikan bagian Pembelajaran hanya di clone
                const clonedPembelajaran = clonedDoc.querySelector('#pembelajaranSection') || clonedDoc.querySelector('#pembelajaran')?.closest('.result-section');
                if (clonedPembelajaran) {
                    clonedPembelajaran.style.display = 'none';
                }
                
                // Sembunyikan semua elemen dengan class no-print-png hanya di clone
                const clonedNoPrintElements = clonedDoc.querySelectorAll('.no-print-png');
                clonedNoPrintElements.forEach(function(el) {
                    el.style.display = 'none';
                });
                
                // Sembunyikan semua button hanya di clone
                const clonedButtons = clonedDoc.querySelectorAll('button, .btn, [class*="btn"], input[type="button"], input[type="submit"]');
                clonedButtons.forEach(function(btn) {
                    btn.style.display = 'none';
                    btn.style.visibility = 'hidden';
                });
            },
            ignoreElements: function(element) {
                // Abaikan semua button dan elemen dengan class btn
                return element.tagName === 'BUTTON' || 
                       element.classList.contains('btn') ||
                       element.closest('button') !== null ||
                       element.closest('.btn') !== null ||
                       (element.tagName === 'INPUT' && (element.type === 'button' || element.type === 'submit'));
            }
        }).then(function(canvas) {
            const imgData = canvas.toDataURL('image/png');
            const link = document.createElement('a');
            link.download = 'status-gizi-balita.png';
            link.href = imgData;
            link.click();
        }).catch(function(error) {
            console.error('Error generating PNG:', error);
            alert('Terjadi kesalahan saat membuat PNG. Silakan coba lagi.');
        });
    };
    
}); // End of DOMContentLoaded


