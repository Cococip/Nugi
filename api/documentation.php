<?php
$page_title = 'API Documentation';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

// Hanya admin yang bisa akses
$auth->requireAdmin();

// Generate API key for user if not exists
$db = Database::getInstance()->getConnection();
$user_api_token = '';

$stmt = $db->prepare("SELECT api_token FROM users WHERE id = ?");
$stmt->execute([$current_user['id']]);
$user_data = $stmt->fetch();

if (!$user_data || empty($user_data['api_token'])) {
    // Generate new API key
    $api_token = bin2hex(random_bytes(32));
    $updateStmt = $db->prepare("UPDATE users SET api_token = ? WHERE id = ?");
    $updateStmt->execute([$api_token, $current_user['id']]);
    $user_api_token = $api_token;
} else {
    $user_api_token = $user_data['api_token'];
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="mb-0"><i class="fas fa-code me-2"></i>API Documentation</h2>
        <p class="text-muted">Dokumentasi lengkap untuk integrasi API</p>
    </div>
</div>

<!-- API Key -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <i class="fas fa-key me-2"></i>API Key Anda
    </div>
    <div class="card-body">
        <div class="input-group">
            <input type="text" class="form-control" id="apiKey" value="<?php echo $user_api_token; ?>" readonly>
            <button class="btn btn-secondary" onclick="copyApiKey()">
                <i class="fas fa-copy me-1"></i>Copy
            </button>
        </div>
        <small class="text-muted mt-2 d-block">
            <i class="fas fa-info-circle me-1"></i>Gunakan API key ini untuk autentikasi semua request API
        </small>
    </div>
</div>

<!-- Base URL -->
<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-globe me-2"></i>Base URL
    </div>
    <div class="card-body">
        <code><?php echo BASE_URL; ?>api/</code>
    </div>
</div>

<!-- Authentication -->
<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-shield-alt me-2"></i>Autentikasi
    </div>
    <div class="card-body">
        <p>Semua request API memerlukan API key. Kirim API key melalui:</p>
        <ul>
            <li><strong>Header:</strong> <code>X-API-Key: your_api_key</code></li>
            <li><strong>Query Parameter:</strong> <code>?api_key=your_api_key</code></li>
        </ul>
    </div>
</div>

<!-- Endpoints -->
<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-list me-2"></i>Endpoints
    </div>
    <div class="card-body">
        <h5>1. Cari Makanan</h5>
        <pre><code>GET /api/foods/search?q=search_term&amp;api_key=YOUR_API_KEY</code></pre>
        <p><strong>Response:</strong></p>
        <pre><code>{
  "success": true,
  "data": [
    {
      "id": 1,
      "food_code": "DKBM-001",
      "name_id": "Nasi Putih",
      "energy_kcal": 130,
      "protein_g": 2.8,
      ...
    }
  ]
}</code></pre>
        
        <hr>
        
        <h5>2. Analisis Resep</h5>
        <pre><code>POST /api/recipes/analyze
Headers: X-API-Key: YOUR_API_KEY
Content-Type: application/json

{
  "name": "Nasi Goreng",
  "servings": 2,
  "ingredients": [
    {
      "food_id": 1,
      "amount_g": 200
    }
  ]
}</code></pre>
        
        <hr></code></pre>
    </div>
</div>

<!-- Rate Limiting -->
<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-tachometer-alt me-2"></i>Rate Limiting
    </div>
    <div class="card-body">
        <p>Rate limit: <strong><?php echo API_RATE_LIMIT; ?> requests per hour</strong> per API key</p>
        <p>Jika melebihi limit, response akan mengembalikan status code <code>429 Too Many Requests</code></p>
    </div>
</div>

<!-- Examples -->
<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-code me-2"></i>Contoh Kode
    </div>
    <div class="card-body">
        <h6>JavaScript (Fetch API):</h6>
        <pre><code>fetch('<?php echo BASE_URL; ?>api/foods/search?q=nasi&api_key=<?php echo $user_api_token; ?>')
  .then(response => response.json())
  .then(data => console.log(data));</code></pre>
        
        <h6 class="mt-3">cURL:</h6>
        <pre><code>curl -X GET "<?php echo BASE_URL; ?>api/foods/search?q=nasi&api_key=<?php echo $user_api_token; ?>"</code></pre>
        
        <h6 class="mt-3">PHP:</h6>
        <pre><code>$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, '<?php echo BASE_URL; ?>api/foods/search?q=nasi&api_key=<?php echo $user_api_token; ?>');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);
$data = json_decode($response, true);</code></pre>
    </div>
</div>

<script>
function copyApiKey() {
    const apiKeyInput = document.getElementById('apiKey');
    apiKeyInput.select();
    document.execCommand('copy');
    alert('API Key berhasil disalin!');
}
</script>

<?php require_once '../includes/footer.php'; ?>

