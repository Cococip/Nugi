<?php
// Detailed nutrition analysis with AKG comparison
// NOTE: This file is included from view.php and uses $detailed_analysis, $nutrition, and $akg
// which are already calculated specifically for the current recipe_id
// All data here is specific to the recipe being viewed, not combined from all recipes
?>

<!-- Summary Cards -->
<div class="row mb-4">
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card text-center border-success shadow-sm h-100">
            <div class="card-body py-4">
                <div class="mb-2">
                    <i class="fas fa-check-circle fa-2x text-success"></i>
                </div>
                <h2 class="text-success mb-1 fw-bold"><?php echo $detailed_analysis['summary']['adequate_count']; ?></h2>
                <p class="text-muted mb-0 small fw-semibold">Nutrisi Cukup</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card text-center border-danger shadow-sm h-100">
            <div class="card-body py-4">
                <div class="mb-2">
                    <i class="fas fa-exclamation-circle fa-2x text-danger"></i>
                </div>
                <h2 class="text-danger mb-1 fw-bold"><?php echo $detailed_analysis['summary']['deficient_count']; ?></h2>
                <p class="text-muted mb-0 small fw-semibold">Nutrisi Kurang</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card text-center border-warning shadow-sm h-100">
            <div class="card-body py-4">
                <div class="mb-2">
                    <i class="fas fa-exclamation-triangle fa-2x text-warning"></i>
                </div>
                <h2 class="text-warning mb-1 fw-bold"><?php echo $detailed_analysis['summary']['excess_count']; ?></h2>
                <p class="text-muted mb-0 small fw-semibold">Nutrisi Berlebih</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card text-center border-info shadow-sm h-100">
            <div class="card-body py-4">
                <div class="mb-2">
                    <i class="fas fa-chart-pie fa-2x text-info"></i>
                </div>
                <h2 class="text-info mb-1 fw-bold"><?php echo $detailed_analysis['summary']['total_nutrients']; ?></h2>
                <p class="text-muted mb-0 small fw-semibold">Total Dianalisis</p>
            </div>
        </div>
    </div>
</div>

