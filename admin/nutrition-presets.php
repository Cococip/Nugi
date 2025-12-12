<?php
$page_title = 'Manajemen Preset Kebutuhan Gizi';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

$auth->requireAdmin();

$db = Database::getInstance()->getConnection();
$success = '';
$error = '';
$editing_id = null;
$edit_data = null;

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'add' || $action === 'edit') {
        $code = sanitize($_POST['code'] ?? '');
        $name = sanitize($_POST['name'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        // Makronutrien
        $energy_kcal = (float)($_POST['energy_kcal'] ?? 0);
        $protein_g = (float)($_POST['protein_g'] ?? 0);
        $fat_g = (float)($_POST['fat_g'] ?? 0);
        $carbohydrate_g = (float)($_POST['carbohydrate_g'] ?? 0);
        $fiber_g = (float)($_POST['fiber_g'] ?? 0);
        $sugar_g = (float)($_POST['sugar_g'] ?? 0);
        $moisture_g = (float)($_POST['moisture_g'] ?? 0);
        $ash_g = (float)($_POST['ash_g'] ?? 0);
        $energy_kj = (float)($_POST['energy_kj'] ?? 0);
        $omega3_g = (float)($_POST['omega3_g'] ?? 0);
        $omega6_g = (float)($_POST['omega6_g'] ?? 0);
        
        // Vitamin
        $vit_a_mcg = (float)($_POST['vit_a_mcg'] ?? 0);
        $retinol_mcg = (float)($_POST['retinol_mcg'] ?? 0);
        $beta_carotene_mcg = (float)($_POST['beta_carotene_mcg'] ?? 0);
        $total_carotene_mcg = (float)($_POST['total_carotene_mcg'] ?? 0);
        $vit_b1_mg = (float)($_POST['vit_b1_mg'] ?? 0);
        $vit_b2_mg = (float)($_POST['vit_b2_mg'] ?? 0);
        $vit_b3_mg = (float)($_POST['vit_b3_mg'] ?? 0);
        $vit_b5_mg = (float)($_POST['vit_b5_mg'] ?? 0);
        $vit_b6_mg = (float)($_POST['vit_b6_mg'] ?? 0);
        $vit_b9_mcg = (float)($_POST['vit_b9_mcg'] ?? 0);
        $vit_b12_mcg = (float)($_POST['vit_b12_mcg'] ?? 0);
        $vit_c_mg = (float)($_POST['vit_c_mg'] ?? 0);
        $vit_d_mcg = (float)($_POST['vit_d_mcg'] ?? 0);
        $vit_e_mg = (float)($_POST['vit_e_mg'] ?? 0);
        $vit_k_mcg = (float)($_POST['vit_k_mcg'] ?? 0);
        $biotin_mcg = (float)($_POST['biotin_mcg'] ?? 0);
        $choline_mg = (float)($_POST['choline_mg'] ?? 0);
        
        // Mineral
        $calcium_mg = (float)($_POST['calcium_mg'] ?? 0);
        $iron_mg = (float)($_POST['iron_mg'] ?? 0);
        $zinc_mg = (float)($_POST['zinc_mg'] ?? 0);
        $magnesium_mg = (float)($_POST['magnesium_mg'] ?? 0);
        $phosphorus_mg = (float)($_POST['phosphorus_mg'] ?? 0);
        $potassium_mg = (float)($_POST['potassium_mg'] ?? 0);
        $sodium_mg = (float)($_POST['sodium_mg'] ?? 0);
        $copper_mg = (float)($_POST['copper_mg'] ?? 0);
        $iodine_mcg = (float)($_POST['iodine_mcg'] ?? 0);
        $selenium_mcg = (float)($_POST['selenium_mcg'] ?? 0);
        $manganese_mg = (float)($_POST['manganese_mg'] ?? 0);
        $fluoride_mg = (float)($_POST['fluoride_mg'] ?? 0);
        $chromium_mcg = (float)($_POST['chromium_mcg'] ?? 0);
        $chloride_mg = (float)($_POST['chloride_mg'] ?? 0);
        
        if (empty($code) || empty($name)) {
            $error = 'Kode dan nama preset wajib diisi!';
        } else {
            if ($action === 'add') {
                // Check if code exists
                $checkStmt = $db->prepare("SELECT id FROM nutrition_presets WHERE code = ?");
                $checkStmt->execute([$code]);
                if ($checkStmt->fetch()) {
                    $error = 'Kode preset sudah ada!';
                } else {
                    $stmt = $db->prepare("INSERT INTO nutrition_presets (
                        code, name, description, sort_order, is_active,
                        energy_kcal, protein_g, fat_g, carbohydrate_g, fiber_g, sugar_g, moisture_g, ash_g, energy_kj,
                        omega3_g, omega6_g,
                        vit_a_mcg, retinol_mcg, beta_carotene_mcg, total_carotene_mcg,
                        vit_b1_mg, vit_b2_mg, vit_b3_mg, vit_b5_mg, vit_b6_mg, vit_b9_mcg, vit_b12_mcg,
                        vit_c_mg, vit_d_mcg, vit_e_mg, vit_k_mcg, biotin_mcg, choline_mg,
                        calcium_mg, iron_mg, zinc_mg, magnesium_mg, phosphorus_mg, potassium_mg, sodium_mg,
                        copper_mg, iodine_mcg, selenium_mcg, manganese_mg, fluoride_mg, chromium_mcg, chloride_mg
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    
                    if ($stmt->execute([
                        $code, $name, $description, $sort_order, $is_active,
                        $energy_kcal, $protein_g, $fat_g, $carbohydrate_g, $fiber_g, $sugar_g, $moisture_g, $ash_g, $energy_kj,
                        $omega3_g, $omega6_g,
                        $vit_a_mcg, $retinol_mcg, $beta_carotene_mcg, $total_carotene_mcg,
                        $vit_b1_mg, $vit_b2_mg, $vit_b3_mg, $vit_b5_mg, $vit_b6_mg, $vit_b9_mcg, $vit_b12_mcg,
                        $vit_c_mg, $vit_d_mcg, $vit_e_mg, $vit_k_mcg, $biotin_mcg, $choline_mg,
                        $calcium_mg, $iron_mg, $zinc_mg, $magnesium_mg, $phosphorus_mg, $potassium_mg, $sodium_mg,
                        $copper_mg, $iodine_mcg, $selenium_mcg, $manganese_mg, $fluoride_mg, $chromium_mcg, $chloride_mg
                    ])) {
                        $success = 'Preset berhasil ditambahkan!';
                    } else {
                        $error = 'Gagal menambahkan preset!';
                    }
                }
            } else { // edit
                $id = (int)($_POST['id'] ?? 0);
                if ($id > 0) {
                    // Check if code exists (except current record)
                    $checkStmt = $db->prepare("SELECT id FROM nutrition_presets WHERE code = ? AND id != ?");
                    $checkStmt->execute([$code, $id]);
                    if ($checkStmt->fetch()) {
                        $error = 'Kode preset sudah digunakan oleh preset lain!';
                    } else {
                        $stmt = $db->prepare("UPDATE nutrition_presets SET
                            code = ?, name = ?, description = ?, sort_order = ?, is_active = ?,
                            energy_kcal = ?, protein_g = ?, fat_g = ?, carbohydrate_g = ?, fiber_g = ?, sugar_g = ?, moisture_g = ?, ash_g = ?, energy_kj = ?,
                            omega3_g = ?, omega6_g = ?,
                            vit_a_mcg = ?, retinol_mcg = ?, beta_carotene_mcg = ?, total_carotene_mcg = ?,
                            vit_b1_mg = ?, vit_b2_mg = ?, vit_b3_mg = ?, vit_b5_mg = ?, vit_b6_mg = ?, vit_b9_mcg = ?, vit_b12_mcg = ?,
                            vit_c_mg = ?, vit_d_mcg = ?, vit_e_mg = ?, vit_k_mcg = ?, biotin_mcg = ?, choline_mg = ?,
                            calcium_mg = ?, iron_mg = ?, zinc_mg = ?, magnesium_mg = ?, phosphorus_mg = ?, potassium_mg = ?, sodium_mg = ?,
                            copper_mg = ?, iodine_mcg = ?, selenium_mcg = ?, manganese_mg = ?, fluoride_mg = ?, chromium_mcg = ?, chloride_mg = ?
                            WHERE id = ?");
                        
                        if ($stmt->execute([
                            $code, $name, $description, $sort_order, $is_active,
                            $energy_kcal, $protein_g, $fat_g, $carbohydrate_g, $fiber_g, $sugar_g, $moisture_g, $ash_g, $energy_kj,
                            $omega3_g, $omega6_g,
                            $vit_a_mcg, $retinol_mcg, $beta_carotene_mcg, $total_carotene_mcg,
                            $vit_b1_mg, $vit_b2_mg, $vit_b3_mg, $vit_b5_mg, $vit_b6_mg, $vit_b9_mcg, $vit_b12_mcg,
                            $vit_c_mg, $vit_d_mcg, $vit_e_mg, $vit_k_mcg, $biotin_mcg, $choline_mg,
                            $calcium_mg, $iron_mg, $zinc_mg, $magnesium_mg, $phosphorus_mg, $potassium_mg, $sodium_mg,
                            $copper_mg, $iodine_mcg, $selenium_mcg, $manganese_mg, $fluoride_mg, $chromium_mcg, $chloride_mg,
                            $id
                        ])) {
                            $success = 'Preset berhasil diperbarui!';
                        } else {
                            $error = 'Gagal memperbarui preset!';
                        }
                    }
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $db->prepare("DELETE FROM nutrition_presets WHERE id = ?");
            if ($stmt->execute([$id])) {
                $success = 'Preset berhasil dihapus!';
            } else {
                $error = 'Gagal menghapus preset!';
            }
        }
    } elseif ($action === 'toggle_active') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $db->prepare("UPDATE nutrition_presets SET is_active = NOT is_active WHERE id = ?");
            if ($stmt->execute([$id])) {
                $success = 'Status preset berhasil diubah!';
            } else {
                $error = 'Gagal mengubah status preset!';
            }
        }
    }
}

// Handle edit button click (GET request)
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    if ($id > 0) {
        $stmt = $db->prepare("SELECT * FROM nutrition_presets WHERE id = ?");
        $stmt->execute([$id]);
        $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($edit_data && is_array($edit_data)) {
            $editing_id = $id;
        } else {
            $edit_data = null;
        }
    }
}

// Ensure $edit_data is always array or null
if (!isset($edit_data) || !is_array($edit_data)) {
    $edit_data = null;
}

// Get all presets
try {
    $stmt = $db->query("SELECT * FROM nutrition_presets ORDER BY sort_order ASC, name ASC");
    $presets = $stmt->fetchAll();
} catch (PDOException $e) {
    // Table might not exist yet
    if (strpos($e->getMessage(), "doesn't exist") !== false) {
        $error = 'Tabel nutrition_presets belum dibuat. Silakan jalankan: <code>php setup_nutrition_presets.php</code> atau import file <code>database/add_nutrition_presets_table.sql</code>';
        $presets = [];
    } else {
        throw $e;
    }
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="mb-0"><i class="fas fa-list-alt me-2"></i>Manajemen Preset Kebutuhan Gizi</h2>
        <p class="text-muted">Kelola preset kebutuhan gizi yang tersedia untuk semua user</p>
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

<!-- Form Add/Edit - Full Width -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-<?php echo $editing_id ? 'edit' : 'plus'; ?> me-2"></i>
                    <strong><?php echo $editing_id ? 'Edit Preset' : 'Tambah Preset Baru'; ?></strong>
                </div>
                <?php if ($editing_id): ?>
                    <a href="nutrition-presets.php" class="btn btn-sm btn-light">
                        <i class="fas fa-times me-1"></i>Batal Edit
                    </a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="<?php echo $editing_id ? 'edit' : 'add'; ?>">
                    <?php if ($editing_id): ?>
                        <input type="hidden" name="id" value="<?php echo $editing_id; ?>">
                    <?php endif; ?>
                    
                    <div class="row g-3 mb-3">
                        <div class="col-md-3">
                            <label for="code" class="form-label fw-semibold">Kode Preset <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="code" name="code" 
                                   value="<?php echo htmlspecialchars(isset($edit_data['code']) ? $edit_data['code'] : ''); ?>" 
                                   required placeholder="contoh: umum">
                            <small class="text-muted">Kode unik (huruf kecil)</small>
                        </div>
                        
                        <div class="col-md-5">
                            <label for="name" class="form-label fw-semibold">Nama Preset <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?php echo htmlspecialchars(isset($edit_data['name']) ? $edit_data['name'] : ''); ?>" 
                                   required placeholder="contoh: Dewasa (Umum)">
                        </div>
                        
                        <div class="col-md-2">
                            <label for="sort_order" class="form-label fw-semibold">Urutan</label>
                            <input type="number" class="form-control" id="sort_order" name="sort_order" 
                                   value="<?php echo isset($edit_data['sort_order']) ? $edit_data['sort_order'] : 0; ?>" min="0">
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Status</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                       <?php echo (!isset($edit_data) || (isset($edit_data['is_active']) && $edit_data['is_active'])) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_active">Aktif</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">Deskripsi</label>
                        <textarea class="form-control" id="description" name="description" rows="2" placeholder="Deskripsi preset (opsional)"><?php echo htmlspecialchars(isset($edit_data['description']) ? $edit_data['description'] : ''); ?></textarea>
                    </div>
                    
                    <div class="accordion mb-3" id="nutritionAccordion">
                        <!-- Makronutrien -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseMacro">
                                    <i class="fas fa-fire me-2"></i>Makronutrien
                                </button>
                            </h2>
                            <div id="collapseMacro" class="accordion-collapse collapse" data-bs-parent="#nutritionAccordion">
                                <div class="accordion-body">
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <label class="form-label small">Energi (kcal)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="energy_kcal" 
                                                   value="<?php echo $edit_data['energy_kcal'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Energi (kJ)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="energy_kj" 
                                                   value="<?php echo $edit_data['energy_kj'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Protein (g)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="protein_g" 
                                                   value="<?php echo $edit_data['protein_g'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Lemak (g)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="fat_g" 
                                                   value="<?php echo $edit_data['fat_g'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Karbohidrat (g)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="carbohydrate_g" 
                                                   value="<?php echo $edit_data['carbohydrate_g'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Serat (g)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="fiber_g" 
                                                   value="<?php echo $edit_data['fiber_g'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Gula (g)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="sugar_g" 
                                                   value="<?php echo $edit_data['sugar_g'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Air (g)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="moisture_g" 
                                                   value="<?php echo $edit_data['moisture_g'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Abu (g)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="ash_g" 
                                                   value="<?php echo $edit_data['ash_g'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Omega-3 (g)</label>
                                            <input type="number" step="0.001" class="form-control form-control-sm" name="omega3_g" 
                                                   value="<?php echo $edit_data['omega3_g'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Omega-6 (g)</label>
                                            <input type="number" step="0.001" class="form-control form-control-sm" name="omega6_g" 
                                                   value="<?php echo $edit_data['omega6_g'] ?? ''; ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Vitamin -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseVit">
                                    <i class="fas fa-pills me-2"></i>Vitamin
                                </button>
                            </h2>
                            <div id="collapseVit" class="accordion-collapse collapse" data-bs-parent="#nutritionAccordion">
                                <div class="accordion-body">
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <label class="form-label small">Vit A (mcg RAE)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="vit_a_mcg" 
                                                   value="<?php echo $edit_data['vit_a_mcg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Retinol (mcg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="retinol_mcg" 
                                                   value="<?php echo $edit_data['retinol_mcg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Beta-carotene (mcg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="beta_carotene_mcg" 
                                                   value="<?php echo $edit_data['beta_carotene_mcg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Karoten Total (mcg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="total_carotene_mcg" 
                                                   value="<?php echo $edit_data['total_carotene_mcg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Vit B1 (mg)</label>
                                            <input type="number" step="0.001" class="form-control form-control-sm" name="vit_b1_mg" 
                                                   value="<?php echo $edit_data['vit_b1_mg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Vit B2 (mg)</label>
                                            <input type="number" step="0.001" class="form-control form-control-sm" name="vit_b2_mg" 
                                                   value="<?php echo $edit_data['vit_b2_mg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Vit B3 (mg)</label>
                                            <input type="number" step="0.001" class="form-control form-control-sm" name="vit_b3_mg" 
                                                   value="<?php echo $edit_data['vit_b3_mg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Vit B5 (mg)</label>
                                            <input type="number" step="0.001" class="form-control form-control-sm" name="vit_b5_mg" 
                                                   value="<?php echo $edit_data['vit_b5_mg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Vit B6 (mg)</label>
                                            <input type="number" step="0.001" class="form-control form-control-sm" name="vit_b6_mg" 
                                                   value="<?php echo $edit_data['vit_b6_mg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Vit B9 (mcg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="vit_b9_mcg" 
                                                   value="<?php echo $edit_data['vit_b9_mcg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Vit B12 (mcg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="vit_b12_mcg" 
                                                   value="<?php echo $edit_data['vit_b12_mcg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Vit C (mg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="vit_c_mg" 
                                                   value="<?php echo $edit_data['vit_c_mg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Vit D (mcg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="vit_d_mcg" 
                                                   value="<?php echo $edit_data['vit_d_mcg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Vit E (mg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="vit_e_mg" 
                                                   value="<?php echo $edit_data['vit_e_mg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Vit K (mcg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="vit_k_mcg" 
                                                   value="<?php echo $edit_data['vit_k_mcg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Biotin (mcg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="biotin_mcg" 
                                                   value="<?php echo $edit_data['biotin_mcg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Kolin (mg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="choline_mg" 
                                                   value="<?php echo $edit_data['choline_mg'] ?? ''; ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Mineral -->
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseMin">
                                    <i class="fas fa-gem me-2"></i>Mineral
                                </button>
                            </h2>
                            <div id="collapseMin" class="accordion-collapse collapse" data-bs-parent="#nutritionAccordion">
                                <div class="accordion-body">
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <label class="form-label small">Kalsium (mg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="calcium_mg" 
                                                   value="<?php echo $edit_data['calcium_mg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Besi (mg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="iron_mg" 
                                                   value="<?php echo $edit_data['iron_mg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Seng (mg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="zinc_mg" 
                                                   value="<?php echo $edit_data['zinc_mg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Magnesium (mg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="magnesium_mg" 
                                                   value="<?php echo $edit_data['magnesium_mg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Fosfor (mg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="phosphorus_mg" 
                                                   value="<?php echo $edit_data['phosphorus_mg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Kalium (mg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="potassium_mg" 
                                                   value="<?php echo $edit_data['potassium_mg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Natrium (mg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="sodium_mg" 
                                                   value="<?php echo $edit_data['sodium_mg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Tembaga (mg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="copper_mg" 
                                                   value="<?php echo $edit_data['copper_mg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Iodium (mcg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="iodine_mcg" 
                                                   value="<?php echo $edit_data['iodine_mcg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Selenium (mcg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="selenium_mcg" 
                                                   value="<?php echo $edit_data['selenium_mcg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Mangan (mg)</label>
                                            <input type="number" step="0.001" class="form-control form-control-sm" name="manganese_mg" 
                                                   value="<?php echo $edit_data['manganese_mg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Fluor (mg)</label>
                                            <input type="number" step="0.001" class="form-control form-control-sm" name="fluoride_mg" 
                                                   value="<?php echo $edit_data['fluoride_mg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Kromium (mcg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="chromium_mcg" 
                                                   value="<?php echo $edit_data['chromium_mcg'] ?? ''; ?>">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">Klor (mg)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" name="chloride_mg" 
                                                   value="<?php echo $edit_data['chloride_mg'] ?? ''; ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex gap-2 justify-content-end">
                        <?php if ($editing_id): ?>
                            <a href="nutrition-presets.php" class="btn btn-secondary">
                                <i class="fas fa-times me-2"></i>Batal
                            </a>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i><?php echo $editing_id ? 'Update Preset' : 'Tambah Preset'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- List Presets - Full Width -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-list me-2"></i>Daftar Preset
            </div>
            <div class="card-body">
                <?php if (empty($presets)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>Belum ada preset. Tambahkan preset baru untuk memulai.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama</th>
                                    <th>Energi</th>
                                    <th>Status</th>
                                    <th>Urutan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($presets as $preset): ?>
                                    <tr>
                                        <td><code><?php echo htmlspecialchars($preset['code']); ?></code></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($preset['name']); ?></strong>
                                            <?php if ($preset['description']): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($preset['description']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo formatNumber($preset['energy_kcal']); ?> kcal</td>
                                        <td>
                                            <?php if ($preset['is_active']): ?>
                                                <span class="badge bg-success">Aktif</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Nonaktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $preset['sort_order']; ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="?edit=<?php echo $preset['id']; ?>" class="btn btn-sm btn-warning" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Ubah status preset ini?');">
                                                    <input type="hidden" name="action" value="toggle_active">
                                                    <input type="hidden" name="id" value="<?php echo $preset['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-info" title="Toggle Status">
                                                        <i class="fas fa-toggle-<?php echo $preset['is_active'] ? 'on' : 'off'; ?>"></i>
                                                    </button>
                                                </form>
                                                <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Hapus preset ini? Tindakan ini tidak dapat dibatalkan!');">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?php echo $preset['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

