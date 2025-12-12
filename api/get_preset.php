<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$code = isset($_GET['code']) ? sanitize($_GET['code']) : '';

if (empty($code)) {
    echo json_encode([
        'success' => false,
        'message' => 'Preset code is required'
    ]);
    exit;
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Try to get from database first
    $stmt = $db->prepare("SELECT * FROM nutrition_presets WHERE code = ? AND is_active = 1");
    $stmt->execute([$code]);
    $db_preset = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($db_preset) {
        // Return from database with all fields
        $preset_data = [
            'name' => $db_preset['name'],
            'code' => $db_preset['code'],
            'energy_kcal' => (float)$db_preset['energy_kcal'],
            'energy_kj' => (float)$db_preset['energy_kj'],
            'protein_g' => (float)$db_preset['protein_g'],
            'fat_g' => (float)$db_preset['fat_g'],
            'carbohydrate_g' => (float)$db_preset['carbohydrate_g'],
            'fiber_g' => (float)$db_preset['fiber_g'],
            'sugar_g' => (float)$db_preset['sugar_g'],
            'moisture_g' => (float)$db_preset['moisture_g'],
            'ash_g' => (float)$db_preset['ash_g'],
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
            'biotin_mcg' => (float)($db_preset['biotin_mcg'] ?? 0),
            'choline_mg' => (float)($db_preset['choline_mg'] ?? 0),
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
            'chloride_mg' => (float)($db_preset['chloride_mg'] ?? 0)
        ];
        
        echo json_encode([
            'success' => true,
            'preset' => $preset_data
        ], JSON_NUMERIC_CHECK | JSON_UNESCAPED_UNICODE);
    } else {
        // Fallback to getAKG function
        if (function_exists('getAKG')) {
            $akg = getAKG($code);
            $akg['name'] = $code; // Add name for display
            $akg['code'] = $code;
            
            echo json_encode([
                'success' => true,
                'preset' => $akg
            ], JSON_NUMERIC_CHECK | JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Preset not found and getAKG function not available'
            ]);
        }
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

