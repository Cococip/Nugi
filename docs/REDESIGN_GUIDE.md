# Panduan Redesign Halaman

Panduan untuk mengupdate semua halaman agar menggunakan design system dan komponen yang konsisten.

## Komponen yang Tersedia

### 1. Page Header Component
```php
<?php
$page_title = 'Judul Halaman';
$page_description = 'Deskripsi halaman';
$page_icon = 'fa-icon-name';
$page_badge = 'Badge Text'; // Optional
$page_badge_class = 'bg-primary'; // Optional
$page_actions = '<button>Action</button>'; // Optional
include __DIR__ . '/../includes/components/page-header.php';
?>
```

### 2. Alert Messages Component
```php
<?php
// Set messages in session or variables
$_SESSION['success'] = 'Pesan sukses';
$_SESSION['error'] = 'Pesan error';
include __DIR__ . '/../includes/components/alert-messages.php';
?>
```

### 3. Empty State Component
```php
<?php
$empty_icon = 'fa-inbox';
$empty_title = 'Tidak ada data';
$empty_message = 'Belum ada data untuk ditampilkan.';
$empty_action = '<a href="..." class="btn btn-primary">Tambah Data</a>'; // Optional
include __DIR__ . '/../includes/components/empty-state.php';
?>
```

## Template Standar Halaman

```php
<?php
$page_title = 'Judul Halaman';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

// Your logic here
$db = Database::getInstance()->getConnection();
// ... data fetching ...

// Page header
$page_description = 'Deskripsi halaman';
$page_icon = 'fa-icon';
include __DIR__ . '/../includes/components/page-header.php';

// Alert messages
include __DIR__ . '/../includes/components/alert-messages.php';
?>

<!-- Content -->
<div class="card mb-3">
    <div class="card-header">
        <i class="fas fa-icon me-2"></i>Section Title
    </div>
    <div class="card-body">
        <!-- Content here -->
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
```

## Spacing Guidelines

- **Card margin**: `mb-3` (bukan `mb-4`)
- **Grid gap**: `g-2` atau `g-3` (bukan `g-4`)
- **Section spacing**: Gunakan `mb-3` untuk spacing antar section
- **Page header**: Sudah include spacing, tidak perlu tambahan margin

## Checklist Update Halaman

- [ ] Ganti page header dengan komponen
- [ ] Ganti alert messages dengan komponen
- [ ] Ganti empty state dengan komponen (jika ada)
- [ ] Update spacing (`mb-4` → `mb-3`, `g-4` → `g-3`)
- [ ] Pastikan card menggunakan class `card` standar
- [ ] Pastikan button menggunakan class standar
- [ ] Test responsive di mobile
- [ ] Test dark mode

## Halaman yang Perlu Diupdate

### Admin Pages
- [x] `admin/users.php`
- [ ] `admin/food-requests.php`
- [ ] `admin/import-foods.php`
- [ ] `admin/nutrition-presets.php`
- [ ] `admin/verify-foods.php`

### Foods Pages
- [x] `foods/index.php`
- [ ] `foods/create.php`
- [ ] `foods/view.php`
- [ ] `foods/search.php`
- [ ] `foods/import.php`
- [ ] `foods/delete.php`

### Recipes Pages
- [x] `recipes/index.php`
- [ ] `recipes/create.php`
- [ ] `recipes/view.php`
- [ ] `recipes/edit.php`
- [ ] `recipes/large-portion.php`
- [ ] `recipes/export.php`
- [ ] `recipes/nutrition_analysis_detail.php`
- [ ] `recipes/nutrition_table.php`
- [ ] `recipes/nutrition_target_form.php`
- [ ] `recipes/export_ingredients_detail.php`

### Calculator Pages
- [ ] `pages/calculators/adult-calculator.php`
- [ ] `pages/calculators/child-adolescent-calculator.php`
- [ ] `pages/calculators/pregnancy-calculator.php`
- [ ] `pages/calculators/toddler-calculator.php`

### Other Pages
- [ ] `profile.php`
- [ ] `clinical/index.php`
- [ ] `clinical/analyze.php`
- [ ] `api/documentation.php`

## Notes

- Semua halaman harus konsisten dengan design system
- Gunakan komponen yang sudah ada, jangan duplikasi kode
- Test di berbagai ukuran layar
- Pastikan dark mode bekerja dengan baik


