# Juragan Kos

Aplikasi pencarian dan pemesanan kos berbasis web.

## Teknologi
- PHP 8.1+
- MySQL 8
- PDO
- HTML, CSS, dan JavaScript

## Cara Menjalankan

1. Buat database `juragan_kos` melalui phpMyAdmin.
2. Import file `database/schema.sql`.
3. Atur koneksi database melalui environment variable `JK_DB_HOST`, `JK_DB_NAME`, `JK_DB_USER`, dan `JK_DB_PASS`.
4. Jalankan aplikasi menggunakan Apache melalui XAMPP.
5. Buka `http://localhost/juragan-kos/public/`.

## Struktur Project

- `config/` - Konfigurasi dan koneksi database.
- `backend/` - Fungsi backend, autentikasi, CSRF, dan BookingService.
- `public/` - Halaman aplikasi dan komponen antarmuka.
- `database/` - Struktur database dalam file SQL.

## Status Pengembangan

Fitur yang tercantum selesai:
- Skema database.
- Autentikasi dengan CSRF, rate limit, dan password hashing.
- Halaman beranda.
- Pencarian dan filter kos.
- BookingService dengan pencegahan double booking.

Fitur yang tercantum belum tersedia:
- Detail kos.
- Halaman booking dan pembayaran QR.
- Favorit.
- Ulasan.
- Keluhan.
- Dashboard pemilik dan admin.