<?php
// Check authentication and validate recipe BEFORE any output
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$db = Database::getInstance()->getConnection();

// Get current user (will be set again in header.php, but we need it here for validation)
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$current_user_temp = $stmt->fetch();

if (!$current_user_temp) {
    header('Location: ../login.php');
    exit;
}

// Get recipe by slug or ID (backward compatibility)
$recipe = null;
$recipe_id = 0;

if (isset($_GET['slug']) && !empty($_GET['slug'])) {
    // Try to get by slug
    $recipe = getRecipeBySlug($_GET['slug'], $_SESSION['user_id']);
    
    // If slug not found and slug starts with 'resep-', try to extract ID
    if (!$recipe && strpos($_GET['slug'], 'resep-') === 0) {
        $possible_id = (int)str_replace('resep-', '', $_GET['slug']);
        if ($possible_id > 0) {
            $stmt = $db->prepare("SELECT * FROM recipes WHERE id = ? AND user_id = ?");
            $stmt->execute([$possible_id, $_SESSION['user_id']]);
            $recipe = $stmt->fetch();
        }
    }
}

if (!$recipe && isset($_GET['id']) && (int)$_GET['id'] > 0) {
    // Backward compatibility: get by ID
    $recipe_id = (int)$_GET['id'];
    $stmt = $db->prepare("SELECT * FROM recipes WHERE id = ? AND user_id = ?");
    $stmt->execute([$recipe_id, $_SESSION['user_id']]);
    $recipe = $stmt->fetch();
}

if (!$recipe) {
    header('Location: ' . BASE_URL . 'recipes/index.php');
    exit;
}

// Ensure we're working with the correct recipe ID
$recipe_id = (int)$recipe['id'];

// Now include header after all redirects are done
$page_title = 'Detail Resep';
require_once __DIR__ . '/../includes/header.php';

