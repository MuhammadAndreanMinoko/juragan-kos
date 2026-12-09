<?php
require_once __DIR__ . '/../backend/support.php';
$u = require_role('tenant', 'owner');
$code = preg_replace('/[^A-Z0-9]/', '', strtoupper($_GET['code'] ?? $_POST['code'] ?? ''));
$sql = "SELECT b.*, r.name room_name, r.property_id, p.name kos, p.owner_id, py.id pay_id, py.status pay_status, py.proof_path, py.amount, op.business_name, op.ewallet_qr_path, ou.phone owner_phone
        FROM bookings b JOIN rooms r ON r.id=b.room_id JOIN properties p ON p.id=r.property_id JOIN payments py ON py.booking_id=b.id
        LEFT JOIN owner_profiles op ON op.user_id=p.owner_id JOIN users ou ON ou.id=p.owner_id WHERE b.code=? AND b.tenant_id=?";
$s = db()->prepare($sql); $s->execute([$code, $u['id']]); $b = $s->fetch();
if (!$b) { flash('Booking tidak ditemukan.', 'error'); redirect('bookings.php'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? '';
    try {
        if ($act === 'proof') {
            if (!in_array($b['status'], ['pending', 'approved'], true)) throw new RuntimeException('Booking ini sudah tidak aktif.');
            if ($b['pay_status'] === 'paid') throw new RuntimeException('Pembayaran sudah lunas.');
            $path = save_image($_FILES['proof'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'proofs');
            db()->prepare("UPDATE payments SET proof_path=?, status='waiting_verification' WHERE id=?")->execute([$path, $b['pay_id']]);
            if ($b['proof_path']) delete_upload($b['proof_path']);
            notify((int)$b['owner_id'], "Bukti pembayaran {$b['code']} menunggu verifikasi", 'owner/bookings.php');
            flash('Bukti pembayaran terkirim. Pemilik akan memverifikasinya.', 'info');
        } elseif ($act === 'cancel') {
            if (!in_array($b['status'], ['pending', 'approved'], true) || $b['pay_status'] === 'paid') throw new RuntimeException('Booking ini tidak dapat dibatalkan.');
            db()->prepare("UPDATE bookings SET status='cancelled' WHERE id=?")->execute([$b['id']]);
            notify((int)$b['owner_id'], "Booking {$b['code']} dibatalkan penyewa", 'owner/bookings.php');
            flash('Booking dibatalkan.', 'info'); redirect('bookings.php');
        }
    } catch (RuntimeException $e) { flash($e->getMessage(), 'error'); }
    redirect('pay.php?code=' . $b['code']);
}
$title = 'Pembayaran ' . $b['code'];
include 'includes/header.php'; ?>
<div class="page-head"><p class="eyebrow">Pembayaran</p><h1>Bayar lewat QR</h1></div>
<div class="paygrid">
 <div class="qrcard">
  <div class="qrbox"><?= $b['ewallet_qr_path'] ? '<img src="' . e($b['ewallet_qr_path']) . '" alt="QR e-wallet pemilik" width="240" height="240">' : qr_dummy_svg($b['code']) ?></div>
  <p class="qr-amount"><?= rupiah((int)$b['amount']) ?></p>
  <p class="muted" style="text-align:center;margin:0"><?= $b['business_name'] ? e($b['business_name']) : e($b['kos']) ?> · <?= e($b['code']) ?></p>
  <?php if (!$b['ewallet_qr_path']): ?><p class="demo-note">Mode demo: QR ini hanya contoh dan tidak dapat menerima pembayaran.</p><?php endif; ?>
 </div>
 <div class="paymain">
  <dl class="sum">
   <div><dt>Kos</dt><dd><a class="ulink" href="detail.php?id=<?= (int)$b['property_id'] ?>"><?= e($b['kos']) ?></a> · <?= e($b['room_name']) ?></dd></div>
   <div><dt>Periode</dt><dd><?= e(date('d M Y', strtotime($b['start_date']))) ?> – <?= e(date('d M Y', strtotime($b['end_date']))) ?> (<?= (int)$b['duration_months'] ?> bulan)</dd></div>
   <div><dt>Status booking</dt><dd><?= status_badge($b['status']) ?></dd></div>
   <div><dt>Status pembayaran</dt><dd><?= status_badge($b['pay_status']) ?></dd></div>
  </dl>
  <ol class="how"><li>Buka aplikasi e-wallet dan pindai QR di samping.</li><li>Bayar sesuai nominal <strong><?= rupiah((int)$b['amount']) ?></strong>.</li><li>Unggah tangkapan layar bukti pembayaran di bawah.</li></ol>
  <?php $wa = wa_link($b['owner_phone'], 'Halo, saya penyewa booking ' . $b['code'] . ' di ' . $b['kos'] . '.'); if ($wa): ?><p style="margin:0 0 24px"><a class="btn wa" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= wa_icon() ?>Tanya pemilik via WhatsApp</a></p><?php endif; ?>
  <?php if (in_array($b['status'], ['pending', 'approved'], true) && $b['pay_status'] !== 'paid'): ?>
  <form method="post" enctype="multipart/form-data" class="proof"><?= csrf_field() ?><input type="hidden" name="code" value="<?= e($b['code']) ?>"><input type="hidden" name="action" value="proof">
   <label for="proof">Bukti pembayaran (JPG, PNG, WebP, maks. 5 MB)</label><input id="proof" type="file" name="proof" accept="image/jpeg,image/png,image/webp" required>
   <button class="btn" style="margin-top:16px">Kirim bukti pembayaran</button></form>
  <?php endif; ?>
  <?php if ($b['proof_path']): ?><p class="muted" style="margin-top:20px">Bukti yang terkirim:</p><a href="<?= e($b['proof_path']) ?>" target="_blank" rel="noopener"><img class="proof-img" src="<?= e($b['proof_path']) ?>" alt="Bukti pembayaran" loading="lazy"></a><?php endif; ?>
  <?php if (in_array($b['status'], ['pending', 'approved'], true) && $b['pay_status'] !== 'paid'): ?>
  <form method="post" style="margin-top:24px" onsubmit="return confirm('Batalkan booking ini?')"><?= csrf_field() ?><input type="hidden" name="code" value="<?= e($b['code']) ?>"><input type="hidden" name="action" value="cancel"><button class="btn ghost sm">Batalkan booking</button></form><?php endif; ?>
 </div>
</div>
<?php include 'includes/footer.php';
