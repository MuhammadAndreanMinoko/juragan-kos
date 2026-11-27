# Juragan Kos
Stack: PHP 8.1+ · MySQL 8 (PDO) · tanpa framework.

## Menjalankan
1. `mysql -u root -p < database/schema.sql`
2. Atur kredensial lewat env `JK_DB_USER`, `JK_DB_PASS` (atau ubah `config/config.php`).
3. `php backend/create_admin.php "Admin" admin@contoh.com "sandi-kuat"`
4. `php -S localhost:8000 -t public`

## Struktur
- `config/` konfigurasi + koneksi DB terpusat
- `backend/` helpers (auth, CSRF, flash), `BookingService` (anti double booking)
- `public/` halaman + `includes/` komponen reusable (header, footer, card)
- `database/schema.sql` 13 tabel berelasi

## Status
Selesai: skema, auth (CSRF, rate limit, hash), beranda, pencarian + semua filter, booking service.
Belum: detail kos, halaman booking/pembayaran QR, favorit, ulasan, keluhan, dashboard owner & admin.
