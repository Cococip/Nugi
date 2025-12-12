<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$db = Database::getInstance()->getConnection();

// Get current user
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$current_user = $stmt->fetch();

if (!$current_user) {
    header('Location: ../login.php');
    exit;
}

$page_title = 'Hitung Menu Besar';
require_once __DIR__ . '/../includes/header.php';

// Get all recipes for this user
$stmt = $db->prepare("SELECT id, name, servings, description FROM recipes WHERE user_id = ? ORDER BY name ASC");
$stmt->execute([$_SESSION['user_id']]);
$recipes = $stmt->fetchAll();

// Get selected recipe data if recipe_id is provided
$selected_recipe = null;
$ingredients = [];
$nutrition = [];
// Get recipe by slug or ID (backward compatibility)
$selected_recipe = null;
$recipe_id = 0;

if (isset($_GET['slug']) && !empty($_GET['slug'])) {
    // Try to get by slug
    $selected_recipe = getRecipeBySlug($_GET['slug'], $_SESSION['user_id']);
    
    // If slug not found and slug starts with 'resep-', try to extract ID
    if (!$selected_recipe && strpos($_GET['slug'], 'resep-') === 0) {
        $possible_id = (int)str_replace('resep-', '', $_GET['slug']);
        if ($possible_id > 0) {
            $stmt = $db->prepare("SELECT * FROM recipes WHERE id = ? AND user_id = ?");
            $stmt->execute([$possible_id, $_SESSION['user_id']]);
            $selected_recipe = $stmt->fetch();
        }
    }
}

if (!$selected_recipe && isset($_GET['recipe_id']) && (int)$_GET['recipe_id'] > 0) {
    // Backward compatibility: get by ID
    $recipe_id = (int)$_GET['recipe_id'];
    $stmt = $db->prepare("SELECT * FROM recipes WHERE id = ? AND user_id = ?");
    $stmt->execute([$recipe_id, $_SESSION['user_id']]);
    $selected_recipe = $stmt->fetch();
}

