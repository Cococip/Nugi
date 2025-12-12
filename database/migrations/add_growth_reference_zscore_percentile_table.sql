-- Table untuk menyimpan data Z-score dan Percentil untuk Growth Reference
-- Mendukung WHO Growth Reference untuk balita 0-5 tahun

CREATE TABLE IF NOT EXISTS growth_reference_zscore_percentile (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reference_type ENUM('WHO', 'PERMENKES') NOT NULL COMMENT 'Jenis standar referensi',
    indicator_type ENUM('BB/U', 'TB/U', 'IMT/U', 'BB/PB') NOT NULL COMMENT 'Jenis indikator',
    gender ENUM('male', 'female') NOT NULL COMMENT 'Jenis kelamin',
    age_years INT DEFAULT 0 COMMENT 'Usia dalam tahun (0-19)',
    age_months INT DEFAULT 0 COMMENT 'Usia dalam bulan (0-59) untuk data bulanan',
    age_days INT DEFAULT 0 COMMENT 'Usia dalam hari (0-91) untuk data harian/mingguan',
    age_weeks INT DEFAULT 0 COMMENT 'Usia dalam minggu (0-13) untuk data mingguan',
    
    -- Z-score values (SD)
    sd4neg DECIMAL(10, 2) NULL COMMENT 'Z-score -4 SD',
    sd3neg DECIMAL(10, 2) NULL COMMENT 'Z-score -3 SD',
    sd2neg DECIMAL(10, 2) NULL COMMENT 'Z-score -2 SD',
    sd1neg DECIMAL(10, 2) NULL COMMENT 'Z-score -1 SD',
    sd0 DECIMAL(10, 2) NULL COMMENT 'Z-score 0 SD (Median)',
    sd1 DECIMAL(10, 2) NULL COMMENT 'Z-score +1 SD',
    sd2 DECIMAL(10, 2) NULL COMMENT 'Z-score +2 SD',
    sd3 DECIMAL(10, 2) NULL COMMENT 'Z-score +3 SD',
    sd4 DECIMAL(10, 2) NULL COMMENT 'Z-score +4 SD',
    
    -- Percentile values
    p01 DECIMAL(10, 2) NULL COMMENT 'Percentile 0.1',
    p1 DECIMAL(10, 2) NULL COMMENT 'Percentile 1',
    p3 DECIMAL(10, 2) NULL COMMENT 'Percentile 3',
    p5 DECIMAL(10, 2) NULL COMMENT 'Percentile 5',
    p10 DECIMAL(10, 2) NULL COMMENT 'Percentile 10',
    p15 DECIMAL(10, 2) NULL COMMENT 'Percentile 15',
    p25 DECIMAL(10, 2) NULL COMMENT 'Percentile 25',
    p50 DECIMAL(10, 2) NULL COMMENT 'Percentile 50 (Median)',
    p75 DECIMAL(10, 2) NULL COMMENT 'Percentile 75',
    p85 DECIMAL(10, 2) NULL COMMENT 'Percentile 85',
    p90 DECIMAL(10, 2) NULL COMMENT 'Percentile 90',
    p95 DECIMAL(10, 2) NULL COMMENT 'Percentile 95',
    p97 DECIMAL(10, 2) NULL COMMENT 'Percentile 97',
    p99 DECIMAL(10, 2) NULL COMMENT 'Percentile 99',
    p999 DECIMAL(10, 2) NULL COMMENT 'Percentile 99.9',
    
    notes TEXT NULL COMMENT 'Catatan tambahan',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    UNIQUE KEY unique_reference (reference_type, indicator_type, gender, age_years, age_months, age_days, age_weeks),
    INDEX idx_reference_type (reference_type),
    INDEX idx_indicator (indicator_type),
    INDEX idx_gender (gender),
    INDEX idx_age (age_years, age_months, age_days, age_weeks),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Tabel Z-score dan Percentil untuk Growth Reference (WHO dan Permenkes)';

