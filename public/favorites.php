<?php
require_once __DIR__ . '/../backend/support.php';
$u = require_role('tenant', 'owner', 'admin'); $title = 'Favorit';
$s = db()->prepare("SELECT p.*, MIN(r.price_monthly) min_price, (SELECT path FROM property_images WHERE property_id=p.id ORDER BY is_cover DESC, sort_order LIMIT 1) cover
  FROM favorites f JOIN properties p ON p.id=f.property_id AND p.status='active' LEFT JOIN rooms r ON r.property_id=p.id AND r.status='available'
  WHERE f.user_id=? GROUP BY p.id ORDER BY MAX(f.created_at) DESC"); $s->execute([$u['id']]); $rows = $s->fetchAll();
include 'includes/header.php'; ?>
<div class="page-head"><p class="eyebrow">Tersimpan</p><h1>Kos favorit</h1></div>
<div style="padding:24px 0 64px"><?php if (!$rows): ?><div class="empty"><p>Belum ada kos favorit. Simpan kos dari halaman detail untuk membandingkannya nanti.</p><a class="btn" href="kos.php">Cari kos</a></div>
<?php else: ?><div class="grid"><?php foreach ($rows as $p) include 'includes/card.php'; ?></div><?php endif; ?></div>
<?php include 'includes/footer.php';
