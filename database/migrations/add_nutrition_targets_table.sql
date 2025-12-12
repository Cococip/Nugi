-- Table: nutrition_targets
-- Untuk menyimpan target kebutuhan gizi per user atau per resep/meal plan

CREATE TABLE IF NOT EXISTS nutrition_targets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(255) NOT NULL COMMENT 'Nama target (default, balita, diabetes, dll)',
    target_type ENUM('preset', 'custom') DEFAULT 'preset' COMMENT 'Preset atau custom manual',
    preset_name VARCHAR(100) NULL COMMENT 'Nama preset (umum, balita, diabetes, ckd, dll)',
    
    -- Makronutrien
    energy_kcal DECIMAL(10,2) DEFAULT 0,
    protein_g DECIMAL(10,2) DEFAULT 0,
    fat_g DECIMAL(10,2) DEFAULT 0,
    carbohydrate_g DECIMAL(10,2) DEFAULT 0,
    fiber_g DECIMAL(10,2) DEFAULT 0,
    
    -- Vitamin
    vit_a_mcg DECIMAL(10,2) DEFAULT 0,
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
    
    is_default BOOLEAN DEFAULT FALSE COMMENT 'Target default user',
    is_active BOOLEAN DEFAULT TRUE,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_default (user_id, is_default)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;









