<?php
$page_title = 'Detail Makanan';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

$db = Database::getInstance()->getConnection();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $db->prepare("
    SELECT f.*, fs.name as source_name, fs.code as source_code,
           u.full_name as creator_name, ver.full_name as verifier_name
    FROM foods f
    LEFT JOIN food_sources fs ON f.food_source_id = fs.id
    LEFT JOIN users u ON f.created_by = u.id
    LEFT JOIN users ver ON f.verified_by = ver.id
    WHERE f.id = ?
");
$stmt->execute([$id]);
$food = $stmt->fetch();

if (!$food) {
    header('Location: index.php');
    exit;
}

// Get warnings for this food
$nutrition_data = [
    'sodium_mg' => $food['sodium_mg'],
    'sugar_g' => $food['sugar_g'],
    'trans_fat_g' => $food['trans_fat_g'],
    'vit_c_mg' => $food['vit_c_mg'],
    'protein_g' => $food['protein_g'],
    'omega3_g' => $food['omega3_g'],
    'omega6_g' => $food['omega6_g']
];
$warnings = checkNutritionWarnings($nutrition_data);
?>

<div class="row mb-4">
    <div class="col-12">
        <a href="index.php" class="btn btn-secondary mb-3">
            <i class="fas fa-arrow-left me-2"></i>Kembali
        </a>
        <h2 class="mb-0"><i class="fas fa-utensils me-2"></i><?php echo htmlspecialchars($food['name_id']); ?></h2>
        <p class="text-muted">Detail informasi gizi lengkap - Sumber: <?php echo htmlspecialchars($food['source_name']); ?></p>
    </div>
</div>

<!-- Warnings -->
<?php if (!empty($warnings)): ?>
    <div class="row mb-4">
        <div class="col-12">
            <?php foreach ($warnings as $warning): ?>
                <div class="alert alert-<?php echo $warning['severity'] == 'high' ? 'danger' : ($warning['severity'] == 'medium' ? 'warning' : 'info'); ?> alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($warning['message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<?php
// Determine display format based on source
$is_tkpi = ($food['source_code'] === 'TKPI');
$is_fsanz = ($food['source_code'] === 'FSANZ');
?>

<div class="row">
    <!-- Basic Info -->
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-info-circle me-2"></i>Informasi Dasar
            </div>
            <div class="card-body">
                <table class="table table-borderless">
                    <tr>
                        <th width="40%">Kode Makanan</th>
                        <td><code><?php echo htmlspecialchars($food['food_code']); ?></code></td>
                    </tr>
                    <tr>
                        <th>Nama (ID)</th>
                        <td><?php echo htmlspecialchars($food['name_id']); ?></td>
                    </tr>
                    <?php if ($food['name_en']): ?>
                    <tr>
                        <th>Nama (EN)</th>
                        <td><?php echo htmlspecialchars($food['name_en']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <th>Sumber Data</th>
                        <td><span class="badge bg-secondary"><?php echo htmlspecialchars($food['source_name']); ?></span></td>
                    </tr>
                    <tr>
                        <th>BDD (Bagian Dapat Dimakan)</th>
                        <td><?php 
                            $bdd_percent = $food['yield_factor'] * 100;
                            $decimals = ($bdd_percent == (int)$bdd_percent) ? 0 : 1;
                            echo formatNumber($bdd_percent, $decimals) . '%';
                        ?></td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td>
                            <?php if ($food['is_verified']): ?>
                                <span class="badge bg-success">
                                    <i class="fas fa-check-circle me-1"></i>Terverifikasi
                                </span>
                                <?php if ($food['verifier_name']): ?>
                                    <br><small class="text-muted">Oleh: <?php echo htmlspecialchars($food['verifier_name']); ?></small>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">
                                    <i class="fas fa-clock me-1"></i>Menunggu Verifikasi
                                </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Makronutrien -->
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-chart-pie me-2"></i>Makronutrien (per 100g)
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <canvas id="macroChart" height="200"></canvas>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-sm table-bordered">
                            <tr>
                                <th width="60%">Komponen</th>
                                <th class="text-end" width="40%">Nilai</th>
                            </tr>
                            <tr>
                                <th colspan="2" class="table-info">
                                    <?php if ($is_tkpi): ?>
                                        Komposisi Zat Gizi Per 100 Gram BDD
                                    <?php elseif ($is_fsanz): ?>
                                        Nutritional Composition Per 100g (FSANZ)
                                    <?php else: ?>
                                        Komposisi Zat Gizi Per 100 Gram
                                    <?php endif; ?>
                                </th>
                            </tr>
                            <?php if ($is_tkpi): ?>
                            <tr>
                                <td><strong>AIR</strong></td>
                                <td class="text-end"><strong><?php echo isset($food['moisture_g']) && $food['moisture_g'] >= 0 ? formatNumber($food['moisture_g'], 1) : '-'; ?></strong> g</td>
                            </tr>
                            <tr>
                                <td><strong>ENERGI</strong></td>
                                <td class="text-end"><strong><?php echo formatNumber($food['energy_kcal'], 0); ?></strong> Kal</td>
                            </tr>
                            <?php elseif ($is_fsanz): ?>
                            <tr>
                                <td><strong>Moisture (Water)</strong></td>
                                <td class="text-end"><strong><?php echo isset($food['moisture_g']) && $food['moisture_g'] >= 0 ? formatNumber($food['moisture_g'], 2) : '-'; ?></strong> g</td>
                            </tr>
                            <tr>
                                <td><strong>Energy (kJ)</strong></td>
                                <td class="text-end"><strong><?php echo isset($food['energy_kj']) && $food['energy_kj'] > 0 ? formatNumber($food['energy_kj'], 0) : formatNumber($food['energy_kcal'] * 4.184, 0); ?></strong> kJ</td>
                            </tr>
                            <tr>
                                <td><strong>Energy (kcal)</strong></td>
                                <td class="text-end"><strong><?php echo formatNumber($food['energy_kcal'], 0); ?></strong> kcal</td>
                            </tr>
                            <?php else: ?>
                            <tr>
                                <td><strong>Moisture</strong></td>
                                <td class="text-end"><strong><?php echo isset($food['moisture_g']) && $food['moisture_g'] >= 0 ? formatNumber($food['moisture_g'], 2) : '-'; ?></strong> g</td>
                            </tr>
                            <tr>
                                <td><strong>Energy</strong></td>
                                <td class="text-end"><strong><?php echo formatNumber($food['energy_kcal'], 0); ?></strong> kcal</td>
                            </tr>
                            <?php endif; ?>
                            <tr>
                                <td><strong><?php echo $is_tkpi ? 'PROTEIN' : 'Protein'; ?></strong></td>
                                <td class="text-end"><strong><?php echo formatNumber($food['protein_g'], $is_fsanz ? 2 : 1); ?></strong> g</td>
                            </tr>
                            <tr>
                                <td><strong><?php echo $is_tkpi ? 'LEMAK' : 'Fat (Total)'; ?></strong></td>
                                <td class="text-end"><strong><?php echo formatNumber($food['fat_g'], $is_fsanz ? 2 : 1); ?></strong> g</td>
                            </tr>
                            <tr>
                                <td><strong><?php echo $is_tkpi ? 'KH (Karbohidrat)' : 'Carbohydrate'; ?></strong></td>
                                <td class="text-end"><strong><?php echo formatNumber($food['carbohydrate_g'], $is_fsanz ? 2 : 1); ?></strong> g</td>
                            </tr>
                            <tr>
                                <td><strong><?php echo $is_tkpi ? 'SERAT' : ($is_fsanz ? 'Total Dietary Fibre' : 'Fiber'); ?></strong></td>
                                <td class="text-end"><strong><?php echo formatNumber($food['fiber_g'], $is_fsanz ? 2 : 1); ?></strong> g</td>
                            </tr>
                            <?php if ($is_fsanz && $food['sugar_g'] > 0): ?>
                            <tr>
                                <td><strong>Total Sugars</strong></td>
                                <td class="text-end"><strong><?php echo formatNumber($food['sugar_g'], 2); ?></strong> g</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($is_tkpi): ?>
                            <tr>
                                <td><strong>ABU</strong></td>
                                <td class="text-end"><strong><?php echo isset($food['ash_g']) && $food['ash_g'] >= 0 ? formatNumber($food['ash_g'], 1) : '-'; ?></strong> g</td>
                            </tr>
                            <tr>
                                <td><strong>BDD</strong> (Bagian Dapat Dimakan)</td>
                                <td class="text-end"><strong><?php 
                                    $bdd_percent = $food['yield_factor'] * 100;
                                    // Tampilkan 1 desimal jika bukan bilangan bulat
                                    $decimals = ($bdd_percent == (int)$bdd_percent) ? 0 : 1;
                                    echo formatNumber($bdd_percent, $decimals); 
                                ?></strong> %</td>
                            </tr>
                            <?php elseif ($is_fsanz): ?>
                            <tr>
                                <td><strong>Ash</strong></td>
                                <td class="text-end"><strong><?php echo isset($food['ash_g']) && $food['ash_g'] >= 0 ? formatNumber($food['ash_g'], 2) : '-'; ?></strong> g</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($is_fsanz && ($food['saturated_fat_g'] > 0 || $food['trans_fat_g'] > 0 || $food['mufa_g'] > 0 || $food['pufa_g'] > 0)): ?>
                            <tr>
                                <th colspan="2" class="table-warning">Fatty Acids Details (FSANZ)</th>
                            </tr>
                            <?php if ($food['saturated_fat_g'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;Saturated Fat</td>
                                <td class="text-end"><?php echo formatNumber($food['saturated_fat_g'], 3); ?> g</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($food['trans_fat_g'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;Trans Fat</td>
                                <td class="text-end"><?php echo formatNumber($food['trans_fat_g'], 3); ?> g</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($food['mufa_g'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;MUFA (Monounsaturated)</td>
                                <td class="text-end"><?php echo formatNumber($food['mufa_g'], 3); ?> g</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($food['pufa_g'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;PUFA (Polyunsaturated)</td>
                                <td class="text-end"><?php echo formatNumber($food['pufa_g'], 3); ?> g</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($food['omega3_g'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;&nbsp;&nbsp;Omega-3 (Long Chain)</td>
                                <td class="text-end"><?php echo formatNumber($food['omega3_g'], 3); ?> g</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($food['omega6_g'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;&nbsp;&nbsp;Omega-6 (Linoleic Acid)</td>
                                <td class="text-end"><?php echo formatNumber($food['omega6_g'], 3); ?> g</td>
                            </tr>
                            <?php endif; ?>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Informasi Lengkap Gizi -->
<div class="row mb-4">
    <!-- Vitamin -->
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <i class="fas fa-pills me-2"></i>Vitamin (per 100g)<?php echo $is_fsanz ? ' - FSANZ' : ($is_tkpi ? ' - TKPI' : ''); ?>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Vitamin</th>
                                <th class="text-end">Jumlah</th>
                                <th>Unit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>RETINOL</strong></td>
                                <td class="text-end"><strong><?php echo isset($food['retinol_mcg']) && $food['retinol_mcg'] >= 0 ? formatNumber($food['retinol_mcg'], 1) : '-'; ?></strong></td>
                                <td>mcg</td>
                            </tr>
                            <tr>
                                <td><strong>B-KAR</strong> (Beta-Carotene)</td>
                                <td class="text-end"><strong><?php echo isset($food['beta_carotene_mcg']) && $food['beta_carotene_mcg'] >= 0 ? formatNumber($food['beta_carotene_mcg'], 1) : '-'; ?></strong></td>
                                <td>mcg</td>
                            </tr>
                            <tr>
                                <td><strong>KAR-TOTAL</strong> (Karoten Total)</td>
                                <td class="text-end"><strong><?php echo isset($food['total_carotene_mcg']) && $food['total_carotene_mcg'] >= 0 ? formatNumber($food['total_carotene_mcg'], 1) : '-'; ?></strong></td>
                                <td>mcg</td>
                            </tr>
                            <tr>
                                <td>Vitamin A (RAE)</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_a_mcg'], 1); ?></td>
                                <td>mcg</td>
                            </tr>
                            <tr>
                                <td><strong>THIAMIN</strong></td>
                                <td class="text-end"><strong><?php echo formatNumber($food['vit_b1_mg'], 2); ?></strong></td>
                                <td>mg</td>
                            </tr>
                            <tr>
                                <td><strong>RIBOFLAVIN</strong></td>
                                <td class="text-end"><strong><?php echo formatNumber($food['vit_b2_mg'], 2); ?></strong></td>
                                <td>mg</td>
                            </tr>
                            <tr>
                                <td><strong>NIASIN</strong></td>
                                <td class="text-end"><strong><?php echo formatNumber($food['vit_b3_mg'], 1); ?></strong></td>
                                <td>mg</td>
                            </tr>
                            <tr>
                                <td>Vitamin B5 (Pantothenic Acid)</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_b5_mg'], 3); ?></td>
                                <td>mg</td>
                            </tr>
                            <tr>
                                <td>Vitamin B6 (Pyridoxine)</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_b6_mg'], 3); ?></td>
                                <td>mg</td>
                            </tr>
                            <tr>
                                <td>Vitamin B9 (Folate)</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_b9_mcg'], 2); ?></td>
                                <td>mcg</td>
                            </tr>
                            <tr>
                                <td>Vitamin B12 (Cobalamin)</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_b12_mcg'], 2); ?></td>
                                <td>mcg</td>
                            </tr>
                            <tr>
                                <td><strong><?php echo $is_tkpi ? 'VIT_C' : ($is_fsanz ? 'Vitamin C' : 'Vitamin C'); ?></strong></td>
                                <td class="text-end"><strong><?php echo formatNumber($food['vit_c_mg'], $is_tkpi ? 1 : 2); ?></strong></td>
                                <td>mg</td>
                            </tr>
                            <?php if ($is_fsanz || !$is_tkpi): ?>
                            <?php if ($food['vit_b5_mg'] > 0 || !$is_tkpi): ?>
                            <tr>
                                <td>Pantothenic acid (B5)</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_b5_mg'], 3); ?></td>
                                <td>mg</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($food['vit_b6_mg'] > 0 || !$is_tkpi): ?>
                            <tr>
                                <td>Pyridoxine (B6)</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_b6_mg'], 3); ?></td>
                                <td>mg</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($food['vit_b9_mcg'] > 0 || !$is_tkpi): ?>
                            <tr>
                                <td>Folate / Folic acid (B9)</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_b9_mcg'], 2); ?></td>
                                <td>ug</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($food['vit_b12_mcg'] > 0 || !$is_tkpi): ?>
                            <tr>
                                <td>Cobalamin (B12)</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_b12_mcg'], 2); ?></td>
                                <td>ug</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($food['vit_d_mcg'] > 0): ?>
                            <tr>
                                <td>Cholecalciferol (D3)</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_d_mcg'], 2); ?></td>
                                <td>ug</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($food['vit_e_mg'] > 0): ?>
                            <tr>
                                <td>Alpha tocopherol (E)</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_e_mg'], 2); ?></td>
                                <td>mg</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($food['vit_k_mcg'] > 0): ?>
                            <tr>
                                <td>Phylloquinone (K)</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_k_mcg'], 2); ?></td>
                                <td>ug</td>
                            </tr>
                            <?php endif; ?>
                            <?php endif; ?>
                            <tr>
                                <td>Vitamin D (Cholecalciferol)</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_d_mcg'], 2); ?></td>
                                <td>mcg</td>
                            </tr>
                            <tr>
                                <td>Vitamin E (Alpha-tocopherol)</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_e_mg'], 2); ?></td>
                                <td>mg</td>
                            </tr>
                            <tr>
                                <td>Vitamin K (Phylloquinone)</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_k_mcg'], 2); ?></td>
                                <td>mcg</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Mineral -->
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <i class="fas fa-gem me-2"></i>Mineral (per 100g)<?php echo $is_fsanz ? ' - FSANZ' : ($is_tkpi ? ' - TKPI' : ''); ?>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Mineral</th>
                                <th class="text-end">Jumlah</th>
                                <th>Unit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Kalsium (Calcium)</td>
                                <td class="text-end"><?php echo formatNumber($food['calcium_mg'], 2); ?></td>
                                <td>mg</td>
                            </tr>
                            <tr>
                                <td>Besi (Iron)</td>
                                <td class="text-end"><?php echo formatNumber($food['iron_mg'], 2); ?></td>
                                <td>mg</td>
                            </tr>
                            <tr>
                                <td>Zinc (Seng)</td>
                                <td class="text-end"><?php echo formatNumber($food['zinc_mg'], 2); ?></td>
                                <td>mg</td>
                            </tr>
                            <tr>
                                <td>Natrium (Sodium)</td>
                                <td class="text-end"><?php echo formatNumber($food['sodium_mg'], 2); ?></td>
                                <td>mg</td>
                            </tr>
                            <tr>
                                <td>Kalium (Potassium)</td>
                                <td class="text-end"><?php echo formatNumber($food['potassium_mg'], 2); ?></td>
                                <td>mg</td>
                            </tr>
                            <tr>
                                <td>Magnesium</td>
                                <td class="text-end"><?php echo formatNumber($food['magnesium_mg'], 2); ?></td>
                                <td>mg</td>
                            </tr>
                            <tr>
                                <td>Fosfor (Phosphorus)</td>
                                <td class="text-end"><?php echo formatNumber($food['phosphorus_mg'], 2); ?></td>
                                <td>mg</td>
                            </tr>
                            <tr>
                                <td>Iodium (Iodine)</td>
                                <td class="text-end"><?php echo formatNumber($food['iodine_mcg'], 2); ?></td>
                                <td>mcg</td>
                            </tr>
                            <tr>
                                <td>Selenium</td>
                                <td class="text-end"><?php echo formatNumber($food['selenium_mcg'], 2); ?></td>
                                <td>mcg</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Ringkasan Makronutrien Lengkap -->
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-success text-white">
                <i class="fas fa-chart-bar me-2"></i>Ringkasan Lengkap Komposisi Gizi (per 100g)
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th colspan="3" class="text-center">Komposisi Gizi Lengkap</th>
                            </tr>
                            <tr>
                                <th width="50%">Komponen</th>
                                <th class="text-end" width="25%">Jumlah</th>
                                <th width="25%">Unit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="table-warning">
                                <th colspan="3">Energi</th>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Energi (kcal)</td>
                                <td class="text-end"><strong><?php echo formatNumber($food['energy_kcal'], 2); ?></strong></td>
                                <td>kcal</td>
                            </tr>
                            <?php if (isset($food['energy_kj']) && $food['energy_kj'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;Energi (kJ)</td>
                                <td class="text-end"><?php echo formatNumber($food['energy_kj'], 2); ?></td>
                                <td>kJ</td>
                            </tr>
                            <?php endif; ?>
                            <tr class="table-warning">
                                <th colspan="3">Makronutrien</th>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Protein</td>
                                <td class="text-end"><?php echo formatNumber($food['protein_g'], 3); ?></td>
                                <td>g</td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Lemak Total</td>
                                <td class="text-end"><?php echo formatNumber($food['fat_g'], 3); ?></td>
                                <td>g</td>
                            </tr>
                            <?php if ($is_fsanz && ($food['saturated_fat_g'] > 0 || $food['trans_fat_g'] > 0 || $food['mufa_g'] > 0 || $food['pufa_g'] > 0)): ?>
                            <?php if ($food['saturated_fat_g'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;&nbsp;&nbsp;Saturated Fat</td>
                                <td class="text-end"><?php echo formatNumber($food['saturated_fat_g'], 3); ?></td>
                                <td>g</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($food['trans_fat_g'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;&nbsp;&nbsp;Trans Fat</td>
                                <td class="text-end"><?php echo formatNumber($food['trans_fat_g'], 3); ?></td>
                                <td>g</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($food['mufa_g'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;&nbsp;&nbsp;MUFA (Monounsaturated)</td>
                                <td class="text-end"><?php echo formatNumber($food['mufa_g'], 3); ?></td>
                                <td>g</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($food['pufa_g'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;&nbsp;&nbsp;PUFA (Polyunsaturated)</td>
                                <td class="text-end"><?php echo formatNumber($food['pufa_g'], 3); ?></td>
                                <td>g</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($food['omega3_g'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Omega-3 (Long Chain)</td>
                                <td class="text-end"><?php echo formatNumber($food['omega3_g'], 3); ?></td>
                                <td>g</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($food['omega6_g'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Omega-6 (Linoleic Acid)</td>
                                <td class="text-end"><?php echo formatNumber($food['omega6_g'], 3); ?></td>
                                <td>g</td>
                            </tr>
                            <?php endif; ?>
                            <?php endif; ?>
                            <tr>
                                <td>&nbsp;&nbsp;Karbohidrat</td>
                                <td class="text-end"><?php echo formatNumber($food['carbohydrate_g'], 3); ?></td>
                                <td>g</td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;&nbsp;&nbsp;Serat (Dietary Fiber)</td>
                                <td class="text-end"><?php echo formatNumber($food['fiber_g'], 3); ?></td>
                                <td>g</td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;&nbsp;&nbsp;Gula (Total Sugars)</td>
                                <td class="text-end"><?php echo formatNumber($food['sugar_g'], 3); ?></td>
                                <td>g</td>
                            </tr>
                            <?php if (isset($food['moisture_g']) && $food['moisture_g'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;Kadar Air (Moisture)</td>
                                <td class="text-end"><?php echo formatNumber($food['moisture_g'], 3); ?></td>
                                <td>g</td>
                            </tr>
                            <?php endif; ?>
                            <?php if (isset($food['ash_g']) && $food['ash_g'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;Abu (Ash)</td>
                                <td class="text-end"><?php echo formatNumber($food['ash_g'], 3); ?></td>
                                <td>g</td>
                            </tr>
                            <?php endif; ?>
                            <tr class="table-warning">
                                <th colspan="3">Vitamin</th>
                            </tr>
                            <?php if ($is_tkpi): ?>
                            <tr>
                                <td>&nbsp;&nbsp;<strong>RETINOL</strong></td>
                                <td class="text-end"><strong><?php echo isset($food['retinol_mcg']) && $food['retinol_mcg'] >= 0 ? formatNumber($food['retinol_mcg'], 1) : '-'; ?></strong></td>
                                <td>mcg</td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;<strong>B-KAR</strong> (Beta-Carotene)</td>
                                <td class="text-end"><strong><?php echo isset($food['beta_carotene_mcg']) && $food['beta_carotene_mcg'] >= 0 ? formatNumber($food['beta_carotene_mcg'], 1) : '-'; ?></strong></td>
                                <td>mcg</td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;<strong>KAR-TOTAL</strong> (Karoten Total)</td>
                                <td class="text-end"><strong><?php echo isset($food['total_carotene_mcg']) && $food['total_carotene_mcg'] >= 0 ? formatNumber($food['total_carotene_mcg'], 1) : '-'; ?></strong></td>
                                <td>mcg</td>
                            </tr>
                            <?php elseif ($is_fsanz): ?>
                            <?php if ($food['retinol_mcg'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;Retinol (Preformed Vitamin A)</td>
                                <td class="text-end"><?php echo formatNumber($food['retinol_mcg'], 2); ?></td>
                                <td>mcg</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($food['beta_carotene_mcg'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;Beta-carotene</td>
                                <td class="text-end"><?php echo formatNumber($food['beta_carotene_mcg'], 2); ?></td>
                                <td>mcg</td>
                            </tr>
                            <?php endif; ?>
                            <?php endif; ?>
                            <tr>
                                <td>&nbsp;&nbsp;Vitamin A (RAE)</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_a_mcg'], $is_fsanz ? 2 : 1); ?></td>
                                <td>mcg</td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;<strong><?php echo $is_tkpi ? 'THIAMIN' : 'Thiamin (B1)'; ?></strong></td>
                                <td class="text-end"><strong><?php echo formatNumber($food['vit_b1_mg'], 2); ?></strong></td>
                                <td>mg</td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;<strong><?php echo $is_tkpi ? 'RIBOFLAVIN' : 'Riboflavin (B2)'; ?></strong></td>
                                <td class="text-end"><strong><?php echo formatNumber($food['vit_b2_mg'], 2); ?></strong></td>
                                <td>mg</td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;<strong><?php echo $is_tkpi ? 'NIASIN' : 'Niacin (B3)'; ?></strong></td>
                                <td class="text-end"><strong><?php echo formatNumber($food['vit_b3_mg'], $is_fsanz ? 2 : 1); ?></strong></td>
                                <td>mg</td>
                            </tr>
                            <?php if ($is_fsanz): ?>
                            <?php if ($food['vit_b5_mg'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;Vitamin B5 (Pantothenic Acid)</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_b5_mg'], 3); ?></td>
                                <td>mg</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($food['vit_b6_mg'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;Vitamin B6 (Pyridoxine)</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_b6_mg'], 3); ?></td>
                                <td>mg</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($food['vit_b9_mcg'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;Vitamin B9 (Folate)</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_b9_mcg'], 2); ?></td>
                                <td>mcg</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($food['vit_b12_mcg'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;Vitamin B12 (Cobalamin)</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_b12_mcg'], 2); ?></td>
                                <td>mcg</td>
                            </tr>
                            <?php endif; ?>
                            <?php endif; ?>
                            <tr>
                                <td>&nbsp;&nbsp;<strong><?php echo $is_tkpi ? 'VIT_C' : 'Vitamin C'; ?></strong></td>
                                <td class="text-end"><strong><?php echo formatNumber($food['vit_c_mg'], $is_tkpi ? 1 : 2); ?></strong></td>
                                <td>mg</td>
                            </tr>
                            <?php if ($is_fsanz && $food['vit_d_mcg'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;Vitamin D</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_d_mcg'], 2); ?></td>
                                <td>mcg</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($is_fsanz && $food['vit_e_mg'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;Vitamin E</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_e_mg'], 2); ?></td>
                                <td>mg</td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($is_fsanz && $food['vit_k_mcg'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;Vitamin K</td>
                                <td class="text-end"><?php echo formatNumber($food['vit_k_mcg'], 2); ?></td>
                                <td>mcg</td>
                            </tr>
                            <?php endif; ?>
                            <tr class="table-warning">
                                <th colspan="3">Mineral</th>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Kalsium (Calcium)</td>
                                <td class="text-end"><?php echo formatNumber($food['calcium_mg'], 2); ?></td>
                                <td>mg</td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Fosfor (Phosphorus)</td>
                                <td class="text-end"><?php echo formatNumber($food['phosphorus_mg'], 2); ?></td>
                                <td>mg</td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Besi (Iron)</td>
                                <td class="text-end"><?php echo formatNumber($food['iron_mg'], 2); ?></td>
                                <td>mg</td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Natrium (Sodium)</td>
                                <td class="text-end"><?php echo formatNumber($food['sodium_mg'], 2); ?></td>
                                <td>mg</td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Kalium (Potassium)</td>
                                <td class="text-end"><?php echo formatNumber($food['potassium_mg'], 2); ?></td>
                                <td>mg</td>
                            </tr>
                            <?php if (isset($food['copper_mg']) && $food['copper_mg'] >= 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;Tembaga (Copper)</td>
                                <td class="text-end"><?php echo formatNumber($food['copper_mg'], 2); ?></td>
                                <td>mg</td>
                            </tr>
                            <?php endif; ?>
                            <tr>
                                <td>&nbsp;&nbsp;Seng (Zinc)</td>
                                <td class="text-end"><?php echo formatNumber($food['zinc_mg'], 2); ?></td>
                                <td>mg</td>
                            </tr>
                            <?php if ($is_fsanz || (!$is_tkpi && $food['magnesium_mg'] > 0)): ?>
                            <?php if ($food['magnesium_mg'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;Magnesium</td>
                                <td class="text-end"><?php echo formatNumber($food['magnesium_mg'], 2); ?></td>
                                <td>mg</td>
                            </tr>
                            <?php endif; ?>
                            <?php endif; ?>
                            <?php if ($is_fsanz || (!$is_tkpi && $food['iodine_mcg'] > 0)): ?>
                            <?php if ($food['iodine_mcg'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;Iodium (Iodine)</td>
                                <td class="text-end"><?php echo formatNumber($food['iodine_mcg'], 2); ?></td>
                                <td><?php echo $is_fsanz ? 'ug' : 'mcg'; ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php endif; ?>
                            <?php if ($is_fsanz || (!$is_tkpi && $food['selenium_mcg'] > 0)): ?>
                            <?php if ($food['selenium_mcg'] > 0): ?>
                            <tr>
                                <td>&nbsp;&nbsp;Selenium</td>
                                <td class="text-end"><?php echo formatNumber($food['selenium_mcg'], 2); ?></td>
                                <td><?php echo $is_fsanz ? 'ug' : 'mcg'; ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="alert alert-info mt-3 mb-0" role="alert">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Catatan:</strong> Semua nilai di atas menunjukkan komposisi gizi per 100 gram bahan makanan. 
                    Nilai 0 atau kosong berarti data tidak tersedia untuk komponen tersebut dalam database.
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Macro Chart
const macroCtx = document.getElementById('macroChart').getContext('2d');
new Chart(macroCtx, {
    type: 'pie',
    data: {
        labels: ['Protein', 'Lemak', 'Karbohidrat'],
        datasets: [{
            data: [
                <?php echo $food['protein_g'] * 4; ?>,
                <?php echo $food['fat_g'] * 9; ?>,
                <?php echo $food['carbohydrate_g'] * 4; ?>
            ],
            backgroundColor: ['#667eea', '#f59e0b', '#10b981']
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'bottom'
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        let label = context.label || '';
                        if (label) {
                            label += ': ';
                        }
                        label += context.parsed.toFixed(2) + ' kcal';
                        return label;
                    }
                }
            }
        }
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>

