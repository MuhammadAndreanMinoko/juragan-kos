<?php
require_once __DIR__ . '/../backend/support.php';
$u = require_role('tenant', 'owner'); $title = 'Booking saya';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'review') {
    csrf_check(); $rating = (int)($_POST['rating'] ?? 0); $comment = trim($_POST['comment'] ?? '');
    $s = db()->prepare("SELECT b.id, r.property_id FROM bookings b JOIN rooms r ON r.id=b.room_id WHERE b.code=? AND b.tenant_id=? AND b.status IN ('approved','completed')
                        AND NOT EXISTS (SELECT 1 FROM reviews rv WHERE rv.booking_id=b.id)");
    $s->execute([trim($_POST['code'] ?? ''), $u['id']]); $b = $s->fetch();
    if (!$b) flash('Ulasan tidak dapat dikirim untuk booking ini.', 'error');
    elseif ($rating < 1 || $rating > 5) flash('Pilih rating 1 sampai 5.', 'error');
    elseif (mb_strlen($comment) > 1000) flash('Komentar maksimal 1000 karakter.', 'error');
    else { db()->prepare("INSERT INTO reviews (booking_id,property_id,user_id,rating,comment) VALUES (?,?,?,?,?)")->execute([$b['id'], $b['property_id'], $u['id'], $rating, $comment ?: null]); flash('Terima kasih, ulasan Anda tayang.', 'info'); }
    redirect('bookings.php');
}
$s = db()->prepare("SELECT b.*, r.name room_name, p.id pid, p.name kos, py.status pay_status, (SELECT 1 FROM reviews rv WHERE rv.booking_id=b.id) reviewed
  FROM bookings b JOIN rooms r ON r.id=b.room_id JOIN properties p ON p.id=r.property_id JOIN payments py ON py.booking_id=b.id WHERE b.tenant_id=? ORDER BY b.created_at DESC"); $s->execute([$u['id']]); $rows = $s->fetchAll();
include 'includes/header.php'; ?>
<div class="page-head"><p class="eyebrow">Riwayat</p><h1>Booking saya</h1></div>
<div style="padding:24px 0 64px">
<?php if (!$rows): ?><div class="empty"><p>Anda belum punya booking.</p><a class="btn" href="kos.php">Cari kos</a></div><?php endif; ?>
<div class="blist"><?php foreach ($rows as $b): ?>
 <article class="bitem"><div class="bitem-main"><p class="muted" style="margin:0"><?= e($b['code']) ?></p>
  <h3><a class="ulink" href="detail.php?id=<?= (int)$b['pid'] ?>"><?= e($b['kos']) ?></a> · <?= e($b['room_name']) ?></h3>
  <p class="muted" style="margin:4px 0 0"><?= e(date('d M Y', strtotime($b['start_date']))) ?> – <?= e(date('d M Y', strtotime($b['end_date']))) ?> · <?= rupiah((int)$b['total_price']) ?></p>
  <p style="margin:10px 0 0;display:flex;gap:8px;flex-wrap:wrap"><?= status_badge($b['status']) ?><?= status_badge($b['pay_status']) ?></p>
  <?php if ($b['owner_note']): ?><p class="muted" style="margin:10px 0 0">Catatan pemilik: <?= e($b['owner_note']) ?></p><?php endif; ?></div>
  <div class="bitem-act"><?php if (in_array($b['status'], ['pending', 'approved'], true) && $b['pay_status'] !== 'paid'): ?><a class="btn sm" href="pay.php?code=<?= e($b['code']) ?>">Bayar / unggah bukti</a><?php else: ?><a class="btn ghost sm" href="pay.php?code=<?= e($b['code']) ?>">Lihat pembayaran</a><?php endif; ?></div>
  <?php if (in_array($b['status'], ['approved', 'completed'], true) && !$b['reviewed']): ?>
  <details class="rvform"><summary>Tulis ulasan</summary><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="review"><input type="hidden" name="code" value="<?= e($b['code']) ?>">
   <label for="rt<?= (int)$b['id'] ?>">Rating</label><select id="rt<?= (int)$b['id'] ?>" name="rating"><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= $i ?> dari 5</option><?php endfor; ?></select>
   <label for="rc<?= (int)$b['id'] ?>">Komentar</label><textarea id="rc<?= (int)$b['id'] ?>" name="comment" rows="3" maxlength="1000"></textarea>
   <button class="btn sm" style="margin-top:14px">Kirim ulasan</button></form></details><?php endif; ?>
 </article><?php endforeach; ?></div></div>
<?php include 'includes/footer.php';
