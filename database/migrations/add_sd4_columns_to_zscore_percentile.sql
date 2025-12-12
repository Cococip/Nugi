-- Menambahkan kolom SD4neg dan SD4 untuk Z-score expanded tables
ALTER TABLE growth_reference_zscore_percentile 
ADD COLUMN IF NOT EXISTS sd4neg DECIMAL(10, 2) NULL COMMENT 'Z-score -4 SD' AFTER sd3neg,
ADD COLUMN IF NOT EXISTS sd4 DECIMAL(10, 2) NULL COMMENT 'Z-score +4 SD' AFTER sd3;



