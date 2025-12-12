<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
$auth->requireLogin();
$current_user = $auth->getCurrentUser();

$db = Database::getInstance()->getConnection();

// Get recipe by slug or ID (backward compatibility)
$recipe = null;
$id = 0;

if (isset($_GET['slug']) && !empty($_GET['slug'])) {
    // Try to get by slug
    $recipe = getRecipeBySlug($_GET['slug'], $current_user['id']);
    
    // If slug not found and slug starts with 'resep-', try to extract ID
    if (!$recipe && strpos($_GET['slug'], 'resep-') === 0) {
        $possible_id = (int)str_replace('resep-', '', $_GET['slug']);
        if ($possible_id > 0) {
            $stmt = $db->prepare("SELECT * FROM recipes WHERE id = ? AND user_id = ?");
            $stmt->execute([$possible_id, $current_user['id']]);
            $recipe = $stmt->fetch();
        }
    }
}

if (!$recipe && isset($_GET['id']) && (int)$_GET['id'] > 0) {
    // Backward compatibility: get by ID
    $id = (int)$_GET['id'];
$stmt = $db->prepare("SELECT * FROM recipes WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $current_user['id']]);
$recipe = $stmt->fetch();
}

if (!$recipe) {
    header('Location: ' . BASE_URL . 'recipes/index.php');
    exit;
}

$id = (int)$recipe['id'];
$success = '';
$error = '';

// Handle nutrition target BEFORE processing recipe (Custom Only)
// This handles target updates that happen before recipe form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['name'])) {
    // Save custom target (when target is updated separately, not with recipe form)
    $custom_target = [];
    $nutrients = ['energy_kcal', 'protein_g', 'fat_g', 'carbohydrate_g', 'fiber_g', 'moisture_g', 'ash_g',
                 'retinol_mcg', 'vit_c_mg', 'beta_carotene_mcg', 'total_carotene_mcg',
                 'vit_b1_mg', 'vit_b2_mg', 'vit_b3_mg',
                 'iron_mg', 'phosphorus_mg', 'copper_mg', 'sodium_mg', 'zinc_mg'];
    
    foreach ($nutrients as $nut) {
        $post_key = 'nutrition_' . $nut;
        if (isset($_POST[$post_key]) && $_POST[$post_key] !== '' && $_POST[$post_key] !== '0') {
            $custom_target[$nut] = (float)$_POST[$post_key];
        }
    }
    
    // Handle sodium_g separately
    if (isset($_POST['nutrition_sodium_g']) && $_POST['nutrition_sodium_g'] !== '' && $_POST['nutrition_sodium_g'] !== '0') {
        $custom_target['sodium_g'] = (float)$_POST['nutrition_sodium_g'];
    }
    
    // Handle target_price separately
    if (isset($_POST['nutrition_target_price']) && $_POST['nutrition_target_price'] !== '' && $_POST['nutrition_target_price'] !== '0') {
        $custom_target['target_price'] = (float)$_POST['nutrition_target_price'];
    }
    
    // Save to database (persistent storage)
    $save_result = false;
    if (!empty($custom_target)) {
        $save_result = saveRecipeNutritionTarget($id, $current_user['id'], $custom_target);
        if (!$save_result) {
            // Log error but don't stop the process
            error_log("Failed to save nutrition target for recipe ID: $id, User ID: " . $current_user['id']);
        }
        // Also save to session for backward compatibility
        $_SESSION['custom_nutrition_target_' . $id] = $custom_target;
    } else {
        // Clear target if all fields are empty - delete from database
        $db = Database::getInstance()->getConnection();
        try {
            $checkTable = $db->query("SHOW TABLES LIKE 'recipe_nutrition_targets'");
            if ($checkTable->rowCount() > 0) {
                $delStmt = $db->prepare("DELETE FROM recipe_nutrition_targets WHERE recipe_id = ? AND user_id = ?");
                $delStmt->execute([$id, $current_user['id']]);
            }
        } catch (PDOException $e) {
            // Table doesn't exist, ignore
        }
        unset($_SESSION['custom_nutrition_target_' . $id]);
    }
}

