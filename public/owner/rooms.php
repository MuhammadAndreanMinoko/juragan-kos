<?php
$base = '../';
require_once __DIR__ . '/../../backend/support.php';
$u = require_role('owner'); $pid = (int)($_GET['property_id'] ?? $_POST['property_id'] ?? 0);
$s = db()->prepare("SELECT * FROM properties WHERE id=? AND owner_id=?"); $s->execute([$pid, $u['id']]); $p = $s->fetch();
if (!$p) { flash('Kos tidak ditemukan.', 'error'); redirect('index.php'); }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $act = $_POST['action'] ?? ''; $rid = (int)($_POST['room_id'] ?? 0);
    try {
        if ($act === 'add') {
            $name = trim($_POST['name'] ?? ''); $price = (int)($_POST['price'] ?? 0); $size = trim($_POST['size'] ?? ''); $min = max(1, min(24, (int)($_POST['min'] ?? 1)));
            if ($name === '' || mb_strlen($name) > 80) throw new RuntimeException('Nama kamar wajib diisi.');
            if ($price < 50000) throw new RuntimeException('Harga bulanan minimal Rp 50.000.');
            $area = null;
            if ($size !== '') { $area = parse_room_size($size); if ($area === null) throw new RuntimeException('Ukuran tidak valid. Tulis seperti 3x4 (panjang x lebar, dalam meter).'); }
            db()->prepare("INSERT INTO rooms (property_id,name,price_monthly,size_m2,min_duration_months) VALUES (?,?,?,?,?)")->execute([$pid, $name, $price, $area, $min]);
            flash('Kamar ditambahkan.', 'info');
        } elseif ($act === 'toggle') {
            db()->prepare("UPDATE rooms SET status = IF(status='available','maintenance','available') WHERE id=? AND property_id=?")->execute([$rid, $pid]); flash('Status kamar diperbarui.', 'info');
        } elseif ($act === 'delete') {
            db()->prepare("DELETE FROM rooms WHERE id=? AND property_id=?")->execute([$rid, $pid]); flash('Kamar dihapus.', 'info');
        }
    } catch (RuntimeException $e) { flash($e->getMessage(), 'error'); }
    catch (PDOException $e) { flash($e->getCode() === '23000' ? 'Nama kamar sudah dipakai, atau kamar ini punya riwayat booking sehingga tidak bisa dihapus (ubah ke perawatan).' : 'Gagal menyimpan.', 'error'); }
    redirect('rooms.php?property_id=' . $pid);
}
$s = db()->prepare("SELECT * FROM rooms WHERE property_id=? ORDER BY name"); $s->execute([$pid]); $rooms = $s->fetchAll();
$title = 'Kamar ' . $p['name'];
include '../includes/header.php'; ?>
<div class="page-head"><p class="eyebrow"><a class="ulink" href="index.php">Dasbor</a> / <?= e($p['name']) ?></p><h1>Kamar</h1></div>
<div class="roomsgrid">
 <section><?php if (!$rooms): ?><div class="empty"><p>Belum ada kamar. Tambahkan kamar pertama di samping.</p></div><?php endif; ?>
  <div class="tbl"><?php foreach ($rooms as $r): ?><div class="trow"><div><strong><?= e($r['name']) ?></strong><div class="muted"><?= rupiah((int)$r['price_monthly']) ?>/bln · min. <?= (int)$r['min_duration_months'] ?> bln<?= $r['size_m2'] ? ' · ' . e((string)(float)$r['size_m2']) . ' m²' : '' ?></div></div>
   <div><?= status_badge($r['status']) ?></div>
   <div class="trow-act"><form method="post"><?= csrf_field() ?><input type="hidden" name="property_id" value="<?= $pid ?>"><input type="hidden" name="room_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="toggle"><button class="btn ghost sm"><?= $r['status'] === 'available' ? 'Set perawatan' : 'Set tersedia' ?></button></form>
   <form method="post" onsubmit="return confirm('Hapus kamar ini?')"><?= csrf_field() ?><input type="hidden" name="property_id" value="<?= $pid ?>"><input type="hidden" name="room_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn ghost sm">Hapus</button></form></div></div><?php endforeach; ?></div>
  <p style="margin-top:24px"><a class="btn ghost" href="property.php?id=<?= $pid ?>">Ubah detail &amp; foto</a></p></section>
 <form class="oform" method="post" style="margin:0"><?= csrf_field() ?><input type="hidden" name="property_id" value="<?= $pid ?>"><input type="hidden" name="action" value="add"><h2 style="font-size:1.3rem">Tambah kamar</h2>
  <label for="rn">Nama / nomor kamar</label><input id="rn" name="name" placeholder="mis. A1" required maxlength="80">
  <label for="rp">Harga per bulan (Rp)</label><input id="rp" type="number" name="price" min="50000" step="10000" required>
  <div class="two"><div><label for="rs">Ukuran kamar</label><input id="rs" name="size" placeholder="mis. 3x4" autocomplete="off" aria-describedby="rs-h"></div><div><label for="rm">Sewa minimal (bln)</label><input id="rm" type="number" name="min" min="1" max="24" value="1"></div></div>
  <p class="muted" id="rs-h" style="margin:10px 0 0;font-size:.85rem">Ukuran: tulis panjang x lebar dalam meter, cukup <strong>3x4</strong>. Boleh dikosongkan.</p>
  <button class="btn full" style="margin-top:16px">Tambah kamar</button></form>
</div>
<?php include '../includes/footer.php';
