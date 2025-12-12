-- Table: nutrition_presets
-- Untuk menyimpan preset kebutuhan gizi yang dapat dikelola admin

CREATE TABLE IF NOT EXISTS nutrition_presets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(100) UNIQUE NOT NULL COMMENT 'Kode preset (umum, balita, diabetes, dll)',
    name VARCHAR(255) NOT NULL COMMENT 'Nama preset untuk ditampilkan',
    description TEXT NULL COMMENT 'Deskripsi preset',
    
    -- Makronutrien
    energy_kcal DECIMAL(10,2) DEFAULT 0,
    protein_g DECIMAL(10,2) DEFAULT 0,
    fat_g DECIMAL(10,2) DEFAULT 0,
    carbohydrate_g DECIMAL(10,2) DEFAULT 0,
    fiber_g DECIMAL(10,2) DEFAULT 0,
    sugar_g DECIMAL(10,2) DEFAULT 0,
    moisture_g DECIMAL(10,2) DEFAULT 0,
    ash_g DECIMAL(10,2) DEFAULT 0,
    energy_kj DECIMAL(10,2) DEFAULT 0,
    
    -- Vitamin
    vit_a_mcg DECIMAL(10,2) DEFAULT 0,
    retinol_mcg DECIMAL(10,2) DEFAULT 0,
    beta_carotene_mcg DECIMAL(10,2) DEFAULT 0,
    total_carotene_mcg DECIMAL(10,2) DEFAULT 0,
    vit_b1_mg DECIMAL(10,3) DEFAULT 0,
    vit_b2_mg DECIMAL(10,3) DEFAULT 0,
    vit_b3_mg DECIMAL(10,3) DEFAULT 0,
    vit_b5_mg DECIMAL(10,3) DEFAULT 0,
    vit_b6_mg DECIMAL(10,3) DEFAULT 0,
    vit_b9_mcg DECIMAL(10,2) DEFAULT 0,
    vit_b12_mcg DECIMAL(10,2) DEFAULT 0,
    vit_c_mg DECIMAL(10,2) DEFAULT 0,
    vit_d_mcg DECIMAL(10,2) DEFAULT 0,
    vit_e_mg DECIMAL(10,2) DEFAULT 0,
    vit_k_mcg DECIMAL(10,2) DEFAULT 0,
    
    -- Mineral
    calcium_mg DECIMAL(10,2) DEFAULT 0,
    iron_mg DECIMAL(10,2) DEFAULT 0,
    zinc_mg DECIMAL(10,2) DEFAULT 0,
    magnesium_mg DECIMAL(10,2) DEFAULT 0,
    phosphorus_mg DECIMAL(10,2) DEFAULT 0,
    potassium_mg DECIMAL(10,2) DEFAULT 0,
    sodium_mg DECIMAL(10,2) DEFAULT 0,
    copper_mg DECIMAL(10,2) DEFAULT 0,
    iodine_mcg DECIMAL(10,2) DEFAULT 0,
    selenium_mcg DECIMAL(10,2) DEFAULT 0,
    
    is_active BOOLEAN DEFAULT TRUE COMMENT 'Status aktif preset',
    sort_order INT DEFAULT 0 COMMENT 'Urutan tampil di dropdown',
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_code (code),
    INDEX idx_active (is_active),
    INDEX idx_sort (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;