// Process POST first (before any output)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'])) {
    $name = sanitize($_POST['name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $servings = (int)($_POST['servings'] ?? 1);
    $instructions = sanitize($_POST['instructions'] ?? '');
    
    // Save custom target when recipe form is submitted
    $custom_target = [];
    $nutrients = ['energy_kcal', 'protein_g', 'fat_g', 'carbohydrate_g', 'fiber_g', 'moisture_g', 'ash_g',
                 'retinol_mcg', 'vit_c_mg', 'beta_carotene_mcg', 'total_carotene_mcg',
                 'vit_b1_mg', 'vit_b2_mg', 'vit_b3_mg',
                 'iron_mg', 'phosphorus_mg', 'copper_mg', 'sodium_mg', 'zinc_mg'];
    
    foreach ($nutrients as $nut) {
        $post_key = 'nutrition_' . $nut;
        if (isset($_POST[$post_key]) && $_POST[$post_key] !== '' && $_POST[$post_key] !== '0') {
            $value = (float)$_POST[$post_key];
            if ($value > 0) {
                $custom_target[$nut] = $value;
            }
        }
    }
    
    // Handle sodium_g separately
    if (isset($_POST['nutrition_sodium_g']) && $_POST['nutrition_sodium_g'] !== '' && $_POST['nutrition_sodium_g'] !== '0') {
        $value = (float)$_POST['nutrition_sodium_g'];
        if ($value > 0) {
            $custom_target['sodium_g'] = $value;
        }
    }
    
    // Handle target_price separately
    if (isset($_POST['nutrition_target_price']) && $_POST['nutrition_target_price'] !== '' && $_POST['nutrition_target_price'] !== '0') {
        $value = (float)$_POST['nutrition_target_price'];
        if ($value > 0) {
            $custom_target['target_price'] = $value;
        }
    }
    
    // Save to database (persistent storage)
    $save_result = false;
    if (!empty($custom_target)) {
        $save_result = saveRecipeNutritionTarget($id, $current_user['id'], $custom_target);
        if (!$save_result) {
            // Log error but don't stop recipe update
            error_log("Failed to save nutrition target for recipe ID: $id, User ID: " . $current_user['id']);
        }
    } else {
        // Clear target if all fields are empty - delete from database
        $db = Database::getInstance()->getConnection();
        try {
            $checkTable = $db->query("SHOW TABLES LIKE 'recipe_nutrition_targets'");
            if ($checkTable->rowCount() > 0) {
                $delStmt = $db->prepare("DELETE FROM recipe_nutrition_targets WHERE recipe_id = ? AND user_id = ?");
                $delStmt->execute([$id, $current_user['id']]);
            }
        } catch (PDOException $e) {
            // Table doesn't exist, ignore
        }
    }
    
    // Also save to session for backward compatibility
    $_SESSION['custom_nutrition_target_' . $id] = $custom_target;
    
    // Check if slug column exists
    $slug_column_exists = false;
    try {
        $checkColumn = $db->query("SHOW COLUMNS FROM recipes LIKE 'slug'");
        $slug_column_exists = $checkColumn->rowCount() > 0;
    } catch (PDOException $e) {
        $slug_column_exists = false;
    }
    
    // Generate new slug if name changed and column exists
    $new_slug = null;
    if ($slug_column_exists) {
        $new_slug = generateSlug($name, $current_user['id']);
    }
    
    // Update recipe (with or without slug)
    if ($slug_column_exists && $new_slug) {
        $stmt = $db->prepare("UPDATE recipes SET name = ?, slug = ?, description = ?, servings = ?, instructions = ? WHERE id = ? AND user_id = ?");
        $success = $stmt->execute([$name, $new_slug, $description, $servings, $instructions, $id, $current_user['id']]);
    } else {
    $stmt = $db->prepare("UPDATE recipes SET name = ?, description = ?, servings = ?, instructions = ? WHERE id = ? AND user_id = ?");
        $success = $stmt->execute([$name, $description, $servings, $instructions, $id, $current_user['id']]);
    }
    
    if ($success) {
        // Save nutrition target to database (if not already saved above)
        if (!empty($custom_target)) {
            $target_save_result = saveRecipeNutritionTarget($id, $current_user['id'], $custom_target);
            if (!$target_save_result) {
                // Log error but don't stop recipe update
                error_log("Failed to save nutrition target for recipe ID: $id after recipe update");
            }
        }
        
        // Delete old ingredients
        $delStmt = $db->prepare("DELETE FROM recipe_ingredients WHERE recipe_id = ?");
        $delStmt->execute([$id]);
        
        // Insert new ingredients
        if (!empty($_POST['ingredients'])) {
            // Check if price_per_kg column exists, if not use notes column to store JSON with price
            $ingStmt = $db->prepare("INSERT INTO recipe_ingredients (recipe_id, food_id, amount_g, notes) VALUES (?, ?, ?, ?)");
            foreach ($_POST['ingredients'] as $ing) {
                $food_id = (int)($ing['food_id'] ?? 0);
                $amount = (float)($ing['amount'] ?? 0);
                $price_per_kg = isset($ing['price_per_kg']) && $ing['price_per_kg'] !== '' ? (float)$ing['price_per_kg'] : 0;
                // BDD input is in percentage, convert to yield_factor (divide by 100)
                $yield_factor_percentage = isset($ing['yield_factor']) && $ing['yield_factor'] !== '' ? (float)$ing['yield_factor'] : 0;
                $yield_factor = $yield_factor_percentage > 0 ? $yield_factor_percentage / 100 : null;
                
                // Store price and yield_factor in notes as JSON (no notes field anymore)
                $notes_data = [];
                if ($price_per_kg > 0) {
                    $notes_data['price_per_kg'] = $price_per_kg;
                }
                // Store custom yield_factor if set (only if different from database default)
                if ($yield_factor !== null) {
                    $notes_data['yield_factor'] = $yield_factor;
                }
                $notes_final = !empty($notes_data) ? json_encode($notes_data) : '';
                
                if ($food_id > 0 && $amount > 0) {
                    $ingStmt->execute([$id, $food_id, $amount, $notes_final]);
                }
            }
        }
        
        // Redirect before output - langsung ke halaman detail resep dengan slug
        // Save nutrition target to database (if not already saved above)
        if (!empty($custom_target)) {
            $target_save_result = saveRecipeNutritionTarget($id, $current_user['id'], $custom_target);
            if (!$target_save_result) {
                // Log error but don't stop recipe update
                error_log("Failed to save nutrition target for recipe ID: $id after recipe update");
            }
        }
        
        // Redirect before output - langsung ke halaman detail resep dengan slug atau ID
        if ($slug_column_exists && $new_slug) {
            header('Location: ' . BASE_URL . 'resep/' . $new_slug);
        } else {
            header('Location: ' . BASE_URL . 'recipes/view.php?id=' . $id);
        }
        exit;
    } else {
        $error = 'Gagal memperbarui resep!';
    }
}

// Get nutrition target from database first, fallback to session
$custom_nutrition_target = getRecipeNutritionTarget($id, $current_user['id']);
if (!$custom_nutrition_target && isset($_SESSION['custom_nutrition_target_' . $id])) {
    // Fallback to session for backward compatibility
    $custom_nutrition_target = $_SESSION['custom_nutrition_target_' . $id];
    // Migrate session data to database
    if (!empty($custom_nutrition_target)) {
        saveRecipeNutritionTarget($id, $current_user['id'], $custom_nutrition_target);
    }
}
if (!$custom_nutrition_target) {
    $custom_nutrition_target = [];
}

// Get ingredients
$stmt = $db->prepare("SELECT * FROM recipe_ingredients WHERE recipe_id = ?");
$stmt->execute([$id]);
$ingredients_raw = $stmt->fetchAll();

// Parse price from notes (stored as JSON)
$ingredients = [];
foreach ($ingredients_raw as $ing) {
    $notes_data = [];
    if (!empty($ing['notes'])) {
        $decoded = json_decode($ing['notes'], true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $notes_data = $decoded;
        } else {
            // If notes is not JSON, treat it as plain text notes
            $notes_data['notes'] = $ing['notes'];
        }
    }
    
    // Extract price, yield_factor (BDD), and notes
    $ing['price_per_kg'] = isset($notes_data['price_per_kg']) ? (float)$notes_data['price_per_kg'] : 0;
    $ing['custom_yield_factor'] = isset($notes_data['yield_factor']) ? (float)$notes_data['yield_factor'] : null; // Custom BDD if set
    $ing['notes'] = isset($notes_data['notes']) ? $notes_data['notes'] : '';
    $ingredients[] = $ing;
}

// Foods will be loaded via AJAX, but we need existing selected values
$existing_food_ids = [];
foreach ($ingredients as $ing) {
    if ($ing['food_id']) {
        $existing_food_ids[] = $ing['food_id'];
    }
}

// Get only existing selected foods for display
$existing_foods = [];
if (!empty($existing_food_ids)) {
    $placeholders = implode(',', array_fill(0, count($existing_food_ids), '?'));
    $foodsStmt = $db->prepare("SELECT f.id, f.food_code, f.name_id, f.name_en, fs.name as source_name, f.is_verified, f.yield_factor
                             FROM foods f 
                             LEFT JOIN food_sources fs ON f.food_source_id = fs.id
                             WHERE f.id IN ($placeholders)
                             ORDER BY f.name_id");
    $foodsStmt->execute($existing_food_ids);
    $existing_foods = $foodsStmt->fetchAll();
}

$page_title = 'Edit Resep';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <a href="<?php echo BASE_URL; ?>recipes/index.php" class="btn btn-secondary mb-3">
            <i class="fas fa-arrow-left me-2"></i>Kembali
        </a>
        <h2 class="mb-0"><i class="fas fa-edit me-2"></i>Edit Resep</h2>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<form method="POST" action="">
    <div class="row">
        <!-- Informasi Resep -->
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-info-circle me-2"></i>Informasi Resep
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12 mb-3">
                        <label for="name" class="form-label">Nama Resep <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($recipe['name']); ?>" required>
                    </div>
                    
                        <div class="col-md-12 mb-3">
                        <label for="description" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($recipe['description']); ?></textarea>
                    </div>
                    
                        <div class="col-md-6 mb-3">
                            <label for="servings" class="form-label">Jumlah Porsi</label>
                            <input type="number" class="form-control" id="servings" name="servings" value="<?php echo $recipe['servings']; ?>" min="1" required>
                    </div>
                    
                        <div class="col-md-12 mb-3">
                        <label for="instructions" class="form-label">Cara Membuat</label>
                        <textarea class="form-control" id="instructions" name="instructions" rows="5"><?php echo htmlspecialchars($recipe['instructions']); ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Nutrition Target Form - Full Width -->
    <div class="row">
        <div class="col-12">
            <!-- Nutrition Target Form -->
            <div class="card mb-4 border-primary">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <div>
                        <i class="fas fa-bullseye me-2"></i><strong>Target Kebutuhan Gizi</strong>
                        <small class="ms-2 opacity-75 d-none d-md-inline">(Untuk perbandingan dengan asupan nutrisi)</small>
                    </div>
                    <button type="button" class="btn btn-sm btn-light" data-bs-toggle="collapse" data-bs-target="#nutritionTargetCollapse" aria-expanded="true">
                        <i class="fas fa-chevron-down"></i>
                    </button>
                </div>
                <div class="collapse show" id="nutritionTargetCollapse">
                    <div class="card-body">
                        <div class="alert alert-info border-info mb-4">
                            <div class="d-flex align-items-start">
                                <i class="fas fa-info-circle fa-2x me-3 mt-1"></i>
                                <div>
                                    <h6 class="alert-heading mb-2">
                                        <strong>Input Manual Target Gizi</strong>
                                    </h6>
                                    <p class="mb-0 small">
                                        Isi nilai target kebutuhan gizi sesuai kebutuhan. Kosongkan field yang tidak perlu diisi. Nilai yang diisi akan digunakan sebagai acuan untuk perbandingan dengan asupan nutrisi dari resep.
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <div id="customNutritionInputs">
                            <div class="row g-3">
                                <!-- Urutan sesuai permintaan: Energi, Air, Abu, Tembaga, Riboflavin, Protein, Fosfor, Retinol, Vit C, Lemak, Besi, B-Karoten, Karbohidrat, Natrium (g), Karoten Total, Serat, Natrium (mg), Thiamin, Target Harga -->
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-label small fw-bold text-muted">Energi (kcal)</label>
                                    <input type="number" step="0.01" class="form-control" name="nutrition_energy_kcal" 
                                           value="<?php echo $custom_nutrition_target['energy_kcal'] ?? '0'; ?>" placeholder="0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-label small fw-bold text-muted">Air (g)</label>
                                    <input type="number" step="0.01" class="form-control" name="nutrition_moisture_g" 
                                           value="<?php echo $custom_nutrition_target['moisture_g'] ?? '0'; ?>" placeholder="0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-label small fw-bold text-muted">Abu (g)</label>
                                    <input type="number" step="0.01" class="form-control" name="nutrition_ash_g" 
                                           value="<?php echo $custom_nutrition_target['ash_g'] ?? '0'; ?>" placeholder="0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-label small fw-bold text-muted">Tembaga (mg)</label>
                                    <input type="number" step="0.01" class="form-control" name="nutrition_copper_mg" 
                                           value="<?php echo $custom_nutrition_target['copper_mg'] ?? '0'; ?>" placeholder="0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-label small fw-bold text-muted">Riboflavin (mg)</label>
                                    <input type="number" step="0.001" class="form-control" name="nutrition_vit_b2_mg" 
                                           value="<?php echo $custom_nutrition_target['vit_b2_mg'] ?? '0'; ?>" placeholder="0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-label small fw-bold text-muted">Protein (g)</label>
                                    <input type="number" step="0.01" class="form-control" name="nutrition_protein_g" 
                                           value="<?php echo $custom_nutrition_target['protein_g'] ?? '0'; ?>" placeholder="0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-label small fw-bold text-muted">Fosfor (mg)</label>
                                    <input type="number" step="0.01" class="form-control" name="nutrition_phosphorus_mg" 
                                           value="<?php echo $custom_nutrition_target['phosphorus_mg'] ?? '0'; ?>" placeholder="0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-label small fw-bold text-muted">Retinol (mcg)</label>
                                    <input type="number" step="0.01" class="form-control" name="nutrition_retinol_mcg" 
                                           value="<?php echo $custom_nutrition_target['retinol_mcg'] ?? '0'; ?>" placeholder="0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-label small fw-bold text-muted">Vit C (mg)</label>
                                    <input type="number" step="0.01" class="form-control" name="nutrition_vit_c_mg" 
                                           value="<?php echo $custom_nutrition_target['vit_c_mg'] ?? '0'; ?>" placeholder="0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-label small fw-bold text-muted">Lemak (g)</label>
                                    <input type="number" step="0.01" class="form-control" name="nutrition_fat_g" 
                                           value="<?php echo $custom_nutrition_target['fat_g'] ?? '0'; ?>" placeholder="0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-label small fw-bold text-muted">Besi (mg)</label>
                                    <input type="number" step="0.01" class="form-control" name="nutrition_iron_mg" 
                                           value="<?php echo $custom_nutrition_target['iron_mg'] ?? '0'; ?>" placeholder="0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-label small fw-bold text-muted">B-Karoten (mcg)</label>
                                    <input type="number" step="0.01" class="form-control" name="nutrition_beta_carotene_mcg" 
                                           value="<?php echo $custom_nutrition_target['beta_carotene_mcg'] ?? '0'; ?>" placeholder="0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-label small fw-bold text-muted">Karbohidrat (g)</label>
                                    <input type="number" step="0.01" class="form-control" name="nutrition_carbohydrate_g" 
                                           value="<?php echo $custom_nutrition_target['carbohydrate_g'] ?? '0'; ?>" placeholder="0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-label small fw-bold text-muted">Natrium (g)</label>
                                    <input type="number" step="0.01" class="form-control" name="nutrition_sodium_g" 
                                           value="<?php echo $custom_nutrition_target['sodium_g'] ?? '0'; ?>" placeholder="0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-label small fw-bold text-muted">Karoten Total (mcg)</label>
                                    <input type="number" step="0.01" class="form-control" name="nutrition_total_carotene_mcg" 
                                           value="<?php echo $custom_nutrition_target['total_carotene_mcg'] ?? '0'; ?>" placeholder="0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-label small fw-bold text-muted">Serat (g)</label>
                                    <input type="number" step="0.01" class="form-control" name="nutrition_fiber_g" 
                                           value="<?php echo $custom_nutrition_target['fiber_g'] ?? '0'; ?>" placeholder="0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-label small fw-bold text-muted">Natrium (mg)</label>
                                    <input type="number" step="0.01" class="form-control" name="nutrition_sodium_mg" 
                                           value="<?php echo $custom_nutrition_target['sodium_mg'] ?? '0'; ?>" placeholder="0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-label small fw-bold text-muted">Thiamin (mg)</label>
                                    <input type="number" step="0.001" class="form-control" name="nutrition_vit_b1_mg" 
                                           value="<?php echo $custom_nutrition_target['vit_b1_mg'] ?? '0'; ?>" placeholder="0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-label small fw-bold text-muted">Seng (mg)</label>
                                    <input type="number" step="0.01" class="form-control" name="nutrition_zinc_mg" 
                                           value="<?php echo $custom_nutrition_target['zinc_mg'] ?? '0'; ?>" placeholder="0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-label small fw-bold text-muted">Niasin (mg)</label>
                                    <input type="number" step="0.001" class="form-control" name="nutrition_vit_b3_mg" 
                                           value="<?php echo $custom_nutrition_target['vit_b3_mg'] ?? '0'; ?>" placeholder="0">
                                </div>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <label class="form-label small fw-bold text-muted">Target Harga (Rp)</label>
                                    <input type="number" step="0.01" class="form-control" name="nutrition_target_price" 
                                           value="<?php echo $custom_nutrition_target['target_price'] ?? '0'; ?>" placeholder="0">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Ingredients - Full Width -->
    <div class="row">
        <div class="col-12">
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="fas fa-list me-2"></i>Bahan-bahan</span>
            <button type="button" class="btn btn-sm btn-success" id="addIngredient">
                <i class="fas fa-plus me-1"></i>Tambah Bahan
            </button>
        </div>
        <div class="card-body">
            <div id="ingredientsList">
                <?php foreach ($ingredients as $idx => $ing): ?>
                    <div class="row mb-3 ingredient-row">
                        <div class="col-md-4">
                            <select class="form-select food-select" name="ingredients[<?php echo $idx; ?>][food_id]" required>
                                <option value="">Pilih Makanan...</option>
                                <?php 
                                // Show selected food if exists
                                foreach ($existing_foods as $food): 
                                    if ($food['id'] == $ing['food_id']):
                                        $name = htmlspecialchars($food['name_id']);
                                        if ($food['name_en']) {
                                            $name .= ' (' . htmlspecialchars($food['name_en']) . ')';
                                        }
                                        if ($food['source_name']) {
                                            $name .= ' [' . htmlspecialchars($food['source_name']) . ']';
                                        }
                                        if (!$food['is_verified']) {
                                            $name .= ' ⚠ Belum Terverifikasi';
                                        }
                                ?>
                                    <option value="<?php echo $food['id']; ?>" selected><?php echo $name; ?></option>
                                <?php 
                                    endif;
                                endforeach; 
                                ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="number" class="form-control" name="ingredients[<?php echo $idx; ?>][amount]" value="<?php echo $ing['amount_g']; ?>" placeholder="Gram" step="0.01" min="0" required>
                        </div>
                        <div class="col-md-2">
                            <input type="number" class="form-control" name="ingredients[<?php echo $idx; ?>][price_per_kg]" value="<?php echo isset($ing['price_per_kg']) && $ing['price_per_kg'] > 0 ? $ing['price_per_kg'] : ''; ?>" placeholder="Harga/kg (Rp)" step="0.01" min="0">
                        </div>
                        <div class="col-md-2">
                            <?php 
                            // Get BDD from database for this food
                            $food_bdd = null;
                            foreach ($existing_foods as $food) {
                                if ($food['id'] == $ing['food_id']) {
                                    $food_bdd = isset($food['yield_factor']) && $food['yield_factor'] > 0 ? (float)$food['yield_factor'] * 100 : 100;
                                    break;
                                }
                            }
                            // Use custom BDD if set, otherwise use database BDD
                            $bdd_value = isset($ing['custom_yield_factor']) && $ing['custom_yield_factor'] !== null ? $ing['custom_yield_factor'] * 100 : ($food_bdd !== null ? $food_bdd : '');
                            ?>
                            <input type="number" class="form-control bdd-input-<?php echo $idx; ?>" name="ingredients[<?php echo $idx; ?>][yield_factor]" placeholder="BDD (%)" step="0.1" min="0" max="100" value="<?php echo $bdd_value !== '' ? number_format($bdd_value, 1, '.', '') : ''; ?>">
                            <small class="text-muted">Dari database: <span class="bdd-from-db-<?php echo $idx; ?>"><?php echo $food_bdd !== null ? number_format($food_bdd, 1) . '%' : '-'; ?></span></small>
                        </div>
                        <div class="col-md-1">
                            <button type="button" class="btn btn-sm btn-danger remove-ingredient">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Detail Bahan-bahan -->
    <div class="row">
        <div class="col-12">
            <div class="card mb-4 border-info" id="ingredientsDetailCard" style="display: none;">
                <div class="card-header bg-info text-white">
                    <i class="fas fa-list-alt me-2"></i>Detail Bahan-bahan
                </div>
                <div class="card-body">
                    <div id="ingredientsDetailContent">
                        <div class="text-center">
                            <div class="spinner-border text-info" role="status">
                                <span class="visually-hidden">Memuat...</span>
                            </div>
                            <p class="mt-2 mb-0">Memuat detail bahan...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Real-time Nutrition Results -->
    <div class="row">
        <div class="col-12">
            <div class="card mb-4 border-success" id="nutritionResultsCard" style="display: none;">
                <div class="card-header bg-success text-white">
                    <i class="fas fa-calculator me-2"></i>Hasil Perhitungan Nutrisi (Real-time)
                </div>
                <div class="card-body">
                    <div id="nutritionResultsContent">
                        <div class="text-center">
                            <div class="spinner-border text-success" role="status">
                                <span class="visually-hidden">Menghitung...</span>
                            </div>
                            <p class="mt-2 mb-0">Menghitung nutrisi...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Rangkuman Nutrisi -->
    <div class="row">
        <div class="col-12">
            <div class="card mb-4 border-primary" id="nutritionSummaryCard" style="display: none;">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-chart-pie me-2"></i>Rangkuman Nutrisi
                </div>
                <div class="card-body">
                    <div id="nutritionSummaryContent">
                        <div class="text-center">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Memuat...</span>
                            </div>
                            <p class="mt-2 mb-0">Memuat rangkuman...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Submit Buttons -->
    <div class="row">
        <div class="col-12">
    <div class="text-end">
        <a href="<?php echo BASE_URL; ?>recipes/index.php" class="btn btn-secondary">Batal</a>
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-save me-2"></i>Simpan Perubahan
        </button>
            </div>
        </div>
    </div>
</form>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
let ingredientCount = <?php echo count($ingredients); ?>;

function initSelect2ForRow(selectElement, selectedValue = null) {
    const $select = $(selectElement);
    
    // If has selected value, load it first
    const initData = [];
    if (selectedValue) {
        initData.push({
            id: selectedValue.id,
            text: selectedValue.text
        });
    }
    
    $select.select2({
        placeholder: 'Ketik untuk mencari makanan...',
        allowClear: true,
        width: '100%',
        data: initData,
        ajax: {
            url: '<?php echo BASE_URL; ?>ajax/search-foods.php',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    q: params.term,
                    page: params.page || 1
                };
            },
            processResults: function (data) {
                return {
                    results: data.results,
                    pagination: {
                        more: data.pagination.more
                    }
                };
            },
            cache: true
        },
        minimumInputLength: 0,
        language: {
            noResults: function() {
                return "Tidak ditemukan. Coba kata kunci lain.";
            },
            searching: function() {
                return "Mencari...";
            },
            inputTooShort: function() {
                return "Ketik untuk mencari atau scroll untuk melihat lebih banyak";
            }
        }
    });
}

