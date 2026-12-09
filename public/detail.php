<?php
require_once __DIR__ . '/../backend/support.php';
$id = (int)($_GET['id'] ?? 0); $u = current_user();
$s = db()->prepare("SELECT p.*, u.name owner_name, u.phone owner_phone FROM properties p JOIN users u ON u.id=p.owner_id WHERE p.id=?"); $s->execute([$id]); $p = $s->fetch();
$canSee = $p && ($p['status'] === 'active' || ($u && ($u['role'] === 'admin' || (int)$u['id'] === (int)$p['owner_id'])));
if (!$canSee) { http_response_code(404); $title = 'Kos tidak ditemukan'; include 'includes/header.php'; ?>
<div class="page-head"><h1>Kos tidak ditemukan</h1><p class="lead">Kos ini tidak ada atau belum tayang.</p><p><a class="btn" href="kos.php">Cari kos lain</a></p></div>
<?php include 'includes/footer.php'; exit; }
if ($p['status'] === 'active' && (!$u || (int)$u['id'] !== (int)$p['owner_id'])) db()->prepare("UPDATE properties SET views=views+1 WHERE id=?")->execute([$id]);
$q = db()->prepare("SELECT path FROM property_images WHERE property_id=? ORDER BY is_cover DESC, sort_order, id"); $q->execute([$id]); $imgs = $q->fetchAll();
$q = db()->prepare("SELECT f.name FROM facilities f JOIN property_facilities pf ON pf.facility_id=f.id WHERE pf.property_id=? ORDER BY f.name"); $q->execute([$id]); $facs = $q->fetchAll(PDO::FETCH_COLUMN);
$q = db()->prepare("SELECT r.*, EXISTS (SELECT 1 FROM bookings b WHERE b.room_id=r.id AND b.status='approved' AND b.end_date > CURDATE()) AS taken, EXISTS (SELECT 1 FROM bookings b WHERE b.room_id=r.id AND b.status='pending' AND b.end_date > CURDATE()) AS held FROM rooms r WHERE r.property_id=? ORDER BY r.price_monthly, r.name"); $q->execute([$id]); $rooms = $q->fetchAll();
$q = db()->prepare("SELECT rv.rating, rv.comment, rv.created_at, u.name FROM reviews rv JOIN users u ON u.id=rv.user_id WHERE rv.property_id=? AND rv.status='visible' ORDER BY rv.created_at DESC LIMIT 20"); $q->execute([$id]); $reviews = $q->fetchAll();
$avg = $reviews ? array_sum(array_column($reviews, 'rating')) / count($reviews) : 0;
$isFav = false; if ($u) { $q = db()->prepare("SELECT 1 FROM favorites WHERE user_id=? AND property_id=?"); $q->execute([$u['id'], $id]); $isFav = (bool)$q->fetch(); }
$title = $p['name']; $desc = mb_substr(trim(strip_tags((string)$p['description'])) ?: 'Kos ' . $p['type'] . ' di ' . $p['city'], 0, 155);
$minPrice = $rooms ? min(array_column($rooms, 'price_monthly')) : 0;
include 'includes/header.php'; ?>
<?php if ($p['status'] !== 'active'): ?><div class="flash info" role="status">Kos ini belum tayang (status: <?= status_badge($p['status']) ?>). Hanya Anda dan admin yang dapat melihatnya.</div><?php endif; ?>
<nav class="crumbs" aria-label="Jejak halaman"><a class="ulink" href="kos.php">Cari kos</a><span>/</span><span><?= e($p['city']) ?></span></nav>
<div class="dhead">
 <div><span class="tag"><?= e(ucfirst($p['type'])) ?></span><h1><?= e($p['name']) ?></h1>
  <p class="loc-line"><?= icon('pin', 18) ?><?= e(($p['district'] ? $p['district'] . ', ' : '') . $p['city']) ?> · <?= e($p['address']) ?></p>
  <?php if ($reviews): ?><p class="rate-line"><span class="stars-inline"><?= icon('star', 18) ?></span><strong><?= number_format($avg, 1, ',', '.') ?></strong> <span class="muted">· <?= count($reviews) ?> ulasan</span></p><?php endif; ?></div>
 <?php if ($u && (int)$u['id'] !== (int)$p['owner_id']): ?><form method="post" action="favorite.php"><?= csrf_field() ?><input type="hidden" name="property_id" value="<?= $id ?>"><input type="hidden" name="back" value="detail.php?id=<?= $id ?>"><button class="btn ghost" aria-pressed="<?= $isFav ? 'true' : 'false' ?>"><?= $isFav ? 'Hapus dari favorit' : 'Simpan ke favorit' ?></button></form><?php endif; ?>
