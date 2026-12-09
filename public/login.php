<?php
require_once __DIR__ . '/../backend/helpers.php';
$title = 'Masuk'; $error = '';
$lockout = false; // true = blokir 10 menit setelah 5 kali salah sandi (disarankan aktif saat situs sudah online)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $tries = $_SESSION['tries'] ?? ['n'=>0,'t'=>time()];
    if (time() - $tries['t'] > 600) $tries = ['n'=>0,'t'=>time()];
    if ($lockout && $tries['n'] >= 5) { $error = 'Terlalu banyak percobaan. Coba lagi dalam 10 menit.'; }
    else {
        $s = db()->prepare("SELECT * FROM users WHERE email=?"); $s->execute([$email]); $u = $s->fetch();
        if ($u && $u['status']==='active' && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
            session_regenerate_id(true); $_SESSION['uid'] = (int)$u['id']; unset($_SESSION['tries']);
            redirect(['owner'=>'owner/index.php','admin'=>'admin/index.php'][$u['role']] ?? 'index.php');
        }
        if ($lockout) { $tries['n']++; $_SESSION['tries'] = $tries; }
        $error = 'Email atau kata sandi salah.';
    }
}
include 'includes/header.php'; ?>
<div class="auth">
<form class="form in-auth" method="post"><h1>Masuk</h1><p class="muted" style="margin:0 0 8px;text-align:left">Lanjutkan ke akun Juragan Kos Anda.</p><?= csrf_field() ?>
<?php if ($error): ?><div class="flash error" role="alert"><?= e($error) ?></div><?php endif; ?>
<label for="email">Email</label><input id="email" name="email" type="email" required value="<?= e($_POST['email'] ?? '') ?>" autocomplete="username">
<label for="password">Kata sandi</label><input id="password" name="password" type="password" required autocomplete="current-password">
<button class="btn" style="width:100%;margin-top:28px">Masuk</button>
<p class="muted">Belum punya akun? <a href="register.php">Daftar</a></p></form>
<div class="auth-photo"><img src="assets/img/kos-teras.jpg" alt="Teras kamar kos dengan pintu terbuka dan pohon kamboja" width="459" height="668"></div>
</div>
<?php include 'includes/footer.php';
