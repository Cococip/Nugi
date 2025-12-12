<?php
/**
 * AJAX endpoint untuk menghitung nutrisi dari array bahan
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$db = Database::getInstance()->getConnection();

// Get ingredients from POST
$ingredients_json = isset($_POST['ingredients']) ? $_POST['ingredients'] : '[]';
$ingredients = json_decode($ingredients_json, true);

if (empty($ingredients) || !is_array($ingredients)) {
    echo json_encode([
        'success' => true,
        'nutrition' => []
    ]);
    exit;
}

// Initialize total nutrition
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

$ingredients_detail = [];

$total_price = 0;
$total_gross_weight = 0;

// Process each ingredient
foreach ($ingredients as $ing) {
    $food_id = isset($ing['food_id']) ? (int)$ing['food_id'] : 0;
    $amount_g = isset($ing['amount']) ? (float)$ing['amount'] : 0;
    $price_per_kg = isset($ing['price_per_kg']) ? (float)$ing['price_per_kg'] : 0;
    
    if ($food_id > 0 && $amount_g > 0) {
        // Get food data
        $stmt = $db->prepare("SELECT * FROM foods WHERE id = ?");
        $stmt->execute([$food_id]);
        $food = $stmt->fetch();
        
        if ($food) {
            $factor = $amount_g / 100; // Convert to per 100g factor
            
            // Calculate nutrition for this ingredient
            $ingredient_nutrition = [];
            foreach ($total as $key => $value) {
                $nutrient_value = isset($food[$key]) && $food[$key] !== null ? (float)$food[$key] * $factor : 0;
                $ingredient_nutrition[$key] = round($nutrient_value, 2);
                
                // Add to total
                $total[$key] += $nutrient_value;
            }
            
            // Calculate price for this ingredient
            $ingredient_price = 0;
            if ($price_per_kg > 0) {
                $ingredient_price = ($price_per_kg / 1000) * $amount_g; // Convert kg to g
                $total_price += $ingredient_price;
            }
            
            // Calculate gross weight based on BDD (yield_factor)
            // yield_factor = BDD / 100 (e.g., 1.000 = 100%, 0.500 = 50%)
            // Formula: gross_weight = amount_g / yield_factor
            // Use custom yield_factor from ingredient if provided, otherwise use database default
            $custom_yield_factor = isset($ing['yield_factor']) && $ing['yield_factor'] !== null ? (float)$ing['yield_factor'] : null;
            if ($custom_yield_factor !== null && $custom_yield_factor > 0) {
                $yield_factor = $custom_yield_factor;
            } else {
                $yield_factor = isset($food['yield_factor']) && $food['yield_factor'] > 0 ? (float)$food['yield_factor'] : 1.0;
            }
            $gross_weight = $yield_factor > 0 ? $amount_g / $yield_factor : $amount_g;
            $total_gross_weight += $gross_weight;
            
            // Store ingredient detail
            $ingredients_detail[] = [
                'food_id' => $food_id,
                'name' => $food['name_id'] ?? ($food['name_en'] ?? 'Unknown'),
                'amount_g' => $amount_g,
                'price_per_kg' => $price_per_kg,
                'price' => round($ingredient_price, 2),
                'yield_factor' => $yield_factor,
                'gross_weight' => $gross_weight,
                'nutrition' => $ingredient_nutrition
            ];
        }
    }
}

// Round values to 2 decimal places
foreach ($total as $key => $value) {
    $total[$key] = round($value, 2);
}

echo json_encode([
    'success' => true,
    'nutrition' => $total,
    'ingredients' => $ingredients_detail,
    'total_price' => round($total_price, 2),
    'total_gross_weight' => round($total_gross_weight, 2)
]);

