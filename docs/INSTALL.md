# Panduan Instalasi - Nutrition Analysis Pro

## Requirements Sistem

- **PHP**: 7.4 atau lebih tinggi
- **MySQL**: 5.7 atau lebih tinggi (atau MariaDB 10.3+)
- **Web Server**: Apache dengan mod_rewrite atau Nginx
- **PHP Extensions**: 
  - PDO
  - PDO_MySQL
  - mbstring
  - GD (untuk grafik, opsional)
  - JSON (biasanya sudah terpasang)

## Langkah Instalasi

### 1. Persiapan File

Pastikan semua file sudah ada di folder `C:\laragon\www\gizipro\` (atau folder web server Anda).

### 2. Setup Database

#### Opsi A: Via phpMyAdmin
1. Buka phpMyAdmin (biasanya di `http://localhost/phpmyadmin`)
2. Buat database baru dengan nama `nutrition_analysis_pro`
3. Pilih database tersebut
4. Klik tab "Import"
5. Pilih file `database/schema.sql`
6. Klik "Go" untuk mengimpor

#### Opsi B: Via Command Line
```bash
mysql -u root -p < database/schema.sql
```

Atau jika menggunakan Laragon, buka MySQL terminal dan jalankan:
```sql
source C:/laragon/www/gizipro/database/schema.sql
```

### 3. Konfigurasi Database

Edit file `config/database.php` dan sesuaikan dengan konfigurasi database Anda:

```php
define('DB_HOST', 'localhost');  // Host database
define('DB_USER', 'root');       // Username database
define('DB_PASS', '');           // Password database
define('DB_NAME', 'nutrition_analysis_pro'); // Nama database
```

### 4. Konfigurasi Base URL

Edit file `config/config.php` dan sesuaikan `BASE_URL`:

```php
define('BASE_URL', 'http://localhost/gizipro/');
```

Jika menggunakan domain lain atau subdomain, sesuaikan URL-nya.

### 5. Setup Folder Exports

Buat folder `exports/` di root proyek dan pastikan bisa ditulis:

**Windows:**
- Folder akan dibuat otomatis oleh aplikasi

**Linux/Mac:**
```bash
mkdir exports
chmod 777 exports
```

### 6. Testing Instalasi

1. Buka browser dan akses: `http://localhost/gizipro/`
2. Anda akan diarahkan ke halaman login
3. Login dengan akun default:

   **Admin:**
   - Username: `admin`
   - Password: `admin123`

   **User Demo:**
   - Username: `demo`
   - Password: `admin123`

### 7. Security Checklist

⚠️ **PENTING!** Setelah instalasi:

1. **Ubah password default** untuk admin dan user demo
2. **Ubah konfigurasi error reporting** di `config/config.php` untuk production:
   ```php
   error_reporting(0);
   ini_set('display_errors', 0);
   ```
3. Pastikan file `.htaccess` berfungsi dengan baik
4. Buat backup database secara berkala

## Troubleshooting

### Error: "Koneksi database gagal"
- Periksa kredensial database di `config/database.php`
- Pastikan MySQL/MariaDB berjalan
- Pastikan database `nutrition_analysis_pro` sudah dibuat

### Error: "Session start failed"
- Pastikan folder session bisa ditulis
- Periksa konfigurasi PHP `session.save_path`

### Error: "Permission denied" saat export
- Pastikan folder `exports/` bisa ditulis
- Set permission folder ke 777 (Linux/Mac) atau berikan write access (Windows)

### Halaman kosong/tidak muncul
- Periksa error log PHP
- Pastikan semua file sudah ada
- Periksa konfigurasi web server

### API tidak berfungsi
- Pastikan API key sudah dibuat (otomatis saat akses API documentation)
- Periksa CORS settings jika menggunakan dari domain berbeda

## Konfigurasi Web Server

### Apache

Pastikan mod_rewrite aktif dan `.htaccess` di-enable:

```apache
<Directory "C:/laragon/www/gizipro">
    AllowOverride All
    Require all granted
</Directory>
```

### Nginx

Tambahkan konfigurasi berikut:

```nginx
location /gizipro {
    try_files $uri $uri/ /gizipro/index.php?$query_string;
}
```

## Update

Untuk update aplikasi:

1. Backup database terlebih dahulu
2. Backup file konfigurasi (`config/database.php` dan `config/config.php`)
3. Replace semua file dengan versi baru (kecuali folder `exports/`)
4. Import update SQL jika ada
5. Restore konfigurasi yang sudah di-backup

## Support

Jika mengalami masalah, periksa:
1. Error log PHP dan web server
2. Dokumentasi di `README.md`
3. Pastikan semua requirements terpenuhi

---

**Selamat menggunakan Nutrition Analysis Pro!**