// Debounce function to limit API calls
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

// Calculate nutrition from ingredients
function calculateNutrition() {
    const ingredients = [];
    const rows = document.querySelectorAll('.ingredient-row');
    
    rows.forEach(row => {
        const foodSelect = row.querySelector('select[name*="[food_id]"]');
        const amountInput = row.querySelector('input[name*="[amount]"]');
        const priceInput = row.querySelector('input[name*="[price_per_kg]"]');
        
        if (foodSelect && amountInput) {
            // Get value from Select2 if it's initialized, otherwise use native value
            let foodId = '';
            if ($(foodSelect).hasClass('select2-hidden-accessible')) {
                // Select2 is initialized, use jQuery val()
                foodId = $(foodSelect).val() || '';
            } else {
                // Select2 not initialized yet, use native value
                foodId = foodSelect.value || '';
            }
            
            const amount = parseFloat(amountInput.value) || 0;
            const pricePerKg = parseFloat(priceInput?.value) || 0;
            
            if (foodId && amount > 0) {
                ingredients.push({
                    food_id: foodId,
                    amount: amount,
                    price_per_kg: pricePerKg
                });
            }
        }
    });
    
    // Check if there are any ingredient rows (even if not filled)
    const hasRows = document.querySelectorAll('.ingredient-row').length > 0;
    
    if (ingredients.length === 0) {
        // If no rows at all, hide cards
        if (!hasRows) {
            const detailCard = document.getElementById('ingredientsDetailCard');
            const resultsCard = document.getElementById('nutritionResultsCard');
            const summaryCard = document.getElementById('nutritionSummaryCard');
            if (detailCard) detailCard.style.display = 'none';
            if (resultsCard) resultsCard.style.display = 'none';
            if (summaryCard) summaryCard.style.display = 'none';
            return;
        }
        
        // Check if any row has food selected or amount filled (partial data)
        let hasPartialData = false;
        rows.forEach(row => {
            const foodSelect = row.querySelector('select[name*="[food_id]"]');
            const amountInput = row.querySelector('input[name*="[amount]"]');
            
            if (foodSelect && amountInput) {
                let foodId = '';
                if ($(foodSelect).hasClass('select2-hidden-accessible')) {
                    foodId = $(foodSelect).val() || '';
                } else {
                    foodId = foodSelect.value || '';
                }
                const amount = parseFloat(amountInput.value) || 0;
                
                if (foodId || amount > 0) {
                    hasPartialData = true;
                }
            }
        });
        
        // Only show info message if there are rows but no data at all
        // If there's partial data, don't show info (calculation will happen when complete)
        if (!hasPartialData) {
            const detailCard = document.getElementById('ingredientsDetailCard');
            const resultsCard = document.getElementById('nutritionResultsCard');
            const summaryCard = document.getElementById('nutritionSummaryCard');
            const detailContent = document.getElementById('ingredientsDetailContent');
            const resultsContent = document.getElementById('nutritionResultsContent');
            const summaryContent = document.getElementById('nutritionSummaryContent');
            
            if (detailCard && resultsCard && summaryCard) {
                detailCard.style.display = 'block';
                resultsCard.style.display = 'block';
                summaryCard.style.display = 'block';
            }
            
            if (detailContent) {
                detailContent.innerHTML = '<div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>Silakan pilih makanan dan isi jumlah untuk melihat detail bahan-bahan.</div>';
            }
            if (resultsContent) {
                resultsContent.innerHTML = '<div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>Silakan pilih makanan dan isi jumlah untuk melihat hasil perhitungan nutrisi.</div>';
            }
            if (summaryContent) {
                summaryContent.innerHTML = '<div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>Silakan pilih makanan dan isi jumlah untuk melihat rangkuman nutrisi.</div>';
            }
        } else {
            // Has partial data, hide cards until complete data is available
            const detailCard = document.getElementById('ingredientsDetailCard');
            const resultsCard = document.getElementById('nutritionResultsCard');
            const summaryCard = document.getElementById('nutritionSummaryCard');
            if (detailCard) detailCard.style.display = 'none';
            if (resultsCard) resultsCard.style.display = 'none';
            if (summaryCard) summaryCard.style.display = 'none';
        }
        return;
    }
    
    // Show loading for all cards
    const detailCard = document.getElementById('ingredientsDetailCard');
    const resultsCard = document.getElementById('nutritionResultsCard');
    const summaryCard = document.getElementById('nutritionSummaryCard');
    const detailContent = document.getElementById('ingredientsDetailContent');
    const resultsContent = document.getElementById('nutritionResultsContent');
    const summaryContent = document.getElementById('nutritionSummaryContent');
    
    if (!detailCard || !resultsCard || !summaryCard || !detailContent || !resultsContent || !summaryContent) return;
    
    detailCard.style.display = 'block';
    resultsCard.style.display = 'block';
    summaryCard.style.display = 'block';
    
    detailContent.innerHTML = `
        <div class="text-center">
            <div class="spinner-border text-info" role="status">
                <span class="visually-hidden">Memuat...</span>
            </div>
            <p class="mt-2 mb-0">Memuat detail bahan...</p>
        </div>
    `;
    
    resultsContent.innerHTML = `
        <div class="text-center">
            <div class="spinner-border text-success" role="status">
                <span class="visually-hidden">Menghitung...</span>
            </div>
            <p class="mt-2 mb-0">Menghitung nutrisi...</p>
        </div>
    `;
    
    summaryContent.innerHTML = `
        <div class="text-center">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Memuat...</span>
            </div>
            <p class="mt-2 mb-0">Memuat rangkuman...</p>
        </div>
    `;
    
    // Call API
    fetch('<?php echo BASE_URL; ?>ajax/calculate-nutrition.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            ingredients: JSON.stringify(ingredients)
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.nutrition) {
            // Display ingredients detail
            if (data.ingredients && data.ingredients.length > 0) {
                displayIngredientsDetail(data.ingredients, data.nutrition);
            }
            
            // Display nutrition results
            displayNutritionResults(data.nutrition);
            
            // Display nutrition summary
            displayNutritionSummary(data.nutrition);
        } else {
            resultsContent.innerHTML = '<div class="alert alert-warning">Gagal menghitung nutrisi</div>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        resultsContent.innerHTML = '<div class="alert alert-danger">Terjadi kesalahan saat menghitung nutrisi</div>';
    });
}

