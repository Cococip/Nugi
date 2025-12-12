<?php
$page_title = 'Verifikasi Makanan';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

$auth->requireAdmin();

$db = Database::getInstance()->getConnection();
$success = '';
$error = '';

// Handle verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $food_id = (int)($_POST['food_id'] ?? 0);
    $action = $_POST['action'];
    
    if ($action === 'verify') {
        $stmt = $db->prepare("UPDATE foods SET is_verified = 1, verified_by = ?, verified_at = NOW() WHERE id = ?");
        if ($stmt->execute([$current_user['id'], $food_id])) {
            $success = 'Makanan berhasil diverifikasi!';
        } else {
            $error = 'Gagal memverifikasi makanan!';
        }
    } elseif ($action === 'unverify') {
        $stmt = $db->prepare("UPDATE foods SET is_verified = 0, verified_by = NULL, verified_at = NULL WHERE id = ?");
        if ($stmt->execute([$food_id])) {
            $success = 'Verifikasi makanan dibatalkan!';
        } else {
            $error = 'Gagal membatalkan verifikasi!';
        }
    }
}

// Get unverified foods
$stmt = $db->query("
    SELECT f.*, fs.name as source_name, u.full_name as creator_name
    FROM foods f
    LEFT JOIN food_sources fs ON f.food_source_id = fs.id
    LEFT JOIN users u ON f.created_by = u.id
    WHERE f.is_verified = 0
    ORDER BY f.created_at DESC
");
$unverified = $stmt->fetchAll();
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="mb-0"><i class="fas fa-check-circle me-2"></i>Verifikasi Makanan</h2>
        <p class="text-muted">Verifikasi makanan yang ditambahkan oleh pengguna</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <i class="fas fa-clock me-2"></i>Menunggu Verifikasi (<?php echo count($unverified); ?> item)
    </div>
    <div class="card-body">
        <?php if (empty($unverified)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i>Semua makanan sudah terverifikasi!
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama</th>
                            <th>Sumber</th>
                            <th>Ditambah Oleh</th>
                            <th>Energi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($unverified as $food): ?>
                            <tr>
                                <td><code><?php echo htmlspecialchars($food['food_code']); ?></code></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($food['name_id']); ?></strong>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($food['name_en']); ?></small>
                                </td>
                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($food['source_name']); ?></span></td>
                                <td><?php echo htmlspecialchars($food['creator_name'] ?? 'Unknown'); ?></td>
                                <td><?php echo formatNumber($food['energy_kcal']); ?> kcal</td>
                                <td>
                                    <a href="../foods/view.php?id=<?php echo $food['id']; ?>" class="btn btn-sm btn-info" target="_blank">
                                        <i class="fas fa-eye"></i> Detail
                                    </a>
                                    <form method="POST" action="" style="display:inline;">
                                        <input type="hidden" name="food_id" value="<?php echo $food['id']; ?>">
                                        <input type="hidden" name="action" value="verify">
                                        <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Verifikasi makanan ini?')">
                                            <i class="fas fa-check"></i> Verifikasi
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

