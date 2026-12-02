-- Hapus SEMUA data dummy (kos, kamar, foto, ulasan, booking contoh, akun demo).
-- Jalankan sekali di phpMyAdmin / HeidiSQL pada database juragan_kos.
-- Akun admin demo (admin@juragankos.test) sengaja DIPERTAHANKAN supaya Anda tetap bisa menyetujui kos.
-- Setelah login, buat admin baru dengan: php backend/create_admin.php "Nama" email "sandi-kuat", lalu hapus akun demo itu.
START TRANSACTION;
SET @owner = (SELECT id FROM users WHERE email = 'pemilik@juragankos.test');
-- booking tidak ikut terhapus otomatis (tanpa CASCADE), jadi dihapus lebih dulu; pembayaran dan ulasan ikut terhapus
DELETE b FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN properties p ON p.id = r.property_id WHERE p.owner_id = @owner;
DELETE FROM bookings WHERE tenant_id IN (SELECT id FROM users WHERE email IN ('sari@juragankos.test','budi@juragankos.test','rina@juragankos.test'));
-- hapus akun dummy; kos, kamar, foto, fasilitas, favorit, notifikasi ikut terhapus (CASCADE)
DELETE FROM users WHERE email IN ('pemilik@juragankos.test','sari@juragankos.test','budi@juragankos.test','rina@juragankos.test');
COMMIT;
SELECT (SELECT COUNT(*) FROM properties) AS sisa_kos, (SELECT COUNT(*) FROM bookings) AS sisa_booking, (SELECT COUNT(*) FROM users) AS sisa_pengguna;
-- Pemeriksaan: admin demo harus masih ada, akun dummy lain sudah hilang
SELECT id, name, email, role FROM users WHERE email LIKE '%@juragankos.test';
