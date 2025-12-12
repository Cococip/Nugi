<?php
// Check authentication and handle delete BEFORE any output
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

// Handle delete recipe
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_recipe') {
    $recipe_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    
    if ($recipe_id > 0) {
        // Verify recipe belongs to user
        $verifyStmt = $db->prepare("SELECT id, name FROM recipes WHERE id = ? AND user_id = ?");
        $verifyStmt->execute([$recipe_id, $_SESSION['user_id']]);
        $recipe = $verifyStmt->fetch();
        
        if ($recipe) {
            // Meal plan feature removed - no need to check
            
            // Delete recipe ingredients first (cascade should handle this, but being explicit)
            $delIngredientsStmt = $db->prepare("DELETE FROM recipe_ingredients WHERE recipe_id = ?");
            $delIngredientsStmt->execute([$recipe_id]);
            
            // Delete the recipe
            $deleteStmt = $db->prepare("DELETE FROM recipes WHERE id = ? AND user_id = ?");
            if ($deleteStmt->execute([$recipe_id, $_SESSION['user_id']])) {
                $_SESSION['success_message'] = "Resep '{$recipe['name']}' berhasil dihapus!";
                header('Location: index.php');
                exit;
            } else {
                $_SESSION['error_message'] = 'Gagal menghapus resep. Silakan coba lagi.';
                header('Location: index.php');
                exit;
            }
        } else {
            $_SESSION['error_message'] = 'Resep tidak ditemukan atau Anda tidak memiliki izin untuk menghapusnya.';
            header('Location: index.php');
            exit;
        }
    } else {
        $_SESSION['error_message'] = 'ID resep tidak valid.';
        header('Location: index.php');
        exit;
    }
}

// Now include header after all redirects are handled
$page_title = 'Analisis Resep';
require_once __DIR__ . '/../includes/header.php';

// Get user recipes
$stmt = $db->prepare("SELECT * FROM recipes WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$current_user['id']]);
$recipes = $stmt->fetchAll();
?>

<?php
$page_description = 'Kelola dan analisis resep masakan Anda';
$page_icon = 'fa-book';
$page_actions = '<a href="' . BASE_URL . 'recipes/create.php" class="btn btn-success"><i class="fas fa-plus me-2"></i>Buat Resep Baru</a>';
include __DIR__ . '/../includes/components/page-header.php';
include __DIR__ . '/../includes/components/alert-messages.php';
?>

<?php if (empty($recipes)): ?>
    <?php
    $empty_icon = 'fa-book-open';
    $empty_title = 'Belum ada resep';
    $empty_message = 'Mulai dengan membuat resep pertama Anda untuk melakukan analisis gizi';
    $empty_action = '<a href="' . BASE_URL . 'recipes/create.php" class="btn btn-primary mt-3"><i class="fas fa-plus me-2"></i>Buat Resep Pertama</a>';
    include __DIR__ . '/../includes/components/empty-state.php';
    ?>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($recipes as $recipe): 
            // Get nutrition summary
            $nutrition = calculateRecipeNutrition($recipe['id'], $current_user['id']);
            $energy_per_serving = isset($nutrition['energy_kcal']) ? $nutrition['energy_kcal'] / max($recipe['servings'], 1) : 0;
            $protein_per_serving = isset($nutrition['protein_g']) ? $nutrition['protein_g'] / max($recipe['servings'], 1) : 0;
            $fat_per_serving = isset($nutrition['fat_g']) ? $nutrition['fat_g'] / max($recipe['servings'], 1) : 0;
        ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="card-title mb-0">
                            <a href="<?php echo BASE_URL; ?>resep/<?php echo htmlspecialchars($recipe['slug'] ?? 'resep-' . $recipe['id']); ?>" class="text-decoration-none text-dark">
                                <i class="fas fa-utensils me-2 text-primary"></i><?php echo htmlspecialchars($recipe['name']); ?>
                            </a>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-2">
                            <span class="badge bg-info">
                                <i class="fas fa-users me-1"></i><?php echo $recipe['servings']; ?> porsi
                            </span>
                        </div>
                        
                        <?php if ($recipe['description']): ?>
                            <p class="card-text text-muted small mb-3" style="min-height: 40px;">
                                <?php echo htmlspecialchars(mb_substr($recipe['description'], 0, 100)); ?><?php echo mb_strlen($recipe['description']) > 100 ? '...' : ''; ?>
                            </p>
                        <?php else: ?>
                            <p class="card-text text-muted small mb-3" style="min-height: 40px;">
                                <em>Tidak ada deskripsi</em>
                            </p>
                        <?php endif; ?>
                        
                        <div class="row g-2 mb-3">
                            <div class="col-4">
                                <div class="text-center p-2 bg-light rounded">
                                    <small class="text-muted d-block mb-1">
                                        <i class="fas fa-fire text-danger"></i> Energi
                                    </small>
                                    <strong class="text-danger"><?php echo formatNumber($energy_per_serving, 0); ?></strong>
                                    <small class="d-block text-muted" style="font-size: 0.7rem;">kcal</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="text-center p-2 bg-light rounded">
                                    <small class="text-muted d-block mb-1">
                                        <i class="fas fa-drumstick-bite text-primary"></i> Protein
                                    </small>
                                    <strong class="text-primary"><?php echo formatNumber($protein_per_serving, 1); ?></strong>
                                    <small class="d-block text-muted" style="font-size: 0.7rem;">g</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="text-center p-2 bg-light rounded">
                                    <small class="text-muted d-block mb-1">
                                        <i class="fas fa-bacon text-warning"></i> Lemak
                                    </small>
                                    <strong class="text-warning"><?php echo formatNumber($fat_per_serving, 1); ?></strong>
                                    <small class="d-block text-muted" style="font-size: 0.7rem;">g</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-between">
                            <a href="<?php echo BASE_URL; ?>resep/<?php echo htmlspecialchars($recipe['slug'] ?? 'resep-' . $recipe['id']); ?>" class="btn btn-primary btn-sm flex-fill">
                                <i class="fas fa-eye me-1"></i>Detail
                            </a>
                            <a href="<?php echo BASE_URL; ?>resep/<?php echo htmlspecialchars($recipe['slug'] ?? 'resep-' . $recipe['id']); ?>/edit" class="btn btn-warning btn-sm flex-fill">
                                <i class="fas fa-edit me-1"></i>Edit
                            </a>
                            <form method="POST" action="" style="display: inline; flex: 1;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus resep \'<?php echo addslashes($recipe['name']); ?>\'? Tindakan ini tidak dapat dibatalkan!');">
                                <input type="hidden" name="action" value="delete_recipe">
                                <input type="hidden" name="id" value="<?php echo $recipe['id']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm w-100" title="Hapus">
                                    <i class="fas fa-trash me-1"></i>Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                    <div class="card-footer bg-white text-muted small border-top">
                        <i class="far fa-clock me-1"></i>Dibuat: <?php echo date('d/m/Y H:i', strtotime($recipe['created_at'])); ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>

