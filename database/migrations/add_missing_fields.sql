-- Script untuk menambahkan field yang hilang sesuai TKPI dan FSANZ
-- Field yang perlu ditambahkan:
-- - moisture_g (AIR untuk TKPI, Moisture untuk FSANZ)
-- - ash_g (ABU untuk TKPI, Ash untuk FSANZ)
-- - copper_mg (TEMBAGA untuk TKPI, Copper untuk FSANZ)
-- - retinol_mcg (RETINOL untuk TKPI dan FSANZ)
-- - beta_carotene_mcg (B-KAR untuk TKPI, Beta-carotene untuk FSANZ)
-- - total_carotene_mcg (KAR-TOTAL untuk TKPI)
-- - energy_kj (untuk FSANZ)

-- Tambahkan field jika belum ada
ALTER TABLE foods 
ADD COLUMN IF NOT EXISTS moisture_g DECIMAL(10,2) DEFAULT 0 COMMENT 'Air/Moisture (g)',
ADD COLUMN IF NOT EXISTS ash_g DECIMAL(10,2) DEFAULT 0 COMMENT 'Abu/Ash (g)',
ADD COLUMN IF NOT EXISTS copper_mg DECIMAL(10,2) DEFAULT 0 COMMENT 'Tembaga/Copper (mg)',
ADD COLUMN IF NOT EXISTS retinol_mcg DECIMAL(10,2) DEFAULT 0 COMMENT 'Retinol (mcg)',
ADD COLUMN IF NOT EXISTS beta_carotene_mcg DECIMAL(10,2) DEFAULT 0 COMMENT 'Beta-carotene (mcg)',
ADD COLUMN IF NOT EXISTS total_carotene_mcg DECIMAL(10,2) DEFAULT 0 COMMENT 'Karoten Total (mcg)',
ADD COLUMN IF NOT EXISTS energy_kj DECIMAL(10,2) DEFAULT 0 COMMENT 'Energi dalam kJ (untuk FSANZ)';









