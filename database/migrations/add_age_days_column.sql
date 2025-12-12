-- Menambahkan kolom age_days untuk mendukung data harian (0-30 hari)
ALTER TABLE growth_reference_lms 
ADD COLUMN IF NOT EXISTS age_days INT DEFAULT 0 COMMENT 'Usia dalam hari (0-30) untuk data harian' AFTER age_months;

-- Update unique key untuk include age_days
ALTER TABLE growth_reference_lms 
DROP INDEX IF EXISTS unique_reference;

ALTER TABLE growth_reference_lms 
ADD UNIQUE KEY unique_reference (reference_type, indicator_type, gender, age_years, age_months, age_days);

-- Update age_years untuk allow 0
ALTER TABLE growth_reference_lms 
MODIFY COLUMN age_years INT DEFAULT 0 COMMENT 'Usia dalam tahun (0-19)';


