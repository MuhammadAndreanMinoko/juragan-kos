<?php
$base = '../';
require_once __DIR__ . '/../../backend/support.php';
$u = require_role('admin'); $title = 'Panel admin';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $pid = (int)($_POST['property_id'] ?? 0); $map = ['approve' => 'active', 'reject' => 'rejected', 'hide' => 'hidden'];
    $st = $map[$_POST['action'] ?? ''] ?? null;
    if ($st) {
        $s = db()->prepare("SELECT owner_id, name FROM properties WHERE id=?"); $s->execute([$pid]); $p = $s->fetch();
        if ($p) { db()->prepare("UPDATE properties SET status=? WHERE id=?")->execute([$st, $pid]);
            notify((int)$p['owner_id'], $st === 'active' ? "Kos {$p['name']} sudah tayang" : "Kos {$p['name']} berstatus " . $st, 'owner/index.php'); flash('Status kos diperbarui.', 'info'); }
    }
    redirect('index.php');
}
$cnt = fn($sql) => (int)db()->query($sql)->fetchColumn();
$stat = ['Pengguna' => $cnt("SELECT COUNT(*) FROM users"), 'Kos tayang' => $cnt("SELECT COUNT(*) FROM properties WHERE status='active'"), 'Menunggu ditinjau' => $cnt("SELECT COUNT(*) FROM properties WHERE status='pending'"), 'Booking' => $cnt("SELECT COUNT(*) FROM bookings")];
$rows = db()->query("SELECT p.*, u.name owner_name, (SELECT COUNT(*) FROM rooms WHERE property_id=p.id) n_rooms FROM properties p JOIN users u ON u.id=p.owner_id ORDER BY (p.status='pending') DESC, p.created_at DESC LIMIT 100")->fetchAll();
include '../includes/header.php'; ?>
<div class="page-head"><p class="eyebrow">Admin</p><h1>Tinjau kos</h1></div>
<div class="stats"><?php foreach ($stat as $k => $v): ?><div class="stat"><strong><?= $v ?></strong><span><?= e($k) ?></span></div><?php endforeach; ?></div>
<section class="dsec"><?php if (!$rows): ?><div class="empty"><p>Belum ada kos.</p></div><?php endif; ?>
<div class="blist"><?php foreach ($rows as $p): ?><article class="bitem"><div class="bitem-main"><h3><a class="ulink" href="../detail.php?id=<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a></h3>
 <p class="muted" style="margin:4px 0 8px"><?= e(ucfirst($p['type'])) ?> · <?= e($p['city']) ?> · pemilik <?= e($p['owner_name']) ?> · <?= (int)$p['n_rooms'] ?> kamar</p><?= status_badge($p['status']) ?></div>
 <div class="bitem-act"><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="property_id" value="<?= (int)$p['id'] ?>">
 <?php if ($p['status'] !== 'active'): ?><button class="btn sm" name="action" value="approve">Setujui</button><?php endif; ?>
 <?php if ($p['status'] === 'pending'): ?><button class="btn ghost sm" name="action" value="reject">Tolak</button><?php endif; ?>
 <?php if ($p['status'] === 'active'): ?><button class="btn ghost sm" name="action" value="hide">Sembunyikan</button><?php endif; ?></form></div></article><?php endforeach; ?></div></section>
<?php include '../includes/footer.php';
