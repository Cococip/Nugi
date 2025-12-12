<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$db = Database::getInstance()->getConnection();

// Get recipe by slug or ID (backward compatibility)
$recipe = null;
$recipe_id = 0;
$format = getUrlFormat('excel');

if (isset($_GET['slug']) && !empty($_GET['slug'])) {
    // Try to get by slug
    $recipe = getRecipeBySlug($_GET['slug'], $_SESSION['user_id']);
    
    // If slug not found and slug starts with 'resep-', try to extract ID
    if (!$recipe && strpos($_GET['slug'], 'resep-') === 0) {
        $possible_id = (int)str_replace('resep-', '', $_GET['slug']);
        if ($possible_id > 0) {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT * FROM recipes WHERE id = ? AND user_id = ?");
            $stmt->execute([$possible_id, $_SESSION['user_id']]);
            $recipe = $stmt->fetch();
        }
    }
}

if (!$recipe && isset($_GET['id']) && (int)$_GET['id'] > 0) {
    // Backward compatibility: get by ID
    $recipe_id = (int)$_GET['id'];
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT * FROM recipes WHERE id = ? AND user_id = ?");
    $stmt->execute([$recipe_id, $_SESSION['user_id']]);
    $recipe = $stmt->fetch();
}

if (!$recipe) {
    header('Location: ' . BASE_URL . 'recipes/index.php');
    exit;
}

$recipe_id = (int)$recipe['id'];

// Validate recipe ID
if ($recipe_id <= 0) {
    header('Location: index.php');
    exit;
}

// Get current user
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$current_user = $stmt->fetch();

if (!$current_user) {
    header('Location: ../login.php');
    exit;
}

// Get recipe
$stmt = $db->prepare("SELECT * FROM recipes WHERE id = ? AND user_id = ?");
$stmt->execute([$recipe_id, $_SESSION['user_id']]);
$recipe = $stmt->fetch();

if (!$recipe) {
    header('Location: index.php');
    exit;
}

