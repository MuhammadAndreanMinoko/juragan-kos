<?php
require_once __DIR__ . '/../backend/helpers.php';
$title = 'Daftar'; $err = [];
$role = ($_GET['role'] ?? $_POST['role'] ?? '') === 'owner' ? 'owner' : 'tenant';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? '')); $phone = trim($_POST['phone'] ?? ''); $pw = $_POST['password'] ?? '';
    if ($name === '') $err['name'] = 'Nama wajib diisi.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err['email'] = 'Format email tidak valid.';
    if (!preg_match('/^(\+62|0)[0-9]{8,13}$/', $phone)) $err['phone'] = 'Nomor HP tidak valid (mis. 081234567890).';
    if (strlen($pw) < 8) $err['password'] = 'Kata sandi minimal 8 karakter.';
    if (!$err) {
        $c = db()->prepare("SELECT 1 FROM users WHERE email=?"); $c->execute([$email]);
        if ($c->fetch()) $err['email'] = 'Email sudah terdaftar.';
    }
    if (!$err) {
        $pdo = db(); $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO users (name,email,phone,password_hash,role) VALUES (?,?,?,?,?)")->execute([$name,$email,$phone,password_hash($pw, PASSWORD_DEFAULT),$role]);
        $id = (int)$pdo->lastInsertId();
        if ($role === 'owner') $pdo->prepare("INSERT INTO owner_profiles (user_id) VALUES (?)")->execute([$id]);
        $pdo->commit();
        session_regenerate_id(true); $_SESSION['uid'] = $id;
        flash('Akun berhasil dibuat. Selamat datang!'); redirect('index.php');
    }
}
function field($n,$l,$t='text'){ global $err; $v = $t==='password' ? '' : e($_POST[$n] ?? '');
  echo "<label for=\"$n\">$l</label><input id=\"$n\" name=\"$n\" type=\"$t\" value=\"$v\" required".(isset($err[$n])?" aria-invalid=\"true\" aria-describedby=\"{$n}-e\"":"").">";
  if (isset($err[$n])) echo "<div id=\"{$n}-e\" class=\"muted\" style=\"color:var(--bad)\">".e($err[$n])."</div>"; }
include 'includes/header.php'; ?>
<form class="form" method="post"><h1 style="margin-top:0"><?= $role==='owner' ? 'Daftar pemilik kos' : 'Buat akun' ?></h1>
<?= csrf_field() ?><input type="hidden" name="role" value="<?= $role ?>">
<?php field('name','Nama lengkap'); field('email','Email','email'); field('phone','Nomor HP','tel'); field('password','Kata sandi (min. 8 karakter)','password'); ?>
<button class="btn" style="width:100%;margin-top:24px">Daftar</button>
<p class="muted">Sudah punya akun? <a href="login.php">Masuk</a></p></form>
<?php include 'includes/footer.php';
