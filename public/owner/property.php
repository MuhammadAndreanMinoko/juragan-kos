<?php
$base = '../';
require_once __DIR__ . '/../../backend/support.php';
$u = require_role('owner');
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0); $p = null;
if ($id) { $s = db()->prepare("SELECT * FROM properties WHERE id=? AND owner_id=?"); $s->execute([$id, $u['id']]); $p = $s->fetch(); if (!$p) { flash('Kos tidak ditemukan.', 'error'); redirect('index.php'); } }
$err = []; $facilities = db()->query("SELECT * FROM facilities ORDER BY name")->fetchAll();
$imgs = []; $chosen = [];
if ($p) { $s = db()->prepare("SELECT * FROM property_images WHERE property_id=? ORDER BY is_cover DESC, sort_order, id"); $s->execute([$id]); $imgs = $s->fetchAll();
          $s = db()->prepare("SELECT facility_id FROM property_facilities WHERE property_id=?"); $s->execute([$id]); $chosen = array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN)); }
$v = $p ?? ['name' => '', 'type' => 'putra', 'city' => '', 'district' => '', 'address' => '', 'description' => '', 'rules' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['name', 'city', 'district', 'address', 'description', 'rules'] as $k) $v[$k] = trim($_POST[$k] ?? '');
    $v['type'] = in_array($_POST['type'] ?? '', ['putra', 'putri', 'campur'], true) ? $_POST['type'] : '';
    $chosen = array_map('intval', (array)($_POST['fac'] ?? []));
    if ($v['name'] === '' || mb_strlen($v['name']) > 160) $err['name'] = 'Nama kos wajib diisi (maks. 160 karakter).';
    if ($v['type'] === '') $err['type'] = 'Pilih tipe kos.';
    if ($v['city'] === '') $err['city'] = 'Kota wajib diisi.';
    if ($v['address'] === '') $err['address'] = 'Alamat wajib diisi.';
    $files = files_list('images');
    if (count($files) > 8) $err['images'] = 'Maksimal 8 foto sekali unggah.';
    if (!$err) {
        $pdo = db(); $saved = [];
        try {
            foreach ($files as $f) $saved[] = save_image($f, 'props');
            $pdo->beginTransaction();
            if ($p) {
                $st = $p['status'] === 'rejected' ? 'pending' : $p['status'];
                $pdo->prepare("UPDATE properties SET name=?,type=?,city=?,district=?,address=?,description=?,rules=?,status=? WHERE id=? AND owner_id=?")
                    ->execute([$v['name'], $v['type'], $v['city'], $v['district'] ?: null, $v['address'], $v['description'] ?: null, $v['rules'] ?: null, $st, $id, $u['id']]);
            } else {
                $pdo->prepare("INSERT INTO properties (owner_id,name,type,city,district,address,description,rules) VALUES (?,?,?,?,?,?,?,?)")
                    ->execute([$u['id'], $v['name'], $v['type'], $v['city'], $v['district'] ?: null, $v['address'], $v['description'] ?: null, $v['rules'] ?: null]);
                $id = (int)$pdo->lastInsertId();
            }
            $pdo->prepare("DELETE FROM property_facilities WHERE property_id=?")->execute([$id]);
            $ins = $pdo->prepare("INSERT IGNORE INTO property_facilities (property_id,facility_id) SELECT ?, id FROM facilities WHERE id=?");
            foreach (array_unique($chosen) as $fid) $ins->execute([$id, $fid]);
            // hapus foto terpilih
            $removed = [];
            foreach (array_map('intval', (array)($_POST['del'] ?? [])) as $iid) {
                $q = $pdo->prepare("SELECT path FROM property_images WHERE id=? AND property_id=?"); $q->execute([$iid, $id]);
                if ($path = $q->fetchColumn()) { $pdo->prepare("DELETE FROM property_images WHERE id=?")->execute([$iid]); $removed[] = $path; }
            }
            $max = (int)$pdo->query("SELECT COALESCE(MAX(sort_order),0) FROM property_images WHERE property_id=$id")->fetchColumn();
            $addI = $pdo->prepare("INSERT INTO property_images (property_id,path,is_cover,sort_order) VALUES (?,?,0,?)");
            foreach ($saved as $i => $path) $addI->execute([$id, $path, $max + $i + 1]);
            // tentukan sampul
            $cover = (int)($_POST['cover'] ?? 0);
            $q = $pdo->prepare("SELECT id FROM property_images WHERE id=? AND property_id=?"); $q->execute([$cover, $id]);
            if (!$q->fetch()) { $q = $pdo->prepare("SELECT id FROM property_images WHERE property_id=? ORDER BY is_cover DESC, sort_order, id LIMIT 1"); $q->execute([$id]); $cover = (int)$q->fetchColumn(); }
            if ($cover) { $pdo->prepare("UPDATE property_images SET is_cover=0 WHERE property_id=?")->execute([$id]); $pdo->prepare("UPDATE property_images SET is_cover=1 WHERE id=?")->execute([$cover]); }
            $pdo->commit();
            foreach ($removed as $path) delete_upload($path);
            flash($p ? 'Perubahan disimpan.' : 'Kos dikirim untuk ditinjau admin. Tambahkan kamar agar bisa dipesan.', 'info');
            redirect($p ? 'property.php?id=' . $id : 'rooms.php?property_id=' . $id);
        } catch (RuntimeException $e) { if ($pdo->inTransaction()) $pdo->rollBack(); foreach ($saved as $sp) delete_upload($sp); $err['images'] = $e->getMessage(); }
        catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); foreach ($saved as $sp) delete_upload($sp); error_log($e->getMessage()); $err['name'] = 'Gagal menyimpan. Coba lagi.'; }
    }
}
$title = $p ? 'Ubah kos' : 'Pasang kos baru';
function ferr($k) { global $err; return isset($err[$k]) ? '<div class="field-err" role="alert">' . e($err[$k]) . '</div>' : ''; }
include '../includes/header.php'; ?>
<div class="page-head"><p class="eyebrow"><a class="ulink" href="index.php">Dasbor</a></p><h1><?= e($title) ?></h1></div>
<form class="oform" method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
 <fieldset class="fs"><legend>Informasi dasar</legend>
  <label for="name">Nama kos</label><input id="name" name="name" value="<?= e($v['name']) ?>" required maxlength="160"><?= ferr('name') ?>
  <div class="two"><div><label for="type">Tipe</label><select id="type" name="type"><?php foreach (['putra', 'putri', 'campur'] as $t): ?><option value="<?= $t ?>" <?= $v['type'] === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option><?php endforeach; ?></select><?= ferr('type') ?></div>
  <div><label for="city">Kota</label><input id="city" name="city" value="<?= e($v['city']) ?>" required><?= ferr('city') ?></div></div>
  <div class="two"><div><label for="district">Kecamatan</label><input id="district" name="district" value="<?= e($v['district']) ?>"></div>
  <div><label for="address">Alamat</label><input id="address" name="address" value="<?= e($v['address']) ?>" required><?= ferr('address') ?></div></div>
  <label for="description">Deskripsi</label><textarea id="description" name="description" rows="5"><?= e($v['description']) ?></textarea>
  <label for="rules">Peraturan kos</label><textarea id="rules" name="rules" rows="3"><?= e($v['rules']) ?></textarea></fieldset>
 <fieldset class="fs"><legend>Fasilitas</legend><div class="facgrid"><?php foreach ($facilities as $f): ?><label class="check"><input type="checkbox" name="fac[]" value="<?= (int)$f['id'] ?>" <?= in_array((int)$f['id'], $chosen, true) ? 'checked' : '' ?>><?= e($f['name']) ?></label><?php endforeach; ?></div></fieldset>
 <fieldset class="fs"><legend>Foto kos</legend>
  <?php if ($imgs): ?><div class="imgmgr"><?php foreach ($imgs as $im): ?><div class="imgitem"><img src="../<?= e($im['path']) ?>" alt="Foto kos" loading="lazy">
   <label class="check"><input type="radio" name="cover" value="<?= (int)$im['id'] ?>" <?= $im['is_cover'] ? 'checked' : '' ?>>Sampul</label>
   <label class="check del"><input type="checkbox" name="del[]" value="<?= (int)$im['id'] ?>">Hapus</label></div><?php endforeach; ?></div><?php endif; ?>
  <label for="images">Tambah foto (JPG, PNG, WebP · maks. 5 MB per foto · hingga 8 foto)</label>
  <input id="images" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple><?= ferr('images') ?>
  <div class="preview" id="preview" aria-live="polite"></div>
  <p class="muted">Foto pertama menjadi sampul jika Anda belum memilih. Tampilkan lorong, kamar, dan kamar mandi apa adanya.</p></fieldset>
 <div class="oform-act"><button class="btn lg"><?= $p ? 'Simpan perubahan' : 'Kirim untuk ditinjau' ?></button><a class="btn ghost lg" href="index.php">Batal</a></div>
</form>
<?php if ($p): ?><section class="danger-zone" aria-labelledby="dz"><h2 id="dz">Hapus kos</h2>
 <p class="muted">Menghapus kos akan menghapus semua kamar, foto, dan riwayat booking-nya secara permanen. Penyewa dengan booking aktif akan diberi tahu. Jika hanya ingin berhenti menerima penyewa, sembunyikan saja kosnya.</p>
 <form method="post" action="property_delete.php" class="row" onsubmit="return confirm('Hapus kos ini beserta semua kamar, foto, dan riwayat bookingnya secara permanen? Tindakan ini tidak bisa dibatalkan.')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
 <?php if ($p['status'] === 'active'): ?><button class="btn ghost" name="action" value="hide">Sembunyikan kos</button><?php elseif ($p['status'] === 'hidden'): ?><button class="btn ghost" name="action" value="show">Tayangkan lagi</button><?php endif; ?>
 <button class="btn danger" name="action" value="delete">Hapus permanen</button></form></section><?php endif; ?>
<?php include '../includes/footer.php';
