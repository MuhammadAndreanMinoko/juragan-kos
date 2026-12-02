<?php
$base = '../';
require_once __DIR__ . '/../../backend/support.php';
$u = require_role('owner'); $title = 'Dasbor pemilik';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'read') { csrf_check(); db()->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$u['id']]); redirect('index.php'); }
$one = function (string $sql) use ($u) { $s = db()->prepare($sql); $s->execute([$u['id']]); return (int)$s->fetchColumn(); };
$stat = [
 'Kos tayang' => $one("SELECT COUNT(*) FROM properties WHERE owner_id=? AND status='active'"),
 'Menunggu ditinjau' => $one("SELECT COUNT(*) FROM properties WHERE owner_id=? AND status='pending'"),
 'Booking baru' => $one("SELECT COUNT(*) FROM bookings b JOIN rooms r ON r.id=b.room_id JOIN properties p ON p.id=r.property_id WHERE p.owner_id=? AND b.status='pending'"),
 'Bukti perlu dicek' => $one("SELECT COUNT(*) FROM payments py JOIN bookings b ON b.id=py.booking_id JOIN rooms r ON r.id=b.room_id JOIN properties p ON p.id=r.property_id WHERE p.owner_id=? AND py.status='waiting_verification'"),
];
$q = db()->prepare("SELECT ewallet_qr_path FROM owner_profiles WHERE user_id=?"); $q->execute([$u['id']]); $hasQr = (bool)$q->fetchColumn();
$s = db()->prepare("SELECT p.*, (SELECT COUNT(*) FROM rooms WHERE property_id=p.id) n_rooms, (SELECT path FROM property_images WHERE property_id=p.id ORDER BY is_cover DESC, sort_order LIMIT 1) cover FROM properties p WHERE p.owner_id=? ORDER BY p.created_at DESC"); $s->execute([$u['id']]); $props = $s->fetchAll();
$s = db()->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 5"); $s->execute([$u['id']]); $notes = $s->fetchAll();
$unread = array_sum(array_column($notes, 'is_read')) < count($notes);
include '../includes/header.php'; ?>
<div class="page-head dash-head"><div><p class="eyebrow">Pemilik</p><h1>Halo, <?= e(explode(' ', $u['name'])[0]) ?></h1></div>
 <div class="dash-act"><a class="btn" href="property.php">Pasang kos baru</a><a class="btn ghost" href="bookings.php">Booking masuk</a><a class="btn ghost" href="payment.php">Pembayaran &amp; WhatsApp</a></div></div>
<div class="stats"><?php foreach ($stat as $k => $v): ?><div class="stat"><strong><?= $v ?></strong><span><?= e($k) ?></span></div><?php endforeach; ?></div>
<?php if (!$hasQr): ?><div class="flash info qr-nudge" role="status"><span>Anda belum mengunggah QR e-wallet. Penyewa masih melihat QR contoh (demo) saat membayar.</span><a class="btn sm" href="payment.php">Unggah QR saya</a></div><?php endif; ?>
<?php if ($notes): ?><section class="dsec"><div class="sec-head" style="margin-bottom:16px"><h2 style="font-size:1.4rem">Notifikasi</h2><?php if ($unread): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="read"><button class="btn ghost sm">Tandai terbaca</button></form><?php endif; ?></div>
<ul class="notes"><?php foreach ($notes as $n): ?><li class="<?= $n['is_read'] ? '' : 'new' ?>"><?= $n['link'] ? '<a class="ulink" href="../' . e($n['link']) . '">' . e($n['title']) . '</a>' : e($n['title']) ?><span class="muted"><?= e(date('d M, H:i', strtotime($n['created_at']))) ?></span></li><?php endforeach; ?></ul></section><?php endif; ?>
<section class="dsec"><h2 style="font-size:1.4rem;margin-bottom:16px">Kos Anda</h2>
<?php if (!$props): ?><div class="empty"><p>Anda belum memasang kos. Isi detail, unggah foto, lalu tambahkan kamar.</p><a class="btn" href="property.php">Pasang kos pertama</a></div><?php endif; ?>
<div class="plist"><?php foreach ($props as $p): ?><article class="pitem"><div class="pthumb"><?php if ($p['cover']): ?><img src="../<?= e($p['cover']) ?>" alt="" loading="lazy"><?php else: ?><span class="muted">Tanpa foto</span><?php endif; ?></div>
 <div class="pinfo"><h3><?= e($p['name']) ?></h3><p class="muted" style="margin:2px 0 8px"><?= e(ucfirst($p['type'])) ?> · <?= e($p['city']) ?> · <?= (int)$p['n_rooms'] ?> kamar · <?= (int)$p['views'] ?> dilihat</p><?= status_badge($p['status']) ?></div>
 <div class="pact"><a class="btn ghost sm" href="property.php?id=<?= (int)$p['id'] ?>">Ubah &amp; foto</a><a class="btn ghost sm" href="rooms.php?property_id=<?= (int)$p['id'] ?>">Kamar</a><a class="btn ghost sm" href="../detail.php?id=<?= (int)$p['id'] ?>">Lihat</a>
 <?php if ($p['status'] === 'active'): ?><form method="post" action="property_delete.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn ghost sm" name="action" value="hide">Sembunyikan</button></form><?php elseif ($p['status'] === 'hidden'): ?><form method="post" action="property_delete.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn ghost sm" name="action" value="show">Tayangkan lagi</button></form><?php endif; ?>
 <form method="post" action="property_delete.php" onsubmit="return confirm('Hapus kos &quot;<?= e(addslashes($p['name'])) ?>&quot; secara permanen? Kamar, foto, dan semua riwayat booking kos ini ikut terhapus dan tidak bisa dikembalikan.')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn danger sm" name="action" value="delete">Hapus</button></form></div></article><?php endforeach; ?></div></section>
<?php include '../includes/footer.php';