// Get ingredients with all nutrition data - Ensure we only get ingredients for this specific recipe
// Include yield_factor from foods table
$stmt = $db->prepare("
    SELECT ri.*, f.*, f.yield_factor as food_yield_factor
    FROM recipe_ingredients ri
    JOIN foods f ON ri.food_id = f.id
    WHERE ri.recipe_id = ?
    ORDER BY ri.id ASC
");
$stmt->execute([$recipe_id]);
$ingredients_raw = $stmt->fetchAll();

// Parse price from notes (stored as JSON)
$ingredients = [];
$total_price = 0;
$total_gross_weight = 0;
$total_price_per_kg = 0;
$price_per_kg_count = 0; // Count ingredients with price_per_kg > 0
$total_yield_factor = 0;
$yield_factor_count = 0; // Count ingredients with yield_factor > 0

foreach ($ingredients_raw as $ing) {
    $notes_data = [];
    if (!empty($ing['notes'])) {
        $decoded = json_decode($ing['notes'], true);
        if (is_array($decoded)) {
            $notes_data = $decoded;
        }
    }
    
    // Extract price, yield_factor (BDD), and notes
    $price_per_kg = $notes_data['price_per_kg'] ?? 0;
    $ing['price_per_kg'] = $price_per_kg;
    $custom_yield_factor = isset($notes_data['yield_factor']) ? (float)$notes_data['yield_factor'] : null; // Custom BDD if set
    $ing['notes'] = $notes_data['notes'] ?? '';
    
    // Calculate price for this ingredient
    if ($price_per_kg > 0) {
        $ing['price'] = ($price_per_kg / 1000) * $ing['amount_g'];
        $total_price += $ing['price'];
        $total_price_per_kg += $price_per_kg;
        $price_per_kg_count++;
    } else {
        $ing['price'] = 0;
    }
    
    // Calculate gross weight based on BDD (yield_factor)
    // yield_factor = BDD / 100 (e.g., 1.000 = 100%, 0.500 = 50%)
    // Formula: gross_weight = amount_g / yield_factor
    // Use custom yield_factor if set, otherwise use database default
    if ($custom_yield_factor !== null && $custom_yield_factor > 0) {
        $yield_factor = $custom_yield_factor;
    } else {
        // Use yield_factor from foods table (food_yield_factor from query)
        $yield_factor = isset($ing['food_yield_factor']) && $ing['food_yield_factor'] > 0 ? (float)$ing['food_yield_factor'] : 1.0;
    }
    $gross_weight = $yield_factor > 0 ? $ing['amount_g'] / $yield_factor : $ing['amount_g'];
    $ing['gross_weight'] = $gross_weight;
    $ing['yield_factor'] = $yield_factor; // Store for display
    $total_gross_weight += $gross_weight;
    
    // Calculate average yield factor (BDD)
    if ($yield_factor > 0) {
        $total_yield_factor += $yield_factor;
        $yield_factor_count++;
    }
    
    $ingredients[] = $ing;
}

// Calculate total price per kg (sum, not average)
$total_price_per_kg_value = $price_per_kg_count > 0 ? $total_price_per_kg : 0;

// Calculate average BDD (yield factor)
$avg_yield_factor = $yield_factor_count > 0 ? $total_yield_factor / $yield_factor_count : 0;
$avg_bdd_percentage = $avg_yield_factor * 100;

// Debug: Verify we're getting the right data
if (empty($ingredients)) {
    // No ingredients found for this recipe
    $ingredients = [];
}

// Calculate nutrition - use recipe_id to ensure correct calculation
$nutrition = calculateRecipeNutrition($recipe_id, $current_user['id']);
$nutrition_per_serving = [];
$nutrition_per_100g = [];

// Calculate nutrition per serving and per 100g
$total_macros = ($nutrition['protein_g'] ?? 0) + ($nutrition['fat_g'] ?? 0) + ($nutrition['carbohydrate_g'] ?? 0);
foreach ($nutrition as $key => $value) {
    $nutrition_per_serving[$key] = $value / max($recipe['servings'], 1);
    // Per 100g calculation: (value * 100) / total weight of macros
    $nutrition_per_100g[$key] = ($total_macros > 0 && $value > 0) ? ($value * 100) / $total_macros : 0;
}

// Get patient data from session (for display only, not for editing)
$patient_data = $_SESSION['patient_data'] ?? null;

// Handle custom target from JSON or form - Use recipe-specific target
// First try to get from database (persistent storage)
$custom_akg = getRecipeNutritionTarget($recipe_id, $_SESSION['user_id']);

// If not in database, try session (backward compatibility)
if (!$custom_akg && isset($_SESSION['custom_nutrition_target_' . $recipe_id])) {
    $custom_akg = $_SESSION['custom_nutrition_target_' . $recipe_id];
    // Migrate session data to database
    if (!empty($custom_akg) && is_array($custom_akg)) {
        saveRecipeNutritionTarget($recipe_id, $_SESSION['user_id'], $custom_akg);
    }
}

// Handle GET parameter (for URL sharing)
if (isset($_GET['custom_target'])) {
    $custom_akg = json_decode($_GET['custom_target'], true);
    if ($custom_akg && is_array($custom_akg)) {
        // Save to database
        saveRecipeNutritionTarget($recipe_id, $_SESSION['user_id'], $custom_akg);
        // Also store in session for backward compatibility
        $_SESSION['custom_nutrition_target_' . $recipe_id] = $custom_akg;
    }
}

// Ensure it's an array or null
if ($custom_akg && !is_array($custom_akg)) {
    $custom_akg = null;
}

// Get AKG - always use custom (default to empty if not set)
if ($custom_akg && is_array($custom_akg) && !empty($custom_akg)) {
    $akg = $custom_akg;
} else {
    // Default empty AKG if no custom target set
    $akg = [];
    $custom_akg = []; // Ensure custom_akg is empty array for form display
}

// Get detailed analysis with AKG comparison
$detailed_analysis = calculateDetailedAnalysis($nutrition, $akg);
$recommendations = generateRecommendations($detailed_analysis);

// Recalculate summary based only on nutrients that have targets set by user
// This ensures summary only reflects nutrients relevant to this recipe
$detailed_analysis['summary'] = [
    'total_nutrients' => 0,
    'adequate_count' => 0,
    'deficient_count' => 0,
    'excess_count' => 0
];

// Only count nutrients that have targets set by user (from $akg)
foreach ($detailed_analysis['nutrients'] as $key => $nutrient) {
    // Only count if this nutrient has a target set by user
    if (isset($akg[$key]) && $akg[$key] > 0) {
        $detailed_analysis['summary']['total_nutrients']++;
        if ($nutrient['status'] === 'adequate') {
            $detailed_analysis['summary']['adequate_count']++;
        } elseif ($nutrient['status'] === 'deficient') {
            $detailed_analysis['summary']['deficient_count']++;
        } elseif ($nutrient['status'] === 'excess') {
            $detailed_analysis['summary']['excess_count']++;
        }
    }
}

// Also recalculate deficiencies and excesses arrays to only include nutrients with targets
// Create a mapping from nutrient name to key
$nutrient_name_to_key = [];
foreach ($detailed_analysis['nutrients'] as $key => $nutrient) {
    $nutrient_name_to_key[$nutrient['name']] = $key;
}

// Filter deficiencies
$detailed_analysis['deficiencies'] = array_values(array_filter($detailed_analysis['deficiencies'], function($def) use ($akg, $nutrient_name_to_key) {
    if (isset($nutrient_name_to_key[$def['nutrient']])) {
        $key = $nutrient_name_to_key[$def['nutrient']];
        return isset($akg[$key]) && $akg[$key] > 0;
    }
    return false;
}));

// Filter excesses
$detailed_analysis['excesses'] = array_values(array_filter($detailed_analysis['excesses'], function($exc) use ($akg, $nutrient_name_to_key) {
    if (isset($nutrient_name_to_key[$exc['nutrient']])) {
        $key = $nutrient_name_to_key[$exc['nutrient']];
        return isset($akg[$key]) && $akg[$key] > 0;
    }
    return false;
}));
?>

<div class="row mb-4">
    <div class="col-12">
        <a href="<?php echo BASE_URL; ?>recipes/index.php" class="btn btn-secondary mb-3">
            <i class="fas fa-arrow-left me-2"></i>Kembali
        </a>
        <h2 class="mb-0"><i class="fas fa-book me-2"></i><?php echo htmlspecialchars($recipe['name']); ?></h2>
        <p class="text-muted">Analisis gizi lengkap</p>
    </div>
</div>

<!-- Target Setting -->
<div class="row mb-4">
    <div class="col-12">
        <?php 
        // Ensure target is properly set - use custom_akg if available, otherwise empty array
        $target = $custom_akg ?: [];
        $readonly = true; // Read-only mode untuk halaman detail
        include __DIR__ . '/nutrition_target_form.php'; 
        ?>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6 mb-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-primary text-white">
                <i class="fas fa-info-circle me-2"></i>Informasi Resep
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <strong class="text-muted d-block mb-1">Deskripsi:</strong>
                    <p class="mb-0"><?php echo $recipe['description'] ? nl2br(htmlspecialchars($recipe['description'])) : '<em class="text-muted">Tidak ada deskripsi</em>'; ?></p>
                </div>
                <div class="mb-3">
                    <strong class="text-muted d-block mb-1">Porsi:</strong>
                    <span class="badge bg-info fs-6">
                        <i class="fas fa-users me-1"></i><?php echo $recipe['servings']; ?> porsi
                    </span>
                </div>
                <?php if ($recipe['instructions']): ?>
                    <div>
                        <strong class="text-muted d-block mb-1">Cara Membuat:</strong>
                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($recipe['instructions'])); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-success text-white">
                <i class="fas fa-list me-2"></i>Bahan-bahan
                <span class="badge bg-light text-dark ms-2"><?php echo count($ingredients); ?> item</span>
            </div>
            <div class="card-body">
                <?php if (empty($ingredients)): ?>
                    <div class="alert alert-warning mb-0">
                        <i class="fas fa-exclamation-triangle me-2"></i>Belum ada bahan yang ditambahkan
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Bahan</th>
                                    <th class="text-end">Jumlah</th>
                                    <th class="text-end">Energi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ingredients as $ing): 
                                    $energy = isset($ing['energy_kcal']) ? ($ing['amount_g'] / 100) * $ing['energy_kcal'] : 0;
                                ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($ing['name_id']); ?></strong>
                                            <br><small class="text-muted"><code><?php echo htmlspecialchars($ing['food_code'] ?? 'N/A'); ?></code></small>
                                        </td>
                                        <td class="text-end align-middle">
                                            <span class="badge bg-secondary"><?php echo formatNumber($ing['amount_g']); ?> g</span>
                                        </td>
                                        <td class="text-end align-middle">
                                            <strong class="text-danger"><?php echo formatNumber($energy, 0); ?> kcal</strong>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Detail Bahan-bahan -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-info">
            <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-list-alt me-2"></i>Detail Bahan-bahan
                </div>
                <div class="btn-group" role="group">
                    <button type="button" class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-download me-1"></i>Export
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <a class="dropdown-item" href="<?php echo BASE_URL; ?>resep/<?php echo htmlspecialchars($recipe['slug'] ?? 'resep-' . $recipe['id']); ?>/export-ingredients/excel">
                                <i class="fas fa-file-excel text-success me-2"></i>Export Excel
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="card-body">
                <div id="ingredientsDetailContent">
                    <?php
                    $targets = $custom_akg ?? [];
                    // Ensure target_price is included if it exists in custom_akg
                    if (isset($custom_akg['target_price'])) {
                        $targets['target_price'] = $custom_akg['target_price'];
                    }
                    $nutrientsToShow = [
                        ['key' => 'energy_kcal', 'label' => 'Energi', 'unit' => 'kcal'],
                        ['key' => 'moisture_g', 'label' => 'Air', 'unit' => 'g'],
                        ['key' => 'ash_g', 'label' => 'Abu', 'unit' => 'g'],
                        ['key' => 'copper_mg', 'label' => 'Tembaga', 'unit' => 'mg'],
                        ['key' => 'vit_b2_mg', 'label' => 'Riboflavin', 'unit' => 'mg'],
                        ['key' => 'protein_g', 'label' => 'Protein', 'unit' => 'g'],
                        ['key' => 'phosphorus_mg', 'label' => 'Fosfor', 'unit' => 'mg'],
                        ['key' => 'retinol_mcg', 'label' => 'Retinol', 'unit' => 'mcg'],
                        ['key' => 'vit_c_mg', 'label' => 'Vit C', 'unit' => 'mg'],
                        ['key' => 'fat_g', 'label' => 'Lemak', 'unit' => 'g'],
                        ['key' => 'iron_mg', 'label' => 'Besi', 'unit' => 'mg'],
                        ['key' => 'beta_carotene_mcg', 'label' => 'B-Karoten', 'unit' => 'mcg'],
                        ['key' => 'carbohydrate_g', 'label' => 'Karbohidrat', 'unit' => 'g'],
                        ['key' => 'sodium_g', 'label' => 'Natrium', 'unit' => 'g'],
                        ['key' => 'total_carotene_mcg', 'label' => 'Karoten Total', 'unit' => 'mcg'],
                        ['key' => 'fiber_g', 'label' => 'Serat', 'unit' => 'g'],
                        ['key' => 'sodium_mg', 'label' => 'Natrium', 'unit' => 'mg'],
                        ['key' => 'vit_b1_mg', 'label' => 'Thiamin', 'unit' => 'mg'],
                        ['key' => 'zinc_mg', 'label' => 'Seng', 'unit' => 'mg'],
                        ['key' => 'vit_b3_mg', 'label' => 'Niasin', 'unit' => 'mg']
                    ];
                    
                    // Sort: nutrients with targets first, then without targets (keep original order if both have or don't have targets)
                    usort($nutrientsToShow, function($a, $b) use ($targets) {
                        $aHasTarget = isset($targets[$a['key']]) && $targets[$a['key']] > 0;
                        $bHasTarget = isset($targets[$b['key']]) && $targets[$b['key']] > 0;
                        if ($aHasTarget && !$bHasTarget) return -1;
                        if (!$aHasTarget && $bHasTarget) return 1;
                        return 0; // Keep original order if both have or don't have targets
                    });
                    
                    // Calculate total amount - ensure we only count ingredients for this recipe
                    $totalAmount = 0;
                    foreach ($ingredients as $ing) {
                        $totalAmount += (float)($ing['amount_g'] ?? 0);
                    }
                    ?>
                    <style>
                        #ingredientsDetailTable {
                            width: 100%;
                            min-width: 1400px;
                            font-size: 0.8rem;
                            border-collapse: separate;
                            border-spacing: 0;
                        }
                        #ingredientsDetailTable thead {
                            position: sticky;
                            top: 0;
                            z-index: 20;
                        }
                        #ingredientsDetailTable th {
                            white-space: nowrap;
                            padding: 10px 6px !important;
                            background-color: #4a90e2 !important;
                            color: #ffffff !important;
                            border: 1px solid #2c5aa0 !important;
                            font-weight: 600;
                            text-align: center;
                            font-size: 0.8rem;
                            vertical-align: middle;
                            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                        }
                        #ingredientsDetailTable td {
                            padding: 8px 6px !important;
                            border: 1px solid #e0e0e0 !important;
                            vertical-align: middle;
                            background-color: #ffffff;
                            transition: background-color 0.2s ease;
                            font-size: 0.8rem;
                        }
                        #ingredientsDetailTable tbody tr {
                            border-bottom: 1px solid #e0e0e0;
                        }
                        #ingredientsDetailTable tbody tr:nth-child(even) {
                            background-color: #f8f9fa;
                        }
                        #ingredientsDetailTable tbody tr:hover {
                            background-color: #e8f4f8 !important;
                            transform: scale(1.001);
                            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
                        }
                        #ingredientsDetailTable th:first-child,
                        #ingredientsDetailTable td:first-child {
                            min-width: 50px;
                            width: 50px;
                            text-align: center;
                            font-weight: 600;
                        }
                        #ingredientsDetailTable th:nth-child(2),
                        #ingredientsDetailTable td:nth-child(2) {
                            min-width: 180px;
                            max-width: 200px;
                            text-align: left;
                            font-weight: 500;
                        }
                        #ingredientsDetailTable th:nth-child(3),
                        #ingredientsDetailTable td:nth-child(3) {
                            min-width: 70px;
                            text-align: right;
                        }
                        #ingredientsDetailTable th:nth-child(4),
                        #ingredientsDetailTable td:nth-child(4) {
                            min-width: 90px;
                            text-align: right;
                        }
                        #ingredientsDetailTable th:nth-child(5),
                        #ingredientsDetailTable td:nth-child(5) {
                            min-width: 90px;
                            text-align: right;
                        }
                        #ingredientsDetailTable th:nth-child(6),
                        #ingredientsDetailTable td:nth-child(6) {
                            min-width: 70px;
                            text-align: right;
                        }
                        #ingredientsDetailTable th:nth-child(7),
                        #ingredientsDetailTable td:nth-child(7) {
                            min-width: 80px;
                            text-align: right;
                        }
                        #ingredientsDetailTable th:nth-child(n+8),
                        #ingredientsDetailTable td:nth-child(n+8) {
                            min-width: 75px;
                            text-align: right;
                        }
                        #ingredientsDetailTable .table-primary {
                            background-color: #cfe2ff !important;
                            border-top: 3px solid #4a90e2 !important;
                            border-bottom: 3px solid #4a90e2 !important;
                        }
                        #ingredientsDetailTable .table-primary td {
                            background-color: #cfe2ff !important;
                            border-color: #4a90e2 !important;
                            font-size: 0.9rem;
                        }
                        #ingredientsDetailTable .table-info {
                            background-color: #d1ecf1 !important;
                            border-top: 3px solid #17a2b8 !important;
                            border-bottom: 3px solid #17a2b8 !important;
                        }
                        #ingredientsDetailTable .table-info td {
                            background-color: #d1ecf1 !important;
                            border-color: #17a2b8 !important;
                            font-size: 0.9rem;
                        }
                        #ingredientsDetailTable .table-warning {
                            background-color: #fff3cd !important;
                            border-top: 3px solid #ffc107 !important;
                            border-bottom: 3px solid #ffc107 !important;
                        }
                        #ingredientsDetailTable .table-warning td {
                            background-color: #fff3cd !important;
                            border-color: #ffc107 !important;
                            font-size: 0.9rem;
                        }
                        #ingredientsDetailTable tbody tr.table-info,
                        #ingredientsDetailTable tbody tr.table-primary,
                        #ingredientsDetailTable tbody tr.table-warning {
                            display: table-row !important;
                            visibility: visible !important;
                        }
                        #ingredientsDetailTable .badge {
                            font-size: 0.8rem;
                            padding: 5px 10px;
                            border-radius: 4px;
                            font-weight: 600;
                            box-shadow: 0 1px 3px rgba(0,0,0,0.2);
                        }
                        #ingredientsDetailTable .text-muted {
                            color: #6c757d !important;
                            font-style: italic;
                        }
                    </style>
                    <div class="table-responsive" style="overflow-x: auto; max-height: 500px; position: relative;">
                        <table id="ingredientsDetailTable" class="table table-bordered table-hover mb-0" style="margin-bottom: 0;">
                            <thead>
                                <tr>
                                    <th class="fw-bold">No</th>
                                    <th class="fw-bold">Nama Bahan</th>
                                    <th class="text-end fw-bold">Jumlah (g)</th>
                                    <th class="text-end fw-bold">Harga Standar/kg (Rp)</th>
                                    <th class="text-end fw-bold">Harga Bahan yang Digunakan (Rp)</th>
                                    <th class="text-end fw-bold">BDD (%)</th>
                                    <th class="text-end fw-bold">Berat Kotor (g)</th>
                                    <?php foreach ($nutrientsToShow as $nutrient): 
                                        $hasTarget = isset($targets[$nutrient['key']]) && $targets[$nutrient['key']] > 0;
                                        $targetIndicator = $hasTarget ? ' <i class="fas fa-star text-warning" style="font-size: 0.7rem;" title="Memiliki target"></i>' : '';
                                    ?>
                                        <th class="text-end fw-bold"><?php echo htmlspecialchars($nutrient['label']); ?> (<?php echo htmlspecialchars($nutrient['unit']); ?>)<?php echo $targetIndicator; ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ingredients as $index => $ing): ?>
                                    <tr>
                                        <td class="fw-semibold text-center"><?php echo $index + 1; ?></td>
                                        <td class="fw-medium"><?php echo htmlspecialchars($ing['name_id']); ?></td>
                                        <td class="text-end"><?php echo formatNumber($ing['amount_g']); ?></td>
                                        <td class="text-end"><?php echo $ing['price_per_kg'] > 0 ? formatNumber($ing['price_per_kg'], 0) : '-'; ?></td>
                                        <td class="text-end"><?php echo $ing['price'] > 0 ? formatNumber($ing['price'], 0) : '-'; ?></td>
                                        <?php 
                                        $yield_factor = isset($ing['yield_factor']) && $ing['yield_factor'] > 0 ? (float)$ing['yield_factor'] : 1.0;
                                        $bdd_percentage = $yield_factor * 100; // Convert to percentage
                                        ?>
                                        <td class="text-end"><?php echo formatNumber($bdd_percentage, 1); ?></td>
                                        <td class="text-end"><?php echo formatNumber($ing['gross_weight']); ?></td>
                                        <?php foreach ($nutrientsToShow as $nutrient): 
                                            // Calculate nutrition value exactly like API: (value per 100g) * (amount_g / 100)
                                            $nutrientValue = isset($ing[$nutrient['key']]) && $ing[$nutrient['key']] !== null ? (float)($ing[$nutrient['key']]) : 0;
                                            $factor = (float)($ing['amount_g']) / 100;
                                            $value = round($nutrientValue * $factor, 2); // Round to 2 decimal places like API
                                        ?>
                                            <td class="text-end"><?php echo formatNumber($value); ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                                
                                <!-- Total row -->
                                <tr class="table-primary fw-bold" style="position: sticky; bottom: 0; z-index: 15;">
                                    <td colspan="2" class="text-center"><strong>TOTAL</strong></td>
                                    <td class="text-end"><strong><?php echo formatNumber($totalAmount); ?></strong></td>
                                    <td class="text-end"><strong><?php echo $total_price_per_kg_value > 0 ? formatNumber($total_price_per_kg_value, 0) : '-'; ?></strong></td>
                                    <td class="text-end"><strong><?php echo $total_price > 0 ? formatNumber($total_price, 0) : '-'; ?></strong></td>
                                    <td class="text-end"><strong><?php echo $avg_bdd_percentage > 0 ? formatNumber($avg_bdd_percentage, 1) : '-'; ?></strong></td>
                                    <td class="text-end"><strong><?php echo formatNumber($total_gross_weight); ?></strong></td>
                                    <?php foreach ($nutrientsToShow as $nutrient): 
                                        $totalValue = $nutrition[$nutrient['key']] ?? 0;
                                    ?>
                                        <td class="text-end"><strong><?php echo formatNumber($totalValue); ?></strong></td>
                                    <?php endforeach; ?>
                                </tr>
                                
                                <!-- Target Kebutuhan Gizi row -->
                                <tr class="table-warning fw-semibold" style="position: sticky; bottom: 0; z-index: 14; display: table-row !important; visibility: visible !important;">
                                    <td colspan="2" class="text-center"><strong>Target Kebutuhan Gizi</strong></td>
                                    <td class="text-center text-muted">-</td>
                                    <td class="text-center text-muted">-</td>
                                    <?php 
                                    // Display target price
                                    $target_price = $targets['target_price'] ?? null;
                                    if ($target_price && $target_price > 0) {
                                        echo '<td class="text-end"><strong>' . formatNumber($target_price, 0) . '</strong></td>';
                                    } else {
                                        echo '<td class="text-center text-muted">-</td>';
                                    }
                                    ?>
                                    <td class="text-center text-muted">-</td>
                                    <td class="text-center text-muted">-</td>
                                    <?php 
                                    foreach ($nutrientsToShow as $nutrient): 
                                        $target = $targets[$nutrient['key']] ?? null;
                                        
                                        if ($target && $target > 0) {
                                            echo '<td class="text-end"><strong>' . formatNumber($target) . ' ' . htmlspecialchars($nutrient['unit']) . '</strong></td>';
                                        } else {
                                            echo '<td class="text-center text-muted">-</td>';
                                        }
                                    endforeach; 
                                    ?>
                                </tr>
                                
                                <!-- % Kecukupan row -->
                                <tr class="table-info fw-semibold" style="position: sticky; bottom: 0; z-index: 13; display: table-row !important; visibility: visible !important;">
                                    <td colspan="2" class="text-center"><strong>% Kecukupan</strong></td>
                                    <td class="text-center text-muted">-</td>
                                    <td class="text-center text-muted">-</td>
                                    <?php 
                                    // Calculate price percentage
                                    $target_price = $targets['target_price'] ?? null;
                                    $price_percentage = '-';
                                    $price_badge_class = '';
                                    $price_text_class = '';
                                    
                                    if ($target_price && $target_price > 0 && $total_price > 0) {
                                        $price_percentage = ($total_price / $target_price) * 100;
                                        
                                        // Status sederhana: Kurang, Cukup, Berlebih
                                        if ($price_percentage < 90) {
                                            $price_badge_class = 'bg-danger';
                                            $price_text_class = 'text-danger';
                                        } else if ($price_percentage > 110) {
                                            $price_badge_class = 'bg-warning';
                                            $price_text_class = 'text-warning';
                                        } else {
                                            $price_badge_class = 'bg-success';
                                            $price_text_class = 'text-success';
                                        }
                                        
                                        echo '<td class="text-center ' . $price_text_class . '"><span class="badge ' . $price_badge_class . '">' . formatNumber($price_percentage, 1) . '%</span></td>';
                                    } else {
                                        echo '<td class="text-center text-muted">-</td>';
                                    }
                                    ?>
                                    <td class="text-center text-muted">-</td>
                                    <td class="text-center text-muted">-</td>
                                    <?php 
                                    foreach ($nutrientsToShow as $nutrient): 
                                        $totalValue = $nutrition[$nutrient['key']] ?? 0;
                                        $target = $targets[$nutrient['key']] ?? null;
                                        
                                        if ($target && $target > 0) {
                                            $percentage = ($totalValue / $target) * 100;
                                            
                                            // Status sederhana: Kurang, Cukup, Berlebih
                                            // < 90%: Kurang (merah)
                                            // 90-110%: Cukup (hijau)
                                            // > 110%: Berlebih (kuning)
                                            
                                            if ($percentage < 90) {
                                                $badgeClass = 'bg-danger';
                                                $textClass = 'text-danger';
                                            } else if ($percentage > 110) {
                                                $badgeClass = 'bg-warning';
                                                $textClass = 'text-warning';
                                            } else {
                                                // 90-110%: Cukup (hijau)
                                                $badgeClass = 'bg-success';
                                                $textClass = 'text-success';
                                            }
                                            
                                            echo '<td class="text-center ' . $textClass . '"><span class="badge ' . $badgeClass . '">' . formatNumber($percentage, 1) . '%</span></td>';
                                        } else {
                                            echo '<td class="text-center text-muted">-</td>';
                                        }
                                    endforeach; 
                                    ?>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Real-time Nutrition Results -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-success">
            <div class="card-header bg-success text-white">
                <i class="fas fa-calculator me-2"></i>Hasil Perhitungan Nutrisi (Real-time)
            </div>
            <div class="card-body">
                <div id="nutritionResultsContent">
                    <?php
                    $targets = $custom_akg ?? [];
                    // Semua nutrisi menggunakan balance range 90-110%
                    
                    $displayNutrients = [
                        ['key' => 'energy_kcal', 'label' => 'Energi', 'unit' => 'kcal', 'icon' => '⚡'],
                        ['key' => 'protein_g', 'label' => 'Protein', 'unit' => 'g', 'icon' => '🥩'],
                        ['key' => 'fat_g', 'label' => 'Lemak', 'unit' => 'g', 'icon' => '🧈'],
                        ['key' => 'carbohydrate_g', 'label' => 'Karbohidrat', 'unit' => 'g', 'icon' => '🍞'],
                        ['key' => 'fiber_g', 'label' => 'Serat', 'unit' => 'g', 'icon' => '🌾'],
                        ['key' => 'moisture_g', 'label' => 'Air', 'unit' => 'g', 'icon' => '💧'],
                        ['key' => 'ash_g', 'label' => 'Abu', 'unit' => 'g', 'icon' => '🔥'],
                        ['key' => 'vit_c_mg', 'label' => 'Vitamin C', 'unit' => 'mg', 'icon' => '🍊'],
                        ['key' => 'vit_b1_mg', 'label' => 'Thiamin (B1)', 'unit' => 'mg', 'icon' => '💊'],
                        ['key' => 'vit_b2_mg', 'label' => 'Riboflavin (B2)', 'unit' => 'mg', 'icon' => '💊'],
                        ['key' => 'vit_b3_mg', 'label' => 'Niasin (B3)', 'unit' => 'mg', 'icon' => '💊'],
                        ['key' => 'iron_mg', 'label' => 'Besi', 'unit' => 'mg', 'icon' => '🔩'],
                        ['key' => 'zinc_mg', 'label' => 'Seng', 'unit' => 'mg', 'icon' => '⚙️'],
                        ['key' => 'calcium_mg', 'label' => 'Kalsium', 'unit' => 'mg', 'icon' => '🦴'],
                        ['key' => 'phosphorus_mg', 'label' => 'Fosfor', 'unit' => 'mg', 'icon' => '⚗️'],
                        ['key' => 'copper_mg', 'label' => 'Tembaga', 'unit' => 'mg', 'icon' => '🔶'],
                        ['key' => 'sodium_mg', 'label' => 'Natrium', 'unit' => 'mg', 'icon' => '🧂'],
                        ['key' => 'retinol_mcg', 'label' => 'Retinol', 'unit' => 'mcg', 'icon' => '👁️'],
                        ['key' => 'beta_carotene_mcg', 'label' => 'B-Karoten', 'unit' => 'mcg', 'icon' => '🥕'],
                        ['key' => 'total_carotene_mcg', 'label' => 'Karoten Total', 'unit' => 'mcg', 'icon' => '🥕']
                    ];
                    ?>
                    <div class="row g-3">
                        <?php foreach ($displayNutrients as $nutrient): 
                            $value = $nutrition[$nutrient['key']] ?? 0;
                            $target = $targets[$nutrient['key']] ?? null;
                            
                            if ($value > 0 || $nutrient['key'] === 'energy_kcal' || $nutrient['key'] === 'protein_g' || 
                                $nutrient['key'] === 'fat_g' || $nutrient['key'] === 'carbohydrate_g') {
                                
                                $borderClass = 'border-0';
                                $bgClass = 'bg-light';
                                $textColor = 'text-primary';
                                $badgeHtml = '';
                                
                                if ($target && $target > 0) {
                                    $percentage = ($value / $target) * 100;
                                    
                                    // Status sederhana: Kurang, Cukup, Berlebih
                                    // < 90%: Kurang (merah)
                                    // 90-110%: Cukup (hijau)
                                    // > 110%: Berlebih (kuning)
                                    
                                    if ($percentage < 90) {
                                        $borderClass = 'border-danger';
                                        $bgClass = 'bg-white';
                                        $textColor = 'text-danger';
                                        $badgeHtml = '<span class="badge bg-danger">' . formatNumber($percentage, 1) . '%</span>';
                                    } else if ($percentage > 110) {
                                        $borderClass = 'border-warning';
                                        $bgClass = 'bg-white';
                                        $textColor = 'text-warning';
                                        $badgeHtml = '<span class="badge bg-warning">' . formatNumber($percentage, 1) . '%</span>';
                                    } else {
                                        // 90-110%: Cukup (hijau)
                                        $borderClass = 'border-success';
                                        $bgClass = 'bg-white';
                                        $textColor = 'text-success';
                                        $badgeHtml = '<span class="badge bg-success">' . formatNumber($percentage, 1) . '%</span>';
                                    }
                                }
                        ?>
                            <div class="col-6 col-md-4 col-lg-3">
                                <div class="card <?php echo $borderClass . ' ' . $bgClass; ?> h-100 shadow-sm">
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-center justify-content-between mb-1">
                                            <div class="d-flex align-items-center">
                                                <span class="me-2"><?php echo $nutrient['icon']; ?></span>
                                                <small class="text-muted fw-bold"><?php echo htmlspecialchars($nutrient['label']); ?></small>
                                            </div>
                                            <?php echo $badgeHtml; ?>
                                        </div>
                                        <h5 class="mb-0 <?php echo $textColor; ?>"><?php echo formatNumber($value); ?> <small class="text-muted"><?php echo htmlspecialchars($nutrient['unit']); ?></small></h5>
                                        <?php if ($target): ?>
                                            <small class="text-muted">Target: <?php echo formatNumber($target); ?> <?php echo htmlspecialchars($nutrient['unit']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php 
                            }
                        endforeach; 
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Nutrition Summary -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-chart-pie me-2"></i>Rangkuman Nutrisi
            </div>
            <div class="card-body">
                <ul class="nav nav-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" data-bs-toggle="tab" href="#analysis">Analisis AKG</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#total">Total Resep</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#per-serving">Per Porsi</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#per-100g">Per 100g</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#chart">Grafik</a>
                    </li>
                </ul>
                
                <div class="tab-content mt-3">
                    <div id="analysis" class="tab-pane fade show active">
                        <?php 
                        // Pass recipe_id to ensure chart ID is unique per recipe
                        $chart_id_suffix = '_recipe_' . $recipe_id;
                        include __DIR__ . '/nutrition_analysis_detail.php'; 
                        ?>
                    </div>
                    <div id="total" class="tab-pane fade">
                        <?php $display_nutrition = $nutrition; include __DIR__ . '/nutrition_table.php'; ?>
                    </div>
                    <div id="per-serving" class="tab-pane fade">
                        <?php $display_nutrition = $nutrition_per_serving; include __DIR__ . '/nutrition_table.php'; ?>
                    </div>
                    <div id="per-100g" class="tab-pane fade">
                        <?php $display_nutrition = $nutrition_per_100g; include __DIR__ . '/nutrition_table.php'; ?>
                    </div>
                    <div id="chart" class="tab-pane fade">
                        <div class="row">
                            <div class="col-md-6">
                                <canvas id="macroChart_<?php echo $recipe_id; ?>" height="200"></canvas>
                            </div>
                            <div class="col-md-6">
                                <canvas id="vitaminChart_<?php echo $recipe_id; ?>" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Actions -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom">
                <i class="fas fa-cog me-2"></i>Aksi
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2 justify-content-center">
                    <a href="<?php echo BASE_URL; ?>resep/<?php echo htmlspecialchars($recipe['slug'] ?? 'resep-' . $recipe['id']); ?>/edit" class="btn btn-warning">
                        <i class="fas fa-edit me-2"></i>Edit Resep
                    </a>
                    <form method="POST" action="index.php" style="display: inline;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus resep \'<?php echo addslashes($recipe['name']); ?>\'? Tindakan ini tidak dapat dibatalkan!');">
                        <input type="hidden" name="action" value="delete_recipe">
                        <input type="hidden" name="id" value="<?php echo $recipe['id']; ?>">
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash me-2"></i>Hapus Resep
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Nutrition data from PHP
const nutritionData = <?php echo json_encode($nutrition); ?>;
const servings = <?php echo $recipe['servings']; ?>;

// Get nutrition targets from form (view.php uses different field names than edit.php)
function getNutritionTargets() {
    const targets = {};
    
    // Field names in view.php match the nutrition keys directly
    const fieldNames = [
        'energy_kcal', 'moisture_g', 'ash_g', 'copper_mg', 'vit_b2_mg', 'protein_g',
        'phosphorus_mg', 'retinol_mcg', 'vit_c_mg', 'fat_g', 'iron_mg', 'beta_carotene_mcg',
        'carbohydrate_g', 'sodium_g', 'total_carotene_mcg', 'fiber_g', 'sodium_mg',
        'vit_b1_mg', 'zinc_mg', 'vit_b3_mg', 'target_price'
    ];
    
    fieldNames.forEach(fieldName => {
        const input = document.querySelector(`input[name="${fieldName}"]`);
        if (input && input.value && parseFloat(input.value) > 0) {
            targets[fieldName] = parseFloat(input.value);
        }
    });
    
    return targets;
}

// Determine status based on intake vs target
// Status sederhana: Kurang, Cukup, Berlebih
// < 90%: Kurang (merah)
// 90-110%: Cukup (hijau)
// > 110%: Berlebih (kuning)
function getNutritionStatus(intake, target) {
    if (!target || target <= 0) {
        return { status: 'none', color: 'text-primary', border: 'border-0', badge: '' };
    }
    
    const percentage = (intake / target) * 100;
    
    // Status sederhana: Kurang, Cukup, Berlebih
    // < 90%: Kurang (merah)
    // 90-110%: Cukup (hijau)
    // > 110%: Berlebih (kuning)
    
    if (percentage < 90) {
        return { 
            status: 'kurang', 
            color: 'text-danger', 
            border: 'border-danger', 
            badge: 'bg-danger',
            percentage: percentage.toFixed(1)
        };
    } else if (percentage > 110) {
        return { 
            status: 'berlebih', 
            color: 'text-warning', 
            border: 'border-warning', 
            badge: 'bg-warning',
            percentage: percentage.toFixed(1)
        };
    } else {
        // 90-110%: Cukup (hijau)
        return { 
            status: 'cukup', 
            color: 'text-success', 
            border: 'border-success', 
            badge: 'bg-success',
            percentage: percentage.toFixed(1)
        };
    }
}

// Format number with Indonesian locale
function formatNumber(num, decimals = 2) {
    return new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    }).format(num);
}

