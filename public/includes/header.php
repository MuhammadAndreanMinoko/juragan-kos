<?php require_once __DIR__ . '/../../backend/helpers.php'; $u = current_user(); $f = flash(); ?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title ?? 'Juragan Kos') ?> · Juragan Kos</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/app.css"></head><body>
<header class="nav"><div class="wrap"><a class="logo" href="index.php">JURAGAN <span>KOS</span></a>
<nav class="nav-links" aria-label="Utama"><a href="kos.php">Cari kos</a>
<?php if ($u): ?><a href="<?= $u['role']==='owner' ? 'owner/index.php' : ($u['role']==='admin' ? 'admin/index.php' : 'favorites.php') ?>"><?= e($u['name']) ?></a>
<form method="post" action="logout.php" style="margin:0"><?= csrf_field() ?><button class="btn ghost">Keluar</button></form>
<?php else: ?><a href="login.php">Masuk</a><a class="btn" href="register.php">Daftar</a><?php endif; ?></nav></div></header>
<main<?= empty($bare) ? ' class="wrap"' : '' ?>><?php if ($f): ?><div class="<?= empty($bare) ? '' : 'wrap ' ?>flash <?= e($f[1]) ?>" role="status"><?= e($f[0]) ?></div><?php endif; ?>