// Get nutrition targets from form
function getNutritionTargets() {
    const targets = {};
    
    // Map form field names to nutrition keys
    const fieldMap = {
        'nutrition_energy_kcal': 'energy_kcal',
        'nutrition_moisture_g': 'moisture_g',
        'nutrition_ash_g': 'ash_g',
        'nutrition_copper_mg': 'copper_mg',
        'nutrition_vit_b2_mg': 'vit_b2_mg',
        'nutrition_protein_g': 'protein_g',
        'nutrition_phosphorus_mg': 'phosphorus_mg',
        'nutrition_retinol_mcg': 'retinol_mcg',
        'nutrition_vit_c_mg': 'vit_c_mg',
        'nutrition_fat_g': 'fat_g',
        'nutrition_iron_mg': 'iron_mg',
        'nutrition_beta_carotene_mcg': 'beta_carotene_mcg',
        'nutrition_carbohydrate_g': 'carbohydrate_g',
        'nutrition_sodium_g': 'sodium_g',
        'nutrition_total_carotene_mcg': 'total_carotene_mcg',
        'nutrition_fiber_g': 'fiber_g',
        'nutrition_sodium_mg': 'sodium_mg',
        'nutrition_vit_b1_mg': 'vit_b1_mg',
        'nutrition_zinc_mg': 'zinc_mg',
        'nutrition_vit_b3_mg': 'vit_b3_mg'
    };
    
    Object.keys(fieldMap).forEach(fieldName => {
        const input = document.querySelector(`input[name="${fieldName}"]`);
        if (input && input.value && parseFloat(input.value) > 0) {
            targets[fieldMap[fieldName]] = parseFloat(input.value);
        }
    });
    
    // Get target price
    const targetPriceInput = document.querySelector('input[name="nutrition_target_price"]');
    if (targetPriceInput && targetPriceInput.value && parseFloat(targetPriceInput.value) > 0) {
        targets['target_price'] = parseFloat(targetPriceInput.value);
    }
    
    return targets;
}

