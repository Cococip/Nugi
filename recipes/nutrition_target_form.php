<?php
// Form untuk input/setting target kebutuhan gizi (Custom Only)
// Bisa digunakan di halaman view resep atau meal plan

$target_id = isset($target_id) ? $target_id : null;
$target = isset($target) ? $target : null;
$readonly = isset($readonly) ? $readonly : false; // Mode read-only untuk halaman detail
?>

<div class="card mb-4 border-primary">
    <div class="card-header bg-primary text-white">
        <i class="fas fa-bullseye me-2"></i>Target Kebutuhan Gizi & Harga
    </div>
    <div class="card-body">
        <div class="alert alert-info border-info mb-4">
            <div class="d-flex align-items-start">
                <i class="fas fa-info-circle fa-2x me-3 mt-1"></i>
                <div>
                    <h6 class="alert-heading mb-2"><strong>Input Manual Target Gizi & Harga</strong></h6>
                    <p class="mb-0 small">Isi nilai target kebutuhan gizi dan harga sesuai kebutuhan. Kosongkan field yang tidak perlu diisi. Nilai yang diisi akan digunakan sebagai acuan untuk perbandingan dengan asupan nutrisi dari resep.</p>
                </div>
            </div>
        </div>
        
        <form id="nutritionTargetForm" method="GET" action="" onsubmit="event.preventDefault(); <?php echo $readonly ? '' : 'applyCustomTarget();'; ?> return false;">
            <?php if (isset($_GET['id'])): ?>
                <input type="hidden" name="id" value="<?php echo htmlspecialchars($_GET['id']); ?>">
            <?php endif; ?>
            <?php if ($target_id): ?>
                <input type="hidden" name="target_id" value="<?php echo $target_id; ?>">
            <?php endif; ?>
            
            <div class="row g-3">
                <!-- Urutan sesuai permintaan: Energi, Air, Abu, Tembaga, Riboflavin, Protein, Fosfor, Retinol, Vit C, Lemak, Besi, B-Karoten, Karbohidrat, Natrium (g), Karoten Total, Serat, Natrium (mg), Thiamin, Target Harga -->
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted">Energi (kcal)</label>
                    <input type="number" step="0.01" class="form-control" name="energy_kcal" 
                           value="<?php echo isset($target['energy_kcal']) && $target['energy_kcal'] !== '' ? $target['energy_kcal'] : ($readonly ? '' : '0'); ?>" placeholder="0" <?php echo $readonly ? 'readonly' : ''; ?>>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted">Air (g)</label>
                    <input type="number" step="0.01" class="form-control" name="moisture_g" 
                           value="<?php echo isset($target['moisture_g']) && $target['moisture_g'] !== '' && $target['moisture_g'] !== null ? $target['moisture_g'] : ($readonly ? '' : '0'); ?>" placeholder="0" <?php echo $readonly ? 'readonly' : ''; ?>>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted">Abu (g)</label>
                    <input type="number" step="0.01" class="form-control" name="ash_g" 
                           value="<?php echo isset($target['ash_g']) && $target['ash_g'] !== '' && $target['ash_g'] !== null ? $target['ash_g'] : ($readonly ? '' : '0'); ?>" placeholder="0" <?php echo $readonly ? 'readonly' : ''; ?>>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted">Tembaga (mg)</label>
                    <input type="number" step="0.01" class="form-control" name="copper_mg" 
                           value="<?php echo isset($target['copper_mg']) && $target['copper_mg'] !== '' && $target['copper_mg'] !== null ? $target['copper_mg'] : ($readonly ? '' : '0'); ?>" placeholder="0" <?php echo $readonly ? 'readonly' : ''; ?>>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted">Riboflavin (mg)</label>
                    <input type="number" step="0.001" class="form-control" name="vit_b2_mg" 
                           value="<?php echo isset($target['vit_b2_mg']) && $target['vit_b2_mg'] !== '' && $target['vit_b2_mg'] !== null ? $target['vit_b2_mg'] : ($readonly ? '' : '0'); ?>" placeholder="0" <?php echo $readonly ? 'readonly' : ''; ?>>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted">Protein (g)</label>
                    <input type="number" step="0.01" class="form-control" name="protein_g" 
                           value="<?php echo isset($target['protein_g']) && $target['protein_g'] !== '' && $target['protein_g'] !== null ? $target['protein_g'] : ($readonly ? '' : '0'); ?>" placeholder="0" <?php echo $readonly ? 'readonly' : ''; ?>>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted">Fosfor (mg)</label>
                    <input type="number" step="0.01" class="form-control" name="phosphorus_mg" 
                           value="<?php echo isset($target['phosphorus_mg']) && $target['phosphorus_mg'] !== '' && $target['phosphorus_mg'] !== null ? $target['phosphorus_mg'] : ($readonly ? '' : '0'); ?>" placeholder="0" <?php echo $readonly ? 'readonly' : ''; ?>>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted">Retinol (mcg)</label>
                    <input type="number" step="0.01" class="form-control" name="retinol_mcg" 
                           value="<?php echo isset($target['retinol_mcg']) && $target['retinol_mcg'] !== '' && $target['retinol_mcg'] !== null ? $target['retinol_mcg'] : ($readonly ? '' : '0'); ?>" placeholder="0" <?php echo $readonly ? 'readonly' : ''; ?>>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted">Vit C (mg)</label>
                    <input type="number" step="0.01" class="form-control" name="vit_c_mg" 
                           value="<?php echo isset($target['vit_c_mg']) && $target['vit_c_mg'] !== '' && $target['vit_c_mg'] !== null ? $target['vit_c_mg'] : ($readonly ? '' : '0'); ?>" placeholder="0" <?php echo $readonly ? 'readonly' : ''; ?>>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted">Lemak (g)</label>
                    <input type="number" step="0.01" class="form-control" name="fat_g" 
                           value="<?php echo isset($target['fat_g']) && $target['fat_g'] !== '' && $target['fat_g'] !== null ? $target['fat_g'] : ($readonly ? '' : '0'); ?>" placeholder="0" <?php echo $readonly ? 'readonly' : ''; ?>>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted">Besi (mg)</label>
                    <input type="number" step="0.01" class="form-control" name="iron_mg" 
                           value="<?php echo isset($target['iron_mg']) && $target['iron_mg'] !== '' && $target['iron_mg'] !== null ? $target['iron_mg'] : ($readonly ? '' : '0'); ?>" placeholder="0" <?php echo $readonly ? 'readonly' : ''; ?>>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted">B-Karoten (mcg)</label>
                    <input type="number" step="0.01" class="form-control" name="beta_carotene_mcg" 
                           value="<?php echo isset($target['beta_carotene_mcg']) && $target['beta_carotene_mcg'] !== '' && $target['beta_carotene_mcg'] !== null ? $target['beta_carotene_mcg'] : ($readonly ? '' : '0'); ?>" placeholder="0" <?php echo $readonly ? 'readonly' : ''; ?>>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted">Karbohidrat (g)</label>
                    <input type="number" step="0.01" class="form-control" name="carbohydrate_g" 
                           value="<?php echo isset($target['carbohydrate_g']) && $target['carbohydrate_g'] !== '' && $target['carbohydrate_g'] !== null ? $target['carbohydrate_g'] : ($readonly ? '' : '0'); ?>" placeholder="0" <?php echo $readonly ? 'readonly' : ''; ?>>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted">Natrium (g)</label>
                    <input type="number" step="0.01" class="form-control" name="sodium_g" 
                           value="<?php echo isset($target['sodium_g']) && $target['sodium_g'] !== '' && $target['sodium_g'] !== null ? $target['sodium_g'] : ($readonly ? '' : '0'); ?>" placeholder="0" <?php echo $readonly ? 'readonly' : ''; ?>>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted">Karoten Total (mcg)</label>
                    <input type="number" step="0.01" class="form-control" name="total_carotene_mcg" 
                           value="<?php echo isset($target['total_carotene_mcg']) && $target['total_carotene_mcg'] !== '' && $target['total_carotene_mcg'] !== null ? $target['total_carotene_mcg'] : ($readonly ? '' : '0'); ?>" placeholder="0" <?php echo $readonly ? 'readonly' : ''; ?>>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted">Serat (g)</label>
                    <input type="number" step="0.01" class="form-control" name="fiber_g" 
                           value="<?php echo isset($target['fiber_g']) && $target['fiber_g'] !== '' && $target['fiber_g'] !== null ? $target['fiber_g'] : ($readonly ? '' : '0'); ?>" placeholder="0" <?php echo $readonly ? 'readonly' : ''; ?>>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted">Natrium (mg)</label>
                    <input type="number" step="0.01" class="form-control" name="sodium_mg" 
                           value="<?php echo isset($target['sodium_mg']) && $target['sodium_mg'] !== '' && $target['sodium_mg'] !== null ? $target['sodium_mg'] : ($readonly ? '' : '0'); ?>" placeholder="0" <?php echo $readonly ? 'readonly' : ''; ?>>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted">Thiamin (mg)</label>
                    <input type="number" step="0.001" class="form-control" name="vit_b1_mg" 
                           value="<?php echo isset($target['vit_b1_mg']) && $target['vit_b1_mg'] !== '' && $target['vit_b1_mg'] !== null ? $target['vit_b1_mg'] : ($readonly ? '' : '0'); ?>" placeholder="0" <?php echo $readonly ? 'readonly' : ''; ?>>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted">Seng (mg)</label>
                    <input type="number" step="0.01" class="form-control" name="zinc_mg" 
                           value="<?php echo isset($target['zinc_mg']) && $target['zinc_mg'] !== '' && $target['zinc_mg'] !== null ? $target['zinc_mg'] : ($readonly ? '' : '0'); ?>" placeholder="0" <?php echo $readonly ? 'readonly' : ''; ?>>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted">Niasin (mg)</label>
                    <input type="number" step="0.001" class="form-control" name="vit_b3_mg" 
                           value="<?php echo isset($target['vit_b3_mg']) && $target['vit_b3_mg'] !== '' && $target['vit_b3_mg'] !== null ? $target['vit_b3_mg'] : ($readonly ? '' : '0'); ?>" placeholder="0" <?php echo $readonly ? 'readonly' : ''; ?>>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label small fw-bold text-muted">Target Harga (Rp)</label>
                    <input type="number" step="0.01" class="form-control" name="target_price" 
                           value="<?php echo isset($target['target_price']) && $target['target_price'] !== '' && $target['target_price'] !== null ? $target['target_price'] : ($readonly ? '' : '0'); ?>" placeholder="0" <?php echo $readonly ? 'readonly' : ''; ?>>
                </div>
            </div>
            
            <?php if (!$readonly): ?>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-check me-2"></i>Terapkan Target
                </button>
                <button type="button" class="btn btn-secondary" onclick="resetTarget()">
                    <i class="fas fa-redo me-2"></i>Reset
                </button>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<script>
function resetTarget() {
    document.getElementById('nutritionTargetForm').reset();
}

function applyCustomTarget() {
    const form = document.getElementById('nutritionTargetForm');
    const formData = new FormData(form);
    
    // Collect all nutrition values
    const customTarget = {};
    let hasValue = false;
    
    formData.forEach((value, key) => {
        if (key !== 'action' && key !== 'target_id' && key !== 'id') {
            const numValue = parseFloat(value) || 0;
            if (numValue > 0) {
                customTarget[key] = numValue;
                hasValue = true;
            }
        }
    });
    
    if (!hasValue) {
        alert('Harap isi minimal satu nilai target gizi atau harga!');
        return;
    }
    
    // Store in session via URL parameter
    const currentUrl = new URL(window.location.href);
    currentUrl.searchParams.set('custom_target', JSON.stringify(customTarget));
    
    // Reload page with custom target
    window.location.href = currentUrl.toString();
}
</script>
