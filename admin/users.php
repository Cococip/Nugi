<?php
$page_title = 'Manajemen User';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

$auth->requireAdmin();

$db = Database::getInstance()->getConnection();
$success = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $user_id = (int)($_POST['user_id'] ?? 0);
    $action = $_POST['action'];
    
    if ($action === 'add') {
        // Add new user
        $username = sanitize($_POST['username'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $full_name = sanitize($_POST['full_name'] ?? '');
        $role = sanitize($_POST['role'] ?? 'user');
        
        if (empty($username) || empty($email) || empty($password) || empty($full_name)) {
            $error = 'Semua field wajib diisi!';
        } elseif (strlen($password) < 6) {
            $error = 'Password minimal 6 karakter!';
        } else {
            // Check if username or email exists
            $checkStmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $checkStmt->execute([$username, $email]);
            if ($checkStmt->fetch()) {
                $error = 'Username atau email sudah digunakan!';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, ?)");
                if ($stmt->execute([$username, $email, $hashedPassword, $full_name, $role])) {
                    $success = 'User baru berhasil ditambahkan!';
                } else {
                    $error = 'Gagal menambahkan user!';
                }
            }
        }
    } elseif ($action === 'delete' && $user_id != $current_user['id']) {
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        if ($stmt->execute([$user_id])) {
            $success = 'User berhasil dihapus!';
        } else {
            $error = 'Gagal menghapus user!';
        }
    } elseif ($action === 'change_role') {
        $new_role = sanitize($_POST['role'] ?? '');
        if (in_array($new_role, ['admin', 'user'])) {
            $stmt = $db->prepare("UPDATE users SET role = ? WHERE id = ?");
            if ($stmt->execute([$new_role, $user_id])) {
                $success = 'Role user berhasil diubah!';
            } else {
                $error = 'Gagal mengubah role!';
            }
        }
    }
}

// Get all users
$stmt = $db->query("SELECT id, username, email, full_name, role, created_at FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();
?>

<?php
$page_description = 'Kelola pengguna sistem';
$page_icon = 'fa-users';
include __DIR__ . '/../includes/components/page-header.php';
include __DIR__ . '/../includes/components/alert-messages.php';
?>

<!-- Add User Form -->
<div class="card mb-3">
    <div class="card-header">
        <i class="fas fa-user-plus me-2"></i>Tambah User Baru
    </div>
    <div class="card-body">
        <form method="POST" action="">
            <input type="hidden" name="action" value="add">
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="username" name="username" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" id="email" name="email" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label for="full_name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="full_name" name="full_name" required>
                </div>
                <div class="col-md-2 mb-3">
                    <label for="role" class="form-label">Role <span class="text-danger">*</span></label>
                    <select class="form-select" id="role" name="role" required>
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="col-md-1 mb-3">
                    <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="password" name="password" required minlength="6" placeholder="Min 6 char">
                </div>
            </div>
            <button type="submit" class="btn btn-success">
                <i class="fas fa-plus me-2"></i>Tambah User
            </button>
        </form>
    </div>
</div>


<div class="card">
    <div class="card-header">
        <i class="fas fa-list me-2"></i>Daftar User (<?php echo count($users); ?> user)
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Nama Lengkap</th>
                        <th>Role</th>
                        <th>Terdaftar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td>
                                <?php if ($user['id'] == $current_user['id']): ?>
                                    <span class="badge bg-primary"><?php echo ucfirst($user['role']); ?> (Anda)</span>
                                <?php else: ?>
                                    <form method="POST" action="" style="display:inline;">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <input type="hidden" name="action" value="change_role">
                                        <select name="role" class="form-select form-select-sm d-inline-block" style="width:auto;" onchange="this.form.submit()">
                                            <option value="user" <?php echo $user['role'] == 'user' ? 'selected' : ''; ?>>User</option>
                                            <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                        </select>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <?php if ($user['id'] != $current_user['id']): ?>
                                    <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus user ini?')">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="fas fa-trash"></i> Hapus
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

