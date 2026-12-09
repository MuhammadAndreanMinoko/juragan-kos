<?php
require_once __DIR__ . '/../backend/helpers.php';
$title = 'Cari kos';
$q = trim($_GET['q'] ?? ''); $type = $_GET['type'] ?? ''; $min = (int)($_GET['min'] ?? 0); $max = (int)($_GET['max'] ?? 0);
$dur = (int)($_GET['dur'] ?? 0); $avail = isset($_GET['avail']); $fac = array_map('intval', (array)($_GET['fac'] ?? []));
$sort = $_GET['sort'] ?? 'new';
$w = ["p.status='active'"]; $a = [];
if ($q !== '') { $w[] = "(p.name LIKE ? OR p.city LIKE ? OR p.district LIKE ? OR p.address LIKE ?)"; array_push($a, ...array_fill(0, 4, "%$q%")); }
if (in_array($type, ['putra','putri','campur'], true)) { $w[] = "p.type=?"; $a[] = $type; }
foreach ($fac as $f) { $w[] = "EXISTS (SELECT 1 FROM property_facilities pf WHERE pf.property_id=p.id AND pf.facility_id=?)"; $a[] = $f; }
$having = [];
if ($min > 0) { $having[] = "MIN(r.price_monthly) >= ?"; $a[] = $min; }
if ($max > 0) { $having[] = "MIN(r.price_monthly) <= ?"; $a[] = $max; }
$roomCond = "r.status='available'";
if ($dur > 0) { $roomCond .= " AND r.min_duration_months <= " . $dur; }
if ($avail) { $roomCond .= " AND NOT EXISTS (SELECT 1 FROM bookings b WHERE b.room_id=r.id AND b.status IN ('pending','approved') AND CURDATE() >= b.start_date AND CURDATE() < b.end_date)"; }
$order = ['cheap'=>'min_price ASC','pricey'=>'min_price DESC','popular'=>'p.views DESC'][$sort] ?? 'p.created_at DESC';
$sql = "SELECT p.*, MIN(r.price_monthly) min_price, (SELECT path FROM property_images WHERE property_id=p.id ORDER BY is_cover DESC, sort_order LIMIT 1) cover
        FROM properties p " . ($avail || $dur > 0 ? "JOIN" : "LEFT JOIN") . " rooms r ON r.property_id=p.id AND $roomCond
        WHERE " . implode(' AND ', $w) . " GROUP BY p.id" . ($having ? " HAVING " . implode(' AND ', $having) : "") . " ORDER BY $order LIMIT 60";
$s = db()->prepare($sql); $s->execute($a); $rows = $s->fetchAll();
$facilities = db()->query("SELECT * FROM facilities ORDER BY name")->fetchAll();
include 'includes/header.php'; ?>
<div class="page-head"><p class="eyebrow">Pencarian</p><h1>Cari kos</h1></div>
<div class="layout">
<details class="fbox" open><summary>Filter pencarian</summary>
<form class="filters" method="get" aria-label="Filter pencarian">
<label for="q">Nama / lokasi</label><input id="q" name="q" value="<?= e($q) ?>">
<label for="min">Harga minimum (Rp)</label><input id="min" type="number" min="0" step="50000" name="min" value="<?= $min ?: '' ?>">
<label for="max">Harga maksimum (Rp)</label><input id="max" type="number" min="0" step="50000" name="max" value="<?= $max ?: '' ?>">
<label for="type">Tipe kos</label><select id="type" name="type"><option value="">Semua</option>
<?php foreach (['putra','putri','campur'] as $t): ?><option value="<?= $t ?>" <?= $type===$t?'selected':'' ?>><?= ucfirst($t) ?></option><?php endforeach; ?></select>
<label for="dur">Durasi sewa (bulan)</label><select id="dur" name="dur"><option value="">Bebas</option>
<?php foreach ([1,3,6,12] as $d): ?><option value="<?= $d ?>" <?= $dur===$d?'selected':'' ?>><?= $d ?> bulan</option><?php endforeach; ?></select>
<fieldset><legend>Fasilitas</legend>
<?php foreach ($facilities as $f): ?><label class="check"><input type="checkbox" name="fac[]" value="<?= $f['id'] ?>" <?= in_array((int)$f['id'],$fac,true)?'checked':'' ?>><?= e($f['name']) ?></label><?php endforeach; ?></fieldset>
<label class="check" style="margin-top:14px"><input type="checkbox" name="avail" <?= $avail?'checked':'' ?>>Hanya kamar tersedia</label>
<label for="sort">Urutkan</label><select id="sort" name="sort">
<?php foreach (['new'=>'Terbaru','cheap'=>'Harga terendah','pricey'=>'Harga tertinggi','popular'=>'Terpopuler'] as $k=>$v): ?><option value="<?= $k ?>" <?= $sort===$k?'selected':'' ?>><?= $v ?></option><?php endforeach; ?></select>
<button class="btn full">Terapkan filter</button></form></details>
<section aria-live="polite"><div class="results-head"><p class="muted"><strong style="color:var(--ink)"><?= count($rows) ?></strong> kos ditemukan</p><?php if ($q !== '' || $type || $min || $max || $dur || $avail || $fac): ?><a class="ulink muted" href="kos.php">Hapus semua filter</a><?php endif; ?></div>
<?php if (!$rows): ?><div class="empty"><p>Tidak ada kos yang cocok. Coba longgarkan filter.</p><a class="btn ghost" href="kos.php">Tampilkan semua kos</a></div><?php else: ?><div class="grid"><?php foreach ($rows as $p) include 'includes/card.php'; ?></div><?php endif; ?></section></div>
<?php include 'includes/footer.php';
