-- Table untuk menyimpan request penambahan makanan dari user
CREATE TABLE IF NOT EXISTS food_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    food_code VARCHAR(100) NOT NULL,
    name_id VARCHAR(255) NOT NULL,
    name_en VARCHAR(255),
    food_source_id INT NOT NULL,
    source_reference VARCHAR(500) NOT NULL COMMENT 'Sumber/referensi wajib dicantumkan',
    yield_factor DECIMAL(5,2) DEFAULT 1.00,
    
    -- Makronutrien per 100g
    energy_kcal DECIMAL(10,2) DEFAULT 0,
    protein_g DECIMAL(10,2) DEFAULT 0,
    fat_g DECIMAL(10,2) DEFAULT 0,
    carbohydrate_g DECIMAL(10,2) DEFAULT 0,
    fiber_g DECIMAL(10,2) DEFAULT 0,
    sugar_g DECIMAL(10,2) DEFAULT 0,
    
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
    iron_mg DECIMAL(10,2) DEFAULT 0,
    zinc_mg DECIMAL(10,2) DEFAULT 0,
    calcium_mg DECIMAL(10,2) DEFAULT 0,
    sodium_mg DECIMAL(10,2) DEFAULT 0,
    potassium_mg DECIMAL(10,2) DEFAULT 0,
    magnesium_mg DECIMAL(10,2) DEFAULT 0,
    phosphorus_mg DECIMAL(10,2) DEFAULT 0,
    iodine_mcg DECIMAL(10,2) DEFAULT 0,
    selenium_mcg DECIMAL(10,2) DEFAULT 0,
    
    -- Asam Lemak
    omega3_g DECIMAL(10,3) DEFAULT 0,
    omega6_g DECIMAL(10,3) DEFAULT 0,
    mufa_g DECIMAL(10,3) DEFAULT 0,
    pufa_g DECIMAL(10,3) DEFAULT 0,
    trans_fat_g DECIMAL(10,3) DEFAULT 0,
    saturated_fat_g DECIMAL(10,3) DEFAULT 0,
    
    -- Status
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    admin_notes TEXT COMMENT 'Catatan dari admin',
    reviewed_by INT NULL,
    reviewed_at DATETIME NULL,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (food_source_id) REFERENCES food_sources(id),
    FOREIGN KEY (reviewed_by) REFERENCES users(id),
    INDEX idx_user (user_id),
    INDEX idx_status (status),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;









