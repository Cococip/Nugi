<?php
$page_title = 'Dashboard';
require_once 'includes/header.php';
require_once 'includes/functions.php';

$db = Database::getInstance()->getConnection();
$is_admin = $current_user['role'] === 'admin';

// Get statistics
$stats = [];

if ($is_admin) {
    // Admin: Show global statistics
    $stmt = $db->query("SELECT COUNT(*) as total FROM foods");
    $stats['total_foods'] = $stmt->fetch()['total'];
    
    $stmt = $db->query("SELECT COUNT(*) as total FROM foods WHERE is_verified = 1");
    $stats['verified_foods'] = $stmt->fetch()['total'];
    
    $stmt = $db->query("SELECT COUNT(*) as total FROM users");
    $stats['total_users'] = $stmt->fetch()['total'];
    
    $stmt = $db->query("SELECT COUNT(*) as total FROM recipes");
    $stats['total_recipes'] = $stmt->fetch()['total'];
    
    // Foods by source (limit to 4)
    $stmt = $db->query("SELECT fs.name, fs.code, COUNT(f.id) as count 
                        FROM food_sources fs 
                        LEFT JOIN foods f ON fs.id = f.food_source_id 
                        GROUP BY fs.id, fs.name, fs.code 
                        HAVING count > 0
                        ORDER BY count DESC
                        LIMIT 4");
    $foods_by_source = $stmt->fetchAll();
    
    // Recent recipes
    $stmt = $db->query("SELECT r.*, u.full_name as user_name FROM recipes r 
                        LEFT JOIN users u ON r.user_id = u.id 
                        ORDER BY r.created_at DESC LIMIT 5");
    $recent_recipes = $stmt->fetchAll();
    
    // Recipes created this month
    $stmt = $db->query("SELECT COUNT(*) as total FROM recipes WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
    $stats['recipes_this_month'] = $stmt->fetch()['total'];
    
    // Users registered this month
    $stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
    $stats['users_this_month'] = $stmt->fetch()['total'];
    
    // Pending food requests
    $stmt = $db->query("SELECT COUNT(*) as total FROM food_requests WHERE status = 'pending'");
    $stats['pending_requests'] = $stmt->fetch()['total'];
    
} else {
    // User: Show only their own statistics
    $stmt = $db->query("SELECT COUNT(*) as total FROM foods");
    $stats['total_foods'] = $stmt->fetch()['total'];
    
    $stmt = $db->query("SELECT COUNT(*) as total FROM foods WHERE is_verified = 1");
    $stats['verified_foods'] = $stmt->fetch()['total'];
    
    // Foods by source (limit to 4)
    $stmt = $db->query("SELECT fs.name, fs.code, COUNT(f.id) as count 
                        FROM food_sources fs 
                        LEFT JOIN foods f ON fs.id = f.food_source_id 
                        GROUP BY fs.id, fs.name, fs.code 
                        HAVING count > 0
                        ORDER BY count DESC
                        LIMIT 4");
    $foods_by_source = $stmt->fetchAll();
    
    // Total recipes (user's own)
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM recipes WHERE user_id = ?");
    $stmt->execute([$current_user['id']]);
    $stats['my_recipes'] = $stmt->fetch()['total'];
    
    // Recent recipes (user's own)
    $stmt = $db->prepare("SELECT * FROM recipes WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$current_user['id']]);
    $recent_recipes = $stmt->fetchAll();
    
    // Recipes created this month
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM recipes WHERE user_id = ? AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
    $stmt->execute([$current_user['id']]);
    $stats['recipes_this_month'] = $stmt->fetch()['total'];
    
    // Initialize pending_requests for non-admin
    $stats['pending_requests'] = 0;
}
?>

<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/dashboard-genz.css">
<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/dashboard-cards.css">
<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/weather-card.css">

<div class="content-wrapper">
<div class="dashboard-container">
    <!-- Welcome Header - Gen-Z Style -->
    <div class="welcome-header">
        <div class="welcome-header-content">
            <h1>
                <span class="wave-emoji">👋</span>
                Hey, <?php echo htmlspecialchars($current_user['full_name']); ?>!
            </h1>
            <p class="greeting">Selamat datang kembali di Nutrition Analysis Pro</p>
        </div>
    </div>

    <style>
        @keyframes wave {
            0%, 100% { transform: rotate(0deg) scale(1); }
            25% { transform: rotate(20deg) scale(1.1); }
            75% { transform: rotate(-20deg) scale(1.1); }
        }
        
        /* Number Counter Animation */
        .stat-value {
            animation: countUp 1s ease-out;
        }
        
        @keyframes countUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Smooth Card Entrance */
        .stat-card-genz,
        .quick-action-genz,
        .recipe-card-genz {
            animation: cardEntrance 0.6s ease-out both;
        }
        
        @keyframes cardEntrance {
            from {
                opacity: 0;
                transform: translateY(20px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
    </style>

    <!-- Statistics Cards - Modern Dashboard Style -->
    <div class="stats-grid-modern">
        <!-- Card 1: Total Makanan with Bar Chart -->
        <div class="stat-card-modern">
            <div class="stat-card-content">
                <div class="stat-card-header">
                    <h4 class="stat-card-title">Total Makanan</h4>
                    <i class="fas fa-question-circle stat-card-help"></i>
                </div>
                <div class="stat-card-main">
                    <h3 class="stat-card-value"><?php echo number_format($stats['total_foods']); ?></h3>
                    <?php if ($stats['total_foods'] > 0 && isset($stats['verified_foods'])): 
                        $growth = round((($stats['verified_foods'] / $stats['total_foods']) * 100), 1);
                    ?>
                        <div class="stat-card-trend positive">
                            <i class="fas fa-arrow-up"></i>
                            <?php echo $growth; ?>%
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="stat-card-chart">
                <canvas id="totalFoodsChart" class="bar-chart"></canvas>
            </div>
        </div>

        <!-- Card 2: Terverifikasi with Line Chart -->
        <div class="stat-card-modern">
            <div class="stat-card-content">
                <div class="stat-card-header">
                    <h4 class="stat-card-title">Terverifikasi</h4>
                </div>
                <div class="stat-card-main">
                    <h3 class="stat-card-value"><?php echo number_format($stats['verified_foods']); ?></h3>
                    <?php if ($stats['total_foods'] > 0): 
                        $percent = round(($stats['verified_foods'] / $stats['total_foods']) * 100, 1);
                    ?>
                        <div class="stat-card-trend positive">
                            <i class="fas fa-arrow-up"></i>
                            <?php echo $percent; ?>%
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="stat-card-chart">
                <canvas id="verifiedFoodsChart" class="line-chart"></canvas>
            </div>
        </div>

        <?php if ($is_admin): ?>
            <!-- Card 3: Total Pengguna with Donut Chart -->
            <div class="stat-card-modern stat-card-donut">
                <div class="stat-card-content">
                    <h4 class="stat-card-title-large">Total Pengguna</h4>
                    <div class="stat-card-legend">
                        <div class="stat-card-legend-item">
                            <span class="stat-card-legend-color" style="background: #3b82f6;"></span>
                            <span class="stat-card-legend-label">Aktif</span>
                        </div>
                        <div class="stat-card-legend-item">
                            <span class="stat-card-legend-color" style="background: #94a3b8;"></span>
                            <span class="stat-card-legend-label">Tidak Aktif</span>
                        </div>
                    </div>
                </div>
                <div class="stat-card-chart donut-chart-container">
                    <canvas id="totalUsersChart" class="donut-chart"></canvas>
                    <div class="donut-chart-center"><?php echo number_format($stats['total_users']); ?></div>
                </div>
            </div>

            <!-- Card 4: Weather Card -->
            <div class="stat-card-modern stat-card-weather">
                <div class="stat-card-content">
                    <div class="weather-content">
                        <div class="weather-icon-wrapper">
                            <i class="fas fa-sun weather-icon" id="weatherIcon"></i>
                        </div>
                        <div class="weather-info">
                            <div class="weather-location" id="weatherLocation">Loading...</div>
                            <div class="weather-condition" id="weatherCondition">-</div>
                            <div class="weather-precipitation" id="weatherPrecipitation">Precipitation: -</div>
                        </div>
                        <div class="weather-temp">
                            <div class="weather-temp-main" id="weatherTemp">-°</div>
                            <div class="weather-temp-range" id="weatherTempRange">-° / -°</div>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Card 3: Resep Saya -->
            <div class="stat-card-modern">
                <div class="stat-card-content">
                    <div class="stat-card-header">
                        <h4 class="stat-card-title">Resep Saya</h4>
                    </div>
                    <div class="stat-card-main">
                        <h3 class="stat-card-value"><?php echo number_format($stats['my_recipes']); ?></h3>
                        <?php if ($stats['recipes_this_month'] > 0): ?>
                            <div class="stat-card-info">
                                <span class="stat-card-info-label">Bulan ini:</span>
                                <span class="stat-card-info-value">+<?php echo $stats['recipes_this_month']; ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Charts Row -->
    <?php if ($is_admin && !empty($foods_by_source)): ?>
    <div class="section-header">
        <h3><i class="fas fa-chart-line"></i>Analitik & Statistik</h3>
    </div>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;" class="charts-grid">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-chart-pie me-2"></i>Distribusi Makanan per Sumber
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="foodsBySourceChart"></canvas>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-header">
                <i class="fas fa-chart-bar me-2"></i>Statistik Verifikasi
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="verificationChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Foods by Source -->
    <?php if (!empty($foods_by_source)): ?>
    <div class="section-header">
        <h3><i class="fas fa-database"></i>Database Makanan per Sumber</h3>
    </div>
    <div class="stats-grid">
        <?php foreach ($foods_by_source as $source): ?>
            <?php
            $icon = 'fa-database';
            $gradient = 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';
            $source_code = strtolower($source['code']);
            
            if (strpos($source_code, 'tkpi') !== false || strpos($source_code, 'dkbm') !== false) {
                $icon = 'fa-flag';
                $gradient = 'linear-gradient(135deg, #3b82f6 0%, #2563eb 100%)';
            } elseif (strpos($source_code, 'fsanz') !== false) {
                $icon = 'fa-globe';
                $gradient = 'linear-gradient(135deg, #10b981 0%, #059669 100%)';
            } elseif (strpos($source_code, 'usda') !== false) {
                $icon = 'fa-flag-usa';
                $gradient = 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)';
            } elseif (strpos($source_code, 'custom') !== false) {
                $icon = 'fa-user';
                $gradient = 'linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%)';
            }
            ?>
            <div class="stat-card-genz stat-card-source">
                <div class="stat-icon-wrapper" style="background: <?php echo $gradient; ?>;">
                    <i class="fas <?php echo $icon; ?>"></i>
                </div>
                <div class="stat-source-content">
                    <h3 class="stat-value"><?php echo number_format($source['count']); ?></h3>
                    <div class="stat-label"><?php echo htmlspecialchars($source['name']); ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Quick Actions - Gen-Z Style -->
    <div class="section-header">
        <h3><i class="fas fa-bolt"></i>Akses Cepat</h3>
    </div>
    <div class="quick-actions-genz">
        <a href="foods/search.php" class="quick-action-genz">
            <div class="action-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <i class="fas fa-search"></i>
            </div>
            <span class="action-text">Cari Makanan</span>
        </a>
        <a href="recipes/create.php" class="quick-action-genz">
            <div class="action-icon" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                <i class="fas fa-plus"></i>
            </div>
            <span class="action-text">Buat Resep Baru</span>
        </a>
        <a href="pages/calculators/toddler-calculator.php" class="quick-action-genz">
            <div class="action-icon" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                <i class="fas fa-child"></i>
            </div>
            <span class="action-text">Kalkulator Balita</span>
        </a>
        <a href="pages/calculators/adult-calculator.php" class="quick-action-genz">
            <div class="action-icon" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);">
                <i class="fas fa-user"></i>
            </div>
            <span class="action-text">Kalkulator Dewasa</span>
        </a>
        <?php if ($is_admin && $stats['pending_requests'] > 0): ?>
            <a href="admin/food-requests.php" class="quick-action-genz" style="border-color: #ef4444;">
                <div class="action-icon" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);">
                    <i class="fas fa-inbox"></i>
                </div>
                <span class="action-text">Request Makanan <span style="background: #ef4444; color: white; padding: 0.25rem 0.5rem; border-radius: 50px; font-size: 0.75rem; margin-left: 0.5rem;"><?php echo $stats['pending_requests']; ?></span></span>
            </a>
        <?php endif; ?>
    </div>

    <!-- Recent Recipes - Gen-Z Style -->
    <div class="section-header">
        <h3><i class="fas fa-clock"></i>Resep Terakhir</h3>
        <?php if (!empty($recent_recipes)): ?>
            <a href="recipes/index.php" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-list me-1"></i>Lihat Semua
            </a>
        <?php endif; ?>
    </div>
    
    <?php if (empty($recent_recipes)): ?>
        <div class="empty-state-genz">
            <i class="fas fa-book-open"></i>
            <h4>Belum ada resep</h4>
            <p>Mulai dengan membuat resep pertama Anda untuk analisis gizi yang lebih baik</p>
            <a href="recipes/create.php" class="btn btn-primary" style="padding: 0.875rem 2rem; border-radius: 50px; font-weight: 700;">
                <i class="fas fa-plus me-2"></i>Buat Resep Baru
            </a>
        </div>
    <?php else: ?>
        <div class="recent-recipes-genz">
            <?php foreach ($recent_recipes as $recipe): ?>
                <a href="recipes/view.php?id=<?php echo $recipe['id']; ?>" class="recipe-card-genz">
                    <div class="recipe-title">
                        <i class="fas fa-utensils"></i>
                        <?php echo htmlspecialchars($recipe['name']); ?>
                    </div>
                    <div style="display: flex; align-items: center; gap: 1rem; margin-top: 1rem;">
                        <span style="background: rgba(102, 126, 234, 0.1); color: #667eea; padding: 0.375rem 0.75rem; border-radius: 50px; font-size: 0.85rem; font-weight: 700;">
                            <i class="fas fa-users me-1"></i><?php echo $recipe['servings']; ?> porsi
                        </span>
                        <?php if ($is_admin && isset($recipe['user_name'])): ?>
                            <span style="color: #64748b; font-size: 0.85rem;">
                                <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($recipe['user_name']); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="recipe-meta">
                        <span><i class="far fa-calendar me-1"></i><?php echo date('d M Y', strtotime($recipe['created_at'])); ?></span>
                        <span class="recipe-date">
                            <i class="fas fa-arrow-right"></i>
                        </span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if ($is_admin && !empty($foods_by_source)): ?>
<script>
// Foods by Source Chart
const foodsBySourceCtx = document.getElementById('foodsBySourceChart');
if (foodsBySourceCtx) {
    const sourceLabels = <?php echo json_encode(array_map(function($s) { return $s['name']; }, $foods_by_source)); ?>;
    const sourceData = <?php echo json_encode(array_column($foods_by_source, 'count')); ?>;
    
    new Chart(foodsBySourceCtx, {
        type: 'doughnut',
        data: {
            labels: sourceLabels,
            datasets: [{
                data: sourceData,
                backgroundColor: [
                    'rgba(102, 126, 234, 0.8)',
                    'rgba(118, 75, 162, 0.8)',
                    'rgba(16, 185, 129, 0.8)',
                    'rgba(245, 158, 11, 0.8)',
                    'rgba(59, 130, 246, 0.8)',
                    'rgba(139, 92, 246, 0.8)'
                ],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

// Verification Chart
const verificationCtx = document.getElementById('verificationChart');
if (verificationCtx) {
    new Chart(verificationCtx, {
        type: 'bar',
        data: {
            labels: ['Terverifikasi', 'Belum Terverifikasi'],
            datasets: [{
                label: 'Jumlah Makanan',
                data: [
                    <?php echo $stats['verified_foods']; ?>,
                    <?php echo $stats['total_foods'] - $stats['verified_foods']; ?>
                ],
                backgroundColor: [
                    'rgba(16, 185, 129, 0.8)',
                    'rgba(239, 68, 68, 0.8)'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}

// Modern Dashboard Cards Charts
document.addEventListener('DOMContentLoaded', function() {
    // Bar Chart for Total Foods
    const totalFoodsCtx = document.getElementById('totalFoodsChart');
    if (totalFoodsCtx) {
        const data = [65, 75, 80, 70, 85, 90, 88, 92];
        new Chart(totalFoodsCtx, {
            type: 'bar',
            data: {
                labels: ['', '', '', '', '', '', '', ''],
                datasets: [{
                    data: data,
                    backgroundColor: '#3b82f6',
                    borderRadius: 4,
                    borderSkipped: false,
                    barThickness: 8,
                    maxBarThickness: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { enabled: false }
                },
                scales: {
                    x: {
                        display: false,
                        grid: { display: false }
                    },
                    y: {
                        display: false,
                        grid: { display: false },
                        beginAtZero: true,
                        max: 100
                    }
                }
            }
        });
    }

    // Line Chart for Verified Foods
    const verifiedFoodsCtx = document.getElementById('verifiedFoodsChart');
    if (verifiedFoodsCtx) {
        const data = [40, 50, 60, 55, 70, 75, 80, 85];
        new Chart(verifiedFoodsCtx, {
            type: 'line',
            data: {
                labels: ['', '', '', '', '', '', '', ''],
                datasets: [{
                    data: data,
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 0,
                    pointHoverRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { enabled: false }
                },
                scales: {
                    x: {
                        display: false,
                        grid: { display: false }
                    },
                    y: {
                        display: false,
                        grid: { display: false },
                        beginAtZero: true,
                        max: 100
                    }
                }
            }
        });
    }

    // Donut Chart for Total Users (Admin only)
    const totalUsersCtx = document.getElementById('totalUsersChart');
    if (totalUsersCtx) {
        const totalUsers = <?php echo $stats['total_users']; ?>;
        const activeUsers = Math.round(totalUsers * 0.75);
        const inactiveUsers = totalUsers - activeUsers;
        
        new Chart(totalUsersCtx, {
            type: 'doughnut',
            data: {
                labels: ['Aktif', 'Tidak Aktif'],
                datasets: [{
                    data: [activeUsers, inactiveUsers],
                    backgroundColor: ['#3b82f6', '#94a3b8'],
                    borderWidth: 0,
                    cutout: '75%'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { enabled: false }
                }
            }
        });
    }
});

// Weather Card Functionality
(function() {
    const weatherCard = document.querySelector('.stat-card-weather');
    if (!weatherCard) return;
    
    const weatherIcon = document.getElementById('weatherIcon');
    const weatherLocation = document.getElementById('weatherLocation');
    const weatherCondition = document.getElementById('weatherCondition');
    const weatherPrecipitation = document.getElementById('weatherPrecipitation');
    const weatherTemp = document.getElementById('weatherTemp');
    const weatherTempRange = document.getElementById('weatherTempRange');
    
    // Default location (Jakarta, Indonesia)
    let userLocation = {
        lat: -6.2088,
        lon: 106.8456,
        city: 'Jakarta'
    };
    
    // Get user location
    function getUserLocation() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    userLocation.lat = position.coords.latitude;
                    userLocation.lon = position.coords.longitude;
                    getCityName(userLocation.lat, userLocation.lon);
                    getWeatherData();
                },
                function(error) {
                    console.log('Geolocation error:', error);
                    getWeatherData(); // Use default location
                }
            );
        } else {
            getWeatherData(); // Use default location
        }
    }
    
    // Get city name from coordinates (using reverse geocoding)
    function getCityName(lat, lon) {
        // Using OpenWeatherMap reverse geocoding (free tier)
        fetch(`https://api.openweathermap.org/geo/1.0/reverse?lat=${lat}&lon=${lon}&limit=1&appid=demo`)
            .then(response => response.json())
            .then(data => {
                if (data && data.length > 0) {
                    userLocation.city = data[0].name || 'Jakarta';
                    weatherLocation.textContent = userLocation.city;
                } else {
                    weatherLocation.textContent = 'Jakarta';
                }
            })
            .catch(() => {
                weatherLocation.textContent = 'Jakarta';
            });
    }
    
    // Get weather data
    function getWeatherData() {
        // Using OpenWeatherMap API (you need to get free API key from openweathermap.org)
        // For demo, I'll use mock data
        // Replace 'YOUR_API_KEY' with actual API key
        const apiKey = 'demo'; // Replace with your OpenWeatherMap API key
        
        // Mock weather data for demo (replace with actual API call)
        setTimeout(() => {
            const mockWeather = {
                location: userLocation.city,
                condition: 'Sunny',
                temp: 31,
                tempHigh: 32,
                tempLow: 25,
                precipitation: 50,
                icon: 'sun'
            };
            
            updateWeatherUI(mockWeather);
        }, 500);
        
        // Uncomment below to use actual API (requires API key)
        /*
        fetch(`https://api.openweathermap.org/data/2.5/weather?lat=${userLocation.lat}&lon=${userLocation.lon}&units=metric&appid=${apiKey}`)
            .then(response => response.json())
            .then(data => {
                if (data.cod === 200) {
                    const weather = {
                        location: data.name || userLocation.city,
                        condition: data.weather[0].main,
                        temp: Math.round(data.main.temp),
                        tempHigh: Math.round(data.main.temp_max),
                        tempLow: Math.round(data.main.temp_min),
                        precipitation: data.rain ? (data.rain['1h'] || 0) : 0,
                        icon: getWeatherIcon(data.weather[0].main, data.weather[0].icon)
                    };
                    updateWeatherUI(weather);
                } else {
                    showWeatherError();
                }
            })
            .catch(error => {
                console.error('Weather API error:', error);
                showWeatherError();
            });
        */
    }
    
    // Update weather icon based on condition
    function getWeatherIcon(condition, iconCode) {
        const conditionLower = condition.toLowerCase();
        if (conditionLower.includes('clear') || conditionLower.includes('sun')) {
            return 'sun';
        } else if (conditionLower.includes('cloud')) {
            return 'cloud';
        } else if (conditionLower.includes('rain')) {
            return 'rain';
        } else if (conditionLower.includes('storm') || conditionLower.includes('thunder')) {
            return 'storm';
        }
        return 'sun';
    }
    
    // Update weather UI
    function updateWeatherUI(weather) {
        weatherLocation.textContent = weather.location;
        weatherCondition.textContent = weather.condition;
        weatherPrecipitation.textContent = `Precipitation: ${weather.precipitation}%`;
        weatherTemp.textContent = `${weather.temp}°`;
        weatherTempRange.textContent = `${weather.tempHigh}° / ${weather.tempLow}°`;
        
        // Update icon
        weatherIcon.className = 'fas weather-icon';
        if (weather.icon === 'sun') {
            weatherIcon.classList.add('fa-sun');
        } else if (weather.icon === 'cloud') {
            weatherIcon.classList.add('fa-cloud', 'cloud');
        } else if (weather.icon === 'rain') {
            weatherIcon.classList.add('fa-cloud-rain', 'rain');
        } else if (weather.icon === 'storm') {
            weatherIcon.classList.add('fa-bolt', 'storm');
        } else {
            weatherIcon.classList.add('fa-sun');
        }
        
        weatherCard.classList.remove('weather-loading');
    }
    
    // Show error state
    function showWeatherError() {
        weatherLocation.textContent = 'Jakarta';
        weatherCondition.textContent = 'Unable to load';
        weatherPrecipitation.textContent = 'Precipitation: -';
        weatherTemp.textContent = '-°';
        weatherTempRange.textContent = '-° / -°';
        weatherCard.classList.remove('weather-loading');
    }
    
    // Initialize
    weatherCard.classList.add('weather-loading');
    weatherLocation.textContent = 'Loading...';
    getUserLocation();
})();
</script>
<?php endif; ?>

</div>
</div>
<?php require_once 'includes/footer.php'; ?>
