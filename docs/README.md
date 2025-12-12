# Nutrition Analysis Pro

Sistem web profesional untuk analisis kandungan gizi lengkap untuk ahli gizi, nutrisionis, klinik, dapur rumah sakit, catering diet, industri pangan, dan peneliti.

## Fitur Utama

### 1. Database Pangan Indonesia + Internasional
- Database makanan dari DKBM/DKP Indonesia, USDA FoodData Central, dan NutriSurvey
- Import CSV/Excel untuk data tambahan
- Data lengkap makro & mikro nutrisi
- Sistem verifikasi makanan oleh admin

### 2. Analisis Resep Otomatis
- Input resep dengan daftar bahan dan jumlah
- Perhitungan otomatis total nutrisi (per resep, per porsi, per 100g)
- Grafik pie makronutrien dan bar vitamin/mineral
- Perbandingan dengan AKG/DRI

### 3. Custom Food Builder
- Tambah makanan baru jika belum ada di database
- Import via Excel/CSV
- Makanan baru bisa langsung digunakan pengguna lain

### 4. Meal Plan Analyzer
- Analisis menu harian/mingguan/bulanan
- Perhitungan total energi & nutrisi
- Grafik kebutuhan vs asupan
- Rekomendasi penyesuaian

### 5. Export Profesional
- Export ke PDF dengan grafik
- Export ke Excel (.xlsx)
- Export ke JSON untuk integrasi

### 6. API Integration
- API untuk analisis makanan, resep, dan meal-plan
- Token API dengan rate limiting
- Dokumentasi lengkap

### 7. Nutrition Warning System
- Alert otomatis untuk sodium tinggi, gula berlebihan, defisiensi vitamin, dll.
- Peringatan khusus untuk kondisi klinis tertentu

### 8. Modul Khusus Ahli Gizi Klinis
- Dukungan untuk Diabetes, CKD, Hipertensi, Dyslipidemia, Obesitas, dll.
- Batasan nutrisi sesuai kondisi pasien
- Rekomendasi diet klinis berbasis standar PERSAGI / ADA

### 9. Dashboard Profesional
- Grafik pie makronutrien
- Grafik bar vitamin & mineral
- Grafik radar nutrisi
- Perbandingan kebutuhan vs asupan

## Instalasi

### Requirements
- PHP 7.4 atau lebih tinggi
- MySQL 5.7 atau lebih tinggi
- Apache/Nginx dengan mod_rewrite
- Extensions PHP: PDO, PDO_MySQL, GD, mbstring

### Langkah Instalasi

1. **Clone atau download proyek ini**
```bash
cd C:\laragon\www\gizipro
```

2. **Setup Database**
- Buka phpMyAdmin atau MySQL CLI
- Import file `database/schema.sql`
- Atau jalankan:
```bash
mysql -u root -p < database/schema.sql
```

3. **Konfigurasi Database**
Edit file `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'nutrition_analysis_pro');
```

4. **Setup Folder Exports**
Pastikan folder `exports/` bisa ditulis:
```bash
mkdir exports
chmod 777 exports
```

5. **Akses Website**
Buka browser dan akses:
```
http://localhost/gizipro/
```

### Default Login

**Admin:**
- Username: `admin`
- Password: `admin123`

**User Demo:**
- Username: `demo`
- Password: `admin123`

**PENTING:** Ubah password default setelah instalasi!

## Struktur Folder

```
gizipro/
├── config/          # Konfigurasi (database, app settings)
├── includes/        # File PHP umum (auth, functions, header, footer)
├── database/        # Schema database
├── foods/           # Modul database makanan
├── recipes/         # Modul analisis resep
├── meal-plan/       # Modul meal plan analyzer
├── clinical/        # Modul klinis
├── admin/           # Panel admin
├── api/             # API endpoints
├── exports/         # Folder untuk file export (perlu write permission)
├── login.php        # Halaman login
├── register.php     # Halaman registrasi
├── index.php        # Dashboard utama
└── .htaccess        # Apache configuration
```

## Teknologi yang Digunakan

- **Backend:** PHP 7.4+ dengan PDO
- **Database:** MySQL 5.7+
- **Frontend:** Bootstrap 5.3, Chart.js
- **Icons:** Font Awesome 6.4
- **Security:** Password hashing (bcrypt), Prepared statements, Session management

## Fitur Keamanan

- ✅ Password hashing dengan bcrypt
- ✅ Prepared statements (SQL injection protection)
- ✅ Session management dengan timeout
- ✅ Input sanitization
- ✅ CSRF protection (recommended untuk production)
- ✅ File upload validation
- ✅ API rate limiting

## Development

### Menambahkan Data Makanan Sample

Gunakan file import Excel/CSV atau tambah manual melalui interface.

### Customization

- Edit `config/config.php` untuk pengaturan aplikasi
- Edit `includes/header.php` untuk mengubah template
- Edit CSS di `includes/header.php` untuk styling

## License

Proyek ini dibuat untuk keperluan edukasi dan profesional.

## Support

Untuk pertanyaan atau issue, silakan hubungi developer.

---

**Nutrition Analysis Pro** - Platform Analisis Gizi Profesional









