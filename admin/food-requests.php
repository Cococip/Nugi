<?php
$page_title = 'Request Penambahan Makanan';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

$auth->requireAdmin();

$db = Database::getInstance()->getConnection();
$success = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $request_id = (int)($_POST['request_id'] ?? 0);
    $action = $_POST['action'];
    
    if ($action === 'approve') {
        // Get request data
        $stmt = $db->prepare("SELECT * FROM food_requests WHERE id = ?");
        $stmt->execute([$request_id]);
        $request = $stmt->fetch();
        
        if (!$request) {
            $error = 'Request tidak ditemukan!';
        } else {
            // Check if food_code already exists
            $checkStmt = $db->prepare("SELECT id FROM foods WHERE food_code = ?");
            $checkStmt->execute([$request['food_code']]);
            if ($checkStmt->fetch()) {
                $error = 'Kode makanan sudah ada di database!';
            } else {
                // Insert to foods table
                $sql = "INSERT INTO foods (
                    food_code, name_id, name_en, food_source_id, yield_factor,
                    energy_kcal, protein_g, fat_g, carbohydrate_g, fiber_g, sugar_g,
                    vit_a_mcg, vit_b1_mg, vit_b2_mg, vit_b3_mg, vit_b5_mg, vit_b6_mg,
                    vit_b9_mcg, vit_b12_mcg, vit_c_mg, vit_d_mcg, vit_e_mg, vit_k_mcg,
                    iron_mg, zinc_mg, calcium_mg, sodium_mg, potassium_mg, magnesium_mg,
                    phosphorus_mg, iodine_mcg, selenium_mcg,
                    omega3_g, omega6_g, mufa_g, pufa_g, trans_fat_g, saturated_fat_g,
                    created_by, is_verified, verified_by, verified_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                
                $params = [
                    $request['food_code'], $request['name_id'], $request['name_en'], 
                    $request['food_source_id'], $request['yield_factor'],
                    $request['energy_kcal'], $request['protein_g'], $request['fat_g'],
                    $request['carbohydrate_g'], $request['fiber_g'], $request['sugar_g'],
                    $request['vit_a_mcg'], $request['vit_b1_mg'], $request['vit_b2_mg'],
                    $request['vit_b3_mg'], $request['vit_b5_mg'], $request['vit_b6_mg'],
                    $request['vit_b9_mcg'], $request['vit_b12_mcg'], $request['vit_c_mg'],
                    $request['vit_d_mcg'], $request['vit_e_mg'], $request['vit_k_mcg'],
                    $request['iron_mg'], $request['zinc_mg'], $request['calcium_mg'],
                    $request['sodium_mg'], $request['potassium_mg'], $request['magnesium_mg'],
                    $request['phosphorus_mg'], $request['iodine_mcg'], $request['selenium_mcg'],
                    $request['omega3_g'], $request['omega6_g'], $request['mufa_g'],
                    $request['pufa_g'], $request['trans_fat_g'], $request['saturated_fat_g'],
                    $request['user_id'], 1, $current_user['id']
                ];
                
                $stmt = $db->prepare($sql);
                if ($stmt->execute($params)) {
                    // Update request status
                    $updateStmt = $db->prepare("UPDATE food_requests SET status = 'approved', reviewed_by = ?, reviewed_at = NOW(), admin_notes = ? WHERE id = ?");
                    $admin_notes = sanitize($_POST['admin_notes'] ?? '');
                    $updateStmt->execute([$current_user['id'], $admin_notes, $request_id]);
                    $success = 'Request disetujui dan makanan berhasil ditambahkan ke database!';
                } else {
                    $error = 'Gagal menambahkan makanan!';
                }
            }
        }
    } elseif ($action === 'reject') {
        $admin_notes = sanitize($_POST['admin_notes'] ?? '');
        $stmt = $db->prepare("UPDATE food_requests SET status = 'rejected', reviewed_by = ?, reviewed_at = NOW(), admin_notes = ? WHERE id = ?");
        if ($stmt->execute([$current_user['id'], $admin_notes, $request_id])) {
            $success = 'Request ditolak.';
        } else {
            $error = 'Gagal menolak request!';
        }
    }
}

// Get requests
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : 'pending';

$where = [];
$params = [];

if ($status_filter && $status_filter !== 'all') {
    $where[] = "fr.status = ?";
    $params[] = $status_filter;
}

$whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

