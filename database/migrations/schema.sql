-- Nutrition Analysis Pro - Database Schema
-- Database: nutrition_analysis_pro

CREATE DATABASE IF NOT EXISTS nutrition_analysis_pro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nutrition_analysis_pro;

-- Table: users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    api_token VARCHAR(255) UNIQUE NULL,
    api_token_expires_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_api_token (api_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: food_sources
CREATE TABLE IF NOT EXISTS food_sources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default food sources
INSERT INTO food_sources (name, code, description) VALUES
('DKBM/DKP Indonesia', 'DKBM', 'Database Komposisi Bahan Makanan Indonesia'),
('USDA FoodData Central', 'USDA', 'USDA FoodData Central Database'),
('NutriSurvey', 'NS', 'NutriSurvey Database'),
('Custom User Input', 'CUSTOM', 'Input manual dari pengguna');

-- Table: foods
CREATE TABLE IF NOT EXISTS foods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    food_code VARCHAR(100) UNIQUE NOT NULL,
    name_id VARCHAR(255) NOT NULL,
    name_en VARCHAR(255),
    food_source_id INT NOT NULL,
    yield_factor DECIMAL(5,3) DEFAULT 1.000 COMMENT 'Faktor masak/olahan (BDD/100)',
    
    -- Makronutrien per 100g
    energy_kcal DECIMAL(10,2) DEFAULT 0,
    energy_kj DECIMAL(10,2) DEFAULT 0 COMMENT 'Energi dalam kJ (untuk FSANZ)',
    moisture_g DECIMAL(10,2) DEFAULT 0 COMMENT 'Air/Moisture (g)',
    protein_g DECIMAL(10,2) DEFAULT 0,
    fat_g DECIMAL(10,2) DEFAULT 0,
    carbohydrate_g DECIMAL(10,2) DEFAULT 0,
    fiber_g DECIMAL(10,2) DEFAULT 0,
    sugar_g DECIMAL(10,2) DEFAULT 0,
    ash_g DECIMAL(10,2) DEFAULT 0 COMMENT 'Abu/Ash (g)',
    
    -- Vitamin (per 100g) - dalam berbagai unit
    vit_a_mcg DECIMAL(10,2) DEFAULT 0 COMMENT 'mcg RAE',
    retinol_mcg DECIMAL(10,2) DEFAULT 0 COMMENT 'Retinol (mcg)',
    beta_carotene_mcg DECIMAL(10,2) DEFAULT 0 COMMENT 'Beta-carotene (mcg)',
    total_carotene_mcg DECIMAL(10,2) DEFAULT 0 COMMENT 'Karoten Total (mcg)',
    vit_b1_mg DECIMAL(10,3) DEFAULT 0 COMMENT 'mg Thiamine',
    vit_b2_mg DECIMAL(10,3) DEFAULT 0 COMMENT 'mg Riboflavin',
    vit_b3_mg DECIMAL(10,3) DEFAULT 0 COMMENT 'mg Niacin',
    vit_c_mg DECIMAL(10,2) DEFAULT 0,
    -- Vitamin tambahan (opsional, untuk FSANZ)
    vit_b5_mg DECIMAL(10,3) DEFAULT 0 COMMENT 'mg Pantothenic Acid',
    vit_b6_mg DECIMAL(10,3) DEFAULT 0 COMMENT 'mg Pyridoxine',
    vit_b9_mcg DECIMAL(10,2) DEFAULT 0 COMMENT 'mcg Folate',
    vit_b12_mcg DECIMAL(10,2) DEFAULT 0 COMMENT 'mcg Cobalamin',
    vit_d_mcg DECIMAL(10,2) DEFAULT 0 COMMENT 'mcg Cholecalciferol',
    vit_e_mg DECIMAL(10,2) DEFAULT 0 COMMENT 'mg Alpha-tocopherol',
    vit_k_mcg DECIMAL(10,2) DEFAULT 0 COMMENT 'mcg Phylloquinone',
    
    -- Mineral (per 100g)
    calcium_mg DECIMAL(10,2) DEFAULT 0,
    phosphorus_mg DECIMAL(10,2) DEFAULT 0,
    iron_mg DECIMAL(10,2) DEFAULT 0,
    sodium_mg DECIMAL(10,2) DEFAULT 0,
    potassium_mg DECIMAL(10,2) DEFAULT 0,
    copper_mg DECIMAL(10,2) DEFAULT 0 COMMENT 'Tembaga/Copper (mg)',
    zinc_mg DECIMAL(10,2) DEFAULT 0,
    -- Mineral tambahan (opsional, untuk FSANZ)
    magnesium_mg DECIMAL(10,2) DEFAULT 0,
    iodine_mcg DECIMAL(10,2) DEFAULT 0,
    selenium_mcg DECIMAL(10,2) DEFAULT 0,
    
    -- Asam Lemak
    omega3_g DECIMAL(10,3) DEFAULT 0,
    omega6_g DECIMAL(10,3) DEFAULT 0,
    mufa_g DECIMAL(10,3) DEFAULT 0 COMMENT 'Monounsaturated',
    pufa_g DECIMAL(10,3) DEFAULT 0 COMMENT 'Polyunsaturated',
    trans_fat_g DECIMAL(10,3) DEFAULT 0,
    saturated_fat_g DECIMAL(10,3) DEFAULT 0,
    
    -- Status verifikasi
    is_verified BOOLEAN DEFAULT FALSE,
    verified_by INT NULL,
    verified_at DATETIME NULL,
    
    -- Metadata
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (food_source_id) REFERENCES food_sources(id),
    FOREIGN KEY (verified_by) REFERENCES users(id),
    FOREIGN KEY (created_by) REFERENCES users(id),
    INDEX idx_food_code (food_code),
    INDEX idx_name (name_id),
    INDEX idx_verified (is_verified)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: recipes
CREATE TABLE IF NOT EXISTS recipes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    servings INT DEFAULT 1,
    instructions TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: recipe_ingredients
CREATE TABLE IF NOT EXISTS recipe_ingredients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipe_id INT NOT NULL,
    food_id INT NOT NULL,
    amount_g DECIMAL(10,2) NOT NULL COMMENT 'Jumlah dalam gram',
    notes VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE,
    FOREIGN KEY (food_id) REFERENCES foods(id),
    INDEX idx_recipe (recipe_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: meal_plans
CREATE TABLE IF NOT EXISTS meal_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    plan_type ENUM('daily', 'weekly', 'monthly') DEFAULT 'daily',
    start_date DATE NOT NULL,
    end_date DATE,
    patient_type VARCHAR(100) NULL COMMENT 'Diabetes, CKD, dll',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_dates (start_date, end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: meal_plan_items
CREATE TABLE IF NOT EXISTS meal_plan_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    meal_plan_id INT NOT NULL,
    meal_type ENUM('breakfast', 'lunch', 'dinner', 'snack', 'other') DEFAULT 'other',
    meal_date DATE NOT NULL,
    recipe_id INT NULL,
    food_id INT NULL,
    amount_g DECIMAL(10,2) NOT NULL,
    notes VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (meal_plan_id) REFERENCES meal_plans(id) ON DELETE CASCADE,
    FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE SET NULL,
    FOREIGN KEY (food_id) REFERENCES foods(id) ON DELETE SET NULL,
    INDEX idx_meal_plan (meal_plan_id),
    INDEX idx_date (meal_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: api_logs
CREATE TABLE IF NOT EXISTS api_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    endpoint VARCHAR(255) NOT NULL,
    method VARCHAR(10) NOT NULL,
    ip_address VARCHAR(45),
    request_data TEXT,
    response_status INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_date (user_id, created_at),
    INDEX idx_endpoint (endpoint)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: exports
CREATE TABLE IF NOT EXISTS exports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    export_type ENUM('recipe', 'meal_plan', 'food') NOT NULL,
    entity_id INT NOT NULL,
    file_format ENUM('pdf', 'excel', 'json') NOT NULL,
    file_path VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default admin user (password: admin123 - HASH)
-- Password hash untuk 'admin123' menggunakan password_hash()
INSERT INTO users (username, email, password, full_name, role) VALUES
('admin', 'admin@nutritionpro.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin'),
('demo', 'demo@nutritionpro.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Demo User', 'user');