<!-- Detailed Analysis Table -->
<div class="card mb-4 shadow-sm">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">
            <i class="fas fa-table me-2"></i>Perbandingan dengan AKG (Angka Kecukupan Gizi)
        </h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-striped mb-0">
                <thead class="table-light">
                    <tr>
                        <th width="25%" class="fw-semibold">Nutrisi</th>
                        <th class="text-end fw-semibold" width="15%">Asupan</th>
                        <th class="text-end fw-semibold" width="15%">Kebutuhan (AKG)</th>
                        <th class="text-end fw-semibold" width="15%">Selisih</th>
                        <th class="text-center fw-semibold" width="15%">Persentase</th>
                        <th class="text-center fw-semibold" width="15%">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    // Group nutrients by category - Only selected nutrients
                    $macronutrients = ['energy_kcal', 'protein_g', 'fat_g', 'carbohydrate_g', 'fiber_g', 'moisture_g', 'ash_g'];
                    $vitamins = ['retinol_mcg', 'vit_c_mg', 'beta_carotene_mcg', 'total_carotene_mcg', 'vit_b1_mg', 'vit_b2_mg', 'vit_b3_mg'];
                    $minerals = ['iron_mg', 'phosphorus_mg', 'copper_mg', 'sodium_mg', 'zinc_mg'];
                    
                    // Define function only if not already defined (to prevent redeclaration error)
                    if (!function_exists('renderNutrientRow')) {
                        function renderNutrientRow($nutrient, $analysis_data, $nutrients) {
                            if (!isset($analysis_data['nutrients'][$nutrient])) return '';
                            $n = $analysis_data['nutrients'][$nutrient];
                            $percentage = $n['percentage'];
                            $diff = $n['difference'];
                            $diff_label = $diff > 0 ? '+' . formatNumber($diff, 1) : formatNumber($diff, 1);
                            $diff_class = $diff > 0 ? 'text-warning' : ($diff < 0 ? 'text-danger' : 'text-success');
                            $display_only = isset($n['display_only']) && $n['display_only'] === true;
                            
                            // Check if requirement is set (not 0 and not empty)
                            $has_requirement = isset($n['requirement']) && $n['requirement'] > 0;
                            
                            // For nutrients without requirement
                            if (!$has_requirement) {
                                $requirement_display = '<span class="text-muted">-</span>';
                                $diff_display = '<span class="text-muted">-</span>';
                                $percentage_display = '<span class="text-muted">-</span>';
                                $status_display = '<span class="badge bg-secondary">-</span>';
                            } else {
                                $requirement_display = formatNumber($n['requirement'], 1) . ' ' . htmlspecialchars($n['unit']);
                                $diff_display = $diff_label . ' ' . htmlspecialchars($n['unit']);
                                $percentage_display = formatNumber($percentage, 1) . '%';
                                $status_display = '<span class="badge bg-' . $n['status_class'] . '">' . htmlspecialchars($n['status_label']) . '</span>';
                            }
                            
                            return '<tr class="align-middle">
                                <td>
                                    <strong>' . htmlspecialchars($n['name']) . '</strong>' . 
                                    (!$has_requirement ? ' <small class="text-muted">(Info)</small>' : '') . 
                                '</td>
                                <td class="text-end fw-semibold">' . formatNumber($n['intake'], 1) . ' <small class="text-muted">' . htmlspecialchars($n['unit']) . '</small></td>
                                <td class="text-end">' . $requirement_display . '</td>
                                <td class="text-end fw-semibold ' . ($has_requirement ? $diff_class : 'text-muted') . '">' . $diff_display . '</td>
                                <td class="text-center">
                                    ' . ($has_requirement ? '<span class="badge bg-' . $n['status_class'] . ' fs-6">' . $percentage_display . '</span>' : '<span class="text-muted">-</span>') . '
                                </td>
                                <td class="text-center">
                                    ' . $status_display . '
                                </td>
                            </tr>';
                        }
                    }
                    ?>
                    
                    <!-- Makronutrien -->
                    <tr class="table-info fw-bold">
                        <th colspan="6" class="py-3">
                            <i class="fas fa-fire me-2"></i>Makronutrien
                        </th>
                    </tr>
                    <?php foreach ($macronutrients as $nut): 
                        echo renderNutrientRow($nut, $detailed_analysis, []);
                    endforeach; ?>
                    
                    <!-- Vitamin -->
                    <tr class="table-warning fw-bold">
                        <th colspan="6" class="py-3">
                            <i class="fas fa-pills me-2"></i>Vitamin
                        </th>
                    </tr>
                    <?php foreach ($vitamins as $nut): 
                        echo renderNutrientRow($nut, $detailed_analysis, []);
                    endforeach; ?>
                    
                    <!-- Mineral -->
                    <tr class="table-success fw-bold">
                        <th colspan="6" class="py-3">
                            <i class="fas fa-gem me-2"></i>Mineral
                        </th>
                    </tr>
                    <?php foreach ($minerals as $nut): 
                        echo renderNutrientRow($nut, $detailed_analysis, []);
                    endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Deficiencies -->
<?php if (!empty($detailed_analysis['deficiencies'])): ?>
<div class="card mb-4 border-danger shadow-sm">
    <div class="card-header bg-danger text-white">
        <h5 class="mb-0">
            <i class="fas fa-exclamation-circle me-2"></i>Nutrisi yang Kurang
            <span class="badge bg-light text-danger ms-2"><?php echo count($detailed_analysis['deficiencies']); ?></span>
        </h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="fw-semibold">Nutrisi</th>
                        <th class="text-end fw-semibold">Asupan</th>
                        <th class="text-end fw-semibold">Kebutuhan</th>
                        <th class="text-end fw-semibold">Kurang</th>
                        <th class="text-center fw-semibold">Persentase</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($detailed_analysis['deficiencies'] as $def): 
                        $has_requirement = isset($def['requirement']) && $def['requirement'] > 0;
                    ?>
                    <tr class="align-middle">
                        <td><strong><?php echo htmlspecialchars($def['nutrient']); ?></strong></td>
                        <td class="text-end"><?php echo formatNumber($def['intake'], 1); ?> <small class="text-muted"><?php echo htmlspecialchars($def['unit']); ?></small></td>
                        <td class="text-end"><?php echo $has_requirement ? formatNumber($def['requirement'], 1) . ' <small class="text-muted">' . htmlspecialchars($def['unit']) . '</small>' : '<span class="text-muted">-</span>'; ?></td>
                        <td class="text-end text-danger fw-bold"><?php echo $has_requirement ? formatNumber($def['deficit'], 1) . ' <small>' . htmlspecialchars($def['unit']) . '</small>' : '<span class="text-muted">-</span>'; ?></td>
                        <td class="text-center"><?php echo $has_requirement ? '<span class="badge bg-danger fs-6">' . formatNumber($def['percentage'], 1) . '%</span>' : '<span class="text-muted">-</span>'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Excesses -->
