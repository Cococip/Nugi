<?php
$page_title = 'Cari Makanan';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

$db = Database::getInstance()->getConnection();

$search = isset($_GET['q']) ? sanitize($_GET['q']) : '';
$source_id = isset($_GET['source']) ? (int)$_GET['source'] : 0;
$results = [];

// Get food sources for filter - only show sources with verified foods
$sourcesStmt = $db->query("SELECT fs.id, fs.name, fs.code, COUNT(f.id) as count 
                           FROM food_sources fs 
                           INNER JOIN foods f ON fs.id = f.food_source_id 
                           WHERE f.is_verified = 1
                           GROUP BY fs.id, fs.name, fs.code 
                           HAVING count > 0
                           ORDER BY fs.name");
$sources = $sourcesStmt->fetchAll();

// Search with optional filter
$searchParam = "%$search%";
$where = [];
$params = [];

if (!empty($search)) {
    $where[] = "(f.name_id LIKE ? OR f.name_en LIKE ? OR f.food_code LIKE ?)";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

// Always show only verified foods in search
$where[] = "f.is_verified = 1";

if ($source_id > 0) {
    $where[] = "f.food_source_id = ?";
    $params[] = $source_id;
}

// Execute search if there's a search term or source filter
if (!empty($search) || $source_id > 0) {
    $whereClause = "WHERE " . implode(" AND ", $where);
    
    $stmt = $db->prepare("
        SELECT f.*, fs.name as source_name
        FROM foods f
        LEFT JOIN food_sources fs ON f.food_source_id = fs.id
        $whereClause
        ORDER BY f.name_id
        LIMIT 50
    ");
    $stmt->execute($params);
    $results = $stmt->fetchAll();
} else {
    $results = [];
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="mb-0"><i class="fas fa-search me-2"></i>Cari Makanan</h2>
        <p class="text-muted">Cari makanan dari database</p>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-search me-2"></i>Pencarian Makanan
    </div>
    <div class="card-body">
        <form method="GET" action="">
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label">Kata Kunci</label>
                    <input type="text" class="form-control form-control-lg" name="q" placeholder="Masukkan nama makanan, kode, atau kata kunci..." value="<?php echo htmlspecialchars($search); ?>" autofocus>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Sumber Data</label>
                    <select class="form-select form-select-lg" name="source">
                        <option value="0" <?php echo $source_id == 0 ? 'selected' : ''; ?>>Semua Sumber</option>
                        <?php foreach ($sources as $source): ?>
                            <option value="<?php echo $source['id']; ?>" <?php echo $source_id == $source['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($source['name']); ?> (<?php echo number_format($source['count']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mt-3">
                <button class="btn btn-primary btn-lg" type="submit">
                    <i class="fas fa-search me-2"></i>Cari
                </button>
                <?php if (!empty($search) || $source_id > 0): ?>
                    <a href="search.php" class="btn btn-secondary btn-lg ms-2">
                        <i class="fas fa-times me-2"></i>Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php if (!empty($search) || $source_id > 0): ?>
    <div class="card">
        <div class="card-header">
            <i class="fas fa-list me-2"></i>Hasil Pencarian
            <?php if (!empty($results)): ?>
                <span class="badge bg-primary ms-2"><?php echo count($results); ?> hasil</span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (empty($results)): ?>
                <div class="alert alert-info" role="alert">
                    <i class="fas fa-info-circle me-2"></i>Tidak ada hasil ditemukan untuk "<strong><?php echo htmlspecialchars($search); ?></strong>"
                </div>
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
                                <th>Lemak (g)</th>
                                <th>Karbohidrat (g)</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $food): ?>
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
                                    <td><?php echo formatNumber($food['fat_g']); ?></td>
                                    <td><?php echo formatNumber($food['carbohydrate_g']); ?></td>
                                    <td>
                                        <a href="view.php?id=<?php echo $food['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-eye"></i> Detail
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>

