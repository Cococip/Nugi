<?php
$page_title = 'Import Makanan';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

$db = Database::getInstance()->getConnection();
$success = '';
$error = '';

// Get food sources
$stmt = $db->query("SELECT * FROM food_sources ORDER BY name");
$food_sources = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file'];
    $food_source_id = (int)($_POST['food_source_id'] ?? 0);
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Error saat upload file!';
    } elseif (!in_array($file['type'], ALLOWED_EXCEL_TYPES) && $file['type'] !== 'text/csv') {
        $error = 'Format file tidak didukung! Gunakan CSV atau Excel.';
    } else {
        $error = 'Fitur import CSV/Excel sedang dalam pengembangan. Silakan tambahkan makanan secara manual atau hubungi administrator.';
    }
}
?>

<div class="row mb-4">
    <div class="col-12">
        <a href="index.php" class="btn btn-secondary mb-3">
            <i class="fas fa-arrow-left me-2"></i>Kembali
        </a>
        <h2 class="mb-0"><i class="fas fa-file-import me-2"></i>Import Makanan dari CSV/Excel</h2>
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
        <i class="fas fa-upload me-2"></i>Upload File
    </div>
    <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="mb-3">
                <label for="food_source_id" class="form-label">Sumber Data <span class="text-danger">*</span></label>
                <select class="form-select" id="food_source_id" name="food_source_id" required>
                    <option value="">Pilih Sumber Data</option>
                    <?php foreach ($food_sources as $source): ?>
                        <option value="<?php echo $source['id']; ?>"><?php echo htmlspecialchars($source['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="mb-3">
                <label for="file" class="form-label">File CSV/Excel <span class="text-danger">*</span></label>
                <input type="file" class="form-control" id="file" name="file" accept=".csv,.xlsx,.xls" required>
                <small class="text-muted">
                    Format yang didukung: CSV, Excel (.xlsx, .xls). 
                    Maksimal ukuran: <?php echo number_format(UPLOAD_MAX_SIZE / 1024 / 1024, 0); ?>MB
                </small>
            </div>
            
            <div class="alert alert-info" role="alert">
                <h6><i class="fas fa-info-circle me-2"></i>Format File</h6>
                <p class="mb-2">File harus berisi kolom-kolom berikut:</p>
                <ul class="mb-0">
                    <li><code>food_code</code> - Kode makanan (wajib, unik)</li>
                    <li><code>name_id</code> - Nama Indonesia (wajib)</li>
                    <li><code>name_en</code> - Nama English (opsional)</li>
                    <li><code>energy_kcal</code>, <code>protein_g</code>, <code>fat_g</code>, <code>carbohydrate_g</code> - Makronutrien</li>
                    <li>Dan kolom nutrisi lainnya sesuai database</li>
                </ul>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-upload me-2"></i>Import File
            </button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

