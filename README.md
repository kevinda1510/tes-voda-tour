# VODA TRIP — Business Management System

Sistem manajemen operasional, klien, leads, jadwal, dan keuangan internal **Voda Trip** (tour & travel, gathering, event, fotografi, videografi, drone mapping, dan penyewaan peralatan).

## Stack Teknologi

- **Backend**: Laravel 13 (PHP 8.4+)
- **Database**: MySQL 8.0 (`voda-pro` di Laragon) / SQLite (`:memory:` untuk PHPUnit)
- **Frontend**: Blade, Tailwind CSS v4, Alpine.js, Chart.js, Vite 8
- **Export / Import**: `phpoffice/phpspreadsheet` (`.xlsx`) & `dompdf/dompdf` (`.pdf`)

## Instalasi Lokal (Laragon)

1. Pastikan MySQL dan PHP 8.3/8.4 aktif di Laragon, lalu buat database `voda-pro` (jika belum ada).
2. Salin/periksa konfigurasi `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=voda-pro
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Pasang dependensi dan build aset frontend:
   ```bash
   composer install
   npm install
   npm run build
   ```
4. Jalankan migrasi dan seeder (termasuk data contoh November 2026 & agenda Desember 2026):
   ```bash
   php artisan migrate --seed
   ```
5. Jalankan aplikasi:
   ```bash
   php artisan serve
   ```
   Akses melalui `http://localhost:8000` atau virtual host Laragon Anda.

## Akun Demo Default

Semua akun menggunakan password default: `password123`

| Nama | Email | Role | Akses |
| :--- | :--- | :--- | :--- |
| Pak Ono | `ono@vodatrip.co` | Owner (`admin`) | Akses penuh seluruh modul, keuangan, tim, dan pengaturan |
| Fadly | `fadly@vodatrip.id` | Karyawan (`staff`) | Tugas saya, checklist, laporan harian, jadwal kru |
| Adinda | `adinda@vodatrip.id` | Karyawan (`staff`) | Tugas saya, checklist, laporan harian, jadwal kru |
| Dalfa | `dalfa@vodatrip.id` | Karyawan (`staff`) | Tugas saya, checklist, laporan harian, jadwal kru |

## Pengujian & Dokumentasi

- Dokumentasi arsitektur, relasi halaman, dan skema 19 tabel: [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)
- Jalankan seluruh automated test suite:
  ```bash
  php artisan test
  ```
