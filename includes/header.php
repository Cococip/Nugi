<?php
if (!isset($auth)) {
    require_once __DIR__ . '/auth.php';
}
$auth->requireLogin();
$current_user = $auth->getCurrentUser();

// Note: CSP header is set in config/config.php (early, before any output)
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-Security-Policy" content="default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://code.jquery.com https://cdnjs.cloudflare.com https://unpkg.com https://ajax.googleapis.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com; font-src 'self' data: https://cdnjs.cloudflare.com https://fonts.gstatic.com https://cdn.jsdelivr.net; img-src 'self' data: blob: https: http:; connect-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://code.jquery.com https://unpkg.com https://api.openweathermap.org; frame-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>Nutrition Analysis Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/main.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/animations.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark premium-navbar">
        <div class="navbar-container">
            <a class="navbar-brand premium-brand" href="<?php echo BASE_URL; ?>index.php">
                <div class="brand-logo-container">
                    <div class="logo-glow"></div>
                    <img src="<?php echo BASE_URL; ?>gambar/logo.png" alt="NutriLabs Logo" class="brand-logo-img" onerror="this.onerror=null; this.src='<?php echo BASE_URL; ?>gambar/icon.png';">
                </div>
                <div class="brand-content">
                    <h1 class="brand-main-title">NutriLabs</h1>
                    <p class="brand-tagline">Nutrition Analysis Pro</p>
                </div>
            </a>
            <button class="sidebar-toggle-btn action-btn d-none d-md-flex" id="sidebarToggle" aria-label="Toggle sidebar" title="Toggle Sidebar">
                <i class="fas fa-bars"></i>
            </button>
            <button class="navbar-toggler premium-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="toggler-line"></span>
                <span class="toggler-line"></span>
                <span class="toggler-line"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <style>
                    @media (max-width: 991px) {
                        .navbar-collapse {
                            background: rgba(255, 255, 255, 0.08);
                            backdrop-filter: blur(20px) saturate(180%);
                            border-radius: var(--border-radius);
                            margin-top: var(--spacing-md);
                            padding: var(--spacing-md);
                            border: 1px solid rgba(255, 255, 255, 0.15);
                            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
                        }
                        
                        .navbar-nav .nav-link {
                            margin: var(--spacing-xs) 0;
                            padding: var(--spacing-sm) var(--spacing-md);
                            border-radius: var(--border-radius-sm);
                        }
                        
                        .navbar-nav .nav-link i {
                            width: 24px;
                            text-align: center;
                        }
                    }
                </style>
                <ul class="navbar-nav me-auto d-lg-none">
                    <li class="nav-item">
                        <a class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'foods') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>foods/index.php">
                            <i class="fas fa-database"></i> Database Makanan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'recipes') !== false && strpos($_SERVER['PHP_SELF'], 'large-portion') === false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>recipes/index.php">
                            <i class="fas fa-book"></i> Analisis Resep
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'large-portion') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>recipes/large-portion.php">
                            <i class="fas fa-calculator"></i> Hitung Menu Besar
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'pregnancy-calculator') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pages/calculators/pregnancy-calculator.php">
                            <i class="fas fa-baby"></i> Kalkulator Gizi Ibu Hamil & Menyusui
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'toddler-calculator') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pages/calculators/toddler-calculator.php">
                            <i class="fas fa-child"></i> Kalkulator Status Gizi Balita
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'child-adolescent-calculator') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pages/calculators/child-adolescent-calculator.php">
                            <i class="fas fa-user-graduate"></i> Kalkulator Gizi Anak & Remaja (5-19 Tahun)
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'adult-calculator') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pages/calculators/adult-calculator.php">
                            <i class="fas fa-user"></i> Kalkulator Gizi Dewasa
                        </a>
                    </li>
                    <?php if ($current_user['role'] === 'admin'): ?>
                    <li class="nav-item mt-2"><hr class="dropdown-divider"></li>
                    <li class="nav-item">
                        <span class="nav-link disabled"><small class="text-muted">ADMIN</small></span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'admin/food-requests') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/food-requests.php">
                            <i class="fas fa-inbox"></i> Request Makanan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'admin/import-foods') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/import-foods.php">
                            <i class="fas fa-file-import"></i> Import Data Makanan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'admin/verify-foods') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/verify-foods.php">
                            <i class="fas fa-check-circle"></i> Verifikasi Makanan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'admin/users') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/users.php">
                            <i class="fas fa-users"></i> Manajemen User
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'admin/nutrition-presets') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/nutrition-presets.php">
                            <i class="fas fa-list-alt"></i> Preset Kebutuhan Gizi
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'api') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>api/documentation.php">
                            <i class="fas fa-code"></i> API Documentation
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
                <div class="navbar-actions">
                    <button class="action-btn theme-btn" id="themeToggle" aria-label="Toggle theme">
                        <i id="themeToggleIcon" class="fas fa-moon"></i>
                    </button>
                    <div class="user-menu-wrapper">
                        <a class="user-menu-trigger" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <div class="user-avatar-container">
                                <div class="avatar-ring"></div>
                                <img src="<?php echo BASE_URL; ?>gambar/icon.png" alt="User" class="user-avatar-img" onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="avatar-fallback" style="display: none;">
                                    <i class="fas fa-user"></i>
                                </div>
                            </div>
                            <div class="user-details">
                                <div class="user-name-text"><?php echo htmlspecialchars($current_user['full_name']); ?></div>
                                <div class="user-badge-container">
                                    <?php if ($current_user['role'] === 'admin'): ?>
                                        <span class="user-badge admin-badge">
                                            <i class="fas fa-crown"></i> Admin
                                        </span>
                                    <?php else: ?>
                                        <span class="user-badge">User</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <i class="fas fa-chevron-down chevron-icon"></i>
                        </a>
                        <ul class="dropdown-menu premium-dropdown">
                            <li><a class="dropdown-item premium-item" href="profile.php">
                                <i class="fas fa-user"></i>
                                <span>Profile</span>
                            </a></li>
                            <?php if ($current_user['role'] === 'admin'): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item premium-item" href="admin/dashboard.php">
                                    <i class="fas fa-tachometer-alt"></i>
                                    <span>Admin Panel</span>
                                </a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item premium-item logout-item" href="<?php echo BASE_URL; ?>logout.php">
                                <i class="fas fa-sign-out-alt"></i>
                                <span>Logout</span>
                            </a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- Horizontal Navigation Menu -->
    <div class="horizontal-nav-menu menu-hidden" id="horizontalNavMenu">
        <div class="horizontal-nav-container">
            <ul class="horizontal-nav-list">
                <?php if ($current_user['role'] === 'admin'): ?>
                <li class="horizontal-nav-item">
                    <a class="horizontal-nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>index.php">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <?php endif; ?>
                <li class="horizontal-nav-item">
                    <a class="horizontal-nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'foods') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>foods/index.php">
                        <i class="fas fa-database"></i>
                        <span>Database Makanan</span>
                    </a>
                </li>
                <li class="horizontal-nav-item">
                    <a class="horizontal-nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'recipes') !== false && strpos($_SERVER['PHP_SELF'], 'large-portion') === false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>recipes/index.php">
                        <i class="fas fa-book"></i>
                        <span>Analisis Resep</span>
                    </a>
                </li>
                <li class="horizontal-nav-item">
                    <a class="horizontal-nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'large-portion') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>recipes/large-portion.php">
                        <i class="fas fa-calculator"></i>
                        <span>Hitung Menu Besar</span>
                    </a>
                </li>
                <li class="horizontal-nav-item">
                    <a class="horizontal-nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'pregnancy-calculator') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pages/calculators/pregnancy-calculator.php">
                        <i class="fas fa-baby"></i>
                        <span>Kalkulator Ibu Hamil</span>
                    </a>
                </li>
                <li class="horizontal-nav-item">
                    <a class="horizontal-nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'toddler-calculator') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pages/calculators/toddler-calculator.php">
                        <i class="fas fa-child"></i>
                        <span>Kalkulator Balita</span>
                    </a>
                </li>
                <li class="horizontal-nav-item">
                    <a class="horizontal-nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'child-adolescent-calculator') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pages/calculators/child-adolescent-calculator.php">
                        <i class="fas fa-user-graduate"></i>
                        <span>Kalkulator Anak & Remaja</span>
                    </a>
                </li>
                <li class="horizontal-nav-item">
                    <a class="horizontal-nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'adult-calculator') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pages/calculators/adult-calculator.php">
                        <i class="fas fa-user"></i>
                        <span>Kalkulator Dewasa</span>
                    </a>
                </li>
                <?php if ($current_user['role'] === 'admin'): ?>
                <li class="horizontal-nav-item">
                    <?php
                    require_once __DIR__ . '/functions.php';
                    $db = Database::getInstance()->getConnection();
                    $pending_count = $db->query("SELECT COUNT(*) as count FROM food_requests WHERE status = 'pending'")->fetch()['count'];
                    $badge = $pending_count > 0 ? '<span class="badge bg-danger rounded-pill ms-2">' . $pending_count . '</span>' : '';
                    ?>
                    <a class="horizontal-nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'admin/food-requests') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/food-requests.php">
                        <i class="fas fa-inbox"></i>
                        <span>Request Makanan <?php echo $badge; ?></span>
                    </a>
                </li>
                <li class="horizontal-nav-item">
                    <a class="horizontal-nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'admin/import-foods') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/import-foods.php">
                        <i class="fas fa-file-import"></i>
                        <span>Import Data</span>
                    </a>
                </li>
                <li class="horizontal-nav-item">
                    <a class="horizontal-nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'admin/verify-foods') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/verify-foods.php">
                        <i class="fas fa-check-circle"></i>
                        <span>Verifikasi Makanan</span>
                    </a>
                </li>
                <li class="horizontal-nav-item">
                    <a class="horizontal-nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'admin/users') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/users.php">
                        <i class="fas fa-users"></i>
                        <span>Manajemen User</span>
                    </a>
                </li>
                <li class="horizontal-nav-item">
                    <a class="horizontal-nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'admin/nutrition-presets') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/nutrition-presets.php">
                        <i class="fas fa-list-alt"></i>
                        <span>Preset Gizi</span>
                    </a>
                </li>
                <li class="horizontal-nav-item">
                    <a class="horizontal-nav-link <?php echo (strpos($_SERVER['PHP_SELF'], 'api') !== false) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>api/documentation.php">
                        <i class="fas fa-code"></i>
                        <span>API Docs</span>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
    
    <div class="container-fluid main-wrapper">
        <div class="row g-0 main-row">
            <main class="col-12 main-content" id="mainContent">