// Update nutrition results display
function updateNutritionResults() {
    const targets = getNutritionTargets();
    
    // Balance range: 90-110% dari target untuk semua nutrisi
    const thresholds = {
        'energy_kcal': { low: 0.9, high: 1.1 },
        'protein_g': { low: 0.9, high: 1.1 },
        'fat_g': { low: 0.9, high: 1.1 },
        'carbohydrate_g': { low: 0.9, high: 1.1 },
        'fiber_g': { low: 0.9, high: 1.1 },
        'moisture_g': { low: 0.9, high: 1.1 },
        'ash_g': { low: 0.9, high: 1.1 },
        'vit_c_mg': { low: 0.9, high: 1.1 },
        'vit_b1_mg': { low: 0.9, high: 1.1 },
        'vit_b2_mg': { low: 0.9, high: 1.1 },
        'vit_b3_mg': { low: 0.9, high: 1.1 },
        'iron_mg': { low: 0.9, high: 1.1 },
        'zinc_mg': { low: 0.9, high: 1.1 },
        'calcium_mg': { low: 0.9, high: 1.1 },
        'phosphorus_mg': { low: 0.9, high: 1.1 },
        'copper_mg': { low: 0.9, high: 1.1 },
        'sodium_mg': { low: 0.9, high: 1.1 },
        'retinol_mcg': { low: 0.9, high: 1.1 },
        'beta_carotene_mcg': { low: 0.9, high: 1.1 },
        'total_carotene_mcg': { low: 0.9, high: 1.1 }
    };
    
    const nutrients = [
        { key: 'energy_kcal', label: 'Energi', unit: 'kcal', icon: '⚡' },
        { key: 'protein_g', label: 'Protein', unit: 'g', icon: '🥩' },
        { key: 'fat_g', label: 'Lemak', unit: 'g', icon: '🧈' },
        { key: 'carbohydrate_g', label: 'Karbohidrat', unit: 'g', icon: '🍞' },
        { key: 'fiber_g', label: 'Serat', unit: 'g', icon: '🌾' },
        { key: 'moisture_g', label: 'Air', unit: 'g', icon: '💧' },
        { key: 'ash_g', label: 'Abu', unit: 'g', icon: '🔥' },
        { key: 'vit_c_mg', label: 'Vitamin C', unit: 'mg', icon: '🍊' },
        { key: 'vit_b1_mg', label: 'Thiamin (B1)', unit: 'mg', icon: '💊' },
        { key: 'vit_b2_mg', label: 'Riboflavin (B2)', unit: 'mg', icon: '💊' },
        { key: 'vit_b3_mg', label: 'Niasin (B3)', unit: 'mg', icon: '💊' },
        { key: 'iron_mg', label: 'Besi', unit: 'mg', icon: '🔩' },
        { key: 'zinc_mg', label: 'Seng', unit: 'mg', icon: '⚙️' },
        { key: 'calcium_mg', label: 'Kalsium', unit: 'mg', icon: '🦴' },
        { key: 'phosphorus_mg', label: 'Fosfor', unit: 'mg', icon: '⚗️' },
        { key: 'copper_mg', label: 'Tembaga', unit: 'mg', icon: '🔶' },
        { key: 'sodium_mg', label: 'Natrium', unit: 'mg', icon: '🧂' },
        { key: 'retinol_mcg', label: 'Retinol', unit: 'mcg', icon: '👁️' },
        { key: 'beta_carotene_mcg', label: 'B-Karoten', unit: 'mcg', icon: '🥕' },
        { key: 'total_carotene_mcg', label: 'Karoten Total', unit: 'mcg', icon: '🥕' }
    ];
    
    let html = '<div class="row g-3">';
    
    nutrients.forEach(nutrient => {
        const value = nutritionData[nutrient.key] || 0;
        const target = targets[nutrient.key];
        
        if (value > 0 || nutrient.key === 'energy_kcal' || nutrient.key === 'protein_g' || 
            nutrient.key === 'fat_g' || nutrient.key === 'carbohydrate_g') {
            
            // Get status if target is set (semua menggunakan 90-110%)
            const statusInfo = target ? getNutritionStatus(value, target) : { 
                status: 'none', 
                color: 'text-primary', 
                border: 'border-0', 
                badge: '' 
            };
            
            let borderClass = statusInfo.border || 'border-0';
            let bgClass = statusInfo.status === 'none' ? 'bg-light' : 'bg-white';
            let textColor = statusInfo.color || 'text-primary';
            
            html += `
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="card ${borderClass} ${bgClass} h-100 shadow-sm">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <div class="d-flex align-items-center">
                                    <span class="me-2">${nutrient.icon}</span>
                                    <small class="text-muted fw-bold">${nutrient.label}</small>
                                </div>
                                ${statusInfo.badge ? `<span class="badge ${statusInfo.badge}">${statusInfo.percentage}%</span>` : ''}
                            </div>
                            <h5 class="mb-0 ${textColor}">${formatNumber(value)} <small class="text-muted">${nutrient.unit}</small></h5>
                            ${target ? `<small class="text-muted">Target: ${formatNumber(target)} ${nutrient.unit}</small>` : ''}
                        </div>
                    </div>
                </div>
            `;
        }
    });
    
    html += '</div>';
    
    document.getElementById('nutritionResultsContent').innerHTML = html;
    updateIngredientsDetailTable(targets);
}

