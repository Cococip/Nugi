<?php
$page_title = 'Database Makanan';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

$db = Database::getInstance()->getConnection();

// Handle success/error messages from session
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['success']);
unset($_SESSION['error']);

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Search and filters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$verified = isset($_GET['verified']) ? (int)$_GET['verified'] : -1;
$source_id = isset($_GET['source']) ? (int)$_GET['source'] : 0;

$where = [];
$params = [];

// Filter akses: Admin bisa lihat semua, user biasa hanya bisa lihat makanan terverifikasi atau yang dibuat sendiri
if ($current_user['role'] !== 'admin') {
    $where[] = "(f.is_verified = 1 OR f.created_by = ?)";
    $params[] = $current_user['id'];
}

if ($search) {
    $where[] = "(f.name_id LIKE ? OR f.name_en LIKE ? OR f.food_code LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if ($verified >= 0) {
    $where[] = "f.is_verified = ?";
    $params[] = $verified;
}

if ($source_id > 0) {
    $where[] = "f.food_source_id = ?";
    $params[] = $source_id;
}

$whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Get food sources for filter - show only sources that have foods
$sourcesStmt = $db->query("SELECT fs.id, fs.name, fs.code, COUNT(f.id) as count 
                           FROM food_sources fs 
                           INNER JOIN foods f ON fs.id = f.food_source_id 
                           GROUP BY fs.id, fs.name, fs.code 
                           HAVING count > 0
                           ORDER BY fs.name");
$sources = $sourcesStmt->fetchAll();

// Get total count
$countSql = "SELECT COUNT(*) as total FROM foods f $whereClause";
$countStmt = $db->prepare($countSql);
$countStmt->execute($params);
$total = $countStmt->fetch()['total'];
$totalPages = ceil($total / $limit);

// Get foods
$limitParam = $limit;
$offsetParam = $offset;

$sql = "SELECT f.*, fs.name as source_name, u.full_name as creator_name 
        FROM foods f 
        LEFT JOIN food_sources fs ON f.food_source_id = fs.id
        LEFT JOIN users u ON f.created_by = u.id
        $whereClause 
        ORDER BY f.created_at DESC 
        LIMIT ? OFFSET ?";

$params[] = $limitParam;
$params[] = $offsetParam;

$stmt = $db->prepare($sql);
$stmt->execute($params);
$foods = $stmt->fetchAll();
?>

<?php
$page_description = 'Cari dan kelola database makanan';
$page_icon = 'fa-database';
include __DIR__ . '/../includes/components/page-header.php';
include __DIR__ . '/../includes/components/alert-messages.php';
?>

<!-- Search and Filter -->
<div class="card mb-3">
    <div class="card-header">
        <i class="fas fa-filter me-2"></i>Filter & Pencarian
    </div>
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Cari Makanan</label>
                <input type="text" class="form-control" name="search" placeholder="Nama, kode, atau kata kunci..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Sumber Data</label>
                <select class="form-select" name="source">
                    <option value="0" <?php echo $source_id == 0 ? 'selected' : ''; ?>>Semua Sumber</option>
                    <?php foreach ($sources as $source): ?>
                        <?php if ($source['count'] > 0): ?>
                            <option value="<?php echo $source['id']; ?>" <?php echo $source_id == $source['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($source['name']); ?> (<?php echo number_format($source['count']); ?>)
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select class="form-select" name="verified">
                    <option value="-1" <?php echo $verified == -1 ? 'selected' : ''; ?>>Semua Status</option>
                    <option value="1" <?php echo $verified == 1 ? 'selected' : ''; ?>>Terverifikasi</option>
                    <option value="0" <?php echo $verified === 0 ? 'selected' : ''; ?>>Belum Terverifikasi</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">&nbsp;</label>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search me-2"></i>Cari
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Actions -->
<div class="mb-3">
    <?php if ($current_user['role'] === 'admin'): ?>
        <a href="create.php" class="btn btn-success">
            <i class="fas fa-plus me-2"></i>Tambah Makanan Baru
        </a>
        <a href="<?php echo BASE_URL; ?>admin/food-requests.php" class="btn btn-warning">
            <i class="fas fa-inbox me-2"></i>Request Makanan (<?php 
                $db = Database::getInstance()->getConnection();
                $countStmt = $db->query("SELECT COUNT(*) as count FROM food_requests WHERE status = 'pending'");
                echo $countStmt->fetch()['count'];
            ?>)
        </a>
        <a href="import.php" class="btn btn-info">
            <i class="fas fa-file-import me-2"></i>Import Excel/CSV
        </a>
    <?php else: ?>
        <a href="create.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Request Tambah Makanan Baru
        </a>
    <?php endif; ?>
</div>

<!-- Foods Table -->
<div class="card">
    <div class="card-header">
        <i class="fas fa-list me-2"></i>Daftar Makanan (<?php echo number_format($total); ?> item)
    </div>
    <div class="card-body">
        <?php if (empty($foods)): ?>
            <?php
            $empty_icon = 'fa-database';
            $empty_title = 'Tidak ada makanan ditemukan';
            $empty_message = 'Coba ubah filter atau kata kunci pencarian Anda.';
            include __DIR__ . '/../includes/components/empty-state.php';
            ?>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama</th>
                            <th>Sumber</th>
                            <th>Energi (kcal)</th>
                            <th>Protein (g)</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($foods as $food): ?>
                            <tr>
                                <td><code><?php echo htmlspecialchars($food['food_code']); ?></code></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($food['name_id']); ?></strong>
                                    <?php if ($food['name_en']): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($food['name_en']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $source_badge_class = 'bg-secondary';
                                    if ($food['source_name']) {
                                        $source_code = strtolower($food['source_name']);
                                        if (strpos($source_code, 'tkpi') !== false || strpos($source_code, 'dkbm') !== false) {
                                            $source_badge_class = 'bg-info text-dark';
                                        } elseif (strpos($source_code, 'fsanz') !== false) {
                                            $source_badge_class = 'bg-primary';
                                        } elseif (strpos($source_code, 'usda') !== false) {
                                            $source_badge_class = 'bg-success';
                                        } elseif (strpos($source_code, 'custom') !== false) {
                                            $source_badge_class = 'bg-warning text-dark';
                                        }
                                    }
                                    ?>
                                    <span class="badge <?php echo $source_badge_class; ?>">
                                        <?php echo htmlspecialchars($food['source_name'] ?: 'Tidak Diketahui'); ?>
                                    </span>
                                </td>
                                <td><?php echo formatNumber($food['energy_kcal']); ?></td>
                                <td><?php echo formatNumber($food['protein_g']); ?></td>
                                <td>
                                    <?php if ($food['is_verified']): ?>
                                        <span class="badge bg-success">
                                            <i class="fas fa-check-circle me-1"></i>Terverifikasi
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">
                                            <i class="fas fa-clock me-1"></i>Menunggu
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="view.php?id=<?php echo $food['id']; ?>" class="btn btn-sm btn-primary" title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if ($current_user['role'] === 'admin' || $food['created_by'] == $current_user['id']): ?>
                                            <a href="edit.php?id=<?php echo $food['id']; ?>" class="btn btn-sm btn-warning" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($current_user['role'] === 'admin'): ?>
                                            <a href="delete.php?id=<?php echo $food['id']; ?>" class="btn btn-sm btn-danger" title="Hapus" onclick="return confirm('Anda yakin ingin menghapus makanan ini?');">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav aria-label="Page navigation">
                    <ul class="pagination justify-content-center">
                        <?php 
                        $queryParams = http_build_query([
                            'search' => $search,
                            'verified' => $verified,
                            'source' => $source_id
                        ]);
                        ?>
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page-1; ?>&<?php echo $queryParams; ?>">Previous</a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&<?php echo $queryParams; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page+1; ?>&<?php echo $queryParams; ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

