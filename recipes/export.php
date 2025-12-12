<?php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

$db = Database::getInstance()->getConnection();

// Get recipe by slug or ID (backward compatibility)
$recipe = null;
$id = 0;
$format = getUrlFormat('json');

if (isset($_GET['slug']) && !empty($_GET['slug'])) {
    // Try to get by slug
    $recipe = getRecipeBySlug($_GET['slug'], $_SESSION['user_id']);
    
    // If slug not found and slug starts with 'resep-', try to extract ID
    if (!$recipe && strpos($_GET['slug'], 'resep-') === 0) {
        $possible_id = (int)str_replace('resep-', '', $_GET['slug']);
        if ($possible_id > 0) {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT * FROM recipes WHERE id = ? AND user_id = ?");
            $stmt->execute([$possible_id, $_SESSION['user_id']]);
            $recipe = $stmt->fetch();
        }
    }
}

if (!$recipe && isset($_GET['id']) && (int)$_GET['id'] > 0) {
    // Backward compatibility: get by ID
    $id = (int)$_GET['id'];
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT * FROM recipes WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $_SESSION['user_id']]);
    $recipe = $stmt->fetch();
}

if (!$recipe) {
    header('Location: ' . BASE_URL . 'recipes/index.php');
    exit;
}

$id = (int)$recipe['id'];

// Get recipe
$stmt = $db->prepare("SELECT * FROM recipes WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $current_user['id']]);
$recipe = $stmt->fetch();

if (!$recipe) {
    header('Location: index.php');
    exit;
}

// Get ingredients and nutrition
$stmt = $db->prepare("
    SELECT ri.*, f.name_id, f.food_code, f.energy_kcal, f.protein_g, f.fat_g, f.carbohydrate_g
    FROM recipe_ingredients ri
    JOIN foods f ON ri.food_id = f.id
    WHERE ri.recipe_id = ?
");
$stmt->execute([$id]);
$ingredients = $stmt->fetchAll();

$nutrition = calculateRecipeNutrition($id, $current_user['id']);

// Export based on format
switch ($format) {
    case 'json':
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="recipe_' . $id . '.json"');
        echo json_encode([
            'recipe' => $recipe,
            'ingredients' => $ingredients,
            'nutrition' => $nutrition,
            'nutrition_per_serving' => array_map(function($val) use ($recipe) {
                return $val / max($recipe['servings'], 1);
            }, $nutrition)
        ], JSON_PRETTY_PRINT);
        exit;
        
    case 'excel':
        // TODO: Implement Excel export using library like PhpSpreadsheet
        echo '<div class="alert alert-info">Fitur export Excel sedang dalam pengembangan.</div>';
        echo '<a href="' . BASE_URL . 'resep/' . htmlspecialchars($recipe['slug'] ?? 'resep-' . $recipe['id']) . '" class="btn btn-secondary">Kembali</a>';
        break;
        
    default:
        header('Location: view/' . $id);
        exit;
}

require_once __DIR__ . '/../includes/footer.php';

