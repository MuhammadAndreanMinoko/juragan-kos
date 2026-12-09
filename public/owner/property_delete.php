<?php
// Hapus permanen / sembunyikan / tayangkan lagi kos milik pemilik sendiri (POST saja).
$base = '../';
require_once __DIR__ . '/../../backend/support.php';
$u = require_role('owner');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
csrf_check();
$id = (int)($_POST['id'] ?? 0); $act = $_POST['action'] ?? '';
$s = db()->prepare("SELECT * FROM properties WHERE id=? AND owner_id=?"); $s->execute([$id, $u['id']]); $p = $s->fetch();
if (!$p) { flash('Kos tidak ditemukan.', 'error'); redirect('index.php'); }

if ($act === 'hide' && $p['status'] === 'active') {
    db()->prepare("UPDATE properties SET status='hidden' WHERE id=?")->execute([$id]);
    flash('Kos disembunyikan dari pencarian. Data dan riwayat booking tetap aman.', 'info');
} elseif ($act === 'show' && $p['status'] === 'hidden') {
    db()->prepare("UPDATE properties SET status='pending' WHERE id=?")->execute([$id]);
    flash('Kos dikirim ulang untuk ditinjau admin sebelum tayang lagi.', 'info');
} elseif ($act === 'delete') {
    $pdo = db();
    $bk = $pdo->prepare("SELECT b.id, b.tenant_id, b.code, b.status, py.proof_path FROM bookings b JOIN rooms r ON r.id=b.room_id LEFT JOIN payments py ON py.booking_id=b.id WHERE r.property_id=?");
    $bk->execute([$id]); $bookings = $bk->fetchAll();
    $im = $pdo->prepare("SELECT path FROM property_images WHERE property_id=?"); $im->execute([$id]); $paths = $im->fetchAll(PDO::FETCH_COLUMN);
    try {
        $pdo->beginTransaction();
        // booking tidak ikut terhapus otomatis (relasi tanpa CASCADE), jadi dihapus lebih dulu; pembayaran dan ulasan ikut terhapus
        $pdo->prepare("DELETE b FROM bookings b JOIN rooms r ON r.id=b.room_id WHERE r.property_id=?")->execute([$id]);
        $pdo->prepare("DELETE FROM properties WHERE id=? AND owner_id=?")->execute([$id, $u['id']]); // kamar, foto, fasilitas, favorit ikut terhapus
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log($e->getMessage()); flash('Kos tidak dapat dihapus saat ini. Coba lagi atau gunakan Sembunyikan.', 'error'); redirect('index.php');
    }
    foreach ($paths as $path) delete_upload($path);
    foreach ($bookings as $b) {
        delete_upload($b['proof_path']);
        if (in_array($b['status'], ['pending', 'approved'], true)) notify((int)$b['tenant_id'], 'Booking ' . $b['code'] . ' dibatalkan karena kos "' . $p['name'] . '" dihapus pemiliknya', 'kos.php');
    }
    flash('Kos "' . $p['name'] . '" dihapus permanen' . ($bookings ? ', beserta ' . count($bookings) . ' riwayat booking-nya.' : '.'), 'info');
} else {
    flash('Aksi tidak dapat diproses untuk status kos saat ini.', 'error');
}
redirect('index.php');
