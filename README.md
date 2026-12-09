# Juragan Kos

Marketplace penyewaan kos berbasis web yang mempertemukan pemilik kos dan calon penyewa dalam satu platform. Penyewa mencari, memesan, dan membayar kos; pemilik mengelola properti, kamar, dan pemesanan; admin memverifikasi listing sebelum tayang.

## Teknologi

- PHP 8.1+ (tanpa framework)
- MySQL 8 dengan PDO dan query terparameter
- HTML, CSS, dan JavaScript ringan (semua halaman tetap berfungsi tanpa JavaScript)

## Fitur

### Penyewa
- Registrasi, login, dan logout
- Pencarian kos berdasarkan nama atau lokasi
- Filter harga minimum dan maksimum, tipe kos (putra, putri, campur), fasilitas, durasi sewa, dan ketersediaan kamar
- Urutan hasil berdasarkan terbaru, harga, atau popularitas
- Halaman detail kos dengan galeri foto, fasilitas, ketersediaan kamar, dan ulasan
- Kos favorit
- Booking: pilih kamar, tanggal mulai, dan durasi sewa, dengan ringkasan biaya
- Pembayaran lewat QR e-wallet dengan unggah bukti bayar
- Riwayat booking, status pemesanan dan pembayaran, serta pembatalan booking
- Ulasan dan rating setelah menyewa
- Tautan WhatsApp untuk menghubungi pemilik kos

### Pemilik kos
- Registrasi dan dashboard pemilik dengan notifikasi
- Tambah, ubah, sembunyikan, dan hapus properti milik sendiri, termasuk unggah foto dan pilihan fasilitas
- Kelola kamar: tambah, ubah ketersediaan, dan hapus
- Pengaturan nama usaha, nomor WhatsApp, dan QR e-wallet untuk pembayaran
- Halaman Booking masuk: lihat bukti pembayaran, lalu Terima atau Tolak

### Administrator
- Memverifikasi listing kos: setujui, tolak, atau sembunyikan

### Sistem
- Pencegahan double booking: baris kamar dikunci di dalam transaksi database, lalu periode sewa diperiksa agar tidak beririsan
- Status booking (`pending`, `approved`, `rejected`, `cancelled`, `completed`) dan status pembayaran (`unpaid`, `waiting_verification`, `paid`, `failed`)
- Keamanan: password hashing, proteksi CSRF, pembatasan percobaan login, pemeriksaan hak akses per peran, dan validasi unggahan gambar (JPG, PNG, WebP, maksimal 5 MB)

## Belum tersedia

- Forum keluhan (tabel `complaints` sudah ada di database, halamannya belum dibuat)
- Laporan pendapatan pemilik
- Admin: pengelolaan akun pengguna, moderasi ulasan, pemantauan booking, dan statistik website
- Halaman profil pengguna untuk penyewa
- Payment gateway otomatis (versi awal memakai QR e-wallet dengan verifikasi manual oleh pemilik)

## Cara menjalankan

Prasyarat: XAMPP (Apache, PHP 8.1 atau lebih baru, MySQL 8) atau lingkungan setara.

1. Letakkan folder project di `htdocs`, misalnya `C:\xampp\htdocs\juragan-kos`.
2. Jalankan Apache dan MySQL dari XAMPP Control Panel.
3. Buka phpMyAdmin, lalu import `database/schema.sql`. File ini membuat database `juragan_kos` beserta seluruh tabel dan data fasilitas awal.
4. Atur koneksi database jika perlu. Nilai bawaannya host `127.0.0.1`, database `juragan_kos`, user `root`, dan sandi kosong. Untuk mengubahnya, set environment variable `JK_DB_HOST`, `JK_DB_NAME`, `JK_DB_USER`, dan `JK_DB_PASS`, atau ubah `config/config.php`.
5. Buat akun admin lewat terminal:
   ```
   php backend/create_admin.php "Nama Admin" admin@contoh.com "sandi-kuat-min-8"
   ```
   Di XAMPP Windows, PHP ada di `C:\xampp\php\php.exe`.
6. Buka `http://localhost/juragan-kos/public/`.

Pastikan folder `public/uploads/` dapat ditulis oleh server (subfolder `props`, `proofs`, dan `qr` dipakai untuk foto kos, bukti bayar, dan QR e-wallet).

## Alur penggunaan

1. Pemilik mendaftar lewat `register.php?role=owner`, melengkapi pengaturan pembayaran, lalu menambahkan properti dan kamar. Listing baru berstatus menunggu verifikasi.
2. Admin menyetujui listing, sehingga kos tampil di beranda dan pencarian.
3. Penyewa mencari kos, memilih kamar, tanggal, dan durasi, lalu mengirim booking. Sistem memeriksa ketersediaan kamar pada periode itu.
4. Pemilik menerima atau menolak booking. Penyewa mendapat notifikasi.
5. Penyewa membayar lewat QR e-wallet dan mengunggah bukti.
6. Pemilik memeriksa bukti di halaman Booking masuk, lalu menerima (pembayaran lunas) atau menolak (penyewa mengunggah ulang).
7. Booking tercatat di riwayat penyewa, dan penyewa dapat memberi ulasan.

## Struktur project

```
juragan-kos/
├── config/        Konfigurasi terpusat dan koneksi database (PDO)
├── backend/       Helper (sesi, CSRF, auth, flash), BookingService, fungsi pendukung, skrip create_admin
├── database/      schema.sql dan remove_demo.sql
└── public/        Dokumen root web
    ├── admin/     Halaman administrator
    ├── owner/     Halaman pemilik kos
    ├── includes/  Komponen bersama (header, footer, kartu kos)
    ├── assets/    CSS, JavaScript, dan gambar
    └── uploads/   Foto kos, bukti bayar, dan QR (diisi saat aplikasi berjalan)
```

## Database

13 tabel dengan relasi foreign key: `users`, `owner_profiles`, `properties`, `property_images`, `rooms`, `facilities`, `property_facilities`, `bookings`, `payments`, `favorites`, `reviews`, `notifications`, dan `complaints`. Semua tabel memakai timestamp, dan satu sistem mendukung banyak pemilik, properti, dan kamar.

## Catatan

- Jika pemilik belum mengunggah QR e-wallet, halaman bayar menampilkan QR contoh bertanda mode demo yang tidak dapat menerima pembayaran.
- `database/remove_demo.sql` menghapus data contoh (kos, kamar, ulasan, booking, dan akun demo) bila database Anda pernah diisi data uji. Baca komentar di dalam file sebelum menjalankannya.
- Untuk produksi, gunakan HTTPS, ganti kredensial database bawaan, dan batasi eksekusi PHP di folder `public/uploads/`.