// Determine status based on intake vs target
// Status sederhana: Kurang, Cukup, Berlebih
// < 90%: Kurang (merah)
// 90-110%: Cukup (hijau)
// > 110%: Berlebih (kuning)
function getNutritionStatus(intake, target) {
    if (!target || target <= 0) {
        return { status: 'none', color: '', border: '', badge: '' };
    }
    
    const percentage = (intake / target) * 100;
    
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

// Display ingredients detail table
function displayIngredientsDetail(ingredients, totalNutrition) {
    const targets = getNutritionTargets();
    
    const allNutrients = [
        { key: 'energy_kcal', label: 'Energi', unit: 'kcal' },
        { key: 'moisture_g', label: 'Air', unit: 'g' },
        { key: 'ash_g', label: 'Abu', unit: 'g' },
        { key: 'copper_mg', label: 'Tembaga', unit: 'mg' },
        { key: 'vit_b2_mg', label: 'Riboflavin', unit: 'mg' },
        { key: 'protein_g', label: 'Protein', unit: 'g' },
        { key: 'phosphorus_mg', label: 'Fosfor', unit: 'mg' },
        { key: 'retinol_mcg', label: 'Retinol', unit: 'mcg' },
        { key: 'vit_c_mg', label: 'Vit C', unit: 'mg' },
        { key: 'fat_g', label: 'Lemak', unit: 'g' },
        { key: 'iron_mg', label: 'Besi', unit: 'mg' },
        { key: 'beta_carotene_mcg', label: 'B-Karoten', unit: 'mcg' },
        { key: 'carbohydrate_g', label: 'Karbohidrat', unit: 'g' },
        { key: 'sodium_g', label: 'Natrium', unit: 'g' },
        { key: 'total_carotene_mcg', label: 'Karoten Total', unit: 'mcg' },
        { key: 'fiber_g', label: 'Serat', unit: 'g' },
        { key: 'sodium_mg', label: 'Natrium', unit: 'mg' },
        { key: 'vit_b1_mg', label: 'Thiamin', unit: 'mg' },
        { key: 'zinc_mg', label: 'Seng', unit: 'mg' },
        { key: 'vit_b3_mg', label: 'Niasin', unit: 'mg' }
    ];
    
    // Sort: nutrients with targets first, then without targets
    const nutrientsToShow = allNutrients.sort((a, b) => {
        const aHasTarget = targets[a.key] && targets[a.key] > 0;
        const bHasTarget = targets[b.key] && targets[b.key] > 0;
        
        if (aHasTarget && !bHasTarget) return -1;
        if (!aHasTarget && bHasTarget) return 1;
        return 0; // Keep original order if both have or don't have targets
    });
    
    // Calculate total amount
    let html = `
        <style>
            #ingredientsDetailTable {
                width: 100%;
                min-width: 1800px;
                font-size: 0.9rem;
            }
            #ingredientsDetailTable th {
                white-space: nowrap;
                padding: 12px 8px !important;
                background-color: #f8f9fa !important;
                border: 1px solid #dee2e6 !important;
                font-weight: 600;
                text-align: center;
            }
            #ingredientsDetailTable td {
                padding: 10px 8px !important;
                border: 1px solid #dee2e6 !important;
                vertical-align: middle;
            }
            #ingredientsDetailTable th:first-child,
            #ingredientsDetailTable td:first-child {
                min-width: 50px;
                text-align: center;
            }
            #ingredientsDetailTable th:nth-child(2),
            #ingredientsDetailTable td:nth-child(2) {
                min-width: 200px;
                text-align: left;
            }
            #ingredientsDetailTable th:nth-child(3),
            #ingredientsDetailTable td:nth-child(3) {
                min-width: 60px;
                width: 60px;
            }
            #ingredientsDetailTable th:nth-child(n+4),
            #ingredientsDetailTable td:nth-child(n+4) {
                min-width: 90px;
            }
            #ingredientsDetailTable tbody tr:hover {
                background-color: #f5f5f5;
            }
            #ingredientsDetailTable .table-primary {
                background-color: #cfe2ff !important;
            }
            #ingredientsDetailTable .table-info {
                background-color: #d1ecf1 !important;
            }
        </style>
        <div class="table-responsive" style="overflow-x: auto; max-height: 600px;">
            <table id="ingredientsDetailTable" class="table table-bordered table-hover">
                <thead>
                    <tr>
                        <th class="fw-bold">No</th>
                        <th class="fw-bold">Nama Bahan</th>
                        <th class="text-end fw-bold">Jumlah (g)</th>
                        <th class="text-end fw-bold">Harga Standar/kg<br><small class="text-muted">(Rp)</small></th>
                        <th class="text-end fw-bold">Harga Bahan<br>yang Digunakan<br><small class="text-muted">(Rp)</small></th>
                        <th class="text-end fw-bold">BDD<br><small class="text-muted">(%)</small></th>
                        <th class="text-end fw-bold">Berat Kotor<br><small class="text-muted">(g)</small></th>
    `;
    
    nutrientsToShow.forEach(nutrient => {
        const hasTarget = targets[nutrient.key] && targets[nutrient.key] > 0;
        const targetIndicator = hasTarget ? ' <i class="fas fa-star text-warning" style="font-size: 0.7rem;" title="Memiliki target"></i>' : '';
        html += `<th class="text-end fw-bold">${nutrient.label}<br><small class="text-muted">(${nutrient.unit})</small>${targetIndicator}</th>`;
    });
    
    html += `
                    </tr>
                </thead>
                <tbody>
    `;
    
    // Calculate totals
    let totalAmount = 0;
    let totalPrice = 0;
    let totalGrossWeight = 0;
    let totalPricePerKg = 0;
    let pricePerKgCount = 0; // Count ingredients with price_per_kg > 0
    let totalYieldFactor = 0;
    let yieldFactorCount = 0; // Count ingredients with yield_factor > 0
    
    // Display ingredients
    ingredients.forEach((ing, index) => {
        const pricePerKg = ing.price_per_kg || 0;
        const yieldFactor = ing.yield_factor || 1.0;
        const bddPercentage = yieldFactor * 100; // Convert to percentage
        const grossWeight = ing.gross_weight || ing.amount_g || 0;
        const price = ing.price || 0; // Harga bahan yang digunakan (sudah dihitung di API)
        const amountG = ing.amount_g || 0;
        
        totalAmount += amountG;
        totalPrice += price;
        totalGrossWeight += grossWeight;
        
        // Calculate average price per kg
        if (pricePerKg > 0) {
            totalPricePerKg += pricePerKg;
            pricePerKgCount++;
        }
        
        // Calculate average yield factor (BDD)
        if (yieldFactor > 0) {
            totalYieldFactor += yieldFactor;
            yieldFactorCount++;
        }
        
        html += `
            <tr>
                <td class="fw-semibold text-center">${index + 1}</td>
                <td class="fw-medium">${ing.name}</td>
                <td class="text-end">${formatNumber(ing.amount_g)}</td>
                <td class="text-end">${pricePerKg > 0 ? formatNumber(pricePerKg, 0) : '-'}</td>
                <td class="text-end">${price > 0 ? formatNumber(price, 0) : '-'}</td>
                <td class="text-end">${formatNumber(bddPercentage, 1)}</td>
                <td class="text-end">${formatNumber(grossWeight)}</td>
        `;
        
        nutrientsToShow.forEach(nutrient => {
            const value = ing.nutrition[nutrient.key] || 0;
            html += `<td class="text-end">${formatNumber(value)}</td>`;
        });
        
        html += `</tr>`;
    });
    
    // Calculate total price per kg (sum, not average)
    const totalPricePerKgValue = totalPricePerKg;
    
    // Calculate average BDD (yield factor)
    const avgYieldFactor = yieldFactorCount > 0 ? totalYieldFactor / yieldFactorCount : 0;
    const avgBDDPercentage = avgYieldFactor * 100;
    
    // Total row
    html += `
            <tr class="table-primary fw-bold">
                <td colspan="2" class="text-end"><strong>TOTAL</strong></td>
                <td class="text-end"><strong>${formatNumber(totalAmount)}</strong></td>
                <td class="text-end"><strong>${totalPricePerKgValue > 0 ? formatNumber(totalPricePerKgValue, 0) : '-'}</strong></td>
                <td class="text-end"><strong>${totalPrice > 0 ? formatNumber(totalPrice, 0) : '-'}</strong></td>
                <td class="text-end"><strong>${avgBDDPercentage > 0 ? formatNumber(avgBDDPercentage, 1) : '-'}</strong></td>
                <td class="text-end"><strong>${formatNumber(totalGrossWeight)}</strong></td>
    `;
    
    nutrientsToShow.forEach(nutrient => {
        const totalValue = totalNutrition[nutrient.key] || 0;
        html += `<td class="text-end"><strong>${formatNumber(totalValue)}</strong></td>`;
    });
    
    html += `</tr>`;
    
    // % Kecukupan row
    const targetPrice = targets['target_price'] || 0;
    let pricePercentage = '-';
    let priceBadgeClass = '';
    let priceTextClass = '';
    
    if (targetPrice > 0 && totalPrice > 0) {
        const percentage = (totalPrice / targetPrice) * 100;
        pricePercentage = percentage.toFixed(1) + '%';
        
        // Status sederhana: Kurang, Cukup, Berlebih
        if (percentage < 90) {
            priceBadgeClass = 'bg-danger';
            priceTextClass = 'text-danger';
        } else if (percentage > 110) {
            priceBadgeClass = 'bg-warning';
            priceTextClass = 'text-warning';
        } else {
            priceBadgeClass = 'bg-success';
            priceTextClass = 'text-success';
        }
    }
    
    html += `
            <tr class="table-info fw-semibold">
                <td colspan="2" class="text-end"><strong>% Kecukupan</strong></td>
                <td class="text-end text-muted">-</td>
                <td class="text-end text-muted">-</td>
                <td class="text-end ${priceTextClass}">${pricePercentage !== '-' ? `<span class="badge ${priceBadgeClass}" style="font-size: 0.85rem; padding: 4px 8px;">${pricePercentage}</span>` : '-'}</td>
                <td class="text-end text-muted">-</td>
                <td class="text-end text-muted">-</td>
    `;
    
    nutrientsToShow.forEach(nutrient => {
        const totalValue = totalNutrition[nutrient.key] || 0;
        const target = targets[nutrient.key];
        
        if (target && target > 0) {
            const percentage = (totalValue / target) * 100;
            let badgeClass = 'bg-secondary';
            let textClass = '';
            
            // Status sederhana: Kurang, Cukup, Berlebih
            // < 90%: Kurang (merah)
            // 90-110%: Cukup (hijau)
            // > 110%: Berlebih (kuning)
            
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
            
            html += `<td class="text-end ${textClass}"><span class="badge ${badgeClass}" style="font-size: 0.85rem; padding: 4px 8px;">${percentage.toFixed(1)}%</span></td>`;
        } else {
            html += `<td class="text-end text-muted">-</td>`;
        }
    });
    
    html += `</tr>`;
    
    html += `
                </tbody>
            </table>
        </div>
    `;
    
    const content = document.getElementById('ingredientsDetailContent');
    if (content) {
        content.innerHTML = html;
    }
}

// Calculate detailed analysis
function calculateDetailedAnalysis(nutrition, targets) {
    const analysis = {
        nutrients: {},
        deficiencies: [],
        excesses: [],
        adequate: [],
        summary: {
            total_nutrients: 0,
            adequate_count: 0,
            deficient_count: 0,
            excess_count: 0
        }
    };
    
    // Balance range: 90-110% dari target untuk semua nutrisi
    const thresholds = {
        'energy_kcal': { low: 0.9, high: 1.1 },
        'protein_g': { low: 0.9, high: 1.1 },
        'fat_g': { low: 0.9, high: 1.1 },
        'carbohydrate_g': { low: 0.9, high: 1.1 },
        'fiber_g': { low: 0.9, high: 1.1 },
        'moisture_g': { low: 0.9, high: 1.1, display_only: true },
        'ash_g': { low: 0.9, high: 1.1, display_only: true },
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
        'retinol_mcg': { low: 0.9, high: 1.1, display_only: true },
        'beta_carotene_mcg': { low: 0.9, high: 1.1, display_only: true },
        'total_carotene_mcg': { low: 0.9, high: 1.1, display_only: true }
    };
    
    const nutrientInfo = {
        'energy_kcal': { name: 'Energi (kkal)', unit: 'kcal' },
        'protein_g': { name: 'Protein', unit: 'g' },
        'fat_g': { name: 'Lemak Total', unit: 'g' },
        'carbohydrate_g': { name: 'Karbohidrat', unit: 'g' },
        'fiber_g': { name: 'Serat', unit: 'g' },
        'moisture_g': { name: 'Air', unit: 'g' },
        'ash_g': { name: 'Abu', unit: 'g' },
        'vit_c_mg': { name: 'Vitamin C (Asam Askorbat)', unit: 'mg' },
        'vit_b1_mg': { name: 'Vitamin B1 (Tiamin)', unit: 'mg' },
        'vit_b2_mg': { name: 'Vitamin B2 (Riboflavin)', unit: 'mg' },
        'vit_b3_mg': { name: 'Vitamin B3 (Niasin)', unit: 'mg' },
        'iron_mg': { name: 'Besi (Fe)', unit: 'mg' },
        'zinc_mg': { name: 'Seng (Zn)', unit: 'mg' },
        'calcium_mg': { name: 'Kalsium (Ca)', unit: 'mg' },
        'phosphorus_mg': { name: 'Fosfor (P)', unit: 'mg' },
        'copper_mg': { name: 'Tembaga (Cu)', unit: 'mg' },
        'sodium_mg': { name: 'Natrium (Na)', unit: 'mg' },
        'retinol_mcg': { name: 'Retinol', unit: 'mcg' },
        'beta_carotene_mcg': { name: 'Beta-Karoten', unit: 'mcg' },
        'total_carotene_mcg': { name: 'Total Karoten', unit: 'mcg' }
    };
    
    Object.keys(nutrition).forEach(key => {
        if (!nutrientInfo[key]) return;
        
        const intake = nutrition[key] || 0;
        const requirement = targets[key] || 0;
        const info = nutrientInfo[key];
        
        let percentage = 0;
        let status = 'adequate';
        let statusLabel = 'Cukup';
        let statusClass = 'success';
        
        if (requirement > 0) {
            percentage = (intake / requirement) * 100;
            
            // Status sederhana: Kurang, Cukup, Berlebih
            // < 90%: Kurang (merah)
            // 90-110%: Cukup (hijau)
            // > 110%: Berlebih (kuning)
            
            if (percentage < 90) {
                status = 'deficient';
                statusLabel = 'Kurang';
                statusClass = 'danger';
            } else if (percentage > 110) {
                status = 'excess';
                statusLabel = 'Berlebih';
                statusClass = 'warning';
            } else {
                // 90-110%: Cukup (hijau)
                status = 'adequate';
                statusLabel = 'Cukup';
                statusClass = 'success';
            }
        }
        
        const diff = requirement > 0 ? (intake - requirement) : 0;
        
        analysis.nutrients[key] = {
            name: info.name,
            unit: info.unit,
            intake: intake,
            requirement: requirement,
            difference: diff,
            percentage: percentage,
            status: status,
            status_label: statusLabel,
            status_class: statusClass,
            display_only: false
        };
        
        if (requirement > 0 && intake > 0) {
            analysis.summary.total_nutrients++;
            
            if (status === 'adequate') {
                analysis.adequate.push(key);
                analysis.summary.adequate_count++;
            } else if (status === 'deficient') {
                analysis.deficiencies.push({
                    nutrient: info.name,
                    unit: info.unit,
                    intake: intake,
                    requirement: requirement,
                    deficit: requirement - intake,
                    percentage: percentage
                });
                analysis.summary.deficient_count++;
            } else if (status === 'excess') {
                analysis.excesses.push({
                    nutrient: info.name,
                    unit: info.unit,
                    intake: intake,
                    recommended_max: requirement * 1.1,
                    excess: intake - (requirement * 1.1),
                    percentage: percentage
                });
                analysis.summary.excess_count++;
            }
        }
    });
    
    return analysis;
}

// Display nutrition summary
function displayNutritionSummary(nutrition) {
    const targets = getNutritionTargets();
    const analysis = calculateDetailedAnalysis(nutrition, targets);
    const servings = parseFloat(document.querySelector('input[name="servings"]')?.value || 1);
    
    // Calculate per serving and per 100g
    const totalWeight = Object.values(nutrition).reduce((sum, val) => sum + (val || 0), 0);
    const perServing = {};
    const per100g = {};
    Object.keys(nutrition).forEach(key => {
        perServing[key] = (nutrition[key] || 0) / servings;
        per100g[key] = totalWeight > 0 ? ((nutrition[key] || 0) * 100) / totalWeight : 0;
    });
    
    let html = `
        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-4 col-sm-6 mb-3">
                <div class="card text-center border-success shadow-sm h-100">
                    <div class="card-body py-4">
                        <div class="mb-2">
                            <i class="fas fa-check-circle fa-2x text-success"></i>
                        </div>
                        <h2 class="text-success mb-1 fw-bold">${analysis.summary.adequate_count}</h2>
                        <p class="text-muted mb-0 small fw-semibold">Nutrisi Cukup</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 col-sm-6 mb-3">
                <div class="card text-center border-danger shadow-sm h-100">
                    <div class="card-body py-4">
                        <div class="mb-2">
                            <i class="fas fa-exclamation-circle fa-2x text-danger"></i>
                        </div>
                        <h2 class="text-danger mb-1 fw-bold">${analysis.summary.deficient_count}</h2>
                        <p class="text-muted mb-0 small fw-semibold">Nutrisi Kurang</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 col-sm-6 mb-3">
                <div class="card text-center border-warning shadow-sm h-100">
                    <div class="card-body py-4">
                        <div class="mb-2">
                            <i class="fas fa-exclamation-triangle fa-2x text-warning"></i>
                        </div>
                        <h2 class="text-warning mb-1 fw-bold">${analysis.summary.excess_count}</h2>
                        <p class="text-muted mb-0 small fw-semibold">Nutrisi Berlebih</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Analisis AKG -->
        <div class="card mb-4 shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-table me-2"></i>Perbandingan dengan AKG (Angka Kecukupan Gizi)
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped mb-0">
                        <thead class="table-light">
                            <tr>
                                <th width="25%" class="fw-semibold">Nutrisi</th>
                                <th class="text-end fw-semibold" width="15%">Asupan</th>
                                <th class="text-end fw-semibold" width="15%">Kebutuhan (AKG)</th>
                                <th class="text-end fw-semibold" width="15%">Selisih</th>
                                <th class="text-center fw-semibold" width="15%">Persentase</th>
                                <th class="text-center fw-semibold" width="15%">Status</th>
                            </tr>
                        </thead>
                        <tbody>
    `;
    
    // Group nutrients
    const macronutrients = ['energy_kcal', 'protein_g', 'fat_g', 'carbohydrate_g', 'fiber_g', 'moisture_g', 'ash_g'];
    const vitamins = ['retinol_mcg', 'vit_c_mg', 'beta_carotene_mcg', 'total_carotene_mcg', 'vit_b1_mg', 'vit_b2_mg', 'vit_b3_mg'];
    const minerals = ['iron_mg', 'phosphorus_mg', 'copper_mg', 'sodium_mg', 'zinc_mg'];
    
    // Macronutrients
    html += `
                            <tr class="table-info fw-bold">
                                <th colspan="6" class="py-3">
                                    <i class="fas fa-fire me-2"></i>Makronutrien
                                </th>
                            </tr>
    `;
    
    macronutrients.forEach(key => {
        if (!analysis.nutrients[key]) return;
        const n = analysis.nutrients[key];
        const hasRequirement = n.requirement > 0;
        const diffLabel = hasRequirement ? (n.difference > 0 ? '+' + formatNumber(n.difference, 1) : formatNumber(n.difference, 1)) : '-';
        const diffClass = hasRequirement ? (n.difference > 0 ? 'text-warning' : (n.difference < 0 ? 'text-danger' : 'text-success')) : 'text-muted';
        
        html += `
                            <tr class="align-middle">
                                <td>
                                    <strong>${n.name}</strong>${!hasRequirement ? ' <small class="text-muted">(Info)</small>' : ''}
                                </td>
                                <td class="text-end fw-semibold">${formatNumber(n.intake, 1)} <small class="text-muted">${n.unit}</small></td>
                                <td class="text-end">${hasRequirement ? formatNumber(n.requirement, 1) + ' <small class="text-muted">' + n.unit + '</small>' : '<span class="text-muted">-</span>'}</td>
                                <td class="text-end fw-semibold ${diffClass}">${hasRequirement ? diffLabel + ' <small>' + n.unit + '</small>' : '<span class="text-muted">-</span>'}</td>
                                <td class="text-center">
                                    ${hasRequirement ? '<span class="badge bg-' + n.status_class + ' fs-6">' + formatNumber(n.percentage, 1) + '%</span>' : '<span class="text-muted">-</span>'}
                                </td>
                                <td class="text-center">
                                    ${hasRequirement ? '<span class="badge bg-' + n.status_class + '">' + n.status_label + '</span>' : '<span class="badge bg-secondary">-</span>'}
                                </td>
                            </tr>
        `;
    });
    
    // Vitamins
    html += `
                            <tr class="table-warning fw-bold">
                                <th colspan="6" class="py-3">
                                    <i class="fas fa-pills me-2"></i>Vitamin
                                </th>
                            </tr>
    `;
    
    vitamins.forEach(key => {
        if (!analysis.nutrients[key]) return;
        const n = analysis.nutrients[key];
        const hasRequirement = n.requirement > 0;
        const diffLabel = hasRequirement ? (n.difference > 0 ? '+' + formatNumber(n.difference, 1) : formatNumber(n.difference, 1)) : '-';
        const diffClass = hasRequirement ? (n.difference > 0 ? 'text-warning' : (n.difference < 0 ? 'text-danger' : 'text-success')) : 'text-muted';
        
        html += `
                            <tr class="align-middle">
                                <td>
                                    <strong>${n.name}</strong>${!hasRequirement ? ' <small class="text-muted">(Info)</small>' : ''}
                                </td>
                                <td class="text-end fw-semibold">${formatNumber(n.intake, 1)} <small class="text-muted">${n.unit}</small></td>
                                <td class="text-end">${hasRequirement ? formatNumber(n.requirement, 1) + ' <small class="text-muted">' + n.unit + '</small>' : '<span class="text-muted">-</span>'}</td>
                                <td class="text-end fw-semibold ${diffClass}">${hasRequirement ? diffLabel + ' <small>' + n.unit + '</small>' : '<span class="text-muted">-</span>'}</td>
                                <td class="text-center">
                                    ${hasRequirement ? '<span class="badge bg-' + n.status_class + ' fs-6">' + formatNumber(n.percentage, 1) + '%</span>' : '<span class="text-muted">-</span>'}
                                </td>
                                <td class="text-center">
                                    ${hasRequirement ? '<span class="badge bg-' + n.status_class + '">' + n.status_label + '</span>' : '<span class="badge bg-secondary">-</span>'}
                                </td>
                            </tr>
        `;
    });
    
    // Minerals
    html += `
                            <tr class="table-success fw-bold">
                                <th colspan="6" class="py-3">
                                    <i class="fas fa-gem me-2"></i>Mineral
                                </th>
                            </tr>
    `;
    
    minerals.forEach(key => {
        if (!analysis.nutrients[key]) return;
        const n = analysis.nutrients[key];
        const hasRequirement = n.requirement > 0;
        const diffLabel = hasRequirement ? (n.difference > 0 ? '+' + formatNumber(n.difference, 1) : formatNumber(n.difference, 1)) : '-';
        const diffClass = hasRequirement ? (n.difference > 0 ? 'text-warning' : (n.difference < 0 ? 'text-danger' : 'text-success')) : 'text-muted';
        
        html += `
                            <tr class="align-middle">
                                <td>
                                    <strong>${n.name}</strong>${!hasRequirement ? ' <small class="text-muted">(Info)</small>' : ''}
                                </td>
                                <td class="text-end fw-semibold">${formatNumber(n.intake, 1)} <small class="text-muted">${n.unit}</small></td>
                                <td class="text-end">${hasRequirement ? formatNumber(n.requirement, 1) + ' <small class="text-muted">' + n.unit + '</small>' : '<span class="text-muted">-</span>'}</td>
                                <td class="text-end fw-semibold ${diffClass}">${hasRequirement ? diffLabel + ' <small>' + n.unit + '</small>' : '<span class="text-muted">-</span>'}</td>
                                <td class="text-center">
                                    ${hasRequirement ? '<span class="badge bg-' + n.status_class + ' fs-6">' + formatNumber(n.percentage, 1) + '%</span>' : '<span class="text-muted">-</span>'}
                                </td>
                                <td class="text-center">
                                    ${hasRequirement ? '<span class="badge bg-' + n.status_class + '">' + n.status_label + '</span>' : '<span class="badge bg-secondary">-</span>'}
                                </td>
                            </tr>
        `;
    });
    
    html += `
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    `;
    
    // Deficiencies
    if (analysis.deficiencies.length > 0) {
        html += `
        <div class="card mb-4 border-danger shadow-sm">
            <div class="card-header bg-danger text-white">
                <h5 class="mb-0">
                    <i class="fas fa-exclamation-circle me-2"></i>Nutrisi yang Kurang
                    <span class="badge bg-light text-danger ms-2">${analysis.deficiencies.length}</span>
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="fw-semibold">Nutrisi</th>
                                <th class="text-end fw-semibold">Asupan</th>
                                <th class="text-end fw-semibold">Kebutuhan</th>
                                <th class="text-end fw-semibold">Kurang</th>
                                <th class="text-center fw-semibold">Persentase</th>
                            </tr>
                        </thead>
                        <tbody>
        `;
        
        analysis.deficiencies.forEach(def => {
            html += `
                            <tr>
                                <td><strong>${def.nutrient}</strong></td>
                                <td class="text-end">${formatNumber(def.intake, 1)} <small class="text-muted">${def.unit}</small></td>
                                <td class="text-end">${formatNumber(def.requirement, 1)} <small class="text-muted">${def.unit}</small></td>
                                <td class="text-end text-danger fw-bold">${formatNumber(def.deficit, 1)} <small>${def.unit}</small></td>
                                <td class="text-center"><span class="badge bg-danger fs-6">${formatNumber(def.percentage, 1)}%</span></td>
                            </tr>
            `;
        });
        
        html += `
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        `;
    }
    
    // Recommendations
    if (analysis.deficiencies.length > 0) {
        html += `
        <div class="card mb-4 border-info shadow-sm">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">
                    <i class="fas fa-lightbulb me-2"></i>Rekomendasi Perbaikan
                    <span class="badge bg-light text-info ms-2">${analysis.deficiencies.length}</span>
                </h5>
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush">
        `;
        
        analysis.deficiencies.forEach(def => {
            const deficitPercent = 100 - def.percentage;
            html += `
                    <div class="list-group-item list-group-item-danger border-start border-4">
                        <div class="d-flex w-100 justify-content-between align-items-start mb-2">
                            <h6 class="mb-0">
                                <i class="fas fa-arrow-down me-2"></i>
                                ${def.nutrient}
                            </h6>
                            <span class="badge bg-danger">Prioritas Tinggi</span>
                        </div>
                        <p class="mb-0 small">Kekurangan ${def.nutrient}: Asupan ${formatNumber(def.intake, 1)} ${def.unit}, kebutuhan ${formatNumber(def.requirement, 1)} ${def.unit}. Kurang ${formatNumber(def.deficit, 1)} ${def.unit} (${formatNumber(deficitPercent, 1)}%). Disarankan menambah makanan kaya ${def.nutrient}.</p>
                    </div>
            `;
        });
        
        html += `
                </div>
            </div>
        </div>
        `;
    }
    
    // Progress Bars Visualization
    if (analysis.summary.total_nutrients > 0) {
        html += `
        <div class="card mb-4 border-primary shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-chart-bar me-2"></i>Visualisasi Pemenuhan Kebutuhan
                </h5>
            </div>
            <div class="card-body">
        `;
        
        // Show progress bars for nutrients with targets
        Object.keys(analysis.nutrients).forEach(key => {
            const n = analysis.nutrients[key];
            if (n.requirement > 0 && n.intake > 0) {
                const percentage = Math.min(n.percentage, 200); // Cap at 200% for display
                // Warna berdasarkan persentase:
                // Kurang (< 90%): merah
                // Sempurna (98-102%): hijau
                // Mendekati sempurna (90-98% atau 102-110%): kuning
                // Berlebih (> 110%): kuning
                let progressClass = 'bg-warning'; // Default: mendekati sempurna
                if (n.percentage < 90) progressClass = 'bg-danger';
                else if (n.percentage >= 98 && n.percentage <= 102) progressClass = 'bg-success';
                else if (n.percentage > 110) progressClass = 'bg-warning';
                
                html += `
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fw-semibold">${n.name}</span>
                            <span class="badge bg-${n.status_class}">${formatNumber(n.percentage, 1)}%</span>
                        </div>
                        <div class="progress" style="height: 25px;">
                            <div class="progress-bar ${progressClass}" role="progressbar" style="width: ${percentage}%" aria-valuenow="${percentage}" aria-valuemin="0" aria-valuemax="200">
                                ${formatNumber(n.intake, 1)} / ${formatNumber(n.requirement, 1)} ${n.unit}
                            </div>
                        </div>
                    </div>
                `;
            }
        });
        
        html += `
            </div>
        </div>
        `;
    }
    
    const content = document.getElementById('nutritionSummaryContent');
    if (content) {
        content.innerHTML = html;
    }
}

// Display nutrition results
function displayNutritionResults(nutrition) {
    const targets = getNutritionTargets();
    
    // Semua nutrisi menggunakan balance range 90-110%
    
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
        const value = nutrition[nutrient.key] || 0;
        const target = targets[nutrient.key];
        
        // Show if has value or is a key macronutrient
        if (value > 0 || nutrient.key === 'energy_kcal' || nutrient.key === 'protein_g' || 
            nutrient.key === 'fat_g' || nutrient.key === 'carbohydrate_g') {
            
            // Get status if target is set (semua menggunakan 90-110%)
            const statusInfo = target ? getNutritionStatus(value, target) : { 
                status: 'none', 
                color: 'text-primary', 
                border: 'border-0', 
                badge: '' 
            };
            
            // Determine border and background color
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
    
    const content = document.getElementById('nutritionResultsContent');
    if (content) {
        content.innerHTML = html;
    }
}

// Format number with Indonesian locale
function formatNumber(num, decimals = 2) {
    return new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    }).format(num);
}