// Get ingredients with all nutrition data
// Include yield_factor for BDD calculation
$stmt = $db->prepare("
    SELECT ri.*, f.*, f.yield_factor
    FROM recipe_ingredients ri
    JOIN foods f ON ri.food_id = f.id
    WHERE ri.recipe_id = ?
    ORDER BY ri.id ASC
");
$stmt->execute([$recipe_id]);
$ingredients_raw = $stmt->fetchAll();

// Parse price from notes (stored as JSON)
$ingredients = [];
$total_price = 0;
$total_gross_weight = 0;
$total_yield_factor = 0;
$yield_factor_count = 0; // Count ingredients with yield_factor > 0
$total_price_per_kg = 0;
$price_per_kg_count = 0; // Count ingredients with price_per_kg > 0

foreach ($ingredients_raw as $ing) {
    $notes_data = [];
    if (!empty($ing['notes'])) {
        $decoded = json_decode($ing['notes'], true);
        if (is_array($decoded)) {
            $notes_data = $decoded;
        }
    }
    
    // Extract price and notes
    $price_per_kg = $notes_data['price_per_kg'] ?? 0;
    $ing['price_per_kg'] = $price_per_kg;
    $ing['notes'] = $notes_data['notes'] ?? '';
    
    // Calculate price for this ingredient
    if ($price_per_kg > 0) {
        $ing['price'] = ($price_per_kg / 1000) * $ing['amount_g'];
        $total_price += $ing['price'];
        $total_price_per_kg += $price_per_kg;
        $price_per_kg_count++;
    } else {
        $ing['price'] = 0;
    }
    
    // Calculate gross weight based on BDD (yield_factor)
    // yield_factor = BDD / 100 (e.g., 1.000 = 100%, 0.500 = 50%)
    // Formula: gross_weight = amount_g / yield_factor
    $yield_factor = isset($ing['yield_factor']) && $ing['yield_factor'] > 0 ? (float)$ing['yield_factor'] : 1.0;
    $gross_weight = $yield_factor > 0 ? $ing['amount_g'] / $yield_factor : $ing['amount_g'];
    $ing['gross_weight'] = $gross_weight;
    $total_gross_weight += $gross_weight;
    
    // Calculate average yield factor (BDD)
    if ($yield_factor > 0) {
        $total_yield_factor += $yield_factor;
        $yield_factor_count++;
    }
    
    $ingredients[] = $ing;
}

// Calculate average BDD (yield factor)
$avg_yield_factor = $yield_factor_count > 0 ? $total_yield_factor / $yield_factor_count : 0;
$avg_bdd_percentage = $avg_yield_factor * 100;

// Calculate nutrition
$nutrition = calculateRecipeNutrition($recipe_id, $current_user['id']);

// Get custom targets
$custom_akg = null;
if (isset($_SESSION['custom_nutrition_target_' . $recipe_id])) {
    $custom_akg = $_SESSION['custom_nutrition_target_' . $recipe_id];
    if (!is_array($custom_akg)) {
        $custom_akg = [];
    }
} else {
    $custom_akg = [];
}

$targets = $custom_akg;

// Define nutrients to show (same as in view.php)
$nutrientsToShow = [
    ['key' => 'energy_kcal', 'label' => 'Energi', 'unit' => 'kcal'],
    ['key' => 'moisture_g', 'label' => 'Air', 'unit' => 'g'],
    ['key' => 'ash_g', 'label' => 'Abu', 'unit' => 'g'],
    ['key' => 'copper_mg', 'label' => 'Tembaga', 'unit' => 'mg'],
    ['key' => 'vit_b2_mg', 'label' => 'Riboflavin', 'unit' => 'mg'],
    ['key' => 'protein_g', 'label' => 'Protein', 'unit' => 'g'],
    ['key' => 'phosphorus_mg', 'label' => 'Fosfor', 'unit' => 'mg'],
    ['key' => 'retinol_mcg', 'label' => 'Retinol', 'unit' => 'mcg'],
    ['key' => 'vit_c_mg', 'label' => 'Vit C', 'unit' => 'mg'],
    ['key' => 'fat_g', 'label' => 'Lemak', 'unit' => 'g'],
    ['key' => 'iron_mg', 'label' => 'Besi', 'unit' => 'mg'],
    ['key' => 'beta_carotene_mcg', 'label' => 'B-Karoten', 'unit' => 'mcg'],
    ['key' => 'carbohydrate_g', 'label' => 'Karbohidrat', 'unit' => 'g'],
    ['key' => 'sodium_g', 'label' => 'Natrium', 'unit' => 'g'],
    ['key' => 'total_carotene_mcg', 'label' => 'Karoten Total', 'unit' => 'mcg'],
    ['key' => 'fiber_g', 'label' => 'Serat', 'unit' => 'g'],
    ['key' => 'sodium_mg', 'label' => 'Natrium', 'unit' => 'mg'],
    ['key' => 'vit_b1_mg', 'label' => 'Thiamin', 'unit' => 'mg'],
    ['key' => 'zinc_mg', 'label' => 'Seng', 'unit' => 'mg'],
    ['key' => 'vit_b3_mg', 'label' => 'Niasin', 'unit' => 'mg']
];

// Sort: nutrients with targets first
usort($nutrientsToShow, function($a, $b) use ($targets) {
    $aHasTarget = isset($targets[$a['key']]) && $targets[$a['key']] > 0;
    $bHasTarget = isset($targets[$b['key']]) && $targets[$b['key']] > 0;
    if ($aHasTarget && !$bHasTarget) return -1;
    if (!$aHasTarget && $bHasTarget) return 1;
    return 0;
});

// Calculate total amount
$totalAmount = 0;
foreach ($ingredients as $ing) {
    $totalAmount += (float)($ing['amount_g'] ?? 0);
}

// Export based on format
switch ($format) {
    case 'excel':
        // Excel export using XML SpreadsheetML format (native Excel format with styling)
        $filename = 'Detail_Bahan_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $recipe['name']) . '_' . date('Y-m-d') . '.xls';
        
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');
        
        // Start XML output
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
        echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"' . "\n";
        echo ' xmlns:o="urn:schemas-microsoft-com:office:office"' . "\n";
        echo ' xmlns:x="urn:schemas-microsoft-com:office:excel"' . "\n";
        echo ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"' . "\n";
        echo ' xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n";
        
        // Styles
        echo '<Styles>' . "\n";
        // Style 1: Header style (blue background, white text, bold)
        echo '<Style ss:ID="Header">' . "\n";
        echo '<Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>' . "\n";
        echo '<Borders>' . "\n";
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '</Borders>' . "\n";
        echo '<Font ss:Bold="1" ss:Color="#FFFFFF" ss:Size="10"/>' . "\n";
        echo '<Interior ss:Color="#4A90E2" ss:Pattern="Solid"/>' . "\n";
        echo '</Style>' . "\n";
        
        // Style 2: Total row style (light blue background, bold)
        echo '<Style ss:ID="Total">' . "\n";
        echo '<Alignment ss:Horizontal="Right" ss:Vertical="Center"/>' . "\n";
        echo '<Borders>' . "\n";
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="2"/>' . "\n";
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="2"/>' . "\n";
        echo '</Borders>' . "\n";
        echo '<Font ss:Bold="1" ss:Size="9"/>' . "\n";
        echo '<Interior ss:Color="#CFE2FF" ss:Pattern="Solid"/>' . "\n";
        echo '</Style>' . "\n";
        
        // Style 3: Target row style (yellow background, bold)
        echo '<Style ss:ID="Target">' . "\n";
        echo '<Alignment ss:Horizontal="Right" ss:Vertical="Center"/>' . "\n";
        echo '<Borders>' . "\n";
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="2"/>' . "\n";
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="2"/>' . "\n";
        echo '</Borders>' . "\n";
        echo '<Font ss:Bold="1" ss:Size="9"/>' . "\n";
        echo '<Interior ss:Color="#FFF3CD" ss:Pattern="Solid"/>' . "\n";
        echo '</Style>' . "\n";
        
        // Style 4: Percentage row style (cyan background, bold)
        echo '<Style ss:ID="Percentage">' . "\n";
        echo '<Alignment ss:Horizontal="Right" ss:Vertical="Center"/>' . "\n";
        echo '<Borders>' . "\n";
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="2"/>' . "\n";
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="2"/>' . "\n";
        echo '</Borders>' . "\n";
        echo '<Font ss:Bold="1" ss:Size="9"/>' . "\n";
        echo '<Interior ss:Color="#D1ECF1" ss:Pattern="Solid"/>' . "\n";
        echo '</Style>' . "\n";
        
        // Style 5: Data cell style
        echo '<Style ss:ID="Data">' . "\n";
        echo '<Alignment ss:Horizontal="Right" ss:Vertical="Center"/>' . "\n";
        echo '<Borders>' . "\n";
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '</Borders>' . "\n";
        echo '<Font ss:Size="9"/>' . "\n";
        echo '</Style>' . "\n";
        
        // Style 6: Text left align
        echo '<Style ss:ID="TextLeft">' . "\n";
        echo '<Alignment ss:Horizontal="Left" ss:Vertical="Center"/>' . "\n";
        echo '<Borders>' . "\n";
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '</Borders>' . "\n";
        echo '<Font ss:Size="9"/>' . "\n";
        echo '</Style>' . "\n";
        
        // Style 7: Center align
        echo '<Style ss:ID="Center">' . "\n";
        echo '<Alignment ss:Horizontal="Center" ss:Vertical="Center"/>' . "\n";
        echo '<Borders>' . "\n";
        echo '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>' . "\n";
        echo '</Borders>' . "\n";
        echo '<Font ss:Size="9"/>' . "\n";
        echo '</Style>' . "\n";
        
        echo '</Styles>' . "\n";
        
        // Worksheet
        echo '<Worksheet ss:Name="Detail Bahan-bahan">' . "\n";
        echo '<Table>' . "\n";
        
        // Set column widths
        echo '<Column ss:Width="40"/>' . "\n"; // No
        echo '<Column ss:Width="200"/>' . "\n"; // Nama Bahan
        echo '<Column ss:Width="70"/>' . "\n"; // Jumlah
        echo '<Column ss:Width="100"/>' . "\n"; // Harga Standar/kg
        echo '<Column ss:Width="120"/>' . "\n"; // Harga Bahan yang Digunakan
        echo '<Column ss:Width="60"/>' . "\n"; // BDD
        echo '<Column ss:Width="80"/>' . "\n"; // Berat Kotor
        foreach ($nutrientsToShow as $nutrient) {
            echo '<Column ss:Width="90"/>' . "\n";
        }
        
        // Helper function to escape XML
        function escapeXml($text) {
            return htmlspecialchars($text, ENT_XML1, 'UTF-8');
        }
        
        // Row 1: Title
        echo '<Row ss:Height="25">' . "\n";
        echo '<Cell ss:StyleID="TextLeft" ss:MergeAcross="' . (6 + count($nutrientsToShow)) . '">' . "\n";
        echo '<Data ss:Type="String">' . escapeXml('Detail Bahan-bahan - ' . $recipe['name']) . '</Data>' . "\n";
        echo '</Cell>' . "\n";
        echo '</Row>' . "\n";
        
        // Row 2: Date
        echo '<Row ss:Height="20">' . "\n";
        echo '<Cell ss:StyleID="TextLeft" ss:MergeAcross="' . (6 + count($nutrientsToShow)) . '">' . "\n";
        echo '<Data ss:Type="String">' . escapeXml('Tanggal Export: ' . date('d/m/Y H:i:s')) . '</Data>' . "\n";
        echo '</Cell>' . "\n";
        echo '</Row>' . "\n";
        
        // Row 3: Empty
        echo '<Row ss:Height="5"></Row>' . "\n";
        
        // Row 4: Headers
        echo '<Row ss:Height="40">' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">No</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Nama Bahan</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Jumlah (g)</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Harga Standar/kg (Rp)</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Harga Bahan yang Digunakan (Rp)</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">BDD (%)</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Header"><Data ss:Type="String">Berat Kotor (g)</Data></Cell>' . "\n";
        foreach ($nutrientsToShow as $nutrient) {
            echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . escapeXml($nutrient['label'] . ' (' . $nutrient['unit'] . ')') . '</Data></Cell>' . "\n";
        }
        echo '</Row>' . "\n";
        
        // Data rows
        foreach ($ingredients as $index => $ing) {
            echo '<Row>' . "\n";
            echo '<Cell ss:StyleID="Center"><Data ss:Type="Number">' . ($index + 1) . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="TextLeft"><Data ss:Type="String">' . escapeXml($ing['name_id']) . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="Data"><Data ss:Type="Number">' . number_format($ing['amount_g'], 2, '.', '') . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="Data"><Data ss:Type="Number">' . ($ing['price_per_kg'] > 0 ? number_format($ing['price_per_kg'], 0, '.', '') : '0') . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="Data"><Data ss:Type="Number">' . ($ing['price'] > 0 ? number_format($ing['price'], 0, '.', '') : '0') . '</Data></Cell>' . "\n";
            $yield_factor = isset($ing['yield_factor']) && $ing['yield_factor'] > 0 ? (float)$ing['yield_factor'] : 1.0;
            $bdd_percentage = $yield_factor * 100;
            echo '<Cell ss:StyleID="Data"><Data ss:Type="Number">' . number_format($bdd_percentage, 1, '.', '') . '</Data></Cell>' . "\n";
            echo '<Cell ss:StyleID="Data"><Data ss:Type="Number">' . number_format($ing['gross_weight'], 2, '.', '') . '</Data></Cell>' . "\n";
            
            foreach ($nutrientsToShow as $nutrient) {
                $nutrientValue = isset($ing[$nutrient['key']]) && $ing[$nutrient['key']] !== null ? (float)($ing[$nutrient['key']]) : 0;
                $factor = (float)($ing['amount_g']) / 100;
                $value = round($nutrientValue * $factor, 2);
                echo '<Cell ss:StyleID="Data"><Data ss:Type="Number">' . number_format($value, 2, '.', '') . '</Data></Cell>' . "\n";
            }
            echo '</Row>' . "\n";
        }
        
        // Total row
        echo '<Row ss:Height="25">' . "\n";
        echo '<Cell ss:StyleID="Total" ss:MergeAcross="1"><Data ss:Type="String">TOTAL</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Total"><Data ss:Type="Number">' . number_format($totalAmount, 2, '.', '') . '</Data></Cell>' . "\n";
        // Calculate total price per kg (sum, not average)
        $total_price_per_kg_value = $price_per_kg_count > 0 ? $total_price_per_kg : 0;
        echo '<Cell ss:StyleID="Total"><Data ss:Type="Number">' . ($total_price_per_kg_value > 0 ? number_format($total_price_per_kg_value, 0, '.', '') : '0') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Total"><Data ss:Type="Number">' . ($total_price > 0 ? number_format($total_price, 0, '.', '') : '0') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Total"><Data ss:Type="Number">' . ($avg_bdd_percentage > 0 ? number_format($avg_bdd_percentage, 1, '.', '') : '0') . '</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Total"><Data ss:Type="Number">' . number_format($total_gross_weight, 2, '.', '') . '</Data></Cell>' . "\n";
        foreach ($nutrientsToShow as $nutrient) {
            $totalValue = $nutrition[$nutrient['key']] ?? 0;
            echo '<Cell ss:StyleID="Total"><Data ss:Type="Number">' . number_format($totalValue, 2, '.', '') . '</Data></Cell>' . "\n";
        }
        echo '</Row>' . "\n";
        
        // Target Kebutuhan Gizi row
        echo '<Row ss:Height="25">' . "\n";
        echo '<Cell ss:StyleID="Target" ss:MergeAcross="1"><Data ss:Type="String">Target Kebutuhan Gizi</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Target"><Data ss:Type="String">-</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Target"><Data ss:Type="String">-</Data></Cell>' . "\n";
        // Display target price
        $target_price = $targets['target_price'] ?? null;
        if ($target_price && $target_price > 0) {
            echo '<Cell ss:StyleID="Target"><Data ss:Type="Number">' . number_format($target_price, 0, '.', '') . '</Data></Cell>' . "\n";
        } else {
            echo '<Cell ss:StyleID="Target"><Data ss:Type="String">-</Data></Cell>' . "\n";
        }
        echo '<Cell ss:StyleID="Target"><Data ss:Type="String">-</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Target"><Data ss:Type="String">-</Data></Cell>' . "\n";
        foreach ($nutrientsToShow as $nutrient) {
            $target = $targets[$nutrient['key']] ?? null;
            
            if ($target && $target > 0) {
                echo '<Cell ss:StyleID="Target"><Data ss:Type="Number">' . number_format($target, 2, '.', '') . '</Data></Cell>' . "\n";
            } else {
                echo '<Cell ss:StyleID="Target"><Data ss:Type="String">-</Data></Cell>' . "\n";
            }
        }
        echo '</Row>' . "\n";
        
        // % Kecukupan row
        echo '<Row ss:Height="25">' . "\n";
        echo '<Cell ss:StyleID="Percentage" ss:MergeAcross="1"><Data ss:Type="String">% Kecukupan</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Percentage"><Data ss:Type="String">-</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Percentage"><Data ss:Type="String">-</Data></Cell>' . "\n";
        // Calculate price percentage
        $target_price = $targets['target_price'] ?? null;
        if ($target_price && $target_price > 0 && $total_price > 0) {
            $price_percentage = ($total_price / $target_price) * 100;
            echo '<Cell ss:StyleID="Percentage"><Data ss:Type="Number">' . number_format($price_percentage, 1, '.', '') . '</Data></Cell>' . "\n";
        } else {
            echo '<Cell ss:StyleID="Percentage"><Data ss:Type="String">-</Data></Cell>' . "\n";
        }
        echo '<Cell ss:StyleID="Percentage"><Data ss:Type="String">-</Data></Cell>' . "\n";
        echo '<Cell ss:StyleID="Percentage"><Data ss:Type="String">-</Data></Cell>' . "\n";
        foreach ($nutrientsToShow as $nutrient) {
            $totalValue = $nutrition[$nutrient['key']] ?? 0;
            $target = $targets[$nutrient['key']] ?? null;
            
            if ($target && $target > 0) {
                $percentage = ($totalValue / $target) * 100;
                echo '<Cell ss:StyleID="Percentage"><Data ss:Type="Number">' . number_format($percentage, 1, '.', '') . '</Data></Cell>' . "\n";
            } else {
                echo '<Cell ss:StyleID="Percentage"><Data ss:Type="String">-</Data></Cell>' . "\n";
            }
        }
        echo '</Row>' . "\n";
        
        echo '</Table>' . "\n";
        echo '</Worksheet>' . "\n";
        echo '</Workbook>' . "\n";
        exit;
        
    default:
        header('Location: view/' . $recipe_id);
        exit;
}
?>

