# Dokumentasi Import Data WHO Weight-for-Age

## File yang Diimpor

Data WHO Weight-for-Age (BB/U) untuk balita 0-13 minggu dan 0-5 tahun telah diimpor ke database dari file-file berikut:

### Data 0-13 Weeks (dalam minggu)
- `tab_wfa_boys_p_0_13-_1_.txt` - Boys dengan percentil
- `wfa_boys_0-to-13-weeks_zscores-_1_.txt` - Boys dengan Z-score
- `tab_wfa_girls_p_0_13-_1_.txt` - Girls dengan percentil
- `wfa_girls_0-to-13-weeks_zscores-_1_.txt` - Girls dengan Z-score

### Data 0-5 Years (dalam bulan)
- `tab_wfa_boys_p_0_5 (1).txt` - Boys dengan percentil
- `wfa_boys_0-to-5-years_zscores-_1_.txt` - Boys dengan Z-score
- `tab_wfa_girls_p_0_5 (1).txt` - Girls dengan percentil
- `wfa_girls_0-to-5-years_zscores-_1_.txt` - Girls dengan Z-score

## Format Data

Setiap file berisi:
- **L (Lambda)**: Parameter transformasi Box-Cox
- **M (Mu/Median)**: Nilai median untuk usia tertentu
- **S (Sigma)**: Coefficient of variation (SD)
- **Percentil/Z-score**: Data tambahan untuk referensi

## Struktur Database

Data disimpan di tabel `growth_reference_lms` dengan struktur:
- `reference_type`: 'WHO'
- `indicator_type`: 'BB/U'
- `gender`: 'male' atau 'female'
- `age_years`: 0
- `age_months`: 0-60 (untuk data bulanan) atau 0-3 (untuk overlap 0-13 weeks)
- `age_days`: 0-91 (untuk 0-13 weeks, disimpan sebagai week * 7) atau 0-30 (untuk data harian)

## Cara Mengimpor

Jalankan script:
```bash
php database/seeds/import_who_wfa_from_files.php
```

## Penggunaan di JavaScript

Data diakses melalui:
1. Endpoint: `ajax/get-who-lms-from-database.php?gender=male&type=BBU&age_range=0-13-weeks`
2. Fungsi: `loadLMSFromDatabase(gender, ageRange, type)`
3. Fungsi: `getLMSData(dataTable, ageValue, useDays)`

## Catatan Penting

- Data 0-13 weeks disimpan dengan `age_days = week * 7` (0, 7, 14, 21, ..., 91)
- Endpoint mengembalikan data dengan key = week number (0-13) untuk 0-13 weeks
- Fungsi `getLMSData` mendukung multiple lookup keys untuk kompatibilitas
- Data bulanan (0-60 months) menggunakan key = month number (0-60)



