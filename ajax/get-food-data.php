<?php
/**
 * AJAX endpoint untuk mendapatkan data makanan berdasarkan ID
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$db = Database::getInstance()->getConnection();

$food_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($food_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid food ID'
    ]);
    exit;
}

// Get food data including yield_factor
$stmt = $db->prepare("SELECT id, name_id, name_en, yield_factor FROM foods WHERE id = ?");
$stmt->execute([$food_id]);
$food = $stmt->fetch();

if (!$food) {
    echo json_encode([
        'success' => false,
        'message' => 'Food not found'
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'food' => [
        'id' => $food['id'],
        'name_id' => $food['name_id'],
        'name_en' => $food['name_en'],
        'yield_factor' => isset($food['yield_factor']) && $food['yield_factor'] > 0 ? (float)$food['yield_factor'] : 1.0
    ]
]);









