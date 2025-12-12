<?php
// Helper Functions
require_once __DIR__ . '/../config/config.php';

// Sanitize input
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

// Generate slug from text
function generateSlug($text, $user_id = null) {
    // Convert to lowercase
    $text = mb_strtolower($text, 'UTF-8');
    
    // Replace spaces and special characters with hyphens
    $text = preg_replace('/[^\p{L}\p{N}\s-]/u', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    $text = trim($text, '-');
    
    // Remove multiple hyphens
    $text = preg_replace('/-+/', '-', $text);
    
    // If empty, use default
    if (empty($text)) {
        $text = 'resep';
    }
    
    // Make unique per user if user_id provided
    if ($user_id !== null) {
        $db = Database::getInstance()->getConnection();
        
        // Check if slug column exists
        $checkColumn = $db->query("SHOW COLUMNS FROM recipes LIKE 'slug'");
        if ($checkColumn->rowCount() == 0) {
            // Slug column doesn't exist yet, just return the text
            return $text;
        }
        
        $base_slug = $text;
        $slug = $base_slug;
        $counter = 1;
        
        // Check if slug exists for this user
        while (true) {
            $stmt = $db->prepare("SELECT id FROM recipes WHERE slug = ? AND user_id = ?");
            $stmt->execute([$slug, $user_id]);
            if (!$stmt->fetch()) {
                break; // Slug is unique
            }
            $slug = $base_slug . '-' . $counter;
            $counter++;
        }
        
        return $slug;
    }
    
    return $text;
}

// Get recipe by slug
function getRecipeBySlug($slug, $user_id) {
    $db = Database::getInstance()->getConnection();
    
    // Check if slug column exists
    try {
        $checkColumn = $db->query("SHOW COLUMNS FROM recipes LIKE 'slug'");
        if ($checkColumn->rowCount() == 0) {
            // Slug column doesn't exist yet, return null
            return null;
        }
    } catch (PDOException $e) {
        // If error checking column, assume it doesn't exist
        return null;
    }
    
    try {
        $stmt = $db->prepare("SELECT * FROM recipes WHERE slug = ? AND user_id = ?");
        $stmt->execute([$slug, $user_id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        // If column doesn't exist, return null
        return null;
    }
}

// Get ID from clean URL or query string
function getUrlId($param_name = 'id') {
    // First try query string (backward compatibility)
    if (isset($_GET[$param_name]) && $_GET[$param_name] !== '') {
        return (int)$_GET[$param_name];
    }
    
    // Try to get from REQUEST_URI (clean URL)
    $request_uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
    
    // Remove query string if exists
    $request_uri = strtok($request_uri, '?');
    
    // Remove base path if exists (e.g., /gizipro/)
    $base_path = str_replace($_SERVER['DOCUMENT_ROOT'], '', dirname($_SERVER['SCRIPT_FILENAME']));
    $base_path = str_replace('\\', '/', $base_path);
    if ($base_path !== '/' && strpos($request_uri, $base_path) === 0) {
        $request_uri = substr($request_uri, strlen($base_path));
    }
    
    // Ensure request_uri starts with /
    if (substr($request_uri, 0, 1) !== '/') {
        $request_uri = '/' . $request_uri;
    }
    
    // Patterns for different pages
    $patterns = [
        'id' => [
            '/recipes\/view\/(\d+)/',
            '/recipes\/edit\/(\d+)/',
            '/recipes\/export\/(\d+)/',
            '/recipes\/export-ingredients\/(\d+)/'
        ],
        'recipe_id' => [
            '/recipes\/large-portion\/(\d+)/'
        ]
    ];
    
    if (isset($patterns[$param_name])) {
        foreach ($patterns[$param_name] as $pattern) {
            if (preg_match($pattern, $request_uri, $matches)) {
                return (int)$matches[1];
            }
        }
    }
    
    return 0;
}

// Get format from clean URL or query string
function getUrlFormat($default = 'json') {
    // First try query string
    if (isset($_GET['format']) && $_GET['format'] !== '') {
        return sanitize($_GET['format']);
    }
    
    // Try to get from REQUEST_URI (clean URL)
    $request_uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
    $request_uri = strtok($request_uri, '?');
    
    // Remove base path if exists
    $base_path = str_replace($_SERVER['DOCUMENT_ROOT'], '', dirname($_SERVER['SCRIPT_FILENAME']));
    $base_path = str_replace('\\', '/', $base_path);
    if ($base_path !== '/' && strpos($request_uri, $base_path) === 0) {
        $request_uri = substr($request_uri, strlen($base_path));
    }
    
    // Ensure request_uri starts with /
    if (substr($request_uri, 0, 1) !== '/') {
        $request_uri = '/' . $request_uri;
    }
    
    // Pattern: /recipes/export/7/excel or /recipes/export-ingredients/7/excel
    if (preg_match('#/recipes/(export|export-ingredients)/(\d+)/([a-z]+)#', $request_uri, $matches)) {
        return sanitize($matches[3]);
    }
    
    return $default;
}

// Format number
function formatNumber($number, $decimals = 2) {
    return number_format($number, $decimals, ',', '.');
}

// Get food source name
function getFoodSourceName($source_id) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT name FROM food_sources WHERE id = ?");
    $stmt->execute([$source_id]);
    $result = $stmt->fetch();
    return $result ? $result['name'] : 'Unknown';
}

// Calculate recipe nutrition
function calculateRecipeNutrition($recipe_id, $user_id = null) {
    $db = Database::getInstance()->getConnection();
    
    // Verify recipe belongs to user if user_id provided
    if ($user_id !== null) {
        $verifyStmt = $db->prepare("SELECT id FROM recipes WHERE id = ? AND user_id = ?");
        $verifyStmt->execute([$recipe_id, $user_id]);
        if (!$verifyStmt->fetch()) {
            return []; // Return empty if recipe doesn't belong to user
        }
    }
    
    $stmt = $db->prepare("
        SELECT 
            ri.amount_g,
            f.*
        FROM recipe_ingredients ri
        JOIN foods f ON ri.food_id = f.id
        WHERE ri.recipe_id = ?
    ");
    $stmt->execute([$recipe_id]);
    $ingredients = $stmt->fetchAll();
    
    $total = [
        'energy_kcal' => 0, 'energy_kj' => 0, 'protein_g' => 0, 'fat_g' => 0, 'carbohydrate_g' => 0,
        'fiber_g' => 0, 'sugar_g' => 0, 'moisture_g' => 0, 'ash_g' => 0,
        'vit_a_mcg' => 0, 'retinol_mcg' => 0, 'beta_carotene_mcg' => 0, 'total_carotene_mcg' => 0,
        'vit_b1_mg' => 0, 'vit_b2_mg' => 0, 'vit_b3_mg' => 0,
        'vit_b5_mg' => 0, 'vit_b6_mg' => 0, 'vit_b9_mcg' => 0, 'vit_b12_mcg' => 0,
        'biotin_mcg' => 0, 'choline_mg' => 0,
        'vit_c_mg' => 0, 'vit_d_mcg' => 0, 'vit_e_mg' => 0, 'vit_k_mcg' => 0,
        'iron_mg' => 0, 'zinc_mg' => 0, 'calcium_mg' => 0, 'sodium_mg' => 0,
        'potassium_mg' => 0, 'magnesium_mg' => 0, 'phosphorus_mg' => 0,
        'copper_mg' => 0, 'iodine_mcg' => 0, 'selenium_mcg' => 0,
        'manganese_mg' => 0, 'fluoride_mg' => 0, 'chromium_mcg' => 0, 'chloride_mg' => 0,
        'omega3_g' => 0, 'omega6_g' => 0, 'mufa_g' => 0, 'pufa_g' => 0,
        'trans_fat_g' => 0, 'saturated_fat_g' => 0
    ];
    
    foreach ($ingredients as $ing) {
        $factor = $ing['amount_g'] / 100; // Convert to per 100g factor
        
        foreach ($total as $key => $value) {
            if (isset($ing[$key])) {
                $total[$key] += $ing[$key] * $factor;
            }
        }
    }
    
    return $total;
}

// Calculate meal plan nutrition
function calculateMealPlanNutrition($meal_plan_id, $user_id = null) {
    $db = Database::getInstance()->getConnection();
    
    // Verify meal plan belongs to user if user_id provided
    if ($user_id !== null) {
        $verifyStmt = $db->prepare("SELECT id FROM meal_plans WHERE id = ? AND user_id = ?");
        $verifyStmt->execute([$meal_plan_id, $user_id]);
        if (!$verifyStmt->fetch()) {
            return []; // Return empty if meal plan doesn't belong to user
        }
    }
    
    $total = [
        'energy_kcal' => 0, 'protein_g' => 0, 'fat_g' => 0, 'carbohydrate_g' => 0,
        'fiber_g' => 0, 'sugar_g' => 0,
        'vit_a_mcg' => 0, 'vit_b1_mg' => 0, 'vit_b2_mg' => 0, 'vit_b3_mg' => 0,
        'vit_b5_mg' => 0, 'vit_b6_mg' => 0, 'vit_b9_mcg' => 0, 'vit_b12_mcg' => 0,
        'vit_c_mg' => 0, 'vit_d_mcg' => 0, 'vit_e_mg' => 0, 'vit_k_mcg' => 0,
        'iron_mg' => 0, 'zinc_mg' => 0, 'calcium_mg' => 0, 'sodium_mg' => 0,
        'potassium_mg' => 0, 'magnesium_mg' => 0, 'phosphorus_mg' => 0,
        'iodine_mcg' => 0, 'selenium_mcg' => 0,
        'omega3_g' => 0, 'omega6_g' => 0, 'mufa_g' => 0, 'pufa_g' => 0,
        'trans_fat_g' => 0, 'saturated_fat_g' => 0
    ];
    
    // Get food items
    $stmt = $db->prepare("
        SELECT mpi.amount_g, f.*
        FROM meal_plan_items mpi
        JOIN foods f ON mpi.food_id = f.id
        WHERE mpi.meal_plan_id = ?
    ");
    $stmt->execute([$meal_plan_id]);
    $foodItems = $stmt->fetchAll();
    
    foreach ($foodItems as $item) {
        $factor = $item['amount_g'] / 100;
        foreach ($total as $key => $value) {
            if (isset($item[$key])) {
                $total[$key] += $item[$key] * $factor;
            }
        }
    }
    
    // Get recipe items - only recipes that belong to the same user
    if ($user_id !== null) {
        // Filter recipes by user_id in JOIN
        $stmt = $db->prepare("
            SELECT mpi.amount_g, mpi.recipe_id, r.id as recipe_id
            FROM meal_plan_items mpi
            JOIN recipes r ON mpi.recipe_id = r.id AND r.user_id = ?
            WHERE mpi.meal_plan_id = ? AND mpi.recipe_id IS NOT NULL
        ");
        $stmt->execute([$user_id, $meal_plan_id]);
    } else {
        // No user filter (backward compatibility)
        $stmt = $db->prepare("
            SELECT mpi.amount_g, mpi.recipe_id, r.id as recipe_id
            FROM meal_plan_items mpi
            LEFT JOIN recipes r ON mpi.recipe_id = r.id
            WHERE mpi.meal_plan_id = ? AND mpi.recipe_id IS NOT NULL
        ");
        $stmt->execute([$meal_plan_id]);
    }
    $recipeItems = $stmt->fetchAll();
    
    foreach ($recipeItems as $item) {
        $recipe_nutrition = calculateRecipeNutrition($item['recipe_id'], $user_id);
        $factor = $item['amount_g'] / 100; // Simplified: assuming recipe is per 100g base
        
        foreach ($total as $key => $value) {
            if (isset($recipe_nutrition[$key])) {
                $total[$key] += $recipe_nutrition[$key] * $factor;
            }
        }
    }
    
    return $total;
}

// Check nutrition warnings
function checkNutritionWarnings($nutrition_data, $patient_type = null) {
    $warnings = [];
    
    // Sodium warning (> 2300mg per hari = terlalu tinggi)
    if ($nutrition_data['sodium_mg'] > 2300) {
        $warnings[] = [
            'type' => 'high_sodium',
            'message' => 'High Sodium Warning: Asupan natrium melebihi batas harian yang disarankan (>2300mg)',
            'severity' => 'high'
        ];
    }
    
    // Sugar warning
    if ($nutrition_data['sugar_g'] > 50) {
        $warnings[] = [
            'type' => 'high_sugar',
            'message' => 'Excessive Sugar Warning: Asupan gula terlalu tinggi (>50g)',
            'severity' => 'medium'
        ];
    }
    
    // Trans fat warning
    if ($nutrition_data['trans_fat_g'] > 2) {
        $warnings[] = [
            'type' => 'high_trans_fat',
            'message' => 'High Trans Fat Warning: Lemak trans melebihi batas aman (>2g)',
            'severity' => 'high'
        ];
    }
    
    // Vitamin C deficiency
    if ($nutrition_data['vit_c_mg'] < 65) {
        $warnings[] = [
            'type' => 'vit_c_deficiency',
            'message' => 'Vitamin C Deficiency: Asupan vitamin C di bawah kebutuhan harian',
            'severity' => 'medium'
        ];
    }
    
    // Protein deficiency
    if ($nutrition_data['protein_g'] < 50) {
        $warnings[] = [
            'type' => 'protein_deficiency',
            'message' => 'Low Protein Warning: Asupan protein di bawah kebutuhan minimum',
            'severity' => 'medium'
        ];
    }
    
    // Omega 3:6 ratio imbalance
    if ($nutrition_data['omega6_g'] > 0 && ($nutrition_data['omega3_g'] / $nutrition_data['omega6_g']) < 0.1) {
        $warnings[] = [
            'type' => 'omega_imbalance',
            'message' => 'Omega 3:6 Imbalance: Rasio Omega-3 terhadap Omega-6 tidak seimbang',
            'severity' => 'low'
        ];
    }
    
    // Patient-specific warnings
    if ($patient_type) {
        // Diabetes - check carbs
        if ($patient_type === 'diabetes' && $nutrition_data['carbohydrate_g'] > 200) {
            $warnings[] = [
                'type' => 'diabetes_high_carb',
                'message' => 'Diabetes Warning: Karbohidrat terlalu tinggi untuk penderita diabetes',
                'severity' => 'high'
            ];
        }
        
        // CKD - check potassium and phosphorus
        if ($patient_type === 'ckd' && $nutrition_data['potassium_mg'] > 2000) {
            $warnings[] = [
                'type' => 'ckd_high_potassium',
                'message' => 'CKD Warning: Kalium terlalu tinggi untuk penderita gagal ginjal',
                'severity' => 'high'
            ];
        }
        
        if ($patient_type === 'ckd' && $nutrition_data['phosphorus_mg'] > 800) {
            $warnings[] = [
                'type' => 'ckd_high_phosphorus',
                'message' => 'CKD Warning: Fosfor terlalu tinggi untuk penderita gagal ginjal',
                'severity' => 'high'
            ];
        }
        
        // Hypertension - check sodium
        if ($patient_type === 'hypertension' && $nutrition_data['sodium_mg'] > 1500) {
            $warnings[] = [
                'type' => 'hypertension_high_sodium',
                'message' => 'Hypertension Warning: Natrium terlalu tinggi untuk penderita hipertensi',
                'severity' => 'high'
            ];
        }
    }
    
    return $warnings;
}

// Get AKG (Angka Kecukupan Gizi) dengan preset lengkap
function getAKG($preset = 'umum', $age = 30, $gender = 'male', $activity = 'sedentary') {
    // Try to get from database first
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT * FROM nutrition_presets WHERE code = ? AND is_active = 1");
    $stmt->execute([$preset]);
    $db_preset = $stmt->fetch();
    
    if ($db_preset) {
        // Return from database
        $base = [
            'energy_kcal' => (float)$db_preset['energy_kcal'],
            'protein_g' => (float)$db_preset['protein_g'],
            'fat_g' => (float)$db_preset['fat_g'],
            'carbohydrate_g' => (float)$db_preset['carbohydrate_g'],
            'fiber_g' => (float)$db_preset['fiber_g'],
            'sugar_g' => (float)$db_preset['sugar_g'],
            'moisture_g' => (float)$db_preset['moisture_g'],
            'ash_g' => (float)$db_preset['ash_g'],
            'energy_kj' => (float)$db_preset['energy_kj'],
            'omega3_g' => (float)($db_preset['omega3_g'] ?? 0),
            'omega6_g' => (float)($db_preset['omega6_g'] ?? 0),
            'vit_a_mcg' => (float)$db_preset['vit_a_mcg'],
            'retinol_mcg' => (float)$db_preset['retinol_mcg'],
            'beta_carotene_mcg' => (float)$db_preset['beta_carotene_mcg'],
            'total_carotene_mcg' => (float)$db_preset['total_carotene_mcg'],
            'vit_b1_mg' => (float)$db_preset['vit_b1_mg'],
            'vit_b2_mg' => (float)$db_preset['vit_b2_mg'],
            'vit_b3_mg' => (float)$db_preset['vit_b3_mg'],
            'vit_b5_mg' => (float)$db_preset['vit_b5_mg'],
            'vit_b6_mg' => (float)$db_preset['vit_b6_mg'],
            'vit_b9_mcg' => (float)$db_preset['vit_b9_mcg'],
            'vit_b12_mcg' => (float)$db_preset['vit_b12_mcg'],
            'vit_c_mg' => (float)$db_preset['vit_c_mg'],
            'vit_d_mcg' => (float)$db_preset['vit_d_mcg'],
            'vit_e_mg' => (float)$db_preset['vit_e_mg'],
            'vit_k_mcg' => (float)$db_preset['vit_k_mcg'],
            'calcium_mg' => (float)$db_preset['calcium_mg'],
            'iron_mg' => (float)$db_preset['iron_mg'],
            'zinc_mg' => (float)$db_preset['zinc_mg'],
            'magnesium_mg' => (float)$db_preset['magnesium_mg'],
            'phosphorus_mg' => (float)$db_preset['phosphorus_mg'],
            'potassium_mg' => (float)$db_preset['potassium_mg'],
            'sodium_mg' => (float)$db_preset['sodium_mg'],
            'copper_mg' => (float)$db_preset['copper_mg'],
            'iodine_mcg' => (float)$db_preset['iodine_mcg'],
            'selenium_mcg' => (float)$db_preset['selenium_mcg'],
            'manganese_mg' => (float)($db_preset['manganese_mg'] ?? 0),
            'fluoride_mg' => (float)($db_preset['fluoride_mg'] ?? 0),
            'chromium_mcg' => (float)($db_preset['chromium_mcg'] ?? 0),
            'chloride_mg' => (float)($db_preset['chloride_mg'] ?? 0),
            'biotin_mcg' => (float)($db_preset['biotin_mcg'] ?? 0),
            'choline_mg' => (float)($db_preset['choline_mg'] ?? 0)
        ];
        
        // Adjust for activity level (hanya untuk preset umum/remaja yang belum spesifik)
        if (in_array($preset, ['umum', 'remaja']) && $activity === 'moderate') {
            $base['energy_kcal'] = (int)($base['energy_kcal'] * 1.2);
        } elseif (in_array($preset, ['umum', 'remaja']) && $activity === 'high') {
            $base['energy_kcal'] = (int)($base['energy_kcal'] * 1.4);
        }
        
        return $base;
    }
    
    // Fallback to hardcoded presets if not found in database
    $presets = [];
    
    // PRESET: UMUM (Dewasa) - Permenkes No. 28 Tahun 2019
    $presets['umum'] = [
        'energy_kcal' => $gender === 'male' ? 2650 : 2150,
        'protein_g' => $gender === 'male' ? 65 : 60,
        'fat_g' => 67,
        'carbohydrate_g' => 350,
        'fiber_g' => 30,
        'vit_a_mcg' => $gender === 'male' ? 600 : 500,
        'vit_c_mg' => $gender === 'male' ? 90 : 75,
        'vit_d_mcg' => 15,
        'vit_e_mg' => 15,
        'vit_k_mcg' => $gender === 'male' ? 65 : 55,
        'vit_b1_mg' => $gender === 'male' ? 1.2 : 1.0,
        'vit_b2_mg' => $gender === 'male' ? 1.3 : 1.1,
        'vit_b3_mg' => $gender === 'male' ? 16 : 14,
        'vit_b5_mg' => 5,
        'vit_b6_mg' => $gender === 'male' ? 1.3 : 1.2,
        'vit_b9_mcg' => 400,
        'vit_b12_mcg' => 2.4,
        'calcium_mg' => 1000,
        'iron_mg' => $gender === 'male' ? 8 : 18,
        'zinc_mg' => $gender === 'male' ? 11 : 8,
        'sodium_mg' => 2000,
        'potassium_mg' => 4700,
        'magnesium_mg' => $gender === 'male' ? 420 : 320,
        'phosphorus_mg' => 700,
        'copper_mg' => 0.9,
        'iodine_mcg' => 150,
        'selenium_mcg' => 55
    ];
    
    // PRESET: BALITA (1-5 tahun)
    $presets['balita'] = [
        'energy_kcal' => 1400,
        'protein_g' => 25,
        'fat_g' => 45,
        'carbohydrate_g' => 200,
        'fiber_g' => 15,
        'vit_a_mcg' => 400,
        'vit_c_mg' => 40,
        'vit_d_mcg' => 15,
        'vit_e_mg' => 6,
        'vit_k_mcg' => 30,
        'vit_b1_mg' => 0.6,
        'vit_b2_mg' => 0.6,
        'vit_b3_mg' => 8,
        'vit_b5_mg' => 3,
        'vit_b6_mg' => 0.6,
        'vit_b9_mcg' => 200,
        'vit_b12_mcg' => 1.5,
        'calcium_mg' => 650,
        'iron_mg' => 7,
        'zinc_mg' => 5,
        'sodium_mg' => 1000,
        'potassium_mg' => 3000,
        'magnesium_mg' => 80,
        'phosphorus_mg' => 460,
        'copper_mg' => 0.34,
        'iodine_mcg' => 90,
        'selenium_mcg' => 20
    ];
    
    // PRESET: ANAK (6-12 tahun)
    $presets['anak'] = [
        'energy_kcal' => 2000,
        'protein_g' => 45,
        'fat_g' => 60,
        'carbohydrate_g' => 280,
        'fiber_g' => 20,
        'vit_a_mcg' => 500,
        'vit_c_mg' => 45,
        'vit_d_mcg' => 15,
        'vit_e_mg' => 10,
        'vit_k_mcg' => 55,
        'vit_b1_mg' => 0.9,
        'vit_b2_mg' => 0.9,
        'vit_b3_mg' => 12,
        'vit_b5_mg' => 4,
        'vit_b6_mg' => 1.0,
        'vit_b9_mcg' => 300,
        'vit_b12_mcg' => 2.0,
        'calcium_mg' => 1000,
        'iron_mg' => 10,
        'zinc_mg' => 8,
        'sodium_mg' => 1500,
        'potassium_mg' => 3800,
        'magnesium_mg' => 200,
        'phosphorus_mg' => 600,
        'copper_mg' => 0.7,
        'iodine_mcg' => 120,
        'selenium_mcg' => 30
    ];
    
    // PRESET: REMAJA (13-18 tahun)
    $presets['remaja'] = [
        'energy_kcal' => $gender === 'male' ? 3000 : 2400,
        'protein_g' => $gender === 'male' ? 75 : 60,
        'fat_g' => $gender === 'male' ? 85 : 70,
        'carbohydrate_g' => 400,
        'fiber_g' => 30,
        'vit_a_mcg' => $gender === 'male' ? 700 : 600,
        'vit_c_mg' => $gender === 'male' ? 90 : 75,
        'vit_d_mcg' => 15,
        'vit_e_mg' => 15,
        'vit_k_mcg' => 75,
        'vit_b1_mg' => $gender === 'male' ? 1.3 : 1.1,
        'vit_b2_mg' => $gender === 'male' ? 1.5 : 1.1,
        'vit_b3_mg' => $gender === 'male' ? 18 : 15,
        'vit_b5_mg' => 5,
        'vit_b6_mg' => $gender === 'male' ? 1.5 : 1.3,
        'vit_b9_mcg' => 400,
        'vit_b12_mcg' => 2.4,
        'calcium_mg' => 1300,
        'iron_mg' => $gender === 'male' ? 11 : 15,
        'zinc_mg' => $gender === 'male' ? 13 : 9,
        'sodium_mg' => 2300,
        'potassium_mg' => 4700,
        'magnesium_mg' => $gender === 'male' ? 410 : 360,
        'phosphorus_mg' => 1250,
        'copper_mg' => 0.9,
        'iodine_mcg' => 150,
        'selenium_mcg' => 55
    ];
    
    // PRESET: IBU HAMIL
    $presets['ibu_hamil'] = [
        'energy_kcal' => 2500,
        'protein_g' => 75,
        'fat_g' => 70,
        'carbohydrate_g' => 350,
        'fiber_g' => 30,
        'vit_a_mcg' => 850,
        'vit_c_mg' => 100,
        'vit_d_mcg' => 15,
        'vit_e_mg' => 15,
        'vit_k_mcg' => 65,
        'vit_b1_mg' => 1.4,
        'vit_b2_mg' => 1.6,
        'vit_b3_mg' => 18,
        'vit_b5_mg' => 6,
        'vit_b6_mg' => 1.9,
        'vit_b9_mcg' => 600,
        'vit_b12_mcg' => 2.6,
        'calcium_mg' => 1300,
        'iron_mg' => 27,
        'zinc_mg' => 12,
        'sodium_mg' => 2000,
        'potassium_mg' => 4700,
        'magnesium_mg' => 400,
        'phosphorus_mg' => 700,
        'copper_mg' => 1.0,
        'iodine_mcg' => 220,
        'selenium_mcg' => 60
    ];
    
    // PRESET: IBU MENYUSUI
    $presets['ibu_menyusui'] = [
        'energy_kcal' => 2700,
        'protein_g' => 75,
        'fat_g' => 75,
        'carbohydrate_g' => 400,
        'fiber_g' => 30,
        'vit_a_mcg' => 1300,
        'vit_c_mg' => 120,
        'vit_d_mcg' => 15,
        'vit_e_mg' => 19,
        'vit_k_mcg' => 65,
        'vit_b1_mg' => 1.5,
        'vit_b2_mg' => 1.8,
        'vit_b3_mg' => 18,
        'vit_b5_mg' => 7,
        'vit_b6_mg' => 2.0,
        'vit_b9_mcg' => 500,
        'vit_b12_mcg' => 2.8,
        'calcium_mg' => 1300,
        'iron_mg' => 18,
        'zinc_mg' => 13,
        'sodium_mg' => 2000,
        'potassium_mg' => 5100,
        'magnesium_mg' => 400,
        'phosphorus_mg' => 700,
        'copper_mg' => 1.3,
        'iodine_mcg' => 290,
        'selenium_mcg' => 70
    ];
    
    // PRESET: LANSIA (60+ tahun)
    $presets['lansia'] = [
        'energy_kcal' => $gender === 'male' ? 2150 : 1800,
        'protein_g' => $gender === 'male' ? 65 : 58,
        'fat_g' => 55,
        'carbohydrate_g' => 300,
        'fiber_g' => 25,
        'vit_a_mcg' => $gender === 'male' ? 650 : 600,
        'vit_c_mg' => $gender === 'male' ? 90 : 75,
        'vit_d_mcg' => 20,
        'vit_e_mg' => 15,
        'vit_k_mcg' => $gender === 'male' ? 65 : 55,
        'vit_b1_mg' => $gender === 'male' ? 1.2 : 1.0,
        'vit_b2_mg' => $gender === 'male' ? 1.3 : 1.1,
        'vit_b3_mg' => $gender === 'male' ? 16 : 14,
        'vit_b5_mg' => 5,
        'vit_b6_mg' => $gender === 'male' ? 1.7 : 1.5,
        'vit_b9_mcg' => 400,
        'vit_b12_mcg' => 2.4,
        'calcium_mg' => 1200,
        'iron_mg' => 8,
        'zinc_mg' => $gender === 'male' ? 11 : 8,
        'sodium_mg' => 1500,
        'potassium_mg' => 4700,
        'magnesium_mg' => $gender === 'male' ? 420 : 320,
        'phosphorus_mg' => 700,
        'copper_mg' => 0.9,
        'iodine_mcg' => 150,
        'selenium_mcg' => 55
    ];
    
    // PRESET: DIABETES
    $presets['diabetes'] = [
        'energy_kcal' => 1800,
        'protein_g' => 70,
        'fat_g' => 50,
        'carbohydrate_g' => 200,
        'fiber_g' => 30,
        'vit_a_mcg' => 600,
        'vit_c_mg' => 90,
        'vit_d_mcg' => 15,
        'vit_e_mg' => 15,
        'vit_k_mcg' => 65,
        'vit_b1_mg' => 1.2,
        'vit_b2_mg' => 1.3,
        'vit_b3_mg' => 16,
        'vit_b5_mg' => 5,
        'vit_b6_mg' => 1.3,
        'vit_b9_mcg' => 400,
        'vit_b12_mcg' => 2.4,
        'calcium_mg' => 1000,
        'iron_mg' => 8,
        'zinc_mg' => 11,
        'sodium_mg' => 1500,
        'potassium_mg' => 4700,
        'magnesium_mg' => 420,
        'phosphorus_mg' => 700,
        'copper_mg' => 0.9,
        'iodine_mcg' => 150,
        'selenium_mcg' => 55
    ];
    
    // PRESET: CKD (Gagal Ginjal Kronis)
    $presets['ckd'] = [
        'energy_kcal' => 2000,
        'protein_g' => 50,
        'fat_g' => 60,
        'carbohydrate_g' => 300,
        'fiber_g' => 25,
        'vit_a_mcg' => 600,
        'vit_c_mg' => 90,
        'vit_d_mcg' => 15,
        'vit_e_mg' => 15,
        'vit_k_mcg' => 65,
        'vit_b1_mg' => 1.2,
        'vit_b2_mg' => 1.3,
        'vit_b3_mg' => 16,
        'vit_b5_mg' => 5,
        'vit_b6_mg' => 1.3,
        'vit_b9_mcg' => 400,
        'vit_b12_mcg' => 2.4,
        'calcium_mg' => 1000,
        'iron_mg' => 8,
        'zinc_mg' => 11,
        'sodium_mg' => 2000,
        'potassium_mg' => 2000,
        'magnesium_mg' => 300,
        'phosphorus_mg' => 800,
        'copper_mg' => 0.9,
        'iodine_mcg' => 150,
        'selenium_mcg' => 55
    ];
    
    // PRESET: HIPERTENSI
    $presets['hipertensi'] = [
        'energy_kcal' => 2000,
        'protein_g' => 65,
        'fat_g' => 60,
        'carbohydrate_g' => 300,
        'fiber_g' => 30,
        'vit_a_mcg' => 600,
        'vit_c_mg' => 90,
        'vit_d_mcg' => 15,
        'vit_e_mg' => 15,
        'vit_k_mcg' => 65,
        'vit_b1_mg' => 1.2,
        'vit_b2_mg' => 1.3,
        'vit_b3_mg' => 16,
        'vit_b5_mg' => 5,
        'vit_b6_mg' => 1.3,
        'vit_b9_mcg' => 400,
        'vit_b12_mcg' => 2.4,
        'calcium_mg' => 1200,
        'iron_mg' => 8,
        'zinc_mg' => 11,
        'sodium_mg' => 1500,
        'potassium_mg' => 4700,
        'magnesium_mg' => 420,
        'phosphorus_mg' => 700,
        'copper_mg' => 0.9,
        'iodine_mcg' => 150,
        'selenium_mcg' => 55
    ];
    
    // PRESET: DYSLIPIDEMIA
    $presets['dyslipidemia'] = [
        'energy_kcal' => 2000,
        'protein_g' => 65,
        'fat_g' => 40,
        'carbohydrate_g' => 300,
        'fiber_g' => 30,
        'vit_a_mcg' => 600,
        'vit_c_mg' => 90,
        'vit_d_mcg' => 15,
        'vit_e_mg' => 15,
        'vit_k_mcg' => 65,
        'vit_b1_mg' => 1.2,
        'vit_b2_mg' => 1.3,
        'vit_b3_mg' => 16,
        'vit_b5_mg' => 5,
        'vit_b6_mg' => 1.3,
        'vit_b9_mcg' => 400,
        'vit_b12_mcg' => 2.4,
        'calcium_mg' => 1000,
        'iron_mg' => 8,
        'zinc_mg' => 11,
        'sodium_mg' => 2000,
        'potassium_mg' => 4700,
        'magnesium_mg' => 420,
        'phosphorus_mg' => 700,
        'copper_mg' => 0.9,
        'iodine_mcg' => 150,
        'selenium_mcg' => 55
    ];
    
    // PRESET: OBESITAS (Diet Rendah Kalori)
    $presets['obesitas'] = [
        'energy_kcal' => 1500,
        'protein_g' => 80,
        'fat_g' => 50,
        'carbohydrate_g' => 150,
        'fiber_g' => 30,
        'vit_a_mcg' => 600,
        'vit_c_mg' => 90,
        'vit_d_mcg' => 15,
        'vit_e_mg' => 15,
        'vit_k_mcg' => 65,
        'vit_b1_mg' => 1.2,
        'vit_b2_mg' => 1.3,
        'vit_b3_mg' => 16,
        'vit_b5_mg' => 5,
        'vit_b6_mg' => 1.3,
        'vit_b9_mcg' => 400,
        'vit_b12_mcg' => 2.4,
        'calcium_mg' => 1000,
        'iron_mg' => 8,
        'zinc_mg' => 11,
        'sodium_mg' => 2000,
        'potassium_mg' => 4700,
        'magnesium_mg' => 420,
        'phosphorus_mg' => 700,
        'copper_mg' => 0.9,
        'iodine_mcg' => 150,
        'selenium_mcg' => 55
    ];
    
    // Get preset atau default ke umum
    $base = isset($presets[$preset]) ? $presets[$preset] : $presets['umum'];
    
    // Adjust for activity level (hanya untuk preset umum/remaja yang belum spesifik)
    if (in_array($preset, ['umum', 'remaja']) && $activity === 'moderate') {
        $base['energy_kcal'] = (int)($base['energy_kcal'] * 1.2);
    } elseif (in_array($preset, ['umum', 'remaja']) && $activity === 'high') {
        $base['energy_kcal'] = (int)($base['energy_kcal'] * 1.4);
    }
    
    return $base;
}

// Get preset names untuk dropdown
function getPresetNames() {
    // Try to get from database first
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("SELECT code, name FROM nutrition_presets WHERE is_active = 1 ORDER BY sort_order ASC, name ASC");
        $db_presets = $stmt->fetchAll();
        
        if (!empty($db_presets)) {
            $presets = [];
            foreach ($db_presets as $preset) {
                $presets[$preset['code']] = $preset['name'];
            }
            return $presets;
        }
    } catch (Exception $e) {
        // Table might not exist yet, fallback to hardcoded
    }
    
    // Fallback to hardcoded presets
    return [
        'umum' => 'Dewasa (Umum)',
        'balita' => 'Balita (1-5 tahun)',
        'anak' => 'Anak (6-12 tahun)',
        'remaja' => 'Remaja (13-18 tahun)',
        'ibu_hamil' => 'Ibu Hamil',
        'ibu_menyusui' => 'Ibu Menyusui',
        'lansia' => 'Lansia (60+ tahun)',
        'diabetes' => 'Penderita Diabetes',
        'ckd' => 'Gagal Ginjal (CKD)',
        'hipertensi' => 'Hipertensi',
        'dyslipidemia' => 'Dyslipidemia',
        'obesitas' => 'Diet Obesitas (Rendah Kalori)'
    ];
}

// Calculate detailed nutrition analysis with AKG comparison
function calculateDetailedAnalysis($nutrition_data, $akg = null, $patient_type = null) {
    if ($akg === null) {
        $akg = getAKG();
    }
    
    $analysis = [
        'nutrients' => [],
        'deficiencies' => [], // Kurang dari AKG
        'excesses' => [], // Berlebih dari AKG/recommended
        'adequate' => [], // Sesuai kebutuhan
        'summary' => [
            'total_nutrients' => 0,
            'adequate_count' => 0,
            'deficient_count' => 0,
            'excess_count' => 0
        ]
    ];
    
    // Define all nutrients to analyze (use null coalescing operator to avoid undefined key warnings)
    $nutrients = [
        'energy_kcal' => ['name' => 'Energi (kkal)', 'unit' => 'kcal', 'akg' => $akg['energy_kcal'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 1.2],
        'energy_kj' => ['name' => 'Energi (kJ)', 'unit' => 'kJ', 'akg' => $akg['energy_kj'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 1.2, 'display_only' => true], // Display only, not critical
        'protein_g' => ['name' => 'Protein', 'unit' => 'g', 'akg' => $akg['protein_g'] ?? 0, 'threshold_low' => 0.9, 'threshold_high' => 1.5],
        'fat_g' => ['name' => 'Lemak Total', 'unit' => 'g', 'akg' => $akg['fat_g'] ?? 0, 'threshold_low' => 0.7, 'threshold_high' => 1.3],
        'carbohydrate_g' => ['name' => 'Karbohidrat', 'unit' => 'g', 'akg' => $akg['carbohydrate_g'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 1.3],
        'fiber_g' => ['name' => 'Serat', 'unit' => 'g', 'akg' => $akg['fiber_g'] ?? 0, 'threshold_low' => 1.0, 'threshold_high' => 2.0],
        'sugar_g' => ['name' => 'Gula', 'unit' => 'g', 'akg' => $akg['sugar_g'] ?? 0, 'threshold_low' => 0.0, 'threshold_high' => 1.5, 'display_only' => true], // Display only, should be limited
        'moisture_g' => ['name' => 'Air', 'unit' => 'g', 'akg' => $akg['moisture_g'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 1.5, 'display_only' => true], // Display only
        'ash_g' => ['name' => 'Abu', 'unit' => 'g', 'akg' => $akg['ash_g'] ?? 0, 'threshold_low' => 0.0, 'threshold_high' => 2.0, 'display_only' => true], // Display only
        'omega3_g' => ['name' => 'Omega-3', 'unit' => 'g', 'akg' => $akg['omega3_g'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 2.0],
        'omega6_g' => ['name' => 'Omega-6', 'unit' => 'g', 'akg' => $akg['omega6_g'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 2.0],
        'vit_a_mcg' => ['name' => 'Vitamin A (RE)', 'unit' => 'mcg', 'akg' => $akg['vit_a_mcg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 3.0],
        'retinol_mcg' => ['name' => 'Retinol', 'unit' => 'mcg', 'akg' => $akg['retinol_mcg'] ?? 0, 'threshold_low' => 0.0, 'threshold_high' => 3.0, 'display_only' => true], // Display only
        'beta_carotene_mcg' => ['name' => 'Beta-Karoten', 'unit' => 'mcg', 'akg' => $akg['beta_carotene_mcg'] ?? 0, 'threshold_low' => 0.0, 'threshold_high' => 5.0, 'display_only' => true], // Display only
        'total_carotene_mcg' => ['name' => 'Total Karoten', 'unit' => 'mcg', 'akg' => $akg['total_carotene_mcg'] ?? 0, 'threshold_low' => 0.0, 'threshold_high' => 5.0, 'display_only' => true], // Display only
        'vit_b1_mg' => ['name' => 'Vitamin B1 (Tiamin)', 'unit' => 'mg', 'akg' => $akg['vit_b1_mg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 5.0],
        'vit_b2_mg' => ['name' => 'Vitamin B2 (Riboflavin)', 'unit' => 'mg', 'akg' => $akg['vit_b2_mg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 5.0],
        'vit_b3_mg' => ['name' => 'Vitamin B3 (Niasin)', 'unit' => 'mg', 'akg' => $akg['vit_b3_mg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 3.0],
        'vit_b5_mg' => ['name' => 'Vitamin B5 (Pantotenat)', 'unit' => 'mg', 'akg' => $akg['vit_b5_mg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 5.0],
        'vit_b6_mg' => ['name' => 'Vitamin B6 (Piridoksin)', 'unit' => 'mg', 'akg' => $akg['vit_b6_mg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 5.0],
        'vit_b9_mcg' => ['name' => 'Vitamin B9 (Folat)', 'unit' => 'mcg', 'akg' => $akg['vit_b9_mcg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 3.0],
        'vit_b12_mcg' => ['name' => 'Vitamin B12 (Kobalamin)', 'unit' => 'mcg', 'akg' => $akg['vit_b12_mcg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 5.0],
        'biotin_mcg' => ['name' => 'Biotin', 'unit' => 'mcg', 'akg' => $akg['biotin_mcg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 5.0],
        'choline_mg' => ['name' => 'Kolin', 'unit' => 'mg', 'akg' => $akg['choline_mg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 2.0],
        'vit_c_mg' => ['name' => 'Vitamin C (Asam Askorbat)', 'unit' => 'mg', 'akg' => $akg['vit_c_mg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 2.0],
        'vit_d_mcg' => ['name' => 'Vitamin D (Kalsiferol)', 'unit' => 'mcg', 'akg' => $akg['vit_d_mcg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 3.0],
        'vit_e_mg' => ['name' => 'Vitamin E (Tokoferol)', 'unit' => 'mg', 'akg' => $akg['vit_e_mg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 3.0],
        'vit_k_mcg' => ['name' => 'Vitamin K (Filoquinon)', 'unit' => 'mcg', 'akg' => $akg['vit_k_mcg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 3.0],
        'calcium_mg' => ['name' => 'Kalsium (Ca)', 'unit' => 'mg', 'akg' => $akg['calcium_mg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 2.5],
        'iron_mg' => ['name' => 'Besi (Fe)', 'unit' => 'mg', 'akg' => $akg['iron_mg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 3.0],
        'zinc_mg' => ['name' => 'Seng (Zn)', 'unit' => 'mg', 'akg' => $akg['zinc_mg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 3.0],
        'magnesium_mg' => ['name' => 'Magnesium (Mg)', 'unit' => 'mg', 'akg' => $akg['magnesium_mg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 2.0],
        'phosphorus_mg' => ['name' => 'Fosfor (P)', 'unit' => 'mg', 'akg' => $akg['phosphorus_mg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 2.0],
        'potassium_mg' => ['name' => 'Kalium (K)', 'unit' => 'mg', 'akg' => $akg['potassium_mg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 1.5],
        'copper_mg' => ['name' => 'Tembaga (Cu)', 'unit' => 'mg', 'akg' => $akg['copper_mg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 5.0],
        'iodine_mcg' => ['name' => 'Iodium (I)', 'unit' => 'mcg', 'akg' => $akg['iodine_mcg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 3.0],
        'selenium_mcg' => ['name' => 'Selenium (Se)', 'unit' => 'mcg', 'akg' => $akg['selenium_mcg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 3.0],
        'manganese_mg' => ['name' => 'Mangan (Mn)', 'unit' => 'mg', 'akg' => $akg['manganese_mg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 3.0],
        'fluoride_mg' => ['name' => 'Fluor (F)', 'unit' => 'mg', 'akg' => $akg['fluoride_mg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 2.0],
        'chromium_mcg' => ['name' => 'Kromium (Cr)', 'unit' => 'mcg', 'akg' => $akg['chromium_mcg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 3.0],
        'chloride_mg' => ['name' => 'Klor (Cl)', 'unit' => 'mg', 'akg' => $akg['chloride_mg'] ?? 0, 'threshold_low' => 0.8, 'threshold_high' => 1.5],
    ];
    
    // Special thresholds for sodium (should be lower)
    $nutrients['sodium_mg'] = ['name' => 'Natrium (Na)', 'unit' => 'mg', 'akg' => $akg['sodium_mg'] ?? 0, 'threshold_low' => 0.0, 'threshold_high' => 1.15]; // Max 2300mg
    
    foreach ($nutrients as $key => $info) {
        $intake = isset($nutrition_data[$key]) ? (float)$nutrition_data[$key] : 0;
        $requirement = $info['akg'];
        $display_only = isset($info['display_only']) && $info['display_only'] === true;
        
        // For display-only nutrients, still calculate status but with different thresholds
        if ($display_only && $intake > 0) {
            $percentage = $requirement > 0 ? ($intake / $requirement) * 100 : 0;
            $status = 'adequate';
            $status_label = 'Cukup';
            $status_class = 'success';
            
            // Still check deficiency and excess for display-only nutrients if requirement > 0
            // Status sederhana: Kurang, Cukup, Berlebih
            // < 90%: Kurang (merah)
            // 90-110%: Cukup (hijau)
            // > 110%: Berlebih (kuning)
            if ($requirement > 0) {
                // Check deficiency (< 90%)
                if ($percentage < 90) {
                    $status = 'deficient';
                    $status_label = 'Kurang';
                    $status_class = 'danger';
                    $deficit = $requirement - $intake;
                    $analysis['deficiencies'][] = [
                        'nutrient' => $info['name'],
                        'unit' => $info['unit'],
                        'intake' => $intake,
                        'requirement' => $requirement,
                        'deficit' => $deficit,
                        'percentage' => $percentage
                    ];
                }
                // Check excess (> 110%)
                elseif ($percentage > 110) {
                    $status = 'excess';
                    $status_label = 'Berlebih';
                    $status_class = 'warning';
                    $recommended_max = $requirement * 1.1;
                    $excess = $intake - $recommended_max;
                    $analysis['excesses'][] = [
                        'nutrient' => $info['name'],
                        'unit' => $info['unit'],
                        'intake' => $intake,
                        'recommended_max' => $recommended_max,
                        'excess' => $excess,
                        'percentage' => $percentage
                    ];
                } else {
                    // 90-110%: Cukup (hijau)
                    $analysis['adequate'][] = [
                        'nutrient' => $info['name'],
                        'unit' => $info['unit'],
                        'intake' => $intake,
                        'requirement' => $requirement,
                        'percentage' => $percentage
                    ];
                }
            }
            
            $analysis['nutrients'][$key] = [
                'name' => $info['name'],
                'unit' => $info['unit'],
                'intake' => $intake,
                'requirement' => $requirement,
                'percentage' => $percentage,
                'status' => $status,
                'status_label' => $status_label,
                'status_class' => $status_class,
                'difference' => $intake - $requirement,
                'difference_abs' => abs($intake - $requirement),
                'display_only' => true
            ];
            
            $analysis['summary']['total_nutrients']++;
            if ($status === 'adequate') $analysis['summary']['adequate_count']++;
            elseif ($status === 'deficient') $analysis['summary']['deficient_count']++;
            elseif ($status === 'excess') $analysis['summary']['excess_count']++;
            continue;
        }
        
        if ($requirement > 0) {
            $percentage = ($intake / $requirement) * 100;
            $status = 'adequate';
            $status_label = 'Cukup';
            $status_class = 'success';
            
            // Status sederhana: Kurang, Cukup, Berlebih
            // < 90%: Kurang (merah)
            // 90-110%: Cukup (hijau)
            // > 110%: Berlebih (kuning)
            
            if ($percentage < 90) {
                $status = 'deficient';
                $status_label = 'Kurang';
                $status_class = 'danger';
                $deficit = $requirement - $intake;
                $analysis['deficiencies'][] = [
                    'nutrient' => $info['name'],
                    'unit' => $info['unit'],
                    'intake' => $intake,
                    'requirement' => $requirement,
                    'deficit' => $deficit,
                    'percentage' => $percentage
                ];
            }
            elseif ($percentage > 110) {
                $status = 'excess';
                $status_label = 'Berlebih';
                $status_class = 'warning';
                $recommended_max = $requirement * 1.1;
                $excess = $intake - $recommended_max;
                $analysis['excesses'][] = [
                    'nutrient' => $info['name'],
                    'unit' => $info['unit'],
                    'intake' => $intake,
                    'recommended_max' => $recommended_max,
                    'excess' => $excess,
                    'percentage' => $percentage
                ];
            } else {
                // 90-110% = Cukup
                $analysis['adequate'][] = [
                    'nutrient' => $info['name'],
                    'unit' => $info['unit'],
                    'intake' => $intake,
                    'requirement' => $requirement,
                    'percentage' => $percentage
                ];
            }
            
            $analysis['nutrients'][$key] = [
                'name' => $info['name'],
                'unit' => $info['unit'],
                'intake' => $intake,
                'requirement' => $requirement,
                'percentage' => $percentage,
                'status' => $status,
                'status_label' => $status_label,
                'status_class' => $status_class,
                'difference' => $intake - $requirement,
                'difference_abs' => abs($intake - $requirement)
            ];
            
            $analysis['summary']['total_nutrients']++;
            if ($status === 'adequate') $analysis['summary']['adequate_count']++;
            elseif ($status === 'deficient') $analysis['summary']['deficient_count']++;
            elseif ($status === 'excess') $analysis['summary']['excess_count']++;
        }
    }
    
    // Patient-specific adjustments
    if ($patient_type) {
        $patient_limits = getPatientLimits($patient_type);
        foreach ($patient_limits as $nutrient => $limit) {
            if (isset($analysis['nutrients'][$nutrient])) {
                $intake = $analysis['nutrients'][$nutrient]['intake'];
                if ($intake > $limit) {
                    $analysis['nutrients'][$nutrient]['status'] = 'excess';
                    $analysis['nutrients'][$nutrient]['status_label'] = 'Berlebih (Batas Pasien)';
                    $analysis['nutrients'][$nutrient]['status_class'] = 'danger';
                    $analysis['nutrients'][$nutrient]['patient_limit'] = $limit;
                    $analysis['nutrients'][$nutrient]['excess'] = $intake - $limit;
                }
            }
        }
    }
    
    return $analysis;
}

// Get patient-specific limits
function getPatientLimits($patient_type) {
    $limits = [];
    
    switch ($patient_type) {
        case 'diabetes':
            $limits['carbohydrate_g'] = 200; // Per hari, harus dikontrol
            $limits['sugar_g'] = 50;
            break;
        case 'ckd':
            $limits['potassium_mg'] = 2000;
            $limits['phosphorus_mg'] = 800;
            $limits['protein_g'] = 50; // Reduced protein
            $limits['sodium_mg'] = 2000;
            break;
        case 'hypertension':
            $limits['sodium_mg'] = 1500;
            break;
        case 'dyslipidemia':
            $limits['saturated_fat_g'] = 20;
            $limits['trans_fat_g'] = 2;
            $limits['cholesterol'] = 300;
            break;
        case 'obesity':
            $limits['energy_kcal'] = 1800; // Reduced calorie
            break;
        case 'liver_disease':
            $limits['protein_g'] = 50;
            $limits['sodium_mg'] = 2000;
            break;
    }
    
    return $limits;
}

// Generate recommendations based on analysis
function generateRecommendations($analysis, $patient_type = null) {
    $recommendations = [];
    
    // Deficiencies
    if (!empty($analysis['deficiencies'])) {
        foreach ($analysis['deficiencies'] as $def) {
            $recommendations[] = [
                'type' => 'deficiency',
                'nutrient' => $def['nutrient'],
                'message' => "Kekurangan {$def['nutrient']}: Asupan " . formatNumber($def['intake'], 1) . " {$def['unit']}, kebutuhan " . formatNumber($def['requirement'], 1) . " {$def['unit']}. " .
                           "Kurang " . formatNumber($def['deficit'], 1) . " {$def['unit']} (" . formatNumber(100 - $def['percentage'], 1) . "%). " .
                           "Disarankan menambah makanan kaya {$def['nutrient']}.",
                'priority' => 'high'
            ];
        }
    }
    
    // Excesses
    if (!empty($analysis['excesses'])) {
        foreach ($analysis['excesses'] as $exc) {
            $recommendations[] = [
                'type' => 'excess',
                'nutrient' => $exc['nutrient'],
                'message' => "Kelebihan {$exc['nutrient']}: Asupan " . formatNumber($exc['intake'], 1) . " {$exc['unit']} melebihi batas aman " . formatNumber($exc['recommended_max'], 1) . " {$exc['unit']}. " .
                           "Berlebih " . formatNumber($exc['excess'], 1) . " {$exc['unit']} (" . formatNumber($exc['percentage'] - ($exc['recommended_max'] / $exc['intake'] * 100), 1) . "%). " .
                           "Disarankan mengurangi asupan {$exc['nutrient']}.",
                'priority' => $exc['nutrient'] === 'sodium_mg' ? 'high' : 'medium'
            ];
        }
    }
    
    // Patient-specific recommendations
    if ($patient_type) {
        $patient_recs = getPatientSpecificRecommendations($patient_type, $analysis);
        $recommendations = array_merge($recommendations, $patient_recs);
    }
    
    return $recommendations;
}

// Get patient-specific recommendations
function getPatientSpecificRecommendations($patient_type, $analysis) {
    $recommendations = [];
    
    switch ($patient_type) {
        case 'diabetes':
            if (isset($analysis['nutrients']['carbohydrate_g']) && $analysis['nutrients']['carbohydrate_g']['percentage'] > 120) {
                $recommendations[] = [
                    'type' => 'patient_specific',
                    'nutrient' => 'carbohydrate_g',
                    'message' => "Untuk penderita diabetes, karbohidrat perlu dikontrol. Distribusikan asupan karbohidrat sepanjang hari dengan porsi kecil.",
                    'priority' => 'high'
                ];
            }
            break;
        case 'ckd':
            if (isset($analysis['nutrients']['protein_g']) && $analysis['nutrients']['protein_g']['percentage'] > 100) {
                $recommendations[] = [
                    'type' => 'patient_specific',
                    'nutrient' => 'protein_g',
                    'message' => "Untuk penderita CKD, protein perlu dibatasi. Pilih protein berkualitas tinggi dalam jumlah terbatas.",
                    'priority' => 'high'
                ];
            }
            break;
    }
    
    return $recommendations;
}

// Save recipe nutrition target to database
function saveRecipeNutritionTarget($recipe_id, $user_id, $target_data) {
    $db = Database::getInstance()->getConnection();
    
    // Check if table exists
    try {
        $checkTable = $db->query("SHOW TABLES LIKE 'recipe_nutrition_targets'");
        if ($checkTable->rowCount() == 0) {
            // Table doesn't exist, return false
            return false;
        }
    } catch (PDOException $e) {
        return false;
    }
    
    // Prepare data - only include non-null, non-zero values
    $nutrients = [
        'energy_kcal', 'protein_g', 'fat_g', 'carbohydrate_g', 'fiber_g', 
        'moisture_g', 'ash_g', 'retinol_mcg', 'vit_c_mg', 'beta_carotene_mcg', 
        'total_carotene_mcg', 'vit_b1_mg', 'vit_b2_mg', 'vit_b3_mg',
        'iron_mg', 'phosphorus_mg', 'copper_mg', 'sodium_mg', 'sodium_g', 
        'zinc_mg', 'target_price'
    ];
    
    $update_fields = [];
    $values = [];
    
    foreach ($nutrients as $nut) {
        $value = isset($target_data[$nut]) && $target_data[$nut] !== '' && $target_data[$nut] !== '0' 
            ? (float)$target_data[$nut] 
            : null;
        $update_fields[] = "$nut = ?";
        $values[] = $value;
    }
    
    $values[] = $recipe_id;
    $values[] = $user_id;
    
    // Check if target exists
    $checkStmt = $db->prepare("SELECT id FROM recipe_nutrition_targets WHERE recipe_id = ?");
    $checkStmt->execute([$recipe_id]);
    $exists = $checkStmt->fetch();
    
    if ($exists) {
        // Update existing
        $sql = "UPDATE recipe_nutrition_targets SET " . implode(', ', $update_fields) . ", updated_at = NOW() WHERE recipe_id = ? AND user_id = ?";
    } else {
        // Insert new
        $field_names = implode(', ', $nutrients);
        $placeholders = implode(', ', array_fill(0, count($nutrients), '?'));
        $sql = "INSERT INTO recipe_nutrition_targets (recipe_id, user_id, $field_names) VALUES (?, ?, $placeholders)";
        $values = array_merge([$recipe_id, $user_id], array_slice($values, 0, -2));
    }
    
    try {
        $stmt = $db->prepare($sql);
        $result = $stmt->execute($values);
        if (!$result) {
            error_log("Failed to execute SQL for saving nutrition target. SQL: $sql");
            error_log("Values: " . print_r($values, true));
        }
        return $result;
    } catch (PDOException $e) {
        error_log("Error saving recipe nutrition target: " . $e->getMessage());
        error_log("SQL: $sql");
        error_log("Values: " . print_r($values, true));
        return false;
    }
}

// Get recipe nutrition target from database
function getRecipeNutritionTarget($recipe_id, $user_id) {
    $db = Database::getInstance()->getConnection();
    
    // Check if table exists
    try {
        $checkTable = $db->query("SHOW TABLES LIKE 'recipe_nutrition_targets'");
        if ($checkTable->rowCount() == 0) {
            return null;
        }
    } catch (PDOException $e) {
        return null;
    }
    
    try {
        $stmt = $db->prepare("SELECT * FROM recipe_nutrition_targets WHERE recipe_id = ? AND user_id = ?");
        $stmt->execute([$recipe_id, $user_id]);
        $target = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($target) {
            // Remove id, recipe_id, user_id, timestamps
            unset($target['id'], $target['recipe_id'], $target['user_id'], $target['created_at'], $target['updated_at']);
            
            // Remove null values
            $target = array_filter($target, function($value) {
                return $value !== null && $value !== '';
            });
            
            return !empty($target) ? $target : null;
        }
        
        return null;
    } catch (PDOException $e) {
        error_log("Error getting recipe nutrition target: " . $e->getMessage());
        return null;
    }
}

