-- Table untuk menyimpan parameter LMS (Lambda, Mu, Sigma) untuk Growth Reference
-- Mendukung WHO Growth Reference dan Permenkes Nomor 2 Tahun 2020

CREATE TABLE IF NOT EXISTS growth_reference_lms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reference_type ENUM('WHO', 'PERMENKES') NOT NULL COMMENT 'Jenis standar referensi',
    indicator_type ENUM('BB/U', 'TB/U', 'IMT/U') NOT NULL COMMENT 'Jenis indikator',
    gender ENUM('male', 'female') NOT NULL COMMENT 'Jenis kelamin',
    age_years INT DEFAULT 0 COMMENT 'Usia dalam tahun (0-19)',
    age_months INT DEFAULT 0 COMMENT 'Usia dalam bulan (0-59) untuk data bulanan',
    age_days INT DEFAULT 0 COMMENT 'Usia dalam hari (0-30) untuk data harian',
    lambda_l DECIMAL(10, 6) NOT NULL COMMENT 'Parameter Lambda (L)',
    mu_m DECIMAL(10, 4) NOT NULL COMMENT 'Parameter Mu/Median (M)',
    sigma_s DECIMAL(10, 6) NOT NULL COMMENT 'Parameter Sigma (S)',
    notes TEXT NULL COMMENT 'Catatan tambahan',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    UNIQUE KEY unique_reference (reference_type, indicator_type, gender, age_years, age_months, age_days),
    INDEX idx_reference_type (reference_type),
    INDEX idx_indicator (indicator_type),
    INDEX idx_gender (gender),
    INDEX idx_age (age_years, age_months),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Tabel parameter LMS untuk Growth Reference (WHO dan Permenkes)';