<?php if (!empty($detailed_analysis['excesses'])): ?>
<div class="card mb-4 border-warning shadow-sm">
    <div class="card-header bg-warning text-dark">
        <h5 class="mb-0">
            <i class="fas fa-exclamation-triangle me-2"></i>Nutrisi yang Berlebih
            <span class="badge bg-light text-warning ms-2"><?php echo count($detailed_analysis['excesses']); ?></span>
        </h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="fw-semibold">Nutrisi</th>
                        <th class="text-end fw-semibold">Asupan</th>
                        <th class="text-end fw-semibold">Batas Aman</th>
                        <th class="text-end fw-semibold">Berlebih</th>
                        <th class="text-center fw-semibold">Persentase</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($detailed_analysis['excesses'] as $exc): 
                        $has_requirement = isset($exc['recommended_max']) && $exc['recommended_max'] > 0;
                    ?>
                    <tr class="align-middle">
                        <td><strong><?php echo htmlspecialchars($exc['nutrient']); ?></strong></td>
                        <td class="text-end"><?php echo formatNumber($exc['intake'], 1); ?> <small class="text-muted"><?php echo htmlspecialchars($exc['unit']); ?></small></td>
                        <td class="text-end"><?php echo $has_requirement ? formatNumber($exc['recommended_max'], 1) . ' <small class="text-muted">' . htmlspecialchars($exc['unit']) . '</small>' : '<span class="text-muted">-</span>'; ?></td>
                        <td class="text-end text-warning fw-bold"><?php echo $has_requirement ? formatNumber($exc['excess'], 1) . ' <small>' . htmlspecialchars($exc['unit']) . '</small>' : '<span class="text-muted">-</span>'; ?></td>
                        <td class="text-center"><?php echo $has_requirement ? '<span class="badge bg-warning text-dark fs-6">' . formatNumber($exc['percentage'], 1) . '%</span>' : '<span class="text-muted">-</span>'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Recommendations -->
<?php if (!empty($recommendations)): ?>
<div class="card mb-4 border-info shadow-sm">
    <div class="card-header bg-info text-white">
        <h5 class="mb-0">
            <i class="fas fa-lightbulb me-2"></i>Rekomendasi Perbaikan
            <span class="badge bg-light text-info ms-2"><?php echo count($recommendations); ?></span>
        </h5>
    </div>
    <div class="card-body">
        <div class="list-group list-group-flush">
            <?php foreach ($recommendations as $rec): ?>
            <div class="list-group-item list-group-item-<?php echo $rec['priority'] === 'high' ? 'danger' : 'warning'; ?> border-start border-4">
                <div class="d-flex w-100 justify-content-between align-items-start mb-2">
                    <h6 class="mb-0">
                        <i class="fas fa-<?php echo $rec['type'] === 'deficiency' ? 'arrow-down' : 'arrow-up'; ?> me-2"></i>
                        <?php echo htmlspecialchars($rec['nutrient']); ?>
                    </h6>
                    <span class="badge bg-<?php echo $rec['priority'] === 'high' ? 'danger' : 'warning'; ?>">
                        <?php echo $rec['priority'] === 'high' ? 'Prioritas Tinggi' : 'Prioritas Sedang'; ?>
                    </span>
                </div>
                <p class="mb-0 small"><?php echo htmlspecialchars($rec['message']); ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Progress Bars Visualization -->
<div class="card mb-4 shadow-sm">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">
            <i class="fas fa-chart-bar me-2"></i>Visualisasi Pemenuhan Kebutuhan
        </h5>
    </div>
    <div class="card-body" style="height: 400px; position: relative;">
        <canvas id="akgComparisonChart<?php echo isset($chart_id_suffix) ? $chart_id_suffix : ''; ?>"></canvas>
    </div>