// Make addIngredientRow globally accessible BEFORE DOMContentLoaded
// This ensures it's available for event listeners
function addIngredientRow() {
    console.log('addIngredientRow called, ingredientCount:', ingredientCount);
    const ingredientsList = document.getElementById('ingredientsList');
    if (!ingredientsList) {
        console.error('ingredientsList element not found!');
        alert('Error: Tidak dapat menemukan container untuk bahan. Silakan refresh halaman.');
        return;
    }
    
    const div = document.createElement('div');
    div.className = 'row mb-3 ingredient-row';
    const rowId = ingredientCount;
    
    div.innerHTML = `
        <div class="col-md-4">
            <select class="form-select food-select-${rowId}" name="ingredients[${rowId}][food_id]" required>
                <option value="">Pilih Makanan...</option>
            </select>
        </div>
        <div class="col-md-2">
            <input type="number" class="form-control" name="ingredients[${rowId}][amount]" placeholder="Gram" step="0.01" min="0" required>
        </div>
        <div class="col-md-2">
            <input type="number" class="form-control" name="ingredients[${rowId}][price_per_kg]" placeholder="Harga/kg (Rp)" step="0.01" min="0">
        </div>
        <div class="col-md-2">
            <input type="number" class="form-control bdd-input-${rowId}" name="ingredients[${rowId}][yield_factor]" placeholder="BDD (%)" step="0.1" min="0" max="100" value="">
            <small class="text-muted">Dari database: <span class="bdd-from-db-${rowId}">-</span></small>
        </div>
        <div class="col-md-1">
            <button type="button" class="btn btn-sm btn-danger remove-ingredient">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    ingredientsList.appendChild(div);
    ingredientCount++;
    console.log('Ingredient row added, new count:', ingredientCount);
    
    // Initialize Select2 with AJAX
    initSelect2ForRow(div.querySelector(`.food-select-${rowId}`));
    
    // Add remove functionality
    div.querySelector('.remove-ingredient').addEventListener('click', function() {
        $(`.food-select-${rowId}`).select2('destroy');
        div.remove();
        calculateNutrition(); // Recalculate after removal
    });
    
    // Add event listeners for real-time calculation
    const amountInput = div.querySelector('input[name*="[amount]"]');
    const priceInput = div.querySelector('input[name*="[price_per_kg]"]');
    const bddInput = div.querySelector(`.bdd-input-${rowId}`);
    const foodSelect = div.querySelector(`.food-select-${rowId}`);
    
    if (amountInput) {
        amountInput.addEventListener('input', debounce(calculateNutrition, 500));
        amountInput.addEventListener('change', calculateNutrition);
    }
    
    if (priceInput) {
        priceInput.addEventListener('input', debounce(calculateNutrition, 500));
        priceInput.addEventListener('change', calculateNutrition);
    }
    
    if (bddInput) {
        bddInput.addEventListener('input', debounce(calculateNutrition, 500));
        bddInput.addEventListener('change', calculateNutrition);
    }
    
    // Load BDD from database when food is selected
    if (foodSelect) {
        $(foodSelect).on('select2:select', function(e) {
            const foodId = e.params.data.id;
            if (foodId) {
                // Fetch food data to get yield_factor
                fetch(`<?php echo BASE_URL; ?>ajax/get-food-data.php?id=${foodId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.food) {
                            const yieldFactor = data.food.yield_factor || 1.0;
                            const bddPercentage = yieldFactor * 100;
                            const bddFromDbSpan = div.querySelector(`.bdd-from-db-${rowId}`);
                            if (bddFromDbSpan) {
                                bddFromDbSpan.textContent = bddPercentage.toFixed(1) + '%';
                            }
                            // Always set value automatically (user can still edit it)
                            if (bddInput) {
                                bddInput.value = bddPercentage.toFixed(1);
                            }
                            calculateNutrition();
                        }
                    })
                    .catch(error => {
                        console.error('Error fetching food data:', error);
                    });
            }
            calculateNutrition();
        });
        $(foodSelect).on('select2:clear', function() {
            // Clear BDD display when food is cleared
            const bddFromDbSpan = div.querySelector(`.bdd-from-db-${rowId}`);
            if (bddFromDbSpan) {
                bddFromDbSpan.textContent = '-';
            }
            if (bddInput) {
                bddInput.value = '';
            }
            calculateNutrition();
        });
    }
    
    // Trigger calculation after a short delay to ensure Select2 is initialized
    setTimeout(() => {
        calculateNutrition();
    }, 300);
}

