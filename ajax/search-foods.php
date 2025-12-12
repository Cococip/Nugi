<?php
/**
 * AJAX endpoint untuk search makanan (untuk Select2)
 * Tidak memerlukan API key karena untuk internal use
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$db = Database::getInstance()->getConnection();

$search = isset($_GET['q']) ? sanitize($_GET['q']) : '';
$source_id = isset($_GET['source']) ? (int)$_GET['source'] : 0;

$where = [];
$params = [];

if (!empty($search)) {
    $where[] = "(f.name_id LIKE ? OR f.name_en LIKE ? OR f.food_code LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if ($source_id > 0) {
    $where[] = "f.food_source_id = ?";
    $params[] = $source_id;
}

$whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Get foods with pagination for Select2
// If no search term and page 1, show more items initially
$hasSearch = !empty($search);
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

if (!$hasSearch && $page == 1) {
    // Load more on first page when no search (for "Load All" feature)
    $limit = 500;
} else {
    $limit = 200; // Normal pagination
}
$offset = ($page - 1) * $limit;

// Build SQL
$sql = "SELECT f.id, f.food_code, f.name_id, f.name_en, fs.name as source_name, f.is_verified
        FROM foods f 
        LEFT JOIN food_sources fs ON f.food_source_id = fs.id
        $whereClause
        ORDER BY f.name_id
        LIMIT ? OFFSET ?";

// Prepare params for main query (includes limit and offset)
$queryParams = $params;
$queryParams[] = $limit;
$queryParams[] = $offset;

$stmt = $db->prepare($sql);
$stmt->execute($queryParams);
$foods = $stmt->fetchAll();

// Get total for pagination (without limit/offset)
$countSql = "SELECT COUNT(*) as total FROM foods f $whereClause";
$countStmt = $db->prepare($countSql);
if (!empty($params)) {
    $countStmt->execute($params);
} else {
    $countStmt->execute();
}
$total = $countStmt->fetch()['total'];

// Format for Select2
$results = [];
foreach ($foods as $food) {
    $name = $food['name_id'];
    if ($food['name_en']) {
        $name .= ' (' . $food['name_en'] . ')';
    }
    if ($food['source_name']) {
        $name .= ' [' . $food['source_name'] . ']';
    }
    if (!$food['is_verified']) {
        $name .= ' ⚠ Belum Terverifikasi';
    }
    
    $results[] = [
        'id' => $food['id'],
        'text' => $name,
        'food_code' => $food['food_code']
    ];
}

echo json_encode([
    'results' => $results,
    'pagination' => [
        'more' => ($page * $limit) < $total
    ]
]);

