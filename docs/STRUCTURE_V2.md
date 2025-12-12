# Struktur Folder Proyek - Versi 2 (Reorganized)

Dokumentasi struktur folder proyek Nutrition Analysis Pro yang telah diorganisir dengan lebih rapi untuk kemudahan maintenance.

## Struktur Folder Baru

```
NutriLabs/
├── admin/                    # Halaman admin
│   ├── food-requests.php
│   ├── import-foods.php
│   ├── nutrition-presets.php
│   ├── users.php
│   └── verify-foods.php
│
├── ajax/                     # Endpoint AJAX
│   ├── calculate-nutrition.php
│   ├── get-food-data.php
│   ├── get-who-lms-from-database.php
│   └── search-foods.php
│
├── api/                      # REST API endpoints
│   ├── documentation.php
│   ├── foods.php
│   ├── get_preset.php
│   └── index.php
│
├── assets/                   # Static assets
│   ├── css/                  # Stylesheet
│   │   ├── main.css         # Main design system (modern & compact)
│   │   ├── pregnancy-calculator.css
│   │   └── toddler-calculator.css
│   └── js/                   # JavaScript files
│       ├── adult-calculator.js
│       ├── child-adolescent-calculator.js
│       ├── pregnancy-calculator.js
│       └── toddler-calculator.js
│
├── clinical/                 # Fitur klinis
│   ├── analyze.php
│   └── index.php
│
├── config/                   # Konfigurasi aplikasi
│   ├── config.php            # App configuration & constants
│   └── database.php          # Database connection
│
├── data/                     # File data (Excel, CSV, TXT)
│   ├── DATA PERCENTIL DAN Z SCORE 5-19 TAHUN/
│   └── DATA PERCENTIL DAN Z SCORE BALITA 0-5 TAHUN/
│
├── database/                 # Database related files
│   ├── data/                 # Data files untuk database
│   ├── migrations/           # SQL migration files
│   │   ├── schema.sql
│   │   └── ... (file SQL lainnya)
│   ├── seeds/                # Script untuk seed data
│   │   └── ... (file PHP untuk import data)
│   └── nutrition_analysis_pro.sql
│
├── docs/                     # Dokumentasi
│   ├── INSTALL.md
│   ├── README.md
│   ├── STRUCTURE.md          # Dokumentasi struktur lama
│   ├── STRUCTURE_V2.md       # Dokumentasi struktur baru (ini)
│   ├── SUMMARY.md
│   └── USER_ISOLATION.md
│
├── exports/                  # Folder untuk file export
│
├── foods/                    # Halaman manajemen makanan
│   ├── create.php
│   ├── delete.php
│   ├── import.php
│   ├── index.php
│   ├── search.php
│   └── view.php
│
├── includes/                 # File include yang digunakan di banyak halaman
│   ├── auth.php              # Authentication class
│   ├── footer.php            # Footer template
│   ├── functions.php         # Helper functions
│   ├── header.php            # Header template
│   └── components/          # Reusable UI components (NEW)
│       ├── page-header.php  # Page header component
│       ├── alert-messages.php # Alert messages component
│       └── empty-state.php  # Empty state component
│
├── pages/                    # Halaman utama aplikasi
│   └── calculators/          # Halaman calculator
│       ├── adult-calculator.php
│       ├── child-adolescent-calculator.php
│       ├── pregnancy-calculator.php
│       └── toddler-calculator.php
│
├── recipes/                   # Halaman manajemen resep
│   ├── create.php
│   ├── edit.php
│   ├── export.php
│   ├── export_ingredients_detail.php
│   ├── index.php
│   ├── large-portion.php
│   ├── nutrition_analysis_detail.php
│   ├── nutrition_table.php
│   ├── nutrition_target_form.php
│   └── view.php
│
├── scripts/                  # Utility scripts (development/maintenance)
│   ├── setup_database.php
│   ├── setup_growth_reference_lms_table.php
│   └── ... (file utility lainnya)
│
├── index.php                  # Dashboard utama
├── login.php                  # Halaman login
├── logout.php                 # Logout handler
├── profile.php                # Halaman profil user
└── register.php               # Halaman registrasi (disabled)
```

## Perubahan Struktur

### ✅ Folder Baru: `includes/components/`

Folder ini berisi komponen UI yang dapat digunakan ulang di seluruh aplikasi:

- **`page-header.php`**: Komponen header halaman dengan icon, title, description, dan actions
- **`alert-messages.php`**: Komponen untuk menampilkan pesan sukses/error dari session
- **`empty-state.php`**: Komponen untuk menampilkan state kosong dengan icon dan pesan

### ✅ Design System

Semua halaman sekarang menggunakan design system yang konsisten:

- **Modern & Compact UI**: Spacing yang dioptimalkan, font size yang konsisten
- **Responsive Design**: Mobile-first approach dengan breakpoints yang jelas
- **Dark Mode Support**: Tema gelap dengan toggle
- **Consistent Components**: Semua halaman menggunakan komponen yang sama

## Best Practices

### 1. Menggunakan Komponen Reusable

**Sebelum:**
```php
<div class="page-header">
    <h2 class="mb-1">
        <i class="fas fa-database me-2"></i>Database Makanan
    </h2>
    <p class="text-muted mb-0">Cari dan kelola database makanan</p>
</div>
```

**Sesudah:**
```php
<?php
$page_description = 'Cari dan kelola database makanan';
$page_icon = 'fa-database';
include __DIR__ . '/../includes/components/page-header.php';
?>
```

### 2. Konsistensi Spacing

Gunakan spacing variables dari CSS:
- `mb-3` untuk margin bottom card
- `g-2` atau `g-3` untuk grid gap
- Komponen menggunakan spacing yang sama

### 3. Alert Messages

**Sebelum:**
```php
<?php if ($success): ?>
    <div class="alert alert-success">...</div>
<?php endif; ?>
```

**Sesudah:**
```php
<?php include __DIR__ . '/../includes/components/alert-messages.php'; ?>
```

### 4. Empty State

**Sebelum:**
```php
<div class="card">
    <div class="card-body text-center">
        <i class="fas fa-inbox"></i>
        <h5>Tidak ada data</h5>
    </div>
</div>
```

**Sesudah:**
```php
<?php
$empty_icon = 'fa-inbox';
$empty_title = 'Tidak ada data';
$empty_message = 'Belum ada data untuk ditampilkan.';
include __DIR__ . '/../includes/components/empty-state.php';
?>
```

## Maintenance Guidelines

1. **Jangan duplikasi kode**: Gunakan komponen yang sudah ada
2. **Konsistensi design**: Ikuti design system yang sudah ditetapkan
3. **Update komponen**: Jika perlu perubahan, update di satu tempat (komponen)
4. **Dokumentasi**: Update dokumentasi jika ada perubahan struktur

## File yang Sudah Diupdate

### ✅ Completed
- `includes/components/` - Komponen reusable dibuat
- `foods/index.php` - Menggunakan komponen baru
- `admin/users.php` - Menggunakan komponen baru
- `recipes/index.php` - Menggunakan komponen baru

### 🔄 In Progress
- Halaman admin lainnya
- Halaman foods lainnya
- Halaman recipes lainnya
- Halaman calculators
- Halaman clinical & profile

## Next Steps

1. Update semua halaman untuk menggunakan komponen reusable
2. Standardisasi form layouts
3. Buat komponen untuk pagination
4. Buat komponen untuk filter/search forms
5. Update dokumentasi API