// Update ingredients detail table
function updateIngredientsDetailTable(targets) {
    const table = document.getElementById('ingredientsDetailTable');
    if (!table) return;
    
    // Semua nutrisi menggunakan balance range 90-110%
    
    // Update % Kecukupan row - ensure it exists and is visible
    const percentageRow = table.querySelector('tr.table-info');
    if (percentageRow) {
        // Make sure the row is visible
        percentageRow.style.display = 'table-row';
        percentageRow.style.visibility = 'visible';
        
        const cells = percentageRow.querySelectorAll('td');
        let cellIndex = 3; // Start from 4th column (after No, Nama, Jumlah)
        
        // Skip Harga Standar/kg, Harga Bahan yang Digunakan, and Berat Kotor columns (cellIndex 3, 4, and 5)
        // These columns don't have percentage, so skip them
        cellIndex += 3; // Skip to nutrition columns (after No, Nama, Jumlah, Harga/kg, Harga Digunakan, Berat Kotor)
        
        const nutrientKeys = [
            'energy_kcal', 'moisture_g', 'ash_g', 'copper_mg', 'vit_b2_mg', 'protein_g',
            'phosphorus_mg', 'retinol_mcg', 'vit_c_mg', 'fat_g', 'iron_mg', 'beta_carotene_mcg',
            'carbohydrate_g', 'sodium_g', 'total_carotene_mcg', 'fiber_g', 'sodium_mg',
            'vit_b1_mg', 'zinc_mg', 'vit_b3_mg'
        ];
        
        nutrientKeys.forEach(key => {
            if (cells[cellIndex]) {
                const totalValue = nutritionData[key] || 0;
                const target = targets[key];
                
                if (target && target > 0) {
                    const percentage = (totalValue / target) * 100;
                    
                    // Status sederhana: Kurang, Cukup, Berlebih
                    // < 90%: Kurang (merah)
                    // 90-110%: Cukup (hijau)
                    // > 110%: Berlebih (kuning)
                    
                    let badgeClass = 'bg-secondary';
                    let textClass = '';
                    
                    if (percentage < 90) {
                        badgeClass = 'bg-danger';
                        textClass = 'text-danger';
                    } else if (percentage > 110) {
                        badgeClass = 'bg-warning';
                        textClass = 'text-warning';
                    } else {
                        // 90-110%: Cukup (hijau)
                        badgeClass = 'bg-success';
                        textClass = 'text-success';
                    }
                    
                    cells[cellIndex].innerHTML = `<span class="badge ${badgeClass}" style="font-size: 0.85rem; padding: 4px 8px;">${formatNumber(percentage, 1)}%</span>`;
                    cells[cellIndex].className = `text-end ${textClass}`;
                } else {
                    cells[cellIndex].innerHTML = '<span class="text-muted">-</span>';
                    cells[cellIndex].className = 'text-end text-muted';
                }
            }
            cellIndex++;
        });
    } else {
        console.warn('Percentage row (table-info) not found in ingredients detail table');
    }
}

