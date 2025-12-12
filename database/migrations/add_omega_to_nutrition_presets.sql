-- Add omega3_g and omega6_g columns to nutrition_presets table
ALTER TABLE nutrition_presets 
ADD COLUMN IF NOT EXISTS omega3_g DECIMAL(10,3) DEFAULT 0 COMMENT 'Omega-3 Fatty Acids (g)',
ADD COLUMN IF NOT EXISTS omega6_g DECIMAL(10,3) DEFAULT 0 COMMENT 'Omega-6 Fatty Acids (g)';








