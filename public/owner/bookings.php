<?php
$base = '../';
require_once __DIR__ . '/../../backend/support.php';
$u = require_role('owner'); $title = 'Booking masuk';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $bid = (int)($_POST['booking_id'] ?? 0); $act = $_POST['action'] ?? '';
    $s = db()->prepare("SELECT b.*, py.status pay_status, py.id pay_id FROM bookings b JOIN rooms r ON r.id=b.room_id JOIN properties p ON p.id=r.property_id JOIN payments py ON py.booking_id=b.id WHERE b.id=? AND p.owner_id=?");
    $s->execute([$bid, $u['id']]); $b = $s->fetch();
    if (!$b) { flash('Booking tidak ditemukan.', 'error'); redirect('bookings.php'); }
    $pdo = db(); $proofOpen = $b['pay_status'] === 'waiting_verification' && in_array($b['status'], ['pending', 'approved'], true);
    if ($act === 'verify' && $proofOpen) {
        // Terima bukti: pembayaran lunas, dan booking yang masih menunggu ikut disetujui.
        $pdo->beginTransaction();
        if ($b['status'] === 'pending') $pdo->prepare("UPDATE bookings SET status='approved' WHERE id=?")->execute([$bid]);
        $pdo->prepare("UPDATE payments SET status='paid', paid_at=NOW() WHERE id=?")->execute([$b['pay_id']]);
        $pdo->commit();
        notify((int)$b['tenant_id'], "Pembayaran {$b['code']} diterima. Booking Anda disetujui dan lunas.", 'pay.php?code=' . $b['code']);
        flash('Bukti diterima. Pembayaran lunas dan booking disetujui.', 'info');
    } elseif ($act === 'fail' && $proofOpen) {
        $pdo->prepare("UPDATE payments SET status='failed' WHERE id=?")->execute([$b['pay_id']]);
        notify((int)$b['tenant_id'], "Bukti pembayaran {$b['code']} ditolak. Silakan unggah ulang.", 'pay.php?code=' . $b['code']);
        flash('Bukti pembayaran ditolak. Penyewa diminta mengunggah ulang.', 'info');
    } elseif ($act === 'approve' && $b['status'] === 'pending') {
        $pdo->prepare("UPDATE bookings SET status='approved' WHERE id=?")->execute([$bid]);
        notify((int)$b['tenant_id'], "Booking {$b['code']} disetujui. Silakan bayar.", 'pay.php?code=' . $b['code']);
        flash('Booking diterima.', 'info');
    } elseif ($act === 'reject' && $b['status'] === 'pending') {
        $pdo->prepare("UPDATE bookings SET status='rejected' WHERE id=?")->execute([$bid]);
        notify((int)$b['tenant_id'], "Booking {$b['code']} ditolak.", 'bookings.php');
        flash('Booking ditolak. Kamar kembali tersedia untuk periode itu.', 'info');
    } else flash('Aksi tidak dapat diproses untuk status saat ini.', 'error');
    redirect('bookings.php');
}
$s = db()->prepare("SELECT b.*, r.name room_name, p.name kos, t.name tenant, t.phone, py.status pay_status, py.proof_path FROM bookings b JOIN rooms r ON r.id=b.room_id JOIN properties p ON p.id=r.property_id JOIN users t ON t.id=b.tenant_id JOIN payments py ON py.booking_id=b.id
  WHERE p.owner_id=? ORDER BY (py.status='waiting_verification') DESC, (b.status='pending') DESC, b.created_at DESC"); $s->execute([$u['id']]); $rows = $s->fetchAll();
include '../includes/header.php'; ?>
<div class="page-head"><p class="eyebrow"><a class="ulink" href="index.php">Dasbor</a></p><h1>Booking masuk</h1></div>
<div style="padding:24px 0 64px"><?php if (!$rows): ?><div class="empty"><p>Belum ada booking untuk kos Anda.</p></div><?php endif; ?>
<div class="blist"><?php foreach ($rows as $b):
  $proofOpen = $b['pay_status'] === 'waiting_verification' && in_array($b['status'], ['pending', 'approved'], true);
  $bookingOpen = !$proofOpen && $b['status'] === 'pending';
  [$yes, $no, $ask] = $proofOpen ? ['verify', 'fail', 'Tolak bukti pembayaran ini?'] : ['approve', 'reject', 'Tolak booking ini?'];
  $twa = wa_link($b['phone'], 'Halo ' . $b['tenant'] . ', saya pemilik ' . $b['kos'] . ' terkait booking ' . $b['code'] . '.'); ?>
 <article class="bitem"><div class="bitem-main"><p class="muted" style="margin:0"><?= e($b['code']) ?></p><h3><?= e($b['kos']) ?> · <?= e($b['room_name']) ?></h3>
  <p class="muted" style="margin:4px 0 0">Penyewa: <strong style="color:var(--ink)"><?= e($b['tenant']) ?></strong><?php if ($twa): ?> · <a class="ulink" href="<?= e($twa) ?>" target="_blank" rel="noopener"><?= e($b['phone']) ?> (WhatsApp)</a><?php elseif ($b['phone']): ?> · <?= e($b['phone']) ?><?php endif; ?></p>
  <p class="muted" style="margin:2px 0 0"><?= e(date('d M Y', strtotime($b['start_date']))) ?> – <?= e(date('d M Y', strtotime($b['end_date']))) ?> · <?= rupiah((int)$b['total_price']) ?></p>
  <p style="margin:10px 0 0;display:flex;gap:8px;flex-wrap:wrap"><?php
    if ($b['pay_status'] === 'waiting_verification') echo status_badge('waiting_verification');
    else { echo status_badge($b['status']); if (in_array($b['pay_status'], ['paid', 'failed'], true)) echo status_badge($b['pay_status']); } ?></p>
  <?php if ($b['proof_path']): ?><a class="bproof" href="../<?= e($b['proof_path']) ?>" target="_blank" rel="noopener" aria-label="Buka bukti pembayaran ukuran penuh"><img src="../<?= e($b['proof_path']) ?>" alt="Bukti pembayaran <?= e($b['code']) ?>" loading="lazy"></a>
  <?php elseif ($bookingOpen): ?><p class="muted" style="margin:10px 0 0">Belum ada bukti pembayaran.</p><?php endif; ?></div>
  <?php if ($proofOpen || $bookingOpen): ?><div class="bitem-act"><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
   <button class="btn sm" name="action" value="<?= $yes ?>">Terima</button>
   <button class="btn ghost sm" name="action" value="<?= $no ?>" onclick="return confirm('<?= e($ask) ?>')">Tolak</button></form></div><?php endif; ?></article><?php endforeach; ?></div></div>
<?php include '../includes/footer.php';