// Debounce function
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Add event listeners to nutrition target inputs
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('input[name^="nutrition_"]').forEach(input => {
        input.addEventListener('input', debounce(updateNutritionResults, 500));
        input.addEventListener('change', updateNutritionResults);
    });
});

// Charts - Use unique IDs per recipe to avoid conflicts
const macroChartId = 'macroChart_<?php echo $recipe_id; ?>';
const vitaminChartId = 'vitaminChart_<?php echo $recipe_id; ?>';

// Destroy existing charts if they exist to avoid conflicts
if (window.chartInstances) {
    if (window.chartInstances[macroChartId]) {
        window.chartInstances[macroChartId].destroy();
    }
    if (window.chartInstances[vitaminChartId]) {
        window.chartInstances[vitaminChartId].destroy();
    }
} else {
    window.chartInstances = {};
}

const macroCtx = document.getElementById(macroChartId);
if (macroCtx) {
    window.chartInstances[macroChartId] = new Chart(macroCtx.getContext('2d'), {
        type: 'pie',
        data: {
            labels: ['Protein', 'Lemak', 'Karbohidrat'],
            datasets: [{
                data: [
                    <?php echo ($nutrition['protein_g'] ?? 0) * 4; ?>,
                    <?php echo ($nutrition['fat_g'] ?? 0) * 9; ?>,
                    <?php echo ($nutrition['carbohydrate_g'] ?? 0) * 4; ?>
                ],
                backgroundColor: ['#667eea', '#f59e0b', '#10b981']
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });
}

const vitaminCtx = document.getElementById(vitaminChartId);
if (vitaminCtx) {
    window.chartInstances[vitaminChartId] = new Chart(vitaminCtx.getContext('2d'), {
        type: 'bar',
        data: {
            labels: ['Vit A', 'Vit B1', 'Vit B2', 'Vit B3', 'Vit B6', 'Vit B9', 'Vit C', 'Vit D', 'Vit E'],
            datasets: [{
                label: 'Vitamin (per 100g)',
                data: [
                    <?php echo $nutrition['vit_a_mcg'] ?? 0; ?>,
                    <?php echo $nutrition['vit_b1_mg'] ?? 0; ?>,
                    <?php echo $nutrition['vit_b2_mg'] ?? 0; ?>,
                    <?php echo $nutrition['vit_b3_mg'] ?? 0; ?>,
                    <?php echo $nutrition['vit_b6_mg'] ?? 0; ?>,
                    <?php echo $nutrition['vit_b9_mcg'] ?? 0; ?>,
                    <?php echo $nutrition['vit_c_mg'] ?? 0; ?>,
                    <?php echo $nutrition['vit_d_mcg'] ?? 0; ?>,
                    <?php echo $nutrition['vit_e_mg'] ?? 0; ?>
                ],
                backgroundColor: '#667eea'
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
}

</script>


<?php require_once __DIR__ . '/../includes/footer.php'; 
?>