$stmt = $db->prepare("
    SELECT fr.*, u.full_name as requester_name, u.email as requester_email, fs.name as source_name
    FROM food_requests fr
    LEFT JOIN users u ON fr.user_id = u.id
    LEFT JOIN food_sources fs ON fr.food_source_id = fs.id
    $whereClause
    ORDER BY fr.created_at DESC
");
$stmt->execute($params);
$requests = $stmt->fetchAll();

// Count by status
$countStmt = $db->query("SELECT status, COUNT(*) as count FROM food_requests GROUP BY status");
$counts = [];
while ($row = $countStmt->fetch()) {
    $counts[$row['status']] = $row['count'];
}
?>

<?php
$page_description = 'Verifikasi request penambahan makanan dari pengguna';
$page_icon = 'fa-inbox';
include __DIR__ . '/../includes/components/page-header.php';
include __DIR__ . '/../includes/components/alert-messages.php';
?>

<!-- Filter -->
<div class="card mb-3">
    <div class="card-body">
        <div class="btn-group" role="group">
            <a href="?status=all" class="btn btn-<?php echo $status_filter === 'all' || !$status_filter ? 'primary' : 'outline-primary'; ?>">
                Semua (<?php echo array_sum($counts); ?>)
            </a>
            <a href="?status=pending" class="btn btn-<?php echo $status_filter === 'pending' ? 'warning' : 'outline-warning'; ?>">
                Pending (<?php echo $counts['pending'] ?? 0; ?>)
            </a>
            <a href="?status=approved" class="btn btn-<?php echo $status_filter === 'approved' ? 'success' : 'outline-success'; ?>">
                Approved (<?php echo $counts['approved'] ?? 0; ?>)
            </a>
            <a href="?status=rejected" class="btn btn-<?php echo $status_filter === 'rejected' ? 'danger' : 'outline-danger'; ?>">
                Rejected (<?php echo $counts['rejected'] ?? 0; ?>)
            </a>
        </div>
    </div>
</div>

<!-- Requests List -->
<div class="card">
    <div class="card-header">
        <i class="fas fa-list me-2"></i>Daftar Request
    </div>
    <div class="card-body">
        <?php if (empty($requests)): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>Tidak ada request.
            </div>
        <?php else: ?>
            <?php foreach ($requests as $req): ?>
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0"><?php echo htmlspecialchars($req['name_id']); ?></h5>
                            <small class="text-muted">
                                Request dari: <strong><?php echo htmlspecialchars($req['requester_name']); ?></strong> 
                                (<?php echo htmlspecialchars($req['requester_email']); ?>) 
                                - <?php echo date('d/m/Y H:i', strtotime($req['created_at'])); ?>
                            </small>
                        </div>
                        <div>
                            <?php if ($req['status'] === 'pending'): ?>
                                <span class="badge bg-warning text-dark">Pending</span>
                            <?php elseif ($req['status'] === 'approved'): ?>
                                <span class="badge bg-success">Approved</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Rejected</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <p><strong>Kode:</strong> <code><?php echo htmlspecialchars($req['food_code']); ?></code></p>
                                <p><strong>Nama ID:</strong> <?php echo htmlspecialchars($req['name_id']); ?></p>
                                <?php if ($req['name_en']): ?>
                                    <p><strong>Nama EN:</strong> <?php echo htmlspecialchars($req['name_en']); ?></p>
                                <?php endif; ?>
                                <p><strong>Sumber Data:</strong> <?php echo htmlspecialchars($req['source_name']); ?></p>
                                <p><strong>Sumber/Referensi:</strong> <em><?php echo nl2br(htmlspecialchars($req['source_reference'])); ?></em></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Energi:</strong> <?php echo formatNumber($req['energy_kcal']); ?> kcal</p>
                                <p><strong>Protein:</strong> <?php echo formatNumber($req['protein_g']); ?> g</p>
                                <p><strong>Lemak:</strong> <?php echo formatNumber($req['fat_g']); ?> g</p>
                                <p><strong>Karbohidrat:</strong> <?php echo formatNumber($req['carbohydrate_g']); ?> g</p>
                            </div>
                        </div>
                        
                        <?php if ($req['admin_notes']): ?>
                            <div class="alert alert-info">
                                <strong>Catatan Admin:</strong> <?php echo nl2br(htmlspecialchars($req['admin_notes'])); ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($req['status'] === 'pending'): ?>
                            <div class="row">
                                <div class="col-md-12">
                                    <form method="POST" action="" class="d-inline">
                                        <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <div class="mb-2">
                                            <label class="form-label">Catatan (opsional):</label>
                                            <textarea name="admin_notes" class="form-control" rows="2" placeholder="Catatan untuk user..."></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-success" onclick="return confirm('Approve request ini?')">
                                            <i class="fas fa-check me-2"></i>Approve & Tambahkan ke Database
                                        </button>
                                    </form>
                                    
                                    <form method="POST" action="" class="d-inline ms-2">
                                        <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <div class="mb-2">
                                            <label class="form-label">Alasan Penolakan:</label>
                                            <textarea name="admin_notes" class="form-control" rows="2" required placeholder="Alasan penolakan..."></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-danger" onclick="return confirm('Tolak request ini?')">
                                            <i class="fas fa-times me-2"></i>Reject
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

