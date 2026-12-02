<?php require_once __DIR__ . '/../../backend/helpers.php'; $u = current_user(); $f = flash();
$root = $base ?? '';
$here = basename($_SERVER['SCRIPT_NAME'] ?? '');
$desc = $desc ?? 'Cari kos putra, putri, dan campur langsung dari pemiliknya. Bandingkan harga, fasilitas, dan ulasan penghuni sebelum memesan.'; ?>
<!doctype html><html lang="id" class="no-js"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<script>document.documentElement.className='js'</script>
<title><?= e($title ?? 'Juragan Kos') ?> · Juragan Kos</title>
<meta name="description" content="<?= e($desc) ?>"><meta name="theme-color" content="#F4F0E6">
<meta property="og:title" content="<?= e($title ?? 'Juragan Kos') ?> · Juragan Kos"><meta property="og:description" content="<?= e($desc) ?>"><meta property="og:type" content="website"><meta property="og:locale" content="id_ID">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 26 32'%3E%3Crect x='1' y='1' width='24' height='30' rx='3' fill='%23BF2E1C'/%3E%3Crect x='5' y='5' width='16' height='10' rx='1.5' fill='none' stroke='%23F4F0E6' stroke-width='1.6'/%3E%3Crect x='5' y='18' width='16' height='9' rx='1.5' fill='none' stroke='%23F4F0E6' stroke-width='1.6'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $root ?>assets/css/app.css"></head><body>
<a class="skip" href="#main">Lewati ke konten</a>
<header class="nav"><div class="wrap">
<a class="logo" href="<?= $root ?>index.php" aria-label="Juragan Kos, beranda"><svg class="logo-mark" viewBox="0 0 26 32" aria-hidden="true"><rect x="1" y="1" width="24" height="30" rx="3" fill="#BF2E1C"/><rect x="5" y="5" width="16" height="10" rx="1.5" fill="none" stroke="#F4F0E6" stroke-width="1.6"/><rect x="5" y="18" width="16" height="9" rx="1.5" fill="none" stroke="#F4F0E6" stroke-width="1.6"/><circle cx="20" cy="16.5" r="1.3" fill="#F4F0E6"/></svg><span class="wm">Juragan <span>Kos</span></span></a>
<button class="nav-toggle" type="button" aria-expanded="false" aria-controls="menu"><i aria-hidden="true"></i><span>Menu</span></button>
<nav class="nav-links" id="menu" aria-label="Utama"><a href="<?= $root ?>kos.php"<?= $here==='kos.php' ? ' aria-current="page"' : '' ?>>Cari kos</a>
<?php if ($u): ?><?php if ($u['role']==='owner'): ?><a href="<?= $root ?>owner/index.php"<?= strpos($_SERVER['SCRIPT_NAME'] ?? '','/owner/')!==false ? ' aria-current="page"' : '' ?>>Dasbor</a>
<?php elseif ($u['role']==='admin'): ?><a href="<?= $root ?>admin/index.php">Admin</a>
<?php else: ?><a href="<?= $root ?>bookings.php"<?= $here==='bookings.php' ? ' aria-current="page"' : '' ?>>Booking saya</a><a href="<?= $root ?>favorites.php"<?= $here==='favorites.php' ? ' aria-current="page"' : '' ?>>Favorit</a><?php endif; ?>
<form method="post" action="<?= $root ?>logout.php"><?= csrf_field() ?><button class="btn ghost sm">Keluar</button></form>
<?php else: ?><a href="<?= $root ?>register.php?role=owner">Pasang kos</a><a href="<?= $root ?>login.php"<?= $here==='login.php' ? ' aria-current="page"' : '' ?>>Masuk</a><a class="btn sm" href="<?= $root ?>register.php">Daftar</a><?php endif; ?></nav></div></header>
<main id="main"<?= empty($bare) ? ' class="wrap"' : '' ?>><?php if ($f): ?><div class="<?= empty($bare) ? '' : 'wrap ' ?>flash <?= e($f[1]) ?>" role="status"><?= e($f[0]) ?></div><?php endif; ?>