</div>

<script>
// AKG Comparison Chart
document.addEventListener('DOMContentLoaded', function() {
    const chartId = 'akgComparisonChart<?php echo isset($chart_id_suffix) ? $chart_id_suffix : ''; ?>';
    const akgCtx = document.getElementById(chartId);
    
    // Destroy existing chart instance if it exists to avoid conflicts
    if (window.chartInstances && window.chartInstances[chartId]) {
        window.chartInstances[chartId].destroy();
    }
    if (!window.chartInstances) {
        window.chartInstances = {};
    }
    
    if (akgCtx && typeof Chart !== 'undefined') {
        <?php
        // Filter nutrients to only show those displayed in the table
        $macronutrients = ['energy_kcal', 'protein_g', 'fat_g', 'carbohydrate_g', 'fiber_g', 'moisture_g', 'ash_g'];
        $vitamins = ['retinol_mcg', 'vit_c_mg', 'beta_carotene_mcg', 'total_carotene_mcg', 'vit_b1_mg', 'vit_b2_mg', 'vit_b3_mg'];
        $minerals = ['iron_mg', 'phosphorus_mg', 'copper_mg', 'sodium_mg', 'zinc_mg'];
        $displayedNutrients = array_merge($macronutrients, $vitamins, $minerals);
        
        // Filter detailed_analysis to only include displayed nutrients
        $filteredNutrients = [];
        foreach ($displayedNutrients as $nutKey) {
            if (isset($detailed_analysis['nutrients'][$nutKey])) {
                $filteredNutrients[$nutKey] = $detailed_analysis['nutrients'][$nutKey];
            }
        }
        ?>
        const akgChart = new Chart(akgCtx, {
        type: 'bar',
        data: {
            labels: [
                <?php 
                $labels = [];
                foreach ($filteredNutrients as $key => $nut) {
                    $labels[] = "'" . addslashes($nut['name']) . "'";
                }
                echo implode(', ', $labels);
                ?>
            ],
            datasets: [{
                label: 'Asupan',
                data: [
                    <?php 
                    $data = [];
                    foreach ($filteredNutrients as $nut) {
                        $data[] = $nut['intake'];
                    }
                    echo implode(', ', $data);
                    ?>
                ],
                backgroundColor: function(context) {
                    const index = context.dataIndex;
                    const status = [
                        <?php 
                        $statuses = [];
                        foreach ($filteredNutrients as $nut) {
                            $color = $nut['status'] === 'adequate' ? "'#10b981'" : ($nut['status'] === 'deficient' ? "'#ef4444'" : "'#f59e0b'");
                            $statuses[] = $color;
                        }
                        echo implode(', ', $statuses);
                        ?>
                    ];
                    return status[index];
                }
            }, {
                label: 'Kebutuhan (AKG)',
                data: [
                    <?php 
                    $akg_data = [];
                    foreach ($filteredNutrients as $nut) {
                        $akg_data[] = $nut['requirement'];
                    }
                    echo implode(', ', $akg_data);
                    ?>
                ],
                backgroundColor: 'rgba(99, 102, 241, 0.5)',
                borderColor: 'rgba(99, 102, 241, 1)',
                borderWidth: 2,
                type: 'line',
                fill: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        font: {
                            size: 11,
                            weight: '500'
                        },
                        color: '#6c757d'
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    }
                },
                x: {
                    ticks: {
                        maxRotation: 45,
                        minRotation: 45,
                        font: {
                            size: 9,
                            weight: '500'
                        },
                        color: '#6c757d'
                    },
                    grid: {
                        display: false
                    }
                }
            },
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: {
                        font: {
                            size: 12,
                            weight: '600'
                        },
                        boxWidth: 15,
                        padding: 12,
                        usePointStyle: true
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 12,
                    titleFont: {
                        size: 13,
                        weight: '600'
                    },
                    bodyFont: {
                        size: 12
                    },
                    cornerRadius: 6
                }
            }
        }
        });
        
        // Store chart instance to allow cleanup later
        window.chartInstances[chartId] = akgChart;
    }
});
</script>