// Also make it available on window object for global access
window.addIngredientRow = addIngredientRow;

// Initialize Select2 for existing selects and add event listeners
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Select2 for existing rows
    $('.food-select').each(function() {
        const selectedValue = $(this).find('option:selected');
        let initValue = null;
        if (selectedValue.length && selectedValue.val()) {
            initValue = {
                id: selectedValue.val(),
                text: selectedValue.text()
            };
        }
        initSelect2ForRow(this, initValue);
        
        // Add event listeners for Select2 - load BDD from database when food is selected
        $(this).on('select2:select', function(e) {
            const foodId = e.params.data.id;
            const row = $(this).closest('.ingredient-row')[0];
            if (foodId && row) {
                // Get row index from name attribute
                const nameAttr = $(this).attr('name');
                const match = nameAttr.match(/\[(\d+)\]/);
                const rowIdx = match ? match[1] : '';
                
                // Fetch food data to get yield_factor
                fetch(`<?php echo BASE_URL; ?>ajax/get-food-data.php?id=${foodId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.food) {
                            const yieldFactor = data.food.yield_factor || 1.0;
                            const bddPercentage = yieldFactor * 100;
                            const bddFromDbSpan = row.querySelector(`.bdd-from-db-${rowIdx}`);
                            if (bddFromDbSpan) {
                                bddFromDbSpan.textContent = bddPercentage.toFixed(1) + '%';
                            }
                            // Always set value automatically (user can still edit it)
                            const bddInput = row.querySelector(`.bdd-input-${rowIdx}`);
                            if (bddInput) {
                                bddInput.value = bddPercentage.toFixed(1);
                            }
                            calculateNutrition();
                        }
                    })
                    .catch(error => {
                        console.error('Error fetching food data:', error);
                    });
            }
            calculateNutrition();
        });
        $(this).on('select2:clear', function() {
            const row = $(this).closest('.ingredient-row')[0];
            if (row) {
                // Get row index from name attribute
                const nameAttr = $(this).attr('name');
                const match = nameAttr.match(/\[(\d+)\]/);
                const rowIdx = match ? match[1] : '';
                
                // Clear BDD display when food is cleared
                const bddFromDbSpan = row.querySelector(`.bdd-from-db-${rowIdx}`);
                if (bddFromDbSpan) {
                    bddFromDbSpan.textContent = '-';
                }
                const bddInput = row.querySelector(`.bdd-input-${rowIdx}`);
                if (bddInput) {
                    bddInput.value = '';
                }
            }
            calculateNutrition();
        });
    });
    
    // Add event listeners to existing rows for amount inputs, price inputs, BDD inputs, and remove buttons
    document.querySelectorAll('.ingredient-row').forEach(row => {
        const amountInput = row.querySelector('input[name*="[amount]"]');
        const priceInput = row.querySelector('input[name*="[price_per_kg]"]');
        const bddInput = row.querySelector('input[name*="[yield_factor]"]');
        const removeBtn = row.querySelector('.remove-ingredient');
        
        if (amountInput) {
            amountInput.addEventListener('input', debounce(calculateNutrition, 500));
            amountInput.addEventListener('change', calculateNutrition);
        }
        
        if (priceInput) {
            priceInput.addEventListener('input', debounce(calculateNutrition, 500));
            priceInput.addEventListener('change', calculateNutrition);
        }
        
        if (bddInput) {
            bddInput.addEventListener('input', debounce(calculateNutrition, 500));
            bddInput.addEventListener('change', calculateNutrition);
        }
        
        if (removeBtn) {
            removeBtn.addEventListener('click', function() {
                const foodSelect = row.querySelector('select[name*="[food_id]"]');
                if (foodSelect) {
                    $(foodSelect).select2('destroy');
                }
                row.remove();
                calculateNutrition(); // Recalculate after removal
            });
        }
    });
    
    // Add event listener for "Tambah Bahan" button - use multiple approaches for reliability
    function setupAddIngredientButton() {
        const addIngredientBtn = document.getElementById('addIngredient');
        if (addIngredientBtn) {
            // Remove all existing event listeners by cloning
            const newBtn = addIngredientBtn.cloneNode(true);
            addIngredientBtn.parentNode.replaceChild(newBtn, addIngredientBtn);
            
            // Get the new button reference
            const freshBtn = document.getElementById('addIngredient');
            
            // Add click event listener
            freshBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                console.log('Tambah Bahan button clicked!');
    addIngredientRow();
                return false;
            }, true);
            
            // Also add mousedown as backup
            freshBtn.addEventListener('mousedown', function(e) {
                e.preventDefault();
                e.stopPropagation();
                console.log('Tambah Bahan button mousedown!');
                addIngredientRow();
                return false;
            }, true);
            
            console.log('Add Ingredient button event listeners attached');
        } else {
            console.error('Button addIngredient not found! Retrying...');
            // Retry after a short delay
            setTimeout(setupAddIngredientButton, 100);
        }
    }
    
    // Setup button immediately
    setupAddIngredientButton();
    
    // Also use event delegation as backup (outside DOMContentLoaded to catch all clicks)
    // Use capture phase to catch before other handlers
    document.addEventListener('click', function(e) {
        // Check if clicked element is the button or inside it
        const target = e.target;
        let isAddButton = false;
        
        // Check multiple ways
        if (target.id === 'addIngredient') {
            isAddButton = true;
        } else if (target.closest && target.closest('#addIngredient')) {
            isAddButton = true;
        } else if (target.parentElement && target.parentElement.id === 'addIngredient') {
            isAddButton = true;
        } else if (target.tagName === 'I' && target.closest && target.closest('#addIngredient')) {
            isAddButton = true;
        }
        
        if (isAddButton) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            console.log('Tambah Bahan clicked via delegation!', target);
            if (typeof addIngredientRow === 'function') {
                addIngredientRow();
            } else if (typeof window.addIngredientRow === 'function') {
                window.addIngredientRow();
            } else {
                console.error('addIngredientRow function not found!');
            }
            return false;
        }
    }, true);
    
    // Calculate initial nutrition if there are ingredients
    // Wait a bit longer to ensure Select2 is fully initialized
    if (document.querySelectorAll('.ingredient-row').length > 0) {
        // First wait for Select2 to initialize
        setTimeout(() => {
            // Then wait a bit more for Select2 to load data
            setTimeout(calculateNutrition, 500);
        }, 1500);
    }
    
    // Add event listeners to nutrition target inputs to update display
    document.querySelectorAll('input[name^="nutrition_"]').forEach(input => {
        input.addEventListener('input', debounce(() => {
            // Recalculate and update display if nutrition results are already shown
            const resultsCard = document.getElementById('nutritionResultsCard');
            if (resultsCard && resultsCard.style.display !== 'none') {
                calculateNutrition();
            }
        }, 500));
        input.addEventListener('change', () => {
            const resultsCard = document.getElementById('nutritionResultsCard');
            if (resultsCard && resultsCard.style.display !== 'none') {
                calculateNutrition();
            }
        });
    });
});

// Nutrition Target Functions - Custom Only (No Preset)

// Collapse toggle icons
document.addEventListener('DOMContentLoaded', function() {
    // Nutrition Target Collapse
    const nutritionCollapse = document.getElementById('nutritionTargetCollapse');
    const nutritionBtn = nutritionCollapse?.previousElementSibling?.querySelector('button');
    if (nutritionCollapse && nutritionBtn) {
        nutritionCollapse.addEventListener('show.bs.collapse', function() {
            nutritionBtn.querySelector('i').classList.remove('fa-chevron-up');
            nutritionBtn.querySelector('i').classList.add('fa-chevron-down');
        });
        nutritionCollapse.addEventListener('hide.bs.collapse', function() {
            nutritionBtn.querySelector('i').classList.remove('fa-chevron-down');
            nutritionBtn.querySelector('i').classList.add('fa-chevron-up');
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

