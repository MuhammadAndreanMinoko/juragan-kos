<?php
$base = '../';
require_once __DIR__ . '/../../backend/support.php';
$u = require_role('owner'); $title = 'Booking masuk';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $bid = (int)($_POST['booking_id'] ?? 0); $act = $_POST['action'] ?? ''; $note = mb_substr(trim($_POST['note'] ?? ''), 0, 255) ?: null;
    $s = db()->prepare("SELECT b.*, py.status pay_status, py.id pay_id FROM bookings b JOIN rooms r ON r.id=b.room_id JOIN properties p ON p.id=r.property_id JOIN payments py ON py.booking_id=b.id WHERE b.id=? AND p.owner_id=?");
    $s->execute([$bid, $u['id']]); $b = $s->fetch();
    if (!$b) { flash('Booking tidak ditemukan.', 'error'); redirect('bookings.php'); }
    $link = 'bookings.php'; $pdo = db();
    if ($act === 'approve' && $b['status'] === 'pending') { $pdo->prepare("UPDATE bookings SET status='approved', owner_note=? WHERE id=?")->execute([$note, $bid]); notify((int)$b['tenant_id'], "Booking {$b['code']} disetujui. Silakan bayar.", 'pay.php?code=' . $b['code']); flash('Booking disetujui.', 'info'); }
    elseif ($act === 'reject' && $b['status'] === 'pending') { $pdo->prepare("UPDATE bookings SET status='rejected', owner_note=? WHERE id=?")->execute([$note, $bid]); notify((int)$b['tenant_id'], "Booking {$b['code']} ditolak", 'bookings.php'); flash('Booking ditolak. Kamar kembali tersedia untuk periode itu.', 'info'); }
    elseif ($act === 'complete' && $b['status'] === 'approved') { $pdo->prepare("UPDATE bookings SET status='completed' WHERE id=?")->execute([$bid]); flash('Booking ditandai selesai.', 'info'); }
    elseif ($act === 'verify' && $b['pay_status'] === 'waiting_verification') { $pdo->prepare("UPDATE payments SET status='paid', paid_at=NOW() WHERE id=?")->execute([$b['pay_id']]); notify((int)$b['tenant_id'], "Pembayaran {$b['code']} terverifikasi. Lunas!", 'pay.php?code=' . $b['code']); flash('Pembayaran diverifikasi sebagai lunas.', 'info'); }
    elseif ($act === 'fail' && $b['pay_status'] === 'waiting_verification') { $pdo->prepare("UPDATE payments SET status='failed' WHERE id=?")->execute([$b['pay_id']]); notify((int)$b['tenant_id'], "Bukti pembayaran {$b['code']} ditolak. Unggah ulang.", 'pay.php?code=' . $b['code']); flash('Bukti pembayaran ditolak.', 'info'); }
    else flash('Aksi tidak dapat diproses untuk status saat ini.', 'error');
    redirect($link);
}
$s = db()->prepare("SELECT b.*, r.name room_name, p.name kos, t.name tenant, t.phone, py.status pay_status, py.proof_path FROM bookings b JOIN rooms r ON r.id=b.room_id JOIN properties p ON p.id=r.property_id JOIN users t ON t.id=b.tenant_id JOIN payments py ON py.booking_id=b.id
  WHERE p.owner_id=? ORDER BY (b.status='pending') DESC, (py.status='waiting_verification') DESC, b.created_at DESC"); $s->execute([$u['id']]); $rows = $s->fetchAll();
include '../includes/header.php'; ?>
<div class="page-head"><p class="eyebrow"><a class="ulink" href="index.php">Dasbor</a></p><h1>Booking masuk</h1></div>
<div style="padding:24px 0 64px"><?php if (!$rows): ?><div class="empty"><p>Belum ada booking untuk kos Anda.</p></div><?php endif; ?>
<div class="blist"><?php foreach ($rows as $b): $f = fn($a, $l, $cls = 'ghost') => '<form method="post" class="inl">' . csrf_field() . '<input type="hidden" name="booking_id" value="' . (int)$b['id'] . '"><input type="hidden" name="action" value="' . $a . '"><button class="btn ' . $cls . ' sm">' . $l . '</button></form>'; ?>
 <article class="bitem"><div class="bitem-main"><p class="muted" style="margin:0"><?= e($b['code']) ?></p><h3><?= e($b['kos']) ?> · <?= e($b['room_name']) ?></h3>
  <p class="muted" style="margin:4px 0 0">Penyewa: <strong style="color:var(--ink)"><?= e($b['tenant']) ?></strong><?php $twa = wa_link($b['phone'], 'Halo ' . $b['tenant'] . ', saya pemilik ' . $b['kos'] . ' terkait booking ' . $b['code'] . '.'); ?><?php if ($twa): ?> · <a class="ulink" href="<?= e($twa) ?>" target="_blank" rel="noopener"><?= e($b['phone']) ?> (WhatsApp)</a><?php elseif ($b['phone']): ?> · <?= e($b['phone']) ?><?php endif; ?></p>
  <p class="muted" style="margin:2px 0 0"><?= e(date('d M Y', strtotime($b['start_date']))) ?> – <?= e(date('d M Y', strtotime($b['end_date']))) ?> · <?= rupiah((int)$b['total_price']) ?></p>
  <p style="margin:10px 0 0;display:flex;gap:8px;flex-wrap:wrap"><?= status_badge($b['status']) ?><?= status_badge($b['pay_status']) ?></p>
  <?php if ($b['proof_path']): ?><p style="margin:10px 0 0"><a class="ulink" href="../<?= e($b['proof_path']) ?>" target="_blank" rel="noopener">Lihat bukti pembayaran</a></p><?php endif; ?></div>
  <div class="bitem-act">
  <?php if ($b['status'] === 'pending'): ?><form method="post" class="inl-note"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>"><label class="sr" for="n<?= (int)$b['id'] ?>">Catatan</label><input id="n<?= (int)$b['id'] ?>" name="note" placeholder="Catatan (opsional)" maxlength="255"><div class="row"><button class="btn sm" name="action" value="approve">Setujui</button><button class="btn ghost sm" name="action" value="reject">Tolak</button></div></form><?php endif; ?>
  <?php if ($b['pay_status'] === 'waiting_verification'): ?><div class="row"><?= $f('verify', 'Verifikasi lunas', '') ?><?= $f('fail', 'Tolak bukti') ?></div><?php endif; ?>
  <?php if ($b['status'] === 'approved'): ?><?= $f('complete', 'Tandai selesai') ?><?php endif; ?></div></article><?php endforeach; ?></div></div>
<?php include '../includes/footer.php';
