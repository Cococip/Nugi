<?php
// Load dependencies but don't output anything yet
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check authentication and get current user
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = 'Silakan login terlebih dahulu.';
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$current_user = $stmt->fetch();

if (!$current_user) {
    session_destroy();
    $_SESSION['error'] = 'Sesi tidak valid. Silakan login kembali.';
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

// Hanya admin yang bisa menghapus
if ($current_user['role'] !== 'admin') {
    $_SESSION['error'] = 'Anda tidak memiliki izin untuk menghapus makanan.';
    header('Location: index.php');
    exit;
}

$food_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$success = '';
$error = '';

// Handle delete - MUST be before header output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    $food_id = (int)($_POST['food_id'] ?? 0);
    
    if ($food_id > 0) {
        // Check if food exists
        $stmt = $db->prepare("SELECT id, food_code, name_id FROM foods WHERE id = ?");
        $stmt->execute([$food_id]);
        $food = $stmt->fetch();
        
        if ($food) {
            // Check if food is used in recipes
            $recipeStmt = $db->prepare("SELECT COUNT(*) as count FROM recipe_ingredients WHERE food_id = ?");
            $recipeStmt->execute([$food_id]);
            $recipeCount = $recipeStmt->fetch()['count'];
            
            // Meal plan feature removed - only check recipes
            if ($recipeCount > 0) {
                $_SESSION['error'] = "Tidak dapat menghapus makanan karena masih digunakan dalam $recipeCount resep.";
                header('Location: index.php');
                exit;
            }
            
            // Delete the food
            $deleteStmt = $db->prepare("DELETE FROM foods WHERE id = ?");
            if ($deleteStmt->execute([$food_id])) {
                $_SESSION['success'] = "Makanan '{$food['name_id']}' berhasil dihapus!";
                header('Location: index.php');
                exit;
            } else {
                $error = 'Gagal menghapus makanan. Silakan coba lagi.';
            }
        } else {
            $error = 'Makanan tidak ditemukan.';
        }
    } else {
        $error = 'ID makanan tidak valid.';
    }
}

// Get food details for display (only if not redirecting)
$stmt = $db->prepare("SELECT f.*, fs.name as source_name FROM foods f 
                      LEFT JOIN food_sources fs ON f.food_source_id = fs.id 
                      WHERE f.id = ?");
$stmt->execute([$food_id]);
$food = $stmt->fetch();

if (!$food) {
    $_SESSION['error'] = 'Makanan tidak ditemukan.';
    header('Location: index.php');
    exit;
}

// Check usage
$recipeStmt = $db->prepare("SELECT COUNT(*) as count FROM recipe_ingredients WHERE food_id = ?");
$recipeStmt->execute([$food_id]);
$recipeCount = $recipeStmt->fetch()['count'];

// Meal plan feature removed
$mealPlanCount = 0;

// Now include header after all redirects are handled
$page_title = 'Hapus Makanan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="mb-0"><i class="fas fa-trash-alt me-2"></i>Hapus Makanan</h2>
        <p class="text-muted">Konfirmasi penghapusan makanan dari database</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if ($recipeCount > 0): ?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <strong>Peringatan!</strong> Makanan ini masih digunakan dalam <?php echo $recipeCount; ?> resep.
        <p class="mb-0 mt-2">Hapus penggunaan makanan ini terlebih dahulu sebelum menghapus makanan.</p>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    
    <div class="card">
        <div class="card-body">
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Kembali
            </a>
        </div>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-header bg-danger text-white">
            <i class="fas fa-exclamation-triangle me-2"></i>Konfirmasi Penghapusan
        </div>
        <div class="card-body">
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Perhatian!</strong> Tindakan ini tidak dapat dibatalkan. Makanan akan dihapus secara permanen dari database.
            </div>
            
            <h5>Detail Makanan yang Akan Dihapus:</h5>
            <table class="table table-bordered">
                <tr>
                    <th width="30%">Kode</th>
                    <td><code><?php echo htmlspecialchars($food['food_code']); ?></code></td>
                </tr>
                <tr>
                    <th>Nama</th>
                    <td><strong><?php echo htmlspecialchars($food['name_id']); ?></strong></td>
                </tr>
                <?php if ($food['name_en']): ?>
                <tr>
                    <th>Nama (EN)</th>
                    <td><?php echo htmlspecialchars($food['name_en']); ?></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <th>Sumber</th>
                    <td><?php echo htmlspecialchars($food['source_name'] ?: 'Tidak Diketahui'); ?></td>
                </tr>
                <tr>
                    <th>Energi</th>
                    <td><?php echo formatNumber($food['energy_kcal']); ?> kcal</td>
                </tr>
                <tr>
                    <th>Status</th>
                    <td>
                        <?php if ($food['is_verified']): ?>
                            <span class="badge bg-success">Terverifikasi</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark">Belum Terverifikasi</span>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
            
            <form method="POST" action="" onsubmit="return confirm('Anda yakin ingin menghapus makanan ini? Tindakan ini tidak dapat dibatalkan.');">
                <input type="hidden" name="food_id" value="<?php echo $food['id']; ?>">
                <input type="hidden" name="confirm_delete" value="1">
                
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash-alt me-2"></i>Ya, Hapus Makanan Ini
                    </button>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-times me-2"></i>Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>

