<?php
// API Base
header('Content-Type: application/json');
require_once '../config/config.php';
require_once '../includes/functions.php';

// CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Check API key
$api_key = $_SERVER['HTTP_X_API_KEY'] ?? $_GET['api_key'] ?? '';

if (empty($api_key)) {
    http_response_code(401);
    echo json_encode(['error' => 'API key required']);
    exit;
}

$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("SELECT id, username, role FROM users WHERE api_token = ? AND (api_token_expires_at IS NULL OR api_token_expires_at > NOW())");
$stmt->execute([$api_key]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid or expired API key']);
    exit;
}

// Get endpoint
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path = str_replace('/gizipro/api', '', $path);
$path_parts = array_filter(explode('/', $path));
$endpoint = implode('/', $path_parts);

// Route
switch ($endpoint) {
    case 'foods':
    case 'foods/search':
        include 'foods.php';
        break;
    case 'recipes/analyze':
        include 'recipes_analyze.php';
        break;
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint not found']);
        break;
}