if ($selected_recipe) {
    $recipe_id = (int)$selected_recipe['id'];
    
    if ($selected_recipe) {
        // Get ingredients
        $stmt = $db->prepare("
            SELECT ri.*, f.*, f.yield_factor as food_yield_factor
            FROM recipe_ingredients ri
            JOIN foods f ON ri.food_id = f.id
            WHERE ri.recipe_id = ?
            ORDER BY ri.id ASC
        ");
        $stmt->execute([$recipe_id]);
        $ingredients_raw = $stmt->fetchAll();
        
        // Parse price from notes and get all nutrition data
        foreach ($ingredients_raw as $ing) {
            $notes_data = [];
            if (!empty($ing['notes'])) {
                $decoded = json_decode($ing['notes'], true);
                if (is_array($decoded)) {
                    $notes_data = $decoded;
                }
            }
            
            $price_per_kg = $notes_data['price_per_kg'] ?? 0;
            $custom_yield_factor = isset($notes_data['yield_factor']) ? (float)$notes_data['yield_factor'] : null;
            
            $yield_factor = $custom_yield_factor !== null && $custom_yield_factor > 0 
                ? $custom_yield_factor 
                : (isset($ing['food_yield_factor']) && $ing['food_yield_factor'] > 0 ? (float)$ing['food_yield_factor'] : 1.0);
            
            // Calculate gross weight
            $gross_weight = $yield_factor > 0 ? $ing['amount_g'] / $yield_factor : $ing['amount_g'];
            
            // Calculate price
            $price = $price_per_kg > 0 ? ($price_per_kg / 1000) * $ing['amount_g'] : 0;
            
            // Get all nutrition values
            $ingredients[] = [
                'name_id' => $ing['name_id'],
                'amount_g' => $ing['amount_g'],
                'price_per_kg' => $price_per_kg,
                'price' => $price,
                'yield_factor' => $yield_factor,
                'bdd_percentage' => $yield_factor * 100,
                'gross_weight' => $gross_weight,
                'energy_kcal' => $ing['energy_kcal'] ?? 0,
                'protein_g' => $ing['protein_g'] ?? 0,
                'fat_g' => $ing['fat_g'] ?? 0,
                'carbohydrate_g' => $ing['carbohydrate_g'] ?? 0,
                'fiber_g' => $ing['fiber_g'] ?? 0,
                'moisture_g' => $ing['moisture_g'] ?? 0,
                'ash_g' => $ing['ash_g'] ?? 0,
                'vit_c_mg' => $ing['vit_c_mg'] ?? 0,
                'vit_b1_mg' => $ing['vit_b1_mg'] ?? 0,
                'vit_b2_mg' => $ing['vit_b2_mg'] ?? 0,
                'vit_b3_mg' => $ing['vit_b3_mg'] ?? 0,
                'iron_mg' => $ing['iron_mg'] ?? 0,
                'zinc_mg' => $ing['zinc_mg'] ?? 0,
                'phosphorus_mg' => $ing['phosphorus_mg'] ?? 0,
                'copper_mg' => $ing['copper_mg'] ?? 0,
                'sodium_mg' => $ing['sodium_mg'] ?? 0,
                'retinol_mcg' => $ing['retinol_mcg'] ?? 0,
                'beta_carotene_mcg' => $ing['beta_carotene_mcg'] ?? 0,
                'total_carotene_mcg' => $ing['total_carotene_mcg'] ?? 0
            ];
        }
        
        // Calculate nutrition
        $nutrition = calculateRecipeNutrition($recipe_id, $_SESSION['user_id']);
    }
}
?>

<div class="row mb-4">
    <div class="col-12">
        <a href="<?php echo BASE_URL; ?>dashboard" class="btn btn-secondary mb-3">
            <i class="fas fa-arrow-left me-2"></i>Kembali ke Dashboard
        </a>
        <h2 class="mb-0"><i class="fas fa-calculator me-2"></i>Hitung Menu Besar</h2>
        <p class="text-muted">Hitung kebutuhan bahan dan nutrisi untuk porsi besar</p>
    </div>
</div>

<!-- Select Recipe -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-primary">
            <div class="card-header bg-primary text-white">
                <i class="fas fa-book me-2"></i>Pilih Resep
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <label for="recipe_id" class="form-label">Pilih Resep</label>
                        <select class="form-select" id="recipe_id" name="recipe_id" required onchange="selectRecipe(this.value)">
                            <option value="">-- Pilih Resep --</option>
                            <?php foreach ($recipes as $recipe): ?>
                                <option value="<?php echo $recipe['id']; ?>" data-slug="<?php echo htmlspecialchars($recipe['slug'] ?? 'resep-' . $recipe['id']); ?>" <?php echo ($recipe_id == $recipe['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($recipe['name']); ?> (<?php echo $recipe['servings']; ?> porsi)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">&nbsp;</label>
                        <div>
                            <button type="button" class="btn btn-primary w-100" onclick="submitRecipeForm()">
                                <i class="fas fa-search me-2"></i>Pilih Resep
                            </button>
                        </div>
                    </div>
                </div>
                <script>
                function selectRecipe(recipeId) {
                    if (recipeId) {
                        const recipeSlug = document.querySelector('#recipe_id option[value="' + recipeId + '"]').dataset.slug;
                        if (recipeSlug) {
                            window.location.href = '<?php echo BASE_URL; ?>resep/' + recipeSlug + '/large-portion';
                        }
                    }
                }
                function submitRecipeForm() {
                    const recipeId = document.getElementById('recipe_id').value;
                    if (recipeId) {
                        const recipeSlug = document.querySelector('#recipe_id option[value="' + recipeId + '"]').dataset.slug;
                        if (recipeSlug) {
                            window.location.href = '<?php echo BASE_URL; ?>resep/' + recipeSlug + '/large-portion';
                        }
                    } else {
                        alert('Silakan pilih resep terlebih dahulu');
                    }
                }
                </script>
            </div>
        </div>
    </div>
</div>

<?php if ($selected_recipe): ?>
<!-- Calculation Form -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-warning">
            <div class="card-header bg-warning text-dark">
                <i class="fas fa-calculator me-2"></i>Hitung Porsi Besar
            </div>
            <div class="card-body">
                <!-- Informasi Resep Detail -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card border-primary">
                            <div class="card-header bg-primary text-white">
                                <i class="fas fa-info-circle me-2"></i>Informasi Resep
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h5 class="mb-3"><?php echo htmlspecialchars($selected_recipe['name']); ?></h5>
                                        <div class="mb-3">
                                            <strong class="text-muted d-block mb-1">Porsi:</strong>
                                            <span class="badge bg-info fs-6">
                                                <i class="fas fa-users me-1"></i><?php echo $selected_recipe['servings']; ?> porsi
                                            </span>
                                        </div>
                                        <?php if ($selected_recipe['description']): ?>
                                            <div class="mb-3">
                                                <strong class="text-muted d-block mb-1">Deskripsi:</strong>
                                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($selected_recipe['description'])); ?></p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-6">
                                        <?php if ($selected_recipe['instructions']): ?>
                                            <div>
                                                <strong class="text-muted d-block mb-1">Cara Membuat:</strong>
                                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($selected_recipe['instructions'])); ?></p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Pedoman Konversi untuk Resep Ini -->
                <?php if (!empty($ingredients)): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card border-success shadow-sm">
                            <div class="card-header bg-success text-white">
                                <i class="fas fa-clipboard-list me-2"></i>Pedoman Konversi untuk Bahan Resep Ini
                                <small class="float-end">Sumber: Buku Pedoman Konversi Berat Matang ke Mentah</small>
                            </div>
                            <div class="card-body">
                                <div class="alert alert-info mb-3">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Informasi:</strong> Tabel di bawah menampilkan BDD dan faktor konversi yang relevan dengan bahan-bahan yang digunakan dalam resep ini. BDD yang digunakan dalam perhitungan diambil dari database makanan.
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered table-hover">
                                        <thead class="table-light sticky-top">
                                            <tr>
                                                <th style="min-width: 50px;">No</th>
                                                <th style="min-width: 250px;">Nama Bahan</th>
                                                <th class="text-center" style="min-width: 120px;">BDD dari DB (%)</th>
                                                <th class="text-center" style="min-width: 120px;">BDD Pedoman (%)</th>
                                                <th class="text-center" style="min-width: 120px;">Faktor Konversi</th>
                                                <th class="text-center" style="min-width: 120px;">Penyusutan (%)</th>
                                                <th class="text-center" style="min-width: 200px;">Keterangan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            // Mapping BDD dari pedoman berdasarkan nama bahan
                                            $pedoman_bdd = [
                                                'beras' => 100, 'beras merah' => 100, 'jagung' => 100, 'jagung pipil' => 100,
                                                'kentang' => 85, 'ubi jalar' => 86, 'singkong' => 75,
                                                'kacang hijau' => 100, 'kacang tanah' => 100, 'kacang kedelai' => 100,
                                                'tempe' => 100, 'tahu' => 100,
                                                'daging sapi' => 100, 'daging kambing' => 100, 'daging ayam' => 100,
                                                'hati sapi' => 100, 'hati ayam' => 100,
                                                'telur ayam' => 90, 'telur bebek' => 90,
                                                'ikan' => 80, 'ikan segar' => 80, 'ikan asin' => 100,
                                                'udang' => 100, 'cumi' => 100, 'cumi-cumi' => 100,
                                                'bayam' => 80, 'kangkung' => 80, 'sawi' => 80, 'daun singkong' => 80,
                                                'kacang panjang' => 90, 'buncis' => 90,
                                                'wortel' => 82, 'labu siam' => 86, 'terong' => 90,
                                                'tomat' => 97, 'cabe' => 85, 'cabe merah' => 85, 'cabe rawit' => 85,
                                                'bawang merah' => 90, 'bawang putih' => 85, 'bawang daun' => 80,
                                                'pisang' => 65, 'pepaya' => 65, 'jeruk' => 70, 'mangga' => 76,
                                                'nanas' => 53, 'apel' => 88,
                                                'kelapa' => 50, 'kelapa parut' => 100,
                                                'minyak goreng' => 100, 'gula pasir' => 100, 'garam' => 100
                                            ];
                                            
                                            // Mapping faktor konversi berdasarkan nama bahan dan metode masak
                                            $pedoman_faktor = [
                                                'nasi' => ['faktor' => 0.4, 'penyusutan' => -150, 'keterangan' => 'Nasi (dari beras)'],
                                                'bubur beras' => ['faktor' => 0.2, 'penyusutan' => -400, 'keterangan' => 'Bubur beras'],
                                                'kentang goreng' => ['faktor' => 0.5, 'penyusutan' => -100, 'keterangan' => 'Kentang goreng'],
                                                'kentang rebus' => ['faktor' => 0.8, 'penyusutan' => -25, 'keterangan' => 'Kentang rebus'],
                                                'singkong goreng' => ['faktor' => 0.5, 'penyusutan' => -100, 'keterangan' => 'Singkong goreng'],
                                                'singkong rebus' => ['faktor' => 0.8, 'penyusutan' => -25, 'keterangan' => 'Singkong rebus'],
                                                'tempe goreng' => ['faktor' => 0.6, 'penyusutan' => -67, 'keterangan' => 'Tempe goreng'],
                                                'tahu goreng' => ['faktor' => 0.6, 'penyusutan' => -67, 'keterangan' => 'Tahu goreng'],
                                                'daging sapi goreng' => ['faktor' => 0.6, 'penyusutan' => -67, 'keterangan' => 'Daging sapi goreng'],
                                                'daging sapi semur' => ['faktor' => 0.7, 'penyusutan' => -43, 'keterangan' => 'Daging sapi semur'],
                                                'daging sapi rendang' => ['faktor' => 0.5, 'penyusutan' => -100, 'keterangan' => 'Daging sapi rendang'],
                                                'daging ayam goreng' => ['faktor' => 0.6, 'penyusutan' => -67, 'keterangan' => 'Daging ayam goreng'],
                                                'daging ayam opor' => ['faktor' => 0.7, 'penyusutan' => -43, 'keterangan' => 'Daging ayam opor'],
                                                'telur ayam goreng' => ['faktor' => 0.9, 'penyusutan' => -11, 'keterangan' => 'Telur ayam goreng'],
                                                'telur ayam rebus' => ['faktor' => 0.9, 'penyusutan' => -11, 'keterangan' => 'Telur ayam rebus'],
                                                'ikan goreng' => ['faktor' => 0.7, 'penyusutan' => -43, 'keterangan' => 'Ikan goreng'],
                                                'ikan pepes' => ['faktor' => 0.8, 'penyusutan' => -25, 'keterangan' => 'Ikan pepes'],
                                                'udang goreng' => ['faktor' => 0.8, 'penyusutan' => -25, 'keterangan' => 'Udang goreng'],
                                                'cumi goreng' => ['faktor' => 0.7, 'penyusutan' => -43, 'keterangan' => 'Cumi-cumi goreng'],
                                                'bayam tumis' => ['faktor' => 0.7, 'penyusutan' => -43, 'keterangan' => 'Bayam tumis'],
                                                'kangkung tumis' => ['faktor' => 0.7, 'penyusutan' => -43, 'keterangan' => 'Kangkung tumis'],
                                                'sawi tumis' => ['faktor' => 0.7, 'penyusutan' => -43, 'keterangan' => 'Sawi tumis'],
                                                'kacang panjang tumis' => ['faktor' => 0.8, 'penyusutan' => -25, 'keterangan' => 'Kacang panjang tumis'],
                                                'buncis tumis' => ['faktor' => 0.8, 'penyusutan' => -25, 'keterangan' => 'Buncis tumis'],
                                                'wortel tumis' => ['faktor' => 0.8, 'penyusutan' => -25, 'keterangan' => 'Wortel tumis'],
                                                'labu siam tumis' => ['faktor' => 0.8, 'penyusutan' => -25, 'keterangan' => 'Labu siam tumis'],
                                                'terong goreng' => ['faktor' => 0.6, 'penyusutan' => -67, 'keterangan' => 'Terong goreng'],
                                                'tomat tumis' => ['faktor' => 0.9, 'penyusutan' => -11, 'keterangan' => 'Tomat tumis'],
                                                'sayur lodeh' => ['faktor' => 0.7, 'penyusutan' => -43, 'keterangan' => 'Sayur lodeh'],
                                                'sayur asam' => ['faktor' => 0.7, 'penyusutan' => -43, 'keterangan' => 'Sayur asam'],
                                                'sayur bening' => ['faktor' => 0.7, 'penyusutan' => -43, 'keterangan' => 'Sayur bening'],
                                                'gudeg' => ['faktor' => 0.6, 'penyusutan' => -67, 'keterangan' => 'Gudeg'],
                                                'opor ayam' => ['faktor' => 0.7, 'penyusutan' => -43, 'keterangan' => 'Opor ayam'],
                                                'rendang' => ['faktor' => 0.5, 'penyusutan' => -100, 'keterangan' => 'Rendang'],
                                                'gulai' => ['faktor' => 0.7, 'penyusutan' => -43, 'keterangan' => 'Gulai'],
                                                'pepes ikan' => ['faktor' => 0.8, 'penyusutan' => -25, 'keterangan' => 'Pepes ikan'],
                                                'pepes ayam' => ['faktor' => 0.7, 'penyusutan' => -43, 'keterangan' => 'Pepes ayam']
                                            ];
                                            
                                            foreach ($ingredients as $index => $ing):
                                                $name_lower = strtolower($ing['name_id']);
                                                $bdd_pedoman = null;
                                                $faktor_info = null;
                                                
                                                // Cari BDD dari pedoman
                                                foreach ($pedoman_bdd as $key => $bdd) {
                                                    if (strpos($name_lower, $key) !== false) {
                                                        $bdd_pedoman = $bdd;
                                                        break;
                                                    }
                                                }
                                                
                                                // Cari faktor konversi dari pedoman
                                                foreach ($pedoman_faktor as $key => $info) {
                                                    if (strpos($name_lower, $key) !== false) {
                                                        $faktor_info = $info;
                                                        break;
                                                    }
                                                }
                                                
                                                // Jika tidak ditemukan, coba cari berdasarkan kata kunci umum
                                                if (!$faktor_info) {
                                                    if (strpos($name_lower, 'goreng') !== false) {
                                                        if (strpos($name_lower, 'daging') !== false) {
                                                            $faktor_info = ['faktor' => 0.6, 'penyusutan' => -67, 'keterangan' => 'Daging goreng (umum)'];
                                                        } elseif (strpos($name_lower, 'ikan') !== false) {
                                                            $faktor_info = ['faktor' => 0.7, 'penyusutan' => -43, 'keterangan' => 'Ikan goreng (umum)'];
                                                        } elseif (strpos($name_lower, 'sayur') !== false || strpos($name_lower, 'tumis') !== false) {
                                                            $faktor_info = ['faktor' => 0.7, 'penyusutan' => -43, 'keterangan' => 'Sayur tumis (umum)'];
                                                        }
                                                    } elseif (strpos($name_lower, 'rebus') !== false) {
                                                        $faktor_info = ['faktor' => 0.8, 'penyusutan' => -25, 'keterangan' => 'Rebus (umum)'];
                                                    } elseif (strpos($name_lower, 'tumis') !== false) {
                                                        $faktor_info = ['faktor' => 0.7, 'penyusutan' => -43, 'keterangan' => 'Tumis (umum)'];
                                                    }
                                                }
                                                
                                                $bdd_db = $ing['bdd_percentage'];
                                                $bdd_match = $bdd_pedoman ? abs($bdd_db - $bdd_pedoman) <= 5 : false;
                                            ?>
                                            <tr>
                                                <td class="text-center"><?php echo $index + 1; ?></td>
                                                <td><strong><?php echo htmlspecialchars($ing['name_id']); ?></strong></td>
                                                <td class="text-center">
                                                    <span class="badge bg-primary"><?php echo number_format($bdd_db, 1); ?>%</span>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($bdd_pedoman): ?>
                                                        <span class="badge <?php echo $bdd_match ? 'bg-success' : 'bg-warning'; ?>">
                                                            <?php echo $bdd_pedoman; ?>%
                                                        </span>
                                                        <?php if (!$bdd_match): ?>
                                                            <br><small class="text-muted">(beda <?php echo number_format(abs($bdd_db - $bdd_pedoman), 1); ?>%)</small>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($faktor_info): ?>
                                                        <span class="badge bg-info"><?php echo number_format($faktor_info['faktor'], 1); ?></span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($faktor_info): ?>
                                                        <span class="badge bg-danger"><?php echo $faktor_info['penyusutan']; ?>%</span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($faktor_info): ?>
                                                        <small><?php echo htmlspecialchars($faktor_info['keterangan']); ?></small>
                                                    <?php else: ?>
                                                        <small class="text-muted">Lihat tabel pedoman lengkap</small>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="alert alert-warning mt-3 mb-0">
                                    <small>
                                        <i class="fas fa-info-circle me-1"></i>
                                        <strong>Keterangan:</strong> 
                                        BDD dari database digunakan dalam perhitungan. BDD pedoman dan faktor konversi ditampilkan sebagai referensi. 
                                        Jika BDD berbeda, periksa apakah perlu disesuaikan sesuai kebutuhan.
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Pedoman Konversi Lengkap -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card border-info shadow-sm">
                            <div class="card-header bg-info text-white">
                                <i class="fas fa-book me-2"></i>Pedoman Konversi Berat Matang ke Mentah (Lengkap)
                                <small class="float-end">Sumber: Buku Pedoman Konversi Berat Matang ke Mentah</small>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <h6 class="text-primary mb-3">
                                            <i class="fas fa-balance-scale me-2"></i>BDD (Berat Dapat Dimakan) - %
                                        </h6>
                                        <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                                            <table class="table table-sm table-bordered table-hover">
                                                <thead class="table-light sticky-top">
                                                    <tr>
                                                        <th style="min-width: 200px;">Bahan Makanan</th>
                                                        <th class="text-center" style="min-width: 100px;">BDD (%)</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr><td>Beras, beras merah</td><td class="text-center">100</td></tr>
                                                    <tr><td>Jagung pipil</td><td class="text-center">100</td></tr>
                                                    <tr><td>Kentang</td><td class="text-center">85</td></tr>
                                                    <tr><td>Ubi jalar</td><td class="text-center">86</td></tr>
                                                    <tr><td>Singkong</td><td class="text-center">75</td></tr>
                                                    <tr><td>Kacang hijau</td><td class="text-center">100</td></tr>
                                                    <tr><td>Kacang tanah</td><td class="text-center">100</td></tr>
                                                    <tr><td>Kacang kedelai</td><td class="text-center">100</td></tr>
                                                    <tr><td>Tempe</td><td class="text-center">100</td></tr>
                                                    <tr><td>Tahu</td><td class="text-center">100</td></tr>
                                                    <tr><td>Daging sapi</td><td class="text-center">100</td></tr>
                                                    <tr><td>Daging kambing</td><td class="text-center">100</td></tr>
                                                    <tr><td>Daging ayam</td><td class="text-center">100</td></tr>
                                                    <tr><td>Hati sapi</td><td class="text-center">100</td></tr>
                                                    <tr><td>Hati ayam</td><td class="text-center">100</td></tr>
                                                    <tr><td>Telur ayam</td><td class="text-center">90</td></tr>
                                                    <tr><td>Ikan segar</td><td class="text-center">80</td></tr>
                                                    <tr><td>Ikan asin</td><td class="text-center">100</td></tr>
                                                    <tr><td>Udang</td><td class="text-center">100</td></tr>
                                                    <tr><td>Cumi-cumi</td><td class="text-center">100</td></tr>
                                                    <tr><td>Bayam</td><td class="text-center">80</td></tr>
                                                    <tr><td>Kangkung</td><td class="text-center">80</td></tr>
                                                    <tr><td>Sawi</td><td class="text-center">80</td></tr>
                                                    <tr><td>Daun singkong</td><td class="text-center">80</td></tr>
                                                    <tr><td>Kacang panjang</td><td class="text-center">90</td></tr>
                                                    <tr><td>Buncis</td><td class="text-center">90</td></tr>
                                                    <tr><td>Wortel</td><td class="text-center">82</td></tr>
                                                    <tr><td>Labu siam</td><td class="text-center">86</td></tr>
                                                    <tr><td>Terong</td><td class="text-center">90</td></tr>
                                                    <tr><td>Tomat</td><td class="text-center">97</td></tr>
                                                    <tr><td>Cabe merah</td><td class="text-center">85</td></tr>
                                                    <tr><td>Cabe rawit</td><td class="text-center">85</td></tr>
                                                    <tr><td>Bawang merah</td><td class="text-center">90</td></tr>
                                                    <tr><td>Bawang putih</td><td class="text-center">85</td></tr>
                                                    <tr><td>Bawang daun</td><td class="text-center">80</td></tr>
                                                    <tr><td>Pisang</td><td class="text-center">65</td></tr>
                                                    <tr><td>Pepaya</td><td class="text-center">65</td></tr>
                                                    <tr><td>Jeruk</td><td class="text-center">70</td></tr>
                                                    <tr><td>Mangga</td><td class="text-center">76</td></tr>
                                                    <tr><td>Nanas</td><td class="text-center">53</td></tr>
                                                    <tr><td>Apel</td><td class="text-center">88</td></tr>
                                                    <tr><td>Kelapa</td><td class="text-center">50</td></tr>
                                                    <tr><td>Kelapa parut</td><td class="text-center">100</td></tr>
                                                    <tr><td>Minyak goreng</td><td class="text-center">100</td></tr>
                                                    <tr><td>Gula pasir</td><td class="text-center">100</td></tr>
                                                    <tr><td>Garam</td><td class="text-center">100</td></tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <h6 class="text-danger mb-3">
                                            <i class="fas fa-fire me-2"></i>Faktor Konversi Berat Matang ke Mentah
                                        </h6>
                                        <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                                            <table class="table table-sm table-bordered table-hover">
                                                <thead class="table-light sticky-top">
                                                    <tr>
                                                        <th style="min-width: 220px;">Bahan Makanan</th>
                                                        <th class="text-center" style="min-width: 120px;">Faktor Konversi</th>
                                                        <th class="text-center" style="min-width: 100px;">Penyusutan (%)</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <!-- Karbohidrat -->
                                                    <tr class="table-warning"><td colspan="3"><strong>KARBOHIDRAT</strong></td></tr>
                                                    <tr><td>Nasi (dari beras)</td><td class="text-center">0,4</td><td class="text-center">-150%</td></tr>
                                                    <tr><td>Nasi putih</td><td class="text-center">0,4</td><td class="text-center">-150%</td></tr>
                                                    <tr><td>Nasi merah</td><td class="text-center">0,4</td><td class="text-center">-150%</td></tr>
                                                    <tr><td>Bubur beras</td><td class="text-center">0,2</td><td class="text-center">-400%</td></tr>
                                                    <tr><td>Bubur sumsum</td><td class="text-center">0,2</td><td class="text-center">-400%</td></tr>
                                                    <tr><td>Kentang goreng</td><td class="text-center">0,5</td><td class="text-center">-100%</td></tr>
                                                    <tr><td>Kentang rebus</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Singkong goreng</td><td class="text-center">0,5</td><td class="text-center">-100%</td></tr>
                                                    <tr><td>Singkong rebus</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Ubi jalar goreng</td><td class="text-center">0,5</td><td class="text-center">-100%</td></tr>
                                                    <tr><td>Ubi jalar rebus</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Jagung rebus</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Jagung bakar</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    
                                                    <!-- Protein Nabati -->
                                                    <tr class="table-warning"><td colspan="3"><strong>PROTEIN NABATI</strong></td></tr>
                                                    <tr><td>Tempe goreng</td><td class="text-center">0,6</td><td class="text-center">-67%</td></tr>
                                                    <tr><td>Tempe bacem</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Tahu goreng</td><td class="text-center">0,6</td><td class="text-center">-67%</td></tr>
                                                    <tr><td>Tahu bacem</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Tahu rebus</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Kacang hijau rebus</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Kacang merah rebus</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Kacang kedelai rebus</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    
                                                    <!-- Protein Hewani - Daging -->
                                                    <tr class="table-warning"><td colspan="3"><strong>PROTEIN HEWANI - DAGING</strong></td></tr>
                                                    <tr><td>Daging sapi goreng</td><td class="text-center">0,6</td><td class="text-center">-67%</td></tr>
                                                    <tr><td>Daging sapi semur</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Daging sapi rendang</td><td class="text-center">0,5</td><td class="text-center">-100%</td></tr>
                                                    <tr><td>Daging sapi balado</td><td class="text-center">0,6</td><td class="text-center">-67%</td></tr>
                                                    <tr><td>Daging sapi opor</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Daging kambing goreng</td><td class="text-center">0,6</td><td class="text-center">-67%</td></tr>
                                                    <tr><td>Daging kambing semur</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Daging ayam goreng</td><td class="text-center">0,6</td><td class="text-center">-67%</td></tr>
                                                    <tr><td>Daging ayam opor</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Daging ayam semur</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Daging ayam bakar</td><td class="text-center">0,6</td><td class="text-center">-67%</td></tr>
                                                    <tr><td>Daging ayam balado</td><td class="text-center">0,6</td><td class="text-center">-67%</td></tr>
                                                    
                                                    <!-- Protein Hewani - Jeroan -->
                                                    <tr class="table-warning"><td colspan="3"><strong>PROTEIN HEWANI - JEROAN</strong></td></tr>
                                                    <tr><td>Hati sapi goreng</td><td class="text-center">0,6</td><td class="text-center">-67%</td></tr>
                                                    <tr><td>Hati sapi semur</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Hati ayam goreng</td><td class="text-center">0,6</td><td class="text-center">-67%</td></tr>
                                                    <tr><td>Hati ayam semur</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Ampela ayam goreng</td><td class="text-center">0,6</td><td class="text-center">-67%</td></tr>
                                                    <tr><td>Usus ayam goreng</td><td class="text-center">0,6</td><td class="text-center">-67%</td></tr>
                                                    
                                                    <!-- Protein Hewani - Telur -->
                                                    <tr class="table-warning"><td colspan="3"><strong>PROTEIN HEWANI - TELUR</strong></td></tr>
                                                    <tr><td>Telur ayam goreng</td><td class="text-center">0,9</td><td class="text-center">-11%</td></tr>
                                                    <tr><td>Telur ayam rebus</td><td class="text-center">0,9</td><td class="text-center">-11%</td></tr>
                                                    <tr><td>Telur ayam balado</td><td class="text-center">0,9</td><td class="text-center">-11%</td></tr>
                                                    <tr><td>Telur bebek goreng</td><td class="text-center">0,9</td><td class="text-center">-11%</td></tr>
                                                    <tr><td>Telur bebek rebus</td><td class="text-center">0,9</td><td class="text-center">-11%</td></tr>
                                                    
                                                    <!-- Protein Hewani - Ikan & Seafood -->
                                                    <tr class="table-warning"><td colspan="3"><strong>PROTEIN HEWANI - IKAN & SEAFOOD</strong></td></tr>
                                                    <tr><td>Ikan goreng</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Ikan bakar</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Ikan pepes</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Ikan asin goreng</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Ikan teri goreng</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Udang goreng</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Udang bakar</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Cumi-cumi goreng</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Cumi-cumi bakar</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Kerang goreng</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    
                                                    <!-- Sayuran -->
                                                    <tr class="table-warning"><td colspan="3"><strong>SAYURAN</strong></td></tr>
                                                    <tr><td>Bayam tumis</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Bayam rebus</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Kangkung tumis</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Kangkung rebus</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Sawi tumis</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Sawi rebus</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Daun singkong tumis</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Daun singkong rebus</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Kacang panjang tumis</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Kacang panjang rebus</td><td class="text-center">0,9</td><td class="text-center">-11%</td></tr>
                                                    <tr><td>Buncis tumis</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Buncis rebus</td><td class="text-center">0,9</td><td class="text-center">-11%</td></tr>
                                                    <tr><td>Wortel tumis</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Wortel rebus</td><td class="text-center">0,9</td><td class="text-center">-11%</td></tr>
                                                    <tr><td>Labu siam tumis</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Labu siam rebus</td><td class="text-center">0,9</td><td class="text-center">-11%</td></tr>
                                                    <tr><td>Terong goreng</td><td class="text-center">0,6</td><td class="text-center">-67%</td></tr>
                                                    <tr><td>Terong balado</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Tomat tumis</td><td class="text-center">0,9</td><td class="text-center">-11%</td></tr>
                                                    <tr><td>Tomat rebus</td><td class="text-center">0,95</td><td class="text-center">-5%</td></tr>
                                                    <tr><td>Cabe goreng</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Bawang goreng</td><td class="text-center">0,6</td><td class="text-center">-67%</td></tr>
                                                    
                                                    <!-- Sayur Campuran -->
                                                    <tr class="table-warning"><td colspan="3"><strong>SAYUR CAMPURAN</strong></td></tr>
                                                    <tr><td>Sayur lodeh</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Sayur asam</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Sayur bening</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Sayur sop</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Capcay</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Gudeg</td><td class="text-center">0,6</td><td class="text-center">-67%</td></tr>
                                                    <tr><td>Gulai</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Gulai kambing</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Gulai ayam</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Gulai ikan</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    
                                                    <!-- Masakan Khas -->
                                                    <tr class="table-warning"><td colspan="3"><strong>MASAKAN KHAS</strong></td></tr>
                                                    <tr><td>Opor ayam</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Rendang</td><td class="text-center">0,5</td><td class="text-center">-100%</td></tr>
                                                    <tr><td>Rendang daging</td><td class="text-center">0,5</td><td class="text-center">-100%</td></tr>
                                                    <tr><td>Pepes ikan</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Pepes ayam</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Pepes tahu</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Pepes tempe</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Rawon</td><td class="text-center">0,7</td><td class="text-center">-43%</td></tr>
                                                    <tr><td>Soto ayam</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Soto sapi</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Gado-gado</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Ketoprak</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Pecel</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                    <tr><td>Urap</td><td class="text-center">0,8</td><td class="text-center">-25%</td></tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-12">
                                        <div class="alert alert-warning mb-0">
                                            <h6 class="alert-heading">
                                                <i class="fas fa-info-circle me-2"></i>Keterangan
                                            </h6>
                                            <ul class="mb-0 small">
                                                <li><strong>BDD (Berat Dapat Dimakan):</strong> Persentase bagian yang dapat dimakan dari bahan mentah setelah dibersihkan/dikupas. Contoh: BDD 80% berarti dari 100g bahan mentah, hanya 80g yang dapat dimakan.</li>
                                                <li><strong>Faktor Konversi:</strong> Faktor untuk mengkonversi berat matang ke berat mentah. Contoh: Faktor 0,6 berarti 100g matang = 100 ÷ 0,6 = 167g mentah.</li>
                                                <li><strong>Penyusutan:</strong> Persentase berat yang hilang saat proses memasak. Nilai negatif (-) berarti terjadi pengembangan (seperti nasi yang mengembang).</li>
                                                <li><strong>Rumus:</strong> Berat Mentah = Berat Matang ÷ Faktor Konversi</li>
                                                <li><strong>Rumus BDD:</strong> Berat Kotor = Berat Bersih ÷ (BDD/100)</li>
                                                <li><strong>Sumber:</strong> Buku Pedoman Konversi Berat Matang ke Mentah - Kementerian Kesehatan RI</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="card border-primary mb-3">
                            <div class="card-header bg-primary text-white">
                                <i class="fas fa-calculator me-2"></i>Parameter Perhitungan
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label for="multiplierInput" class="form-label fw-bold">
                                            <i class="fas fa-times-circle me-2 text-primary"></i>Berapa Kali Lipat?
                                        </label>
                                        <div class="input-group input-group-lg">
                                            <span class="input-group-text bg-primary text-white">
                                                <i class="fas fa-calculator"></i>
                                            </span>
                                            <input type="number" class="form-control" id="multiplierInput" 
                                                   min="1" step="0.1" value="1" placeholder="Masukkan multiplier">
                                        </div>
                                        <small class="text-muted d-block mt-1">
                                            <i class="fas fa-info-circle me-1"></i>
                                            Contoh: 10 untuk 10x lipat, 50 untuk 50x lipat
                                        </small>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="calculationMethod" class="form-label fw-bold">
                                            <i class="fas fa-cogs me-2 text-info"></i>Metode Perhitungan
                                        </label>
                                        <select class="form-select form-select-lg" id="calculationMethod" onchange="toggleCalculationMethod()">
                                            <option value="manual">Manual (Input Penyusutan %)</option>
                                            <option value="pedoman">Faktor Konversi dari Pedoman</option>
                                        </select>
                                        <small class="text-muted d-block mt-1">
                                            <i class="fas fa-info-circle me-1"></i>
                                            Pilih metode perhitungan sesuai kebutuhan
                                        </small>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div id="manualShrinkageGroup">
                                            <label for="cookingShrinkageInput" class="form-label fw-bold">
                                                <i class="fas fa-fire me-2 text-danger"></i>Penyusutan Matang (%)
                                            </label>
                                            <div class="input-group input-group-lg">
                                                <span class="input-group-text bg-danger text-white">
                                                    <i class="fas fa-percentage"></i>
                                                </span>
                                                <input type="number" class="form-control" id="cookingShrinkageInput" 
                                                       min="0" max="100" step="0.1" value="0" placeholder="Masukkan % penyusutan">
                                            </div>
                                            <small class="text-muted d-block mt-1">
                                                <i class="fas fa-info-circle me-1"></i>
                                                Contoh: 20 berarti berat matang = 80% dari berat mentah
                                            </small>
                                        </div>
                                        <div id="pedomanFactorGroup" style="display: none;">
                                            <label for="pedomanFactorInput" class="form-label fw-bold">
                                                <i class="fas fa-book me-2 text-success"></i>Faktor Konversi (Pedoman)
                                            </label>
                                            <div class="input-group input-group-lg">
                                                <span class="input-group-text bg-success text-white">
                                                    <i class="fas fa-book"></i>
                                                </span>
                                                <input type="number" class="form-control" id="pedomanFactorInput" 
                                                       min="0.1" max="1" step="0.01" value="0.7" placeholder="Contoh: 0.7">
                                            </div>
                                            <small class="text-muted d-block mt-1">
                                                <i class="fas fa-info-circle me-1"></i>
                                                Lihat tabel pedoman di atas untuk referensi faktor konversi
                                            </small>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mt-2">
                                    <div class="col-12 text-center">
                                        <button class="btn btn-primary btn-lg px-5" type="button" id="calculateBtn" onclick="calculateLargePortion()">
                                            <i class="fas fa-calculator me-2"></i>Hitung Menu Besar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-12">
                        <div class="alert alert-info mb-0">
                            <h6 class="alert-heading">
                                <i class="fas fa-lightbulb me-2"></i>Informasi Perhitungan
                            </h6>
                            <div class="row">
                                <div class="col-md-4">
                                    <strong>Metode Manual:</strong>
                                    <ul class="mb-0 small">
                                        <li>Input persentase penyusutan secara manual</li>
                                        <li>Cocok untuk bahan dengan penyusutan khusus</li>
                                    </ul>
                                </div>
                                <div class="col-md-4">
                                    <strong>Metode Pedoman:</strong>
                                    <ul class="mb-0 small">
                                        <li>Gunakan faktor konversi dari buku pedoman</li>
                                        <li>Lebih akurat sesuai standar Kemenkes RI</li>
                                    </ul>
                                </div>
                                <div class="col-md-4">
                                    <strong>Hasil Perhitungan:</strong>
                                    <ul class="mb-0 small">
                                        <li>Jumlah bahan mentah yang diperlukan</li>
                                        <li>Berat matang setelah dimasak</li>
                                        <li>Total nutrisi dan biaya bahan</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div id="largePortionResults" style="display: none;">
                    <hr class="my-4">
                    <h5 class="mb-3">
                        <i class="fas fa-chart-bar me-2"></i>Hasil Perhitungan Detail
                    </h5>
                    
                    <!-- Informasi Rumus dan Keterangan -->
                    <div class="card mb-4 border-success shadow-sm">
                        <div class="card-header bg-success text-white">
                            <i class="fas fa-info-circle me-2"></i>Rumus Perhitungan dan Keterangan
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <h6 class="text-primary mb-3">
                                        <i class="fas fa-calculator me-2"></i>Rumus Perhitungan (Sesuai Pedoman)
                                    </h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th style="min-width: 150px;">Variabel</th>
                                                    <th>Rumus</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td><strong>Berat Bersih Total</strong></td>
                                                    <td>Berat dari Resep × Multiplier</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Berat Kotor</strong></td>
                                                    <td>Berat Bersih ÷ (BDD/100)</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Berat Matang</strong></td>
                                                    <td>Berat Bersih × ((100 - Penyusutan%)/100)</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Harga Bahan</strong></td>
                                                    <td>(Harga/kg ÷ 1000) × Berat Bersih</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Nutrisi Total</strong></td>
                                                    <td>(Nutrisi per 100g × Berat Bersih) ÷ 100</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <h6 class="text-info mb-3">
                                        <i class="fas fa-book me-2"></i>Keterangan Variabel
                                    </h6>
                                    <div class="small">
                                        <div class="mb-2">
                                            <strong class="text-primary">BDD (Berat Dapat Dimakan):</strong>
                                            <p class="mb-0">Persentase bagian yang dapat dimakan dari bahan mentah setelah dibersihkan/dikupas. Sumber: Buku Pedoman Konversi Berat Matang ke Mentah - Kementerian Kesehatan RI</p>
                                        </div>
                                        <div class="mb-2">
                                            <strong class="text-danger">Penyusutan Matang:</strong>
                                            <p class="mb-0">Persentase berat yang hilang saat proses memasak (penguapan air, lemak, dll). Nilai negatif berarti terjadi pengembangan (seperti nasi yang mengembang).</p>
                                        </div>
                                        <div class="mb-2">
                                            <strong class="text-success">Multiplier:</strong>
                                            <p class="mb-0">Faktor pengali untuk menghitung porsi besar (contoh: 10 untuk 10x lipat resep)</p>
                                        </div>
                                        <div class="mb-2">
                                            <strong class="text-warning">Berat Bersih:</strong>
                                            <p class="mb-0">Berat bahan setelah dibersihkan/dikupas (setelah BDD diterapkan)</p>
                                        </div>
                                        <div class="mb-2">
                                            <strong class="text-secondary">Berat Kotor:</strong>
                                            <p class="mb-0">Berat bahan sebelum dibersihkan/dikupas (sebelum BDD diterapkan)</p>
                                        </div>
                                        <div class="mb-0">
                                            <strong class="text-info">Berat Matang:</strong>
                                            <p class="mb-0">Berat setelah dimasak (setelah penyusutan diterapkan)</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Bahan yang Diperlukan Detail -->
                    <div class="card mb-3 border-info shadow-sm">
                        <div class="card-header bg-info text-white">
                            <i class="fas fa-shopping-basket me-2"></i>Detail Bahan yang Diperlukan
                            <button class="btn btn-sm btn-light float-end" type="button" data-bs-toggle="collapse" data-bs-target="#calculationDetails" aria-expanded="false">
                                <i class="fas fa-calculator me-1"></i>Lihat Detail Perhitungan
                            </button>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                                <table class="table table-bordered table-hover mb-0">
                                    <thead class="table-light sticky-top" style="background-color: #e9ecef;">
                                        <tr>
                                            <th class="text-center" style="width: 50px;">No</th>
                                            <th style="min-width: 200px;">Nama Bahan</th>
                                            <th class="text-end" style="min-width: 110px;">Jumlah Resep (g)</th>
                                            <th class="text-end" style="min-width: 120px;">Jumlah Mentah (g)</th>
                                            <th class="text-center" style="min-width: 90px;">
                                                BDD (%)<br>
                                                <small class="text-muted fw-normal">(dari DB)</small>
                                            </th>
                                            <th class="text-end" style="min-width: 120px;">Berat Kotor (g)</th>
                                            <th class="text-end" style="min-width: 120px;">Berat Matang (g)</th>
                                            <th class="text-end" style="min-width: 130px;">Harga/kg (Rp)</th>
                                            <th class="text-end" style="min-width: 130px;">Total Harga (Rp)</th>
                                        </tr>
                                    </thead>
                                    <tbody id="largePortionIngredients">
                                    </tbody>
                                    <tfoot class="table-primary sticky-bottom">
                                        <tr>
                                            <td colspan="3" class="fw-bold">TOTAL</td>
                                            <td class="text-end fw-bold" id="largePortionTotalAmount">0</td>
                                            <td class="text-end fw-bold" id="largePortionAvgBDD">-</td>
                                            <td class="text-end fw-bold" id="largePortionTotalGrossWeight">0</td>
                                            <td class="text-end fw-bold" id="largePortionTotalCookedWeight">0</td>
                                            <td class="text-end fw-bold" id="largePortionTotalPricePerKg">0</td>
                                            <td class="text-end fw-bold" id="largePortionTotalPrice">0</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            
                            <!-- Detail Perhitungan per Bahan -->
                            <div class="collapse" id="calculationDetails">
                                <div class="card-body border-top bg-light">
                                    <h6 class="mb-3">
                                        <i class="fas fa-calculator me-2"></i>Detail Perhitungan per Bahan
                                    </h6>
                                    <div id="calculationDetailsContent" class="row g-3">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Detail Nutrisi per Bahan -->
                    <div class="card mb-3 border-secondary shadow-sm">
                        <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-list-alt me-2"></i>Detail Nutrisi per Bahan
                            </div>
                            <button type="button" class="btn btn-sm btn-light" id="exportNutritionPerIngredientBtn" onclick="exportNutritionPerIngredientToExcel()" style="display: none;">
                                <i class="fas fa-file-excel me-2"></i>Export Excel
                            </button>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                                <table class="table table-bordered table-hover mb-0">
                                    <thead class="table-light sticky-top" style="background-color: #e9ecef;">
                                        <tr>
                                            <th style="min-width: 200px;">Nama Bahan</th>
                                            <th class="text-end" style="min-width: 90px;">Energi (kcal)</th>
                                            <th class="text-end" style="min-width: 90px;">Protein (g)</th>
                                            <th class="text-end" style="min-width: 90px;">Lemak (g)</th>
                                            <th class="text-end" style="min-width: 100px;">Karbohidrat (g)</th>
                                            <th class="text-end" style="min-width: 80px;">Serat (g)</th>
                                            <th class="text-end" style="min-width: 80px;">Air (g)</th>
                                            <th class="text-end" style="min-width: 80px;">Abu (g)</th>
                                            <th class="text-end" style="min-width: 90px;">Vit C (mg)</th>
                                            <th class="text-end" style="min-width: 90px;">Vit B1 (mg)</th>
                                            <th class="text-end" style="min-width: 90px;">Vit B2 (mg)</th>
                                            <th class="text-end" style="min-width: 90px;">Vit B3 (mg)</th>
                                            <th class="text-end" style="min-width: 80px;">Besi (mg)</th>
                                            <th class="text-end" style="min-width: 80px;">Seng (mg)</th>
                                            <th class="text-end" style="min-width: 90px;">Fosfor (mg)</th>
                                            <th class="text-end" style="min-width: 90px;">Tembaga (mg)</th>
                                            <th class="text-end" style="min-width: 90px;">Natrium (mg)</th>
                                        </tr>
                                    </thead>
                                    <tbody id="largePortionNutritionPerIngredient">
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Nutrisi Total -->
                    <div class="card mb-3 border-success shadow-sm">
                        <div class="card-header bg-success text-white">
                            <i class="fas fa-chart-pie me-2"></i>Total Nutrisi (Seluruh Porsi)
                        </div>
                        <div class="card-body">
                            <div class="row g-3" id="largePortionNutrition">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Nutrisi Per Porsi -->
                    <div class="card mb-3 border-primary shadow-sm">
                        <div class="card-header bg-primary text-white">
                            <i class="fas fa-user me-2"></i>Nutrisi Per Porsi
                        </div>
                        <div class="card-body">
                            <div class="row g-3" id="largePortionNutritionPerServing">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Ringkasan -->
                    <div class="card mb-3 border-warning shadow-sm">
                        <div class="card-header bg-warning text-dark">
                            <i class="fas fa-clipboard-list me-2"></i>Ringkasan Perhitungan
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="text-muted mb-3">
                                        <i class="fas fa-weight me-2"></i>Informasi Berat
                                    </h6>
                                    <table class="table table-sm table-borderless">
                                        <tr>
                                            <td class="text-muted" style="width: 50%;"><strong>Multiplier:</strong></td>
                                            <td><span class="badge bg-primary" id="summaryMultiplier">-</span></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted"><strong>Total Porsi:</strong></td>
                                            <td><span class="badge bg-info" id="summaryTotalServings">-</span></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted"><strong>Total Berat Bersih (Mentah):</strong></td>
                                            <td><strong id="summaryTotalAmount">-</strong></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted"><strong>Total Berat Kotor:</strong></td>
                                            <td><strong id="summaryTotalGrossWeight">-</strong></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted"><strong>Total Berat Matang:</strong></td>
                                            <td><strong id="summaryTotalCookedWeight">-</strong></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted"><strong>Penyusutan Matang:</strong></td>
                                            <td><strong id="summaryCookingShrinkage">-</strong></td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-muted mb-3">
                                        <i class="fas fa-dollar-sign me-2"></i>Informasi Biaya
                                    </h6>
                                    <table class="table table-sm table-borderless">
                                        <tr>
                                            <td class="text-muted" style="width: 50%;"><strong>Rata-rata BDD:</strong></td>
                                            <td><span class="badge bg-secondary" id="summaryAvgBDD">-</span></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted"><strong>Total Harga Standar/kg:</strong></td>
                                            <td><strong class="text-primary" id="summaryTotalPricePerKg">-</strong></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted"><strong>Total Biaya Bahan:</strong></td>
                                            <td><strong class="text-success fs-5" id="summaryTotalPrice">-</strong></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted"><strong>Biaya per Porsi:</strong></td>
                                            <td><strong class="text-danger fs-5" id="summaryPricePerServing">-</strong></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Data from PHP
const ingredientsData = <?php echo json_encode($ingredients); ?>;
const nutritionData = <?php echo json_encode($nutrition); ?>;

// Toggle calculation method
function toggleCalculationMethod() {
    const methodSelect = document.getElementById('calculationMethod');
    if (!methodSelect) {
        console.error('calculationMethod tidak ditemukan');
        return;
    }
    
    const method = methodSelect.value;
    const manualGroup = document.getElementById('manualShrinkageGroup');
    const pedomanGroup = document.getElementById('pedomanFactorGroup');
    
    if (!manualGroup || !pedomanGroup) {
        console.error('Group elements tidak ditemukan');
        return;
    }
    
    if (method === 'pedoman') {
        manualGroup.style.display = 'none';
        pedomanGroup.style.display = 'block';
    } else {
        manualGroup.style.display = 'block';
        pedomanGroup.style.display = 'none';
    }
}

// Calculate large portion menu
function calculateLargePortion() {
    // Validasi data ingredients
    if (!ingredientsData || ingredientsData.length === 0) {
        alert('Tidak ada bahan dalam resep ini. Silakan pilih resep yang memiliki bahan terlebih dahulu.');
        return;
    }
    
    // Validasi elemen input
    const multiplierInput = document.getElementById('multiplierInput');
    const calculationMethodSelect = document.getElementById('calculationMethod');
    
    if (!multiplierInput) {
        alert('Error: Input multiplier tidak ditemukan!');
        console.error('multiplierInput tidak ditemukan');
        return;
    }
    
    if (!calculationMethodSelect) {
        alert('Error: Select metode perhitungan tidak ditemukan!');
        console.error('calculationMethod tidak ditemukan');
        return;
    }
    
    const multiplier = parseFloat(multiplierInput.value) || 1;
    const calculationMethod = calculationMethodSelect.value;
    
    if (multiplier <= 0) {
        alert('Multiplier harus lebih besar dari 0!');
        return;
    }
    
    let cookingShrinkage = 0;
    let pedomanFactor = null;
    let usePedomanFactor = false;
    
    if (calculationMethod === 'pedoman') {
        const pedomanFactorInput = document.getElementById('pedomanFactorInput');
        if (!pedomanFactorInput) {
            alert('Error: Input faktor pedoman tidak ditemukan!');
            console.error('pedomanFactorInput tidak ditemukan');
            return;
        }
        pedomanFactor = parseFloat(pedomanFactorInput.value);
        if (!pedomanFactor || pedomanFactor <= 0 || pedomanFactor > 1) {
            alert('Faktor konversi harus antara 0.1 - 1.0!');
            return;
        }
        usePedomanFactor = true;
        // Konversi faktor ke penyusutan untuk perhitungan
        // Jika faktor 0.7, berarti 100g matang = 100/0.7 = 143g mentah
        // Penyusutan = (143 - 100) / 143 * 100 = 30%
        // Atau lebih sederhana: penyusutan = (1 - faktor) / faktor * 100
        cookingShrinkage = ((1 - pedomanFactor) / pedomanFactor) * 100;
    } else {
        const cookingShrinkageInput = document.getElementById('cookingShrinkageInput');
        if (!cookingShrinkageInput) {
            alert('Error: Input penyusutan tidak ditemukan!');
            console.error('cookingShrinkageInput tidak ditemukan');
            return;
        }
        cookingShrinkage = parseFloat(cookingShrinkageInput.value) || 0;
        if (cookingShrinkage < 0 || cookingShrinkage > 100) {
            alert('Penyusutan matang harus antara 0-100%!');
            return;
        }
    }
    
    const resultsDiv = document.getElementById('largePortionResults');
    const ingredientsTbody = document.getElementById('largePortionIngredients');
    const nutritionPerIngredientTbody = document.getElementById('largePortionNutritionPerIngredient');
    const nutritionDiv = document.getElementById('largePortionNutrition');
    const nutritionPerServingDiv = document.getElementById('largePortionNutritionPerServing');
    const calculationDetailsContent = document.getElementById('calculationDetailsContent');
    
    // Validasi elemen hasil
    if (!resultsDiv) {
        alert('Error: Div hasil tidak ditemukan!');
        console.error('largePortionResults tidak ditemukan');
        return;
    }
    
    if (!ingredientsTbody) {
        alert('Error: Tabel bahan tidak ditemukan!');
        console.error('largePortionIngredients tidak ditemukan');
        return;
    }
    
    if (!nutritionPerIngredientTbody) {
        console.warn('largePortionNutritionPerIngredient tidak ditemukan, akan dilewati');
    }
    
    if (!nutritionDiv) {
        console.warn('largePortionNutrition tidak ditemukan, akan dilewati');
    }
    
    if (!nutritionPerServingDiv) {
        console.warn('largePortionNutritionPerServing tidak ditemukan, akan dilewati');
    }
    
    if (!calculationDetailsContent) {
        console.warn('calculationDetailsContent tidak ditemukan, akan dilewati');
    }
    
    // Calculate cooking factor
    // Jika menggunakan faktor pedoman: Berat Matang = Berat Mentah × Faktor
    // Jika menggunakan penyusutan manual: Berat Matang = Berat Mentah × ((100 - Penyusutan%)/100)
    let cookingFactor;
    if (usePedomanFactor) {
        cookingFactor = pedomanFactor; // Faktor langsung dari pedoman
    } else {
        cookingFactor = (100 - cookingShrinkage) / 100; // Faktor dari penyusutan
    }
    
    // Calculate ingredients
    let totalAmount = 0;
    let totalPrice = 0;
    let totalPricePerKg = 0;
    let totalGrossWeight = 0;
    let totalCookedWeight = 0;
    let totalYieldFactor = 0;
    let yieldFactorCount = 0;
    let ingredientsHtml = '';
    let nutritionPerIngredientHtml = '';
    
    let calculationDetailsHtml = '';
    
    // Simpan variabel untuk digunakan dalam loop
    const calcMethod = calculationMethod;
    const calcUsePedomanFactor = usePedomanFactor;
    const calcPedomanFactor = pedomanFactor;
    const calcCookingShrinkage = cookingShrinkage;
    
    ingredientsData.forEach((ing, index) => {
        // Data dari resep (berat bersih per porsi)
        const recipeAmount = ing.amount_g || 0; // Berat bersih dari resep (g)
        
        // Perhitungan sesuai pedoman konversi berat matang ke mentah
        // 1. Berat Bersih Total = Berat dari Resep × Multiplier
        const amount = recipeAmount * multiplier; // Berat bersih total (setelah BDD)
        
        // 2. BDD (Berat Dapat Dimakan) - dari database atau custom
        // yield_factor di database adalah desimal (0-1), BDD dalam persentase (0-100)
        // Di PHP sudah dikonversi: bdd_percentage = yield_factor * 100
        // Jadi bdd_percentage yang dikirim dari PHP sudah dalam persentase (0-100)
        const yieldFactor = ing.yield_factor || 1.0;
        let bddPercentage = ing.bdd_percentage;
        
        // Jika bdd_percentage tidak ada atau tidak valid, konversi dari yield_factor
        if (!bddPercentage || bddPercentage <= 0 || bddPercentage > 100) {
            // Konversi yield_factor (0-1) ke persentase (0-100)
            bddPercentage = yieldFactor * 100;
        }
        
        // Pastikan BDD dalam range yang valid (0-100%)
        if (bddPercentage > 100) {
            bddPercentage = 100;
        } else if (bddPercentage < 0) {
            bddPercentage = 0;
        }
        
        // 3. Rumus: Berat Kotor = Berat Bersih ÷ (BDD/100)
        // Sesuai pedoman: untuk mendapatkan berat kotor (sebelum dibersihkan)
        const grossWeight = bddPercentage > 0 ? (amount / (bddPercentage / 100)) : amount;
        
        // 4. Rumus: Berat Matang = Berat Bersih × Faktor Konversi (Pedoman)
        // atau: Berat Matang = Berat Bersih × ((100 - Penyusutan%)/100) (Manual)
        // Sesuai pedoman: berat setelah dimasak (setelah penyusutan)
        const cookedWeight = (calcUsePedomanFactor && calcPedomanFactor) || (!calcUsePedomanFactor && calcCookingShrinkage > 0) ? (amount * cookingFactor) : amount;
        
        // 5. Perhitungan harga
        const pricePerKg = ing.price_per_kg || 0;
        // Rumus: Harga = (Harga/kg ÷ 1000) × Berat Bersih
        const price = pricePerKg > 0 ? (pricePerKg / 1000) * amount : 0;
        
        // Akumulasi total
        totalAmount += amount;
        totalPrice += price;
        totalGrossWeight += grossWeight;
        totalCookedWeight += cookedWeight;
        if (pricePerKg > 0) {
            totalPricePerKg += pricePerKg;
        }
        if (yieldFactor > 0) {
            totalYieldFactor += yieldFactor;
            yieldFactorCount++;
        }
        
        // Calculate nutrition per ingredient
        // Rumus: Nutrisi = (Nutrisi per 100g × Berat Bersih) ÷ 100
        const factor = amount / 100;
        const energy = ((ing.energy_kcal || 0) * factor).toFixed(2);
        const protein = ((ing.protein_g || 0) * factor).toFixed(2);
        const fat = ((ing.fat_g || 0) * factor).toFixed(2);
        const carb = ((ing.carbohydrate_g || 0) * factor).toFixed(2);
        const fiber = ((ing.fiber_g || 0) * factor).toFixed(2);
        const moisture = ((ing.moisture_g || 0) * factor).toFixed(2);
        const ash = ((ing.ash_g || 0) * factor).toFixed(2);
        const vitC = ((ing.vit_c_mg || 0) * factor).toFixed(2);
        const vitB1 = ((ing.vit_b1_mg || 0) * factor).toFixed(2);
        const vitB2 = ((ing.vit_b2_mg || 0) * factor).toFixed(2);
        const vitB3 = ((ing.vit_b3_mg || 0) * factor).toFixed(2);
        const iron = ((ing.iron_mg || 0) * factor).toFixed(2);
        const zinc = ((ing.zinc_mg || 0) * factor).toFixed(2);
        const phosphorus = ((ing.phosphorus_mg || 0) * factor).toFixed(2);
        const copper = ((ing.copper_mg || 0) * factor).toFixed(2);
        const sodium = ((ing.sodium_mg || 0) * factor).toFixed(2);
        
        ingredientsHtml += `
            <tr>
                <td class="text-center">${index + 1}</td>
                <td><strong>${escapeHtml(ing.name_id || '')}</strong></td>
                <td class="text-end"><small class="text-muted">${formatNumber(recipeAmount, 2)}</small></td>
                <td class="text-end">${formatNumber(amount, 2)}</td>
                <td class="text-center">
                    <span class="badge bg-secondary">${formatNumber(bddPercentage, 1)}%</span>
                    <br><small class="text-muted" style="font-size: 0.7rem;">(DB)</small>
                </td>
                <td class="text-end">${formatNumber(grossWeight, 2)}</td>
                <td class="text-end">${(calcUsePedomanFactor && calcPedomanFactor) || (!calcUsePedomanFactor && calcCookingShrinkage > 0) ? formatNumber(cookedWeight, 2) : '<span class="text-muted">-</span>'}</td>
                <td class="text-end">${pricePerKg > 0 ? 'Rp ' + formatNumber(pricePerKg, 0) : '<span class="text-muted">-</span>'}</td>
                <td class="text-end"><strong>${price > 0 ? 'Rp ' + formatNumber(price, 0) : '<span class="text-muted">-</span>'}</strong></td>
            </tr>
        `;
        
        // Detail perhitungan per bahan dengan rumus lengkap sesuai pedoman
        const methodText = calcUsePedomanFactor ? 
            `Faktor Konversi Pedoman: ${formatNumber(calcPedomanFactor, 2)}` : 
            `Penyusutan Manual: ${formatNumber(calcCookingShrinkage, 1)}%`;
        
        const cookedWeightFormula = calcUsePedomanFactor ?
            `${formatNumber(amount, 2)} × ${formatNumber(calcPedomanFactor, 2)}` :
            `${formatNumber(amount, 2)} × ((100 - ${formatNumber(calcCookingShrinkage, 1)})/100)`;
        
        calculationDetailsHtml += `
            <div class="col-md-6 mb-3">
                <div class="card border-secondary h-100 shadow-sm">
                    <div class="card-header bg-secondary text-white py-2">
                        <strong>${index + 1}. ${escapeHtml(ing.name_id || '')}</strong>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <strong class="text-primary d-block mb-2">
                                <i class="fas fa-database me-1"></i>Data dari Resep:
                            </strong>
                            <table class="table table-sm table-bordered mb-0">
                                <tr>
                                    <td style="width: 50%;">Berat Bersih per Porsi:</td>
                                    <td><strong>${formatNumber(recipeAmount, 2)} g</strong></td>
                                </tr>
                                <tr>
                                    <td>BDD (Berat Dapat Dimakan):</td>
                                    <td>
                                        <strong>${formatNumber(bddPercentage, 1)}%</strong>
                                        <small class="text-muted d-block">(dari database: yield_factor = ${formatNumber(yieldFactor, 3)})</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Harga Standar per kg:</td>
                                    <td>${pricePerKg > 0 ? '<strong>Rp ' + formatNumber(pricePerKg, 0) + '</strong>' : '<span class="text-muted">Tidak ada</span>'}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="mb-3">
                            <strong class="text-success d-block mb-2">
                                <i class="fas fa-calculator me-1"></i>Perhitungan Detail (×${formatNumber(multiplier, 1)}):
                            </strong>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered mb-0">
                                    <tr>
                                        <td style="width: 50%;"><strong>1. Berat Bersih Total:</strong></td>
                                        <td>
                                            <div class="small">
                                                ${formatNumber(recipeAmount, 2)} × ${formatNumber(multiplier, 1)}<br>
                                                = <strong class="text-primary">${formatNumber(amount, 2)} g</strong>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>2. Berat Kotor (Sesuai BDD):</strong></td>
                                        <td>
                                            <div class="small">
                                                ${formatNumber(amount, 2)} ÷ (${formatNumber(bddPercentage, 1)}/100)<br>
                                                = ${formatNumber(amount, 2)} ÷ ${formatNumber(bddPercentage/100, 3)}<br>
                                                = <strong class="text-primary">${formatNumber(grossWeight, 2)} g</strong>
                                            </div>
                                            <small class="text-muted">Rumus: Berat Kotor = Berat Bersih ÷ (BDD/100)</small>
                                        </td>
                                    </tr>
                                    ${(calcUsePedomanFactor && calcPedomanFactor) || (!calcUsePedomanFactor && calcCookingShrinkage > 0) ? `
                                    <tr>
                                        <td><strong>3. Berat Matang:</strong></td>
                                        <td>
                                            <div class="small">
                                                ${cookedWeightFormula}<br>
                                                = <strong class="text-primary">${formatNumber(cookedWeight, 2)} g</strong>
                                            </div>
                                            <small class="text-muted">${calcUsePedomanFactor ? 'Rumus: Berat Matang = Berat Mentah × Faktor Konversi (Pedoman)' : 'Rumus: Berat Matang = Berat Mentah × ((100 - Penyusutan%)/100)'}</small>
                                        </td>
                                    </tr>
                                    ` : ''}
                                    ${pricePerKg > 0 ? `
                                    <tr>
                                        <td><strong>4. Harga Bahan:</strong></td>
                                        <td>
                                            <div class="small">
                                                (${formatNumber(pricePerKg, 0)} ÷ 1000) × ${formatNumber(amount, 2)}<br>
                                                = ${formatNumber(pricePerKg/1000, 3)} × ${formatNumber(amount, 2)}<br>
                                                = <strong class="text-success">Rp ${formatNumber(price, 0)}</strong>
                                            </div>
                                            <small class="text-muted">Rumus: Harga = (Harga/kg ÷ 1000) × Berat Bersih</small>
                                        </td>
                                    </tr>
                                    ` : ''}
                                </table>
                            </div>
                        </div>
                        <div class="mb-2">
                            <strong class="text-info d-block mb-1">
                                <i class="fas fa-info-circle me-1"></i>Metode: ${methodText}
                            </strong>
                        </div>
                        ${pricePerKg > 0 ? `
                        <div class="alert alert-success mb-0 py-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><strong>Total Harga Bahan:</strong></span>
                                <span class="fs-5"><strong>Rp ${formatNumber(price, 0)}</strong></span>
                            </div>
                        </div>
                        ` : ''}
                    </div>
                </div>
            </div>
        `;
        
        nutritionPerIngredientHtml += `
            <tr>
                <td><strong>${escapeHtml(ing.name_id || '')}</strong></td>
                <td class="text-end">${parseFloat(energy) > 0 ? formatNumber(energy, 2) : '<span class="text-muted">-</span>'}</td>
                <td class="text-end">${parseFloat(protein) > 0 ? formatNumber(protein, 2) : '<span class="text-muted">-</span>'}</td>
                <td class="text-end">${parseFloat(fat) > 0 ? formatNumber(fat, 2) : '<span class="text-muted">-</span>'}</td>
                <td class="text-end">${parseFloat(carb) > 0 ? formatNumber(carb, 2) : '<span class="text-muted">-</span>'}</td>
                <td class="text-end">${parseFloat(fiber) > 0 ? formatNumber(fiber, 2) : '<span class="text-muted">-</span>'}</td>
                <td class="text-end">${parseFloat(moisture) > 0 ? formatNumber(moisture, 2) : '<span class="text-muted">-</span>'}</td>
                <td class="text-end">${parseFloat(ash) > 0 ? formatNumber(ash, 2) : '<span class="text-muted">-</span>'}</td>
                <td class="text-end">${parseFloat(vitC) > 0 ? formatNumber(vitC, 2) : '<span class="text-muted">-</span>'}</td>
                <td class="text-end">${parseFloat(vitB1) > 0 ? formatNumber(vitB1, 2) : '<span class="text-muted">-</span>'}</td>
                <td class="text-end">${parseFloat(vitB2) > 0 ? formatNumber(vitB2, 2) : '<span class="text-muted">-</span>'}</td>
                <td class="text-end">${parseFloat(vitB3) > 0 ? formatNumber(vitB3, 2) : '<span class="text-muted">-</span>'}</td>
                <td class="text-end">${parseFloat(iron) > 0 ? formatNumber(iron, 2) : '<span class="text-muted">-</span>'}</td>
                <td class="text-end">${parseFloat(zinc) > 0 ? formatNumber(zinc, 2) : '<span class="text-muted">-</span>'}</td>
                <td class="text-end">${parseFloat(phosphorus) > 0 ? formatNumber(phosphorus, 2) : '<span class="text-muted">-</span>'}</td>
                <td class="text-end">${parseFloat(copper) > 0 ? formatNumber(copper, 2) : '<span class="text-muted">-</span>'}</td>
                <td class="text-end">${parseFloat(sodium) > 0 ? formatNumber(sodium, 2) : '<span class="text-muted">-</span>'}</td>
            </tr>
        `;
    });
    
    // Update tabel dengan validasi
    try {
        ingredientsTbody.innerHTML = ingredientsHtml;
    } catch (error) {
        console.error('Error updating ingredients table:', error);
    }
    
    if (nutritionPerIngredientTbody) {
        try {
            nutritionPerIngredientTbody.innerHTML = nutritionPerIngredientHtml;
        } catch (error) {
            console.error('Error updating nutrition per ingredient table:', error);
        }
    }
    
    if (calculationDetailsContent) {
        try {
            calculationDetailsContent.innerHTML = calculationDetailsHtml;
        } catch (error) {
            console.error('Error updating calculation details:', error);
        }
    }
    
    const avgBDD = yieldFactorCount > 0 ? (totalYieldFactor / yieldFactorCount) * 100 : 0;
    
    // Update tabel total dengan format yang benar (dengan validasi)
    try {
        const totalAmountEl = document.getElementById('largePortionTotalAmount');
        const avgBDDEl = document.getElementById('largePortionAvgBDD');
        const totalGrossWeightEl = document.getElementById('largePortionTotalGrossWeight');
        const totalCookedWeightEl = document.getElementById('largePortionTotalCookedWeight');
        const totalPricePerKgEl = document.getElementById('largePortionTotalPricePerKg');
        const totalPriceEl = document.getElementById('largePortionTotalPrice');
        
        if (totalAmountEl) totalAmountEl.textContent = formatNumber(totalAmount, 2);
        if (avgBDDEl) avgBDDEl.textContent = avgBDD > 0 ? formatNumber(avgBDD, 1) + '%' : '-';
        if (totalGrossWeightEl) totalGrossWeightEl.textContent = formatNumber(totalGrossWeight, 2);
        if (totalCookedWeightEl) totalCookedWeightEl.textContent = (calcUsePedomanFactor && calcPedomanFactor) || (!calcUsePedomanFactor && calcCookingShrinkage > 0) ? formatNumber(totalCookedWeight, 2) : '-';
        if (totalPricePerKgEl) totalPricePerKgEl.textContent = totalPricePerKg > 0 ? 'Rp ' + formatNumber(totalPricePerKg, 0) : '-';
        if (totalPriceEl) totalPriceEl.textContent = totalPrice > 0 ? 'Rp ' + formatNumber(totalPrice, 0) : '-';
    } catch (error) {
        console.error('Error updating totals:', error);
    }
    
    // Calculate nutrition
    const displayNutrients = [
        { key: 'energy_kcal', label: 'Energi', unit: 'kcal', icon: '⚡' },
        { key: 'protein_g', label: 'Protein', unit: 'g', icon: '🥩' },
        { key: 'fat_g', label: 'Lemak', unit: 'g', icon: '🧈' },
        { key: 'carbohydrate_g', label: 'Karbohidrat', unit: 'g', icon: '🍞' },
        { key: 'fiber_g', label: 'Serat', unit: 'g', icon: '🌾' },
        { key: 'moisture_g', label: 'Air', unit: 'g', icon: '💧' },
        { key: 'ash_g', label: 'Abu', unit: 'g', icon: '🔥' },
        { key: 'vit_c_mg', label: 'Vitamin C', unit: 'mg', icon: '🍊' },
        { key: 'vit_b1_mg', label: 'Thiamin (B1)', unit: 'mg', icon: '💊' },
        { key: 'vit_b2_mg', label: 'Riboflavin (B2)', unit: 'mg', icon: '💊' },
        { key: 'vit_b3_mg', label: 'Niasin (B3)', unit: 'mg', icon: '💊' },
        { key: 'iron_mg', label: 'Besi', unit: 'mg', icon: '🔩' },
        { key: 'zinc_mg', label: 'Seng', unit: 'mg', icon: '⚙️' },
        { key: 'phosphorus_mg', label: 'Fosfor', unit: 'mg', icon: '⚗️' },
        { key: 'copper_mg', label: 'Tembaga', unit: 'mg', icon: '🔶' },
        { key: 'sodium_mg', label: 'Natrium', unit: 'mg', icon: '🧂' },
        { key: 'retinol_mcg', label: 'Retinol', unit: 'mcg', icon: '👁️' },
        { key: 'beta_carotene_mcg', label: 'B-Karoten', unit: 'mcg', icon: '🥕' },
        { key: 'total_carotene_mcg', label: 'Karoten Total', unit: 'mcg', icon: '🥕' }
    ];
    
    const recipeServings = <?php echo $selected_recipe ? $selected_recipe['servings'] : 1; ?>;
    const totalServings = recipeServings * multiplier;
    
    let nutritionHtml = '';
    let nutritionPerServingHtml = '';
    
    displayNutrients.forEach(nutrient => {
        const totalValue = (nutritionData[nutrient.key] || 0) * multiplier;
        const perServingValue = totalValue / totalServings;
        
        if (totalValue > 0 || ['energy_kcal', 'protein_g', 'fat_g', 'carbohydrate_g'].includes(nutrient.key)) {
            nutritionHtml += `
                <div class="col-md-4 col-lg-3">
                    <div class="card border-0 bg-light h-100">
                        <div class="card-body text-center">
                            <div class="mb-2" style="font-size: 2rem;">${nutrient.icon}</div>
                            <h6 class="text-muted mb-1">${nutrient.label}</h6>
                            <h5 class="mb-0 text-primary">${formatNumber(totalValue)} <small class="text-muted">${nutrient.unit}</small></h5>
                        </div>
                    </div>
                </div>
            `;
            
            nutritionPerServingHtml += `
                <div class="col-md-4 col-lg-3">
                    <div class="card border-0 bg-light h-100">
                        <div class="card-body text-center">
                            <div class="mb-2" style="font-size: 2rem;">${nutrient.icon}</div>
                            <h6 class="text-muted mb-1">${nutrient.label}</h6>
                            <h5 class="mb-0 text-success">${formatNumber(perServingValue)} <small class="text-muted">${nutrient.unit}</small></h5>
                        </div>
                    </div>
                </div>
            `;
        }
    });
    
    // Update nutrition display dengan validasi
    if (nutritionDiv) {
        try {
            nutritionDiv.innerHTML = nutritionHtml;
        } catch (error) {
            console.error('Error updating nutrition:', error);
        }
    }
    
    if (nutritionPerServingDiv) {
        try {
            nutritionPerServingDiv.innerHTML = nutritionPerServingHtml;
        } catch (error) {
            console.error('Error updating nutrition per serving:', error);
        }
    }
    
    // Calculate shrinkage info
    const shrinkageAmount = totalAmount - totalCookedWeight;
    const shrinkagePercentage = totalAmount > 0 ? ((shrinkageAmount / totalAmount) * 100) : 0;
    
    // Update summary dengan informasi lengkap
    document.getElementById('summaryMultiplier').textContent = formatNumber(multiplier, 1) + 'x';
    document.getElementById('summaryTotalServings').textContent = formatNumber(totalServings, 0) + ' porsi';
    document.getElementById('summaryTotalAmount').textContent = formatNumber(totalAmount, 2) + ' g';
    document.getElementById('summaryTotalGrossWeight').textContent = formatNumber(totalGrossWeight, 2) + ' g';
    
    if (calcUsePedomanFactor || calcCookingShrinkage > 0) {
        document.getElementById('summaryTotalCookedWeight').textContent = formatNumber(totalCookedWeight, 2) + ' g';
        document.getElementById('summaryCookingShrinkage').textContent = formatNumber(shrinkageAmount, 2) + ' g (' + formatNumber(shrinkagePercentage, 1) + '%)';
    } else {
        document.getElementById('summaryTotalCookedWeight').textContent = '-';
        document.getElementById('summaryCookingShrinkage').textContent = '-';
    }
    
    document.getElementById('summaryAvgBDD').textContent = avgBDD > 0 ? formatNumber(avgBDD, 1) + '%' : '-';
    document.getElementById('summaryTotalPricePerKg').textContent = totalPricePerKg > 0 ? 'Rp ' + formatNumber(totalPricePerKg, 0) : '-';
    document.getElementById('summaryTotalPrice').textContent = totalPrice > 0 ? 'Rp ' + formatNumber(totalPrice, 0) : '-';
    const pricePerServing = totalServings > 0 ? totalPrice / totalServings : 0;
    document.getElementById('summaryPricePerServing').textContent = pricePerServing > 0 ? 'Rp ' + formatNumber(pricePerServing, 0) : '-';
    
    // Tampilkan hasil dengan error handling
    try {
        resultsDiv.style.display = 'block';
        
        // Tampilkan button export jika ada data
        const exportBtn = document.getElementById('exportNutritionPerIngredientBtn');
        if (exportBtn && ingredientsData.length > 0) {
            exportBtn.style.display = 'block';
        }
        
        console.log('Perhitungan selesai, hasil ditampilkan');
    } catch (error) {
        console.error('Error displaying results:', error);
        alert('Terjadi error saat menampilkan hasil. Silakan cek console untuk detail.');
    }
    
    // Scroll to results
    resultsDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

// Export Nutrition Per Ingredient to Excel
function exportNutritionPerIngredientToExcel() {
    if (!ingredientsData || ingredientsData.length === 0) {
        alert('Tidak ada data untuk diekspor!');
        return;
    }
    
    try {
        // Get recipe name and info
        const recipeName = '<?php echo $selected_recipe ? htmlspecialchars($selected_recipe['name'], ENT_QUOTES) : "Resep"; ?>';
        const recipeServings = <?php echo $selected_recipe ? $selected_recipe['servings'] : 1; ?>;
        const multiplier = parseFloat(document.getElementById('multiplierInput').value) || 1;
        const totalServings = recipeServings * multiplier;
        const calculationMethod = document.getElementById('calculationMethod').value;
        const methodText = calculationMethod === 'pedoman' ? 
            'Faktor Konversi Pedoman' : 
            'Penyusutan Manual';
        
        // Helper function to escape XML
        function escapeXml(text) {
            if (!text) return '';
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&apos;');
        }
        
        // Prepare Excel content with styling
        let excelContent = '<?xml version="1.0" encoding="UTF-8"?>\n';
        excelContent += '<?mso-application progid="Excel.Sheet"?>\n';
        excelContent += '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"\n';
        excelContent += ' xmlns:o="urn:schemas-microsoft-com:office:office"\n';
        excelContent += ' xmlns:x="urn:schemas-microsoft-com:office:excel"\n';
        excelContent += ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"\n';
        excelContent += ' xmlns:html="http://www.w3.org/TR/REC-html40">\n';
        
        // Styles
        excelContent += '<Styles>\n';
        
        // Header style (blue background, white text, bold)
        excelContent += '<Style ss:ID="Header">\n';
        excelContent += '<Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>\n';
        excelContent += '<Borders>\n';
        excelContent += '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>\n';
        excelContent += '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>\n';
        excelContent += '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>\n';
        excelContent += '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>\n';
        excelContent += '</Borders>\n';
        excelContent += '<Font ss:Bold="1" ss:Color="#FFFFFF" ss:Size="10"/>\n';
        excelContent += '<Interior ss:Color="#4A90E2" ss:Pattern="Solid"/>\n';
        excelContent += '</Style>\n';
        
        // Total row style (light blue background, bold)
        excelContent += '<Style ss:ID="Total">\n';
        excelContent += '<Alignment ss:Horizontal="Right" ss:Vertical="Center"/>\n';
        excelContent += '<Borders>\n';
        excelContent += '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="2"/>\n';
        excelContent += '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>\n';
        excelContent += '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>\n';
        excelContent += '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="2"/>\n';
        excelContent += '</Borders>\n';
        excelContent += '<Font ss:Bold="1" ss:Size="9"/>\n';
        excelContent += '<Interior ss:Color="#CFE2FF" ss:Pattern="Solid"/>\n';
        excelContent += '</Style>\n';
        
        // Data cell style
        excelContent += '<Style ss:ID="Data">\n';
        excelContent += '<Alignment ss:Horizontal="Right" ss:Vertical="Center"/>\n';
        excelContent += '<Borders>\n';
        excelContent += '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>\n';
        excelContent += '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>\n';
        excelContent += '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>\n';
        excelContent += '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>\n';
        excelContent += '</Borders>\n';
        excelContent += '<Font ss:Size="9"/>\n';
        excelContent += '</Style>\n';
        
        // Text left align
        excelContent += '<Style ss:ID="TextLeft">\n';
        excelContent += '<Alignment ss:Horizontal="Left" ss:Vertical="Center"/>\n';
        excelContent += '<Borders>\n';
        excelContent += '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>\n';
        excelContent += '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>\n';
        excelContent += '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>\n';
        excelContent += '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>\n';
        excelContent += '</Borders>\n';
        excelContent += '<Font ss:Size="9"/>\n';
        excelContent += '</Style>\n';
        
        // Center align
        excelContent += '<Style ss:ID="Center">\n';
        excelContent += '<Alignment ss:Horizontal="Center" ss:Vertical="Center"/>\n';
        excelContent += '<Borders>\n';
        excelContent += '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>\n';
        excelContent += '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>\n';
        excelContent += '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>\n';
        excelContent += '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>\n';
        excelContent += '</Borders>\n';
        excelContent += '<Font ss:Size="9"/>\n';
        excelContent += '</Style>\n';
        
        // Title style
        excelContent += '<Style ss:ID="Title">\n';
        excelContent += '<Alignment ss:Horizontal="Left" ss:Vertical="Center"/>\n';
        excelContent += '<Font ss:Bold="1" ss:Size="12"/>\n';
        excelContent += '</Style>\n';
        
        // Info style
        excelContent += '<Style ss:ID="Info">\n';
        excelContent += '<Alignment ss:Horizontal="Left" ss:Vertical="Center"/>\n';
        excelContent += '<Font ss:Size="9"/>\n';
        excelContent += '</Style>\n';
        
        excelContent += '</Styles>\n';
        
        // Worksheet
        excelContent += '<Worksheet ss:Name="Detail Nutrisi per Bahan">\n';
        excelContent += '<Table>\n';
        
        // Set column widths
        excelContent += '<Column ss:Width="40"/>\n'; // No
        excelContent += '<Column ss:Width="200"/>\n'; // Nama Bahan
        excelContent += '<Column ss:Width="90"/>\n'; // Energi
        excelContent += '<Column ss:Width="90"/>\n'; // Protein
        excelContent += '<Column ss:Width="90"/>\n'; // Lemak
        excelContent += '<Column ss:Width="100"/>\n'; // Karbohidrat
        excelContent += '<Column ss:Width="80"/>\n'; // Serat
        excelContent += '<Column ss:Width="80"/>\n'; // Air
        excelContent += '<Column ss:Width="80"/>\n'; // Abu
        excelContent += '<Column ss:Width="90"/>\n'; // Vit C
        excelContent += '<Column ss:Width="90"/>\n'; // Vit B1
        excelContent += '<Column ss:Width="90"/>\n'; // Vit B2
        excelContent += '<Column ss:Width="90"/>\n'; // Vit B3
        excelContent += '<Column ss:Width="80"/>\n'; // Besi
        excelContent += '<Column ss:Width="80"/>\n'; // Seng
        excelContent += '<Column ss:Width="90"/>\n'; // Fosfor
        excelContent += '<Column ss:Width="90"/>\n'; // Tembaga
        excelContent += '<Column ss:Width="90"/>\n'; // Natrium
        
        // Row 1: Title
        excelContent += '<Row ss:Height="25">\n';
        excelContent += `<Cell ss:StyleID="Title" ss:MergeAcross="17">\n`;
        excelContent += `<Data ss:Type="String">${escapeXml('Detail Nutrisi per Bahan - ' + recipeName)}</Data>\n`;
        excelContent += '</Cell>\n';
        excelContent += '</Row>\n';
        
        // Row 2: Info
        excelContent += '<Row ss:Height="20">\n';
        excelContent += `<Cell ss:StyleID="Info" ss:MergeAcross="17">\n`;
        excelContent += `<Data ss:Type="String">${escapeXml('Multiplier: ' + multiplier + 'x | Total Porsi: ' + totalServings + ' porsi | Metode: ' + methodText + ' | Tanggal Export: ' + new Date().toLocaleString('id-ID'))}</Data>\n`;
        excelContent += '</Cell>\n';
        excelContent += '</Row>\n';
        
        // Row 3: Empty
        excelContent += '<Row ss:Height="5"></Row>\n';
        
        // Row 4: Headers
        excelContent += '<Row ss:Height="40">\n';
        excelContent += '<Cell ss:StyleID="Header"><Data ss:Type="String">No</Data></Cell>\n';
        excelContent += '<Cell ss:StyleID="Header"><Data ss:Type="String">Nama Bahan</Data></Cell>\n';
        excelContent += '<Cell ss:StyleID="Header"><Data ss:Type="String">Energi (kcal)</Data></Cell>\n';
        excelContent += '<Cell ss:StyleID="Header"><Data ss:Type="String">Protein (g)</Data></Cell>\n';
        excelContent += '<Cell ss:StyleID="Header"><Data ss:Type="String">Lemak (g)</Data></Cell>\n';
        excelContent += '<Cell ss:StyleID="Header"><Data ss:Type="String">Karbohidrat (g)</Data></Cell>\n';
        excelContent += '<Cell ss:StyleID="Header"><Data ss:Type="String">Serat (g)</Data></Cell>\n';
        excelContent += '<Cell ss:StyleID="Header"><Data ss:Type="String">Air (g)</Data></Cell>\n';
        excelContent += '<Cell ss:StyleID="Header"><Data ss:Type="String">Abu (g)</Data></Cell>\n';
        excelContent += '<Cell ss:StyleID="Header"><Data ss:Type="String">Vit C (mg)</Data></Cell>\n';
        excelContent += '<Cell ss:StyleID="Header"><Data ss:Type="String">Vit B1 (mg)</Data></Cell>\n';
        excelContent += '<Cell ss:StyleID="Header"><Data ss:Type="String">Vit B2 (mg)</Data></Cell>\n';
        excelContent += '<Cell ss:StyleID="Header"><Data ss:Type="String">Vit B3 (mg)</Data></Cell>\n';
        excelContent += '<Cell ss:StyleID="Header"><Data ss:Type="String">Besi (mg)</Data></Cell>\n';
        excelContent += '<Cell ss:StyleID="Header"><Data ss:Type="String">Seng (mg)</Data></Cell>\n';
        excelContent += '<Cell ss:StyleID="Header"><Data ss:Type="String">Fosfor (mg)</Data></Cell>\n';
        excelContent += '<Cell ss:StyleID="Header"><Data ss:Type="String">Tembaga (mg)</Data></Cell>\n';
        excelContent += '<Cell ss:StyleID="Header"><Data ss:Type="String">Natrium (mg)</Data></Cell>\n';
        excelContent += '</Row>\n';
        
        // Calculate totals
        let totalEnergy = 0, totalProtein = 0, totalFat = 0, totalCarb = 0, totalFiber = 0;
        let totalMoisture = 0, totalAsh = 0, totalVitC = 0, totalVitB1 = 0, totalVitB2 = 0;
        let totalVitB3 = 0, totalIron = 0, totalZinc = 0, totalPhosphorus = 0, totalCopper = 0, totalSodium = 0;
        
        // Data rows
        ingredientsData.forEach((ing, index) => {
            const recipeAmount = ing.amount_g || 0;
            const amount = recipeAmount * multiplier;
            const factor = amount / 100;
            
            const energy = (ing.energy_kcal || 0) * factor;
            const protein = (ing.protein_g || 0) * factor;
            const fat = (ing.fat_g || 0) * factor;
            const carb = (ing.carbohydrate_g || 0) * factor;
            const fiber = (ing.fiber_g || 0) * factor;
            const moisture = (ing.moisture_g || 0) * factor;
            const ash = (ing.ash_g || 0) * factor;
            const vitC = (ing.vit_c_mg || 0) * factor;
            const vitB1 = (ing.vit_b1_mg || 0) * factor;
            const vitB2 = (ing.vit_b2_mg || 0) * factor;
            const vitB3 = (ing.vit_b3_mg || 0) * factor;
            const iron = (ing.iron_mg || 0) * factor;
            const zinc = (ing.zinc_mg || 0) * factor;
            const phosphorus = (ing.phosphorus_mg || 0) * factor;
            const copper = (ing.copper_mg || 0) * factor;
            const sodium = (ing.sodium_mg || 0) * factor;
            
            // Accumulate totals
            totalEnergy += energy;
            totalProtein += protein;
            totalFat += fat;
            totalCarb += carb;
            totalFiber += fiber;
            totalMoisture += moisture;
            totalAsh += ash;
            totalVitC += vitC;
            totalVitB1 += vitB1;
            totalVitB2 += vitB2;
            totalVitB3 += vitB3;
            totalIron += iron;
            totalZinc += zinc;
            totalPhosphorus += phosphorus;
            totalCopper += copper;
            totalSodium += sodium;
            
            excelContent += '<Row>\n';
            excelContent += `<Cell ss:StyleID="Center"><Data ss:Type="Number">${index + 1}</Data></Cell>\n`;
            excelContent += `<Cell ss:StyleID="TextLeft"><Data ss:Type="String">${escapeXml(ing.name_id || '')}</Data></Cell>\n`;
            excelContent += `<Cell ss:StyleID="Data"><Data ss:Type="Number">${energy.toFixed(2)}</Data></Cell>\n`;
            excelContent += `<Cell ss:StyleID="Data"><Data ss:Type="Number">${protein.toFixed(2)}</Data></Cell>\n`;
            excelContent += `<Cell ss:StyleID="Data"><Data ss:Type="Number">${fat.toFixed(2)}</Data></Cell>\n`;
            excelContent += `<Cell ss:StyleID="Data"><Data ss:Type="Number">${carb.toFixed(2)}</Data></Cell>\n`;
            excelContent += `<Cell ss:StyleID="Data"><Data ss:Type="Number">${fiber.toFixed(2)}</Data></Cell>\n`;
            excelContent += `<Cell ss:StyleID="Data"><Data ss:Type="Number">${moisture.toFixed(2)}</Data></Cell>\n`;
            excelContent += `<Cell ss:StyleID="Data"><Data ss:Type="Number">${ash.toFixed(2)}</Data></Cell>\n`;
            excelContent += `<Cell ss:StyleID="Data"><Data ss:Type="Number">${vitC.toFixed(2)}</Data></Cell>\n`;
            excelContent += `<Cell ss:StyleID="Data"><Data ss:Type="Number">${vitB1.toFixed(2)}</Data></Cell>\n`;
            excelContent += `<Cell ss:StyleID="Data"><Data ss:Type="Number">${vitB2.toFixed(2)}</Data></Cell>\n`;
            excelContent += `<Cell ss:StyleID="Data"><Data ss:Type="Number">${vitB3.toFixed(2)}</Data></Cell>\n`;
            excelContent += `<Cell ss:StyleID="Data"><Data ss:Type="Number">${iron.toFixed(2)}</Data></Cell>\n`;
            excelContent += `<Cell ss:StyleID="Data"><Data ss:Type="Number">${zinc.toFixed(2)}</Data></Cell>\n`;
            excelContent += `<Cell ss:StyleID="Data"><Data ss:Type="Number">${phosphorus.toFixed(2)}</Data></Cell>\n`;
            excelContent += `<Cell ss:StyleID="Data"><Data ss:Type="Number">${copper.toFixed(2)}</Data></Cell>\n`;
            excelContent += `<Cell ss:StyleID="Data"><Data ss:Type="Number">${sodium.toFixed(2)}</Data></Cell>\n`;
            excelContent += '</Row>\n';
        });
        
        // Total row
        excelContent += '<Row>\n';
        excelContent += '<Cell ss:StyleID="Total" ss:MergeAcross="1"><Data ss:Type="String">TOTAL</Data></Cell>\n';
        excelContent += `<Cell ss:StyleID="Total"><Data ss:Type="Number">${totalEnergy.toFixed(2)}</Data></Cell>\n`;
        excelContent += `<Cell ss:StyleID="Total"><Data ss:Type="Number">${totalProtein.toFixed(2)}</Data></Cell>\n`;
        excelContent += `<Cell ss:StyleID="Total"><Data ss:Type="Number">${totalFat.toFixed(2)}</Data></Cell>\n`;
        excelContent += `<Cell ss:StyleID="Total"><Data ss:Type="Number">${totalCarb.toFixed(2)}</Data></Cell>\n`;
        excelContent += `<Cell ss:StyleID="Total"><Data ss:Type="Number">${totalFiber.toFixed(2)}</Data></Cell>\n`;
        excelContent += `<Cell ss:StyleID="Total"><Data ss:Type="Number">${totalMoisture.toFixed(2)}</Data></Cell>\n`;
        excelContent += `<Cell ss:StyleID="Total"><Data ss:Type="Number">${totalAsh.toFixed(2)}</Data></Cell>\n`;
        excelContent += `<Cell ss:StyleID="Total"><Data ss:Type="Number">${totalVitC.toFixed(2)}</Data></Cell>\n`;
        excelContent += `<Cell ss:StyleID="Total"><Data ss:Type="Number">${totalVitB1.toFixed(2)}</Data></Cell>\n`;
        excelContent += `<Cell ss:StyleID="Total"><Data ss:Type="Number">${totalVitB2.toFixed(2)}</Data></Cell>\n`;
        excelContent += `<Cell ss:StyleID="Total"><Data ss:Type="Number">${totalVitB3.toFixed(2)}</Data></Cell>\n`;
        excelContent += `<Cell ss:StyleID="Total"><Data ss:Type="Number">${totalIron.toFixed(2)}</Data></Cell>\n`;
        excelContent += `<Cell ss:StyleID="Total"><Data ss:Type="Number">${totalZinc.toFixed(2)}</Data></Cell>\n`;
        excelContent += `<Cell ss:StyleID="Total"><Data ss:Type="Number">${totalPhosphorus.toFixed(2)}</Data></Cell>\n`;
        excelContent += `<Cell ss:StyleID="Total"><Data ss:Type="Number">${totalCopper.toFixed(2)}</Data></Cell>\n`;
        excelContent += `<Cell ss:StyleID="Total"><Data ss:Type="Number">${totalSodium.toFixed(2)}</Data></Cell>\n`;
        excelContent += '</Row>\n';
        
        excelContent += '</Table>\n';
        excelContent += '</Worksheet>\n';
        excelContent += '</Workbook>';
        
        // Create blob and download
        const blob = new Blob([excelContent], { type: 'application/vnd.ms-excel' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        const fileName = `Detail_Nutrisi_per_Bahan_${recipeName.replace(/[^a-z0-9]/gi, '_')}_${multiplier}x_${new Date().toISOString().split('T')[0]}.xls`;
        a.href = url;
        a.download = fileName;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
        
        console.log('Export Excel berhasil');
    } catch (error) {
        console.error('Error exporting to Excel:', error);
        alert('Terjadi error saat mengekspor ke Excel. Silakan cek console untuk detail.');
    }
}

// Pastikan fungsi tersedia secara global
window.exportNutritionPerIngredientToExcel = exportNutritionPerIngredientToExcel;

// Helper function to escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Helper function to format numbers
function formatNumber(num, decimals = 2) {
    if (num === null || num === undefined || isNaN(num)) return '0';
    return parseFloat(num).toFixed(decimals).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

// Pastikan fungsi tersedia secara global
window.calculateLargePortion = calculateLargePortion;
window.toggleCalculationMethod = toggleCalculationMethod;
window.formatNumber = formatNumber;
window.escapeHtml = escapeHtml;

// Event listener alternatif untuk button (jika onclick tidak bekerja)
document.addEventListener('DOMContentLoaded', function() {
    const calculateBtn = document.getElementById('calculateBtn');
    if (calculateBtn) {
        // Hapus onclick yang ada dan gunakan addEventListener
        calculateBtn.removeAttribute('onclick');
        calculateBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            console.log('Button clicked, calling calculateLargePortion...');
            if (typeof calculateLargePortion === 'function') {
                try {
                    calculateLargePortion();
                } catch (error) {
                    console.error('Error in calculateLargePortion:', error);
                    alert('Terjadi error saat menghitung. Silakan cek console untuk detail.');
                }
            } else {
                alert('Error: Fungsi calculateLargePortion tidak ditemukan!');
                console.error('calculateLargePortion tidak didefinisikan');
            }
        });
        console.log('Event listener attached to calculateBtn');
    } else {
        console.error('calculateBtn tidak ditemukan');
    }
    
    // Event listener untuk toggle method
    const methodSelect = document.getElementById('calculationMethod');
    if (methodSelect) {
        methodSelect.addEventListener('change', function() {
            if (typeof toggleCalculationMethod === 'function') {
                toggleCalculationMethod();
            }
        });
    }
    
    console.log('DOMContentLoaded - Event listeners attached');
    console.log('calculateLargePortion available:', typeof calculateLargePortion);
    console.log('toggleCalculationMethod available:', typeof toggleCalculationMethod);
    console.log('formatNumber available:', typeof formatNumber);
    console.log('escapeHtml available:', typeof escapeHtml);
    console.log('ingredientsData length:', ingredientsData ? ingredientsData.length : 0);
});

</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

