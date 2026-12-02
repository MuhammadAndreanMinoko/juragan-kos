<?php
$base = '../';
require_once __DIR__ . '/../../backend/support.php';
$u = require_role('owner'); $title = 'Pembayaran & WhatsApp';
$s = db()->prepare("SELECT * FROM owner_profiles WHERE user_id=?"); $s->execute([$u['id']]); $op = $s->fetch();
if (!$op) { db()->prepare("INSERT INTO owner_profiles (user_id) VALUES (?)")->execute([$u['id']]); $s->execute([$u['id']]); $op = $s->fetch(); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $phone = trim($_POST['phone'] ?? '');
        if (!wa_link($phone)) throw new RuntimeException('Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.');
        $biz = mb_substr(trim($_POST['business_name'] ?? ''), 0, 160) ?: null; $path = $op['ewallet_qr_path'];
        if (isset($_POST['remove_qr']) && $path) { delete_upload($path); $path = null; }
        $files = files_list('qr');
        if ($files) { $new = save_image($files[0], 'qr'); if ($path) delete_upload($path); $path = $new; }
        db()->prepare("UPDATE users SET phone=? WHERE id=?")->execute([$phone, $u['id']]);
        db()->prepare("UPDATE owner_profiles SET business_name=?, ewallet_qr_path=? WHERE user_id=?")->execute([$biz, $path, $u['id']]);
        flash('Pengaturan pembayaran disimpan.', 'info');
    } catch (RuntimeException $e) { flash($e->getMessage(), 'error'); }
    redirect('payment.php');
}
$q = db()->prepare("SELECT phone FROM users WHERE id=?"); $q->execute([$u['id']]); $curPhone = (string)$q->fetchColumn();
include '../includes/header.php'; ?>
<div class="page-head"><p class="eyebrow"><a class="ulink" href="index.php">Dasbor</a></p><h1>Pembayaran &amp; WhatsApp</h1><p class="lead">Penyewa melihat QR dan nomor WhatsApp ini. Jika QR belum diunggah, sistem menampilkan QR contoh (demo).</p></div>
<div class="paygrid" style="padding-bottom:64px">
 <div class="qrcard"><div class="qrbox"><?= $op['ewallet_qr_path'] ? '<img src="../' . e($op['ewallet_qr_path']) . '" alt="QR e-wallet Anda" width="240" height="240">' : qr_dummy_svg('contoh-' . $u['id']) ?></div>
  <?php if (!$op['ewallet_qr_path']): ?><p class="demo-note">QR contoh (demo). Unggah QR e-wallet Anda yang asli.</p><?php endif; ?></div>
 <form class="oform" method="post" enctype="multipart/form-data" style="margin:0"><?= csrf_field() ?>
  <label for="wa">Nomor WhatsApp (dihubungi penyewa)</label><input id="wa" name="phone" type="tel" inputmode="tel" value="<?= e($curPhone) ?>" placeholder="0812 3456 7890" required>
  <label for="bn">Nama usaha / penerima</label><input id="bn" name="business_name" value="<?= e($op['business_name'] ?? '') ?>" maxlength="160">
  <label for="qr">Unggah QR e-wallet (JPG, PNG, WebP)</label><input id="qr" type="file" name="qr" accept="image/jpeg,image/png,image/webp">
  <?php if ($op['ewallet_qr_path']): ?><label class="check"><input type="checkbox" name="remove_qr" value="1">Hapus QR dan kembali ke QR contoh</label><?php endif; ?>
  <button class="btn lg" style="margin-top:20px">Simpan</button></form></div>
<?php include '../includes/footer.php';