</div>
<?php if ($imgs): ?><div class="dgal n<?= min(count($imgs), 5) ?>"><?php foreach (array_slice($imgs, 0, 5) as $i => $im): ?><figure><img src="<?= e($im['path']) ?>" alt="Foto <?= e($p['name']) ?> <?= $i + 1 ?>" <?= $i ? 'loading="lazy"' : 'fetchpriority="high"' ?>></figure><?php endforeach; ?></div>
<?php else: ?><div class="dgal n0"><div class="empty"><p>Pemilik belum mengunggah foto.</p></div></div><?php endif; ?>
<div class="dlayout">
 <div class="dmain">
  <?php if ($p['description']): ?><section><h2>Tentang kos ini</h2><p class="prose"><?= nl2br(e($p['description'])) ?></p></section><?php endif; ?>
  <?php if ($facs): ?><section><h2>Fasilitas</h2><ul class="facs"><?php foreach ($facs as $f): ?><li><?= icon('check', 18) ?><?= e($f) ?></li><?php endforeach; ?></ul></section><?php endif; ?>
  <?php if ($p['rules']): ?><section><h2>Peraturan kos</h2><p class="prose"><?= nl2br(e($p['rules'])) ?></p></section><?php endif; ?>
  <section id="kamar"><h2>Pilih kamar</h2>
  <?php if (!$rooms): ?><div class="empty"><p>Pemilik belum menambahkan kamar.</p></div><?php endif; ?>
  <?php foreach ($rooms as $r): $can = $r['status'] === 'available'; ?>
   <article class="room"><div class="room-info"><h3><?= e($r['name']) ?></h3>
    <p class="muted"><?= $r['size_m2'] ? e(rtrim(rtrim(number_format((float)$r['size_m2'], 1, ',', ''), '0'), ',')) . ' m² · ' : '' ?>Sewa minimal <?= (int)$r['min_duration_months'] ?> bulan · <?= !$can ? status_badge('maintenance') : ($r['taken'] ? '<span class="st st-rejected">Sudah disewa</span>' : ($r['held'] ? '<span class="st st-pending">Sedang dipesan</span>' : status_badge('available'))) ?></p>
    <div class="price big"><?= rupiah((int)$r['price_monthly']) ?> <small>/bln</small></div></div>
    <?php if (!$can): ?><p class="room-note">Kamar <?= e($r['name']) ?> sedang dalam perawatan dan belum bisa dipesan.</p>
    <?php elseif ($r['taken']): ?><p class="room-note taken">Kamar <?= e($r['name']) ?> sudah disewa dan tidak bisa dipesan lagi.</p>
    <?php elseif ($r['held']): ?><p class="room-note held">Kamar <?= e($r['name']) ?> sedang dalam proses pemesanan penyewa lain.</p>
    <?php elseif ($u && (int)$u['id'] !== (int)$p['owner_id'] && $u['role'] !== 'admin'): ?>
    <form class="room-book" method="post" action="book.php"><?= csrf_field() ?><input type="hidden" name="room_id" value="<?= (int)$r['id'] ?>">
     <div><label for="s<?= (int)$r['id'] ?>">Mulai sewa</label><input id="s<?= (int)$r['id'] ?>" type="date" name="start" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required></div>
     <div><label for="m<?= (int)$r['id'] ?>">Durasi (bulan)</label><input id="m<?= (int)$r['id'] ?>" type="number" name="months" min="<?= max(1, (int)$r['min_duration_months']) ?>" max="24" value="<?= max(1, (int)$r['min_duration_months']) ?>" required></div>
     <button class="btn">Booking</button></form>
    <?php elseif (!$u): ?><div class="room-book"><a class="btn" href="login.php">Masuk untuk memesan</a></div><?php endif; ?></article>
  <?php endforeach; ?></section>
  <section id="ulasan"><h2>Ulasan penghuni</h2>
  <?php if (!$reviews): ?><p class="muted">Belum ada ulasan untuk kos ini.</p><?php endif; ?>
  <div class="rv-list"><?php foreach ($reviews as $rv): ?><figure class="quote"><div class="stars" role="img" aria-label="Rating <?= (int)$rv['rating'] ?> dari 5"><?php for ($i = 0; $i < (int)$rv['rating']; $i++) echo icon('star', 16); ?></div><?php if ($rv['comment']): ?><p><?= e($rv['comment']) ?></p><?php endif; ?><figcaption class="who"><?= e($rv['name']) ?> <span class="muted">· <?= e(date('d M Y', strtotime($rv['created_at']))) ?></span></figcaption></figure><?php endforeach; ?></div></section>
 </div>
 <aside class="dside"><div class="sidecard">
  <p class="muted">Harga mulai dari</p><div class="price big"><?= $minPrice ? rupiah((int)$minPrice) . ' <small>/bln</small>' : '—' ?></div>
  <a class="btn full" href="#kamar">Lihat kamar</a>
  <?php $wa = wa_link($p['owner_phone'], 'Halo, saya tertarik dengan ' . $p['name'] . ' di Juragan Kos. Apakah masih ada kamar kosong?'); if ($wa): ?><a class="btn wa full" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= wa_icon() ?>Chat pemilik via WhatsApp</a><p class="wa-num"><?= e($p['owner_phone']) ?></p><?php endif; ?>
  <p class="muted" style="margin:16px 0 0">Dikelola oleh <strong style="color:var(--ink)"><?= e($p['owner_name']) ?></strong>. Pemilik akan mengonfirmasi booking Anda.</p></div></aside>
</div>
<?php include 'includes/footer.php';
