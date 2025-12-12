-- Table untuk menyimpan target nutrisi custom per resep
-- Menyimpan target nutrisi yang diinput manual oleh user untuk setiap resep
CREATE TABLE IF NOT EXISTS recipe_nutrition_targets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipe_id INT NOT NULL,
    user_id INT NOT NULL,
    
    -- Makronutrien
    energy_kcal DECIMAL(10,2) DEFAULT NULL,
    protein_g DECIMAL(10,2) DEFAULT NULL,
    fat_g DECIMAL(10,2) DEFAULT NULL,
    carbohydrate_g DECIMAL(10,2) DEFAULT NULL,
    fiber_g DECIMAL(10,2) DEFAULT NULL,
    moisture_g DECIMAL(10,2) DEFAULT NULL,
    ash_g DECIMAL(10,2) DEFAULT NULL,
    
    -- Vitamin
    retinol_mcg DECIMAL(10,2) DEFAULT NULL,
    vit_c_mg DECIMAL(10,2) DEFAULT NULL,
    beta_carotene_mcg DECIMAL(10,2) DEFAULT NULL,
    total_carotene_mcg DECIMAL(10,2) DEFAULT NULL,
    vit_b1_mg DECIMAL(10,3) DEFAULT NULL,
    vit_b2_mg DECIMAL(10,3) DEFAULT NULL,
    vit_b3_mg DECIMAL(10,3) DEFAULT NULL,
    
    -- Mineral
    iron_mg DECIMAL(10,2) DEFAULT NULL,
    phosphorus_mg DECIMAL(10,2) DEFAULT NULL,
    copper_mg DECIMAL(10,2) DEFAULT NULL,
    sodium_mg DECIMAL(10,2) DEFAULT NULL,
    sodium_g DECIMAL(10,2) DEFAULT NULL COMMENT 'Sodium dalam gram (alternatif)',
    zinc_mg DECIMAL(10,2) DEFAULT NULL,
    
    -- Target harga
    target_price DECIMAL(10,2) DEFAULT NULL COMMENT 'Target harga resep dalam Rupiah',
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_recipe_target (recipe_id),
    INDEX idx_recipe (recipe_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;




