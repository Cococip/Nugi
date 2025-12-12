<?php
// API: Foods Search
require_once '../config/config.php';

$query = $_GET['q'] ?? '';
$limit = min((int)($_GET['limit'] ?? 20), 100);

$db = Database::getInstance()->getConnection();

if (empty($query)) {
    http_response_code(400);
    echo json_encode(['error' => 'Query parameter "q" is required']);
    exit;
}

$search = "%$query%";
$stmt = $db->prepare("
    SELECT id, food_code, name_id, name_en, energy_kcal, protein_g, fat_g, carbohydrate_g,
           fiber_g, sugar_g, is_verified
    FROM foods
    WHERE (name_id LIKE ? OR name_en LIKE ? OR food_code LIKE ?)
    AND is_verified = 1
    LIMIT ?
");
$stmt->execute([$search, $search, $search, $limit]);
$foods = $stmt->fetchAll();

echo json_encode([
    'success' => true,
    'count' => count($foods),
    'data' => $foods
]);











