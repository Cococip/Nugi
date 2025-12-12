# Struktur Folder Proyek

Dokumentasi struktur folder proyek Nutrition Analysis Pro yang telah diorganisir dengan rapi.

## Struktur Folder

```
gizipro/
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
│   │   ├── main.css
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
│   ├── config.php
│   └── database.php
│
├── data/                     # File data (txt, csv, dll)
│   ├── wfa-boys-zscore-expanded-tables.txt
│   └── wfa-girls-zscore-expanded-tables.txt
│
├── database/                 # Database related files
│   ├── data/                 # Data files untuk database
│   ├── migrations/           # SQL migration files
│   │   ├── schema.sql
│   │   ├── add_age_days_column.sql
│   │   ├── add_food_requests_table.sql
│   │   ├── add_growth_reference_lms_table.sql
│   │   └── ... (file SQL lainnya)
│   └── seeds/                # Script untuk seed data
│       ├── import_wfa_lms_from_txt.php
│       └── insert_who_bmi_lms_data.php
│
├── docs/                     # Dokumentasi
│   ├── INSTALL.md
│   ├── README.md
│   ├── SUMMARY.md
│   ├── STRUCTURE.md          # File ini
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
│   ├── auth.php
│   ├── footer.php
│   ├── functions.php
│   └── header.php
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
├── scripts/                  # Utility scripts
│   ├── setup_database.php
│   ├── setup_growth_reference_lms_table.php
│   └── verify_import.php
│
├── index.php                  # Dashboard utama
├── login.php                  # Halaman login
├── logout.php                 # Logout handler
├── profile.php                # Halaman profil user
└── register.php               # Halaman registrasi
```

## Keterangan Folder

### `/pages/calculators/`
Semua halaman calculator dipindahkan ke folder ini untuk organisasi yang lebih baik.

### `/data/`
File data mentah seperti file .txt untuk import data WHO LMS.

### `/database/migrations/`
Semua file SQL untuk migration database. File-file ini digunakan untuk membuat dan mengupdate struktur database.

### `/database/seeds/`
Script PHP untuk mengisi database dengan data awal (seeding).

### `/scripts/`
Utility scripts yang digunakan untuk setup, maintenance, dan verifikasi.

### `/docs/`
Semua dokumentasi proyek dipindahkan ke folder ini.

## Path References

Setelah reorganisasi, beberapa path telah diupdate:

- **Calculator pages**: `pages/calculators/` (sebelumnya di root)
- **Data files**: `data/` (sebelumnya di root)
- **SQL migrations**: `database/migrations/` (sebelumnya di `database/`)
- **Seed scripts**: `database/seeds/` (sebelumnya di `database/`)
- **Documentation**: `docs/` (sebelumnya di root)
- **Utility scripts**: `scripts/` (sebelumnya di root)

## Best Practices

1. **Jangan menaruh file di root** kecuali file entry point utama (index.php, login.php, dll)
2. **Gunakan folder sesuai fungsinya** untuk memudahkan maintenance
3. **Update path references** jika memindahkan file
4. **Dokumentasikan perubahan** struktur folder



