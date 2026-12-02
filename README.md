# Juragan Kos
Stack: PHP 8.1+ · MySQL 8 (PDO) · tanpa framework.

## Menjalankan
1. `mysql -u root -p < database/schema.sql`
2. Atur kredensial lewat env `JK_DB_USER`, `JK_DB_PASS` (atau ubah `config/config.php`).
3. Buat akun admin: `php backend/create_admin.php "Admin" admin@contoh.com "sandi-kuat"`
   (Pernah memasang data dummy? Jalankan `database/remove_demo.sql` sekali untuk membersihkannya.)
4. `php -S localhost:8000 -t public`

## Fitur
- **Penyewa:** cari + filter, detail kos (galeri, fasilitas, kamar, ulasan), favorit, booking anti-ganda, bayar lewat QR (demo) + unggah bukti, riwayat booking, ulasan.
- **Pemilik:** `owner/` dasbor, pasang/ubah kos dengan unggah banyak foto (sampul, hapus), kelola kamar, booking masuk (setujui/tolak/verifikasi bukti/selesai), unggah QR e-wallet sendiri, notifikasi.
- **Admin:** `admin/` setujui, tolak, atau sembunyikan kos. Kos baru dari pemilik berstatus *pending* sampai disetujui.
- **QR pembayaran:** bila pemilik belum mengunggah QR asli, sistem menampilkan QR contoh (`qr_dummy_svg`) berlabel demo. Itu bukan QR yang dapat dipindai.

## Struktur
- `config/` konfigurasi + koneksi DB · `backend/` helpers, `BookingService`, `support.php` (unggah aman, QR dummy, status)
- `public/` halaman + `includes/` (header, footer, card) · `public/owner`, `public/admin`
- `public/uploads/` foto unggahan pemilik. Pastikan folder ini dapat ditulis web server.
- `database/schema.sql` 13 tabel berelasi (tidak berubah) · `database/remove_demo.sql` pembersih data dummy

## Keamanan unggahan
Hanya JPG/PNG/WebP (dicek lewat isi berkas, bukan ekstensi), maks. 5 MB, nama acak. Di Apache, `uploads/.htaccess` menolak eksekusi PHP; untuk Nginx tolak `*.php` di `/uploads/`.
