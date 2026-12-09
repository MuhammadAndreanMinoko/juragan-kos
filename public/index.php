<?php
require_once __DIR__ . '/../backend/helpers.php';
$title = 'Cari kos yang tepat'; $bare = true;
$img = __DIR__ . '/assets/img/';
$extra = array_filter(['kamar-tidur.jpg' => 'Kamar tidur kos', 'kamar-mandi.jpg' => 'Kamar mandi kos'], fn($k) => is_file($img . $k), ARRAY_FILTER_USE_KEY);
$sel = "SELECT p.*, MIN(r.price_monthly) min_price, (SELECT path FROM property_images WHERE property_id=p.id ORDER BY is_cover DESC, sort_order LIMIT 1) cover
        FROM properties p LEFT JOIN rooms r ON r.property_id=p.id AND r.status='available' WHERE p.status='active' GROUP BY p.id";
$latest  = db()->query("$sel ORDER BY p.created_at DESC LIMIT 8")->fetchAll();
$popular = db()->query("$sel ORDER BY p.views DESC LIMIT 4")->fetchAll();
$cities  = db()->query("SELECT city, COUNT(*) n FROM properties WHERE status='active' GROUP BY city ORDER BY n DESC LIMIT 6")->fetchAll();
$total  = (int)db()->query("SELECT COUNT(*) FROM properties WHERE status='active'")->fetchColumn();
$quotes = db()->query("SELECT r.rating, r.comment, u.name, p.name kos FROM reviews r JOIN users u ON u.id=r.user_id JOIN properties p ON p.id=r.property_id
                       WHERE r.status='visible' AND r.rating>=4 AND CHAR_LENGTH(r.comment)>20 ORDER BY r.created_at DESC LIMIT 3")->fetchAll();
include 'includes/header.php'; ?>

<section class="hero"><div class="wrap">
 <div data-enter>
  <p class="eyebrow">Kos putra, putri, dan campur</p>
  <h1>Cari kos langsung <em>dari pemiliknya.</em></h1>
  <p class="lead">Bandingkan harga, fasilitas, dan ulasan penghuni sebelum memesan.</p>
  <form class="searchbar" action="kos.php" role="search">
   <span class="pin"><?= icon('pin') ?></span>
   <label for="q" style="position:absolute;left:-9999px">Nama kos atau lokasi</label>
   <input id="q" name="q" placeholder="Nama kos atau lokasi, mis. Pontianak" autocomplete="off">
   <button class="btn">Cari kos</button></form>
  <ul class="hero-fact">
   <li><?= icon('shield', 18) ?>Setiap listing ditinjau admin sebelum tayang</li>
   <?php if ($total > 0): ?><li><strong><?= $total ?></strong> kos aktif sekarang</li><?php endif; ?>
  </ul>
  <?php if ($cities): ?><div class="quick"><span>Kota:</span><?php foreach ($cities as $c): ?><a class="chip" href="kos.php?q=<?= urlencode($c['city']) ?>"><?= e($c['city']) ?></a><?php endforeach; ?></div><?php endif; ?>
 </div>
 <?php if (is_file($img . 'kos-teras.jpg')): ?><div class="hero-photo"><img src="assets/img/kos-teras.jpg" width="459" height="668" fetchpriority="high" alt="Teras kamar kos dengan pintu terbuka dan pohon kamboja"></div><?php endif; ?>
</div></section>

<section class="sec tint"><div class="wrap">
 <div class="sec-head"><div><h2>Putra, putri, atau campur</h2><p class="lead">Pilih jenis kos, lalu saring menurut harga dan fasilitas.</p></div></div>
 <div class="cats">
  <a class="cat" href="kos.php?type=putra"><div class="cat-top"><span class="plate">1</span><?= icon('male', 28) ?></div><div><strong>Kos putra</strong><span class="muted">Khusus penghuni laki-laki</span><span class="go">Lihat kos putra <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></div></a>
  <a class="cat" href="kos.php?type=putri"><div class="cat-top"><span class="plate">2</span><?= icon('female', 28) ?></div><div><strong>Kos putri</strong><span class="muted">Khusus penghuni perempuan</span><span class="go">Lihat kos putri <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></div></a>
  <a class="cat" href="kos.php?type=campur"><div class="cat-top"><span class="plate">3</span><?= icon('users', 28) ?></div><div><strong>Kos campur</strong><span class="muted">Terbuka untuk semua</span><span class="go">Lihat kos campur <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></div></a>
 </div></div></section>

<?php foreach ([['Rekomendasi kos','Paling banyak dilihat calon penyewa.',$popular,''], ['Kos terbaru','Baru saja tayang di Juragan Kos.',$latest,'tint']] as [$label,$sub,$rows,$bg]): ?>
<?php if ($label === 'Kos terbaru' && count($extra) === 2): ?>
<section class="sec"><div class="wrap">
 <div class="sec-head"><div><h2>Lihat langsung isi kosnya</h2><p class="lead">Kamar tidur dan kamar mandi: tahu kondisinya sebelum datang.</p></div></div>
 <div class="gallery"><?php foreach ($extra as $file => $alt): ?><figure><?= kos_photo($file, $alt) ?></figure><?php endforeach; ?></div>
</div></section>
<?php endif; ?>
<section class="sec <?= $bg ?>"><div class="wrap">
 <div class="sec-head"><div><h2><?= e($label) ?></h2><p class="lead"><?= e($sub) ?></p></div><a class="btn ghost" href="kos.php">Lihat semua kos</a></div>
 <?php if (!$rows): ?><div class="empty"><p>Belum ada kos yang tayang. Jadilah pemilik pertama yang memasang kosnya.</p><a class="btn" href="register.php?role=owner">Pasang kos</a></div>
 <?php else: ?><div class="grid"><?php foreach ($rows as $p) include 'includes/card.php'; ?></div><?php endif; ?>
</div></section>
<?php endforeach; ?>

<section class="sec"><div class="wrap">
 <div class="sec-head"><div><h2>Sewa kos dalam 3 langkah</h2><p class="lead">Tanpa telepon bolak-balik.</p></div></div>
 <div class="steps">
  <div class="step"><span class="plate">1</span><h3>Cari dan bandingkan</h3><p>Filter berdasarkan harga, fasilitas, dan durasi sewa.</p></div>
  <div class="step"><span class="plate">2</span><h3>Ajukan booking</h3><p>Pilih kamar dan tanggal. Pemilik akan mengonfirmasi permintaan Anda.</p></div>
  <div class="step"><span class="plate">3</span><h3>Bayar lewat QR</h3><p>Pindai QR e-wallet, unggah bukti, dan pantau statusnya.</p></div>
 </div></div></section>

<section class="sec dark"><div class="wrap">
 <p class="eyebrow" style="color:var(--on-slate-muted)">Kenapa Juragan Kos</p>
 <p class="statement"><mark>Kepastian kamar</mark> dalam setiap pemesanan.</p>
 <p class="statement-sub">Ketersediaan kamar diperbarui secara otomatis setelah pemesanan berhasil.</p>
 <div class="feat">
  <div><span class="badge"><?= icon('shield', 24) ?></span><h3>Listing terverifikasi</h3><p>Setiap kos ditinjau admin sebelum tayang.</p></div>
  <div><span class="badge"><?= icon('calendar', 24) ?></span><h3>Anti pesan ganda</h3><p>Satu kamar, satu penyewa untuk setiap periode sewa.</p></div>
  <div><span class="badge"><?= icon('qr', 24) ?></span><h3>Pembayaran QR e-wallet</h3><p>Cepat, jelas, dan tercatat di riwayat booking Anda.</p></div>
 </div></div></section>

<?php if ($quotes): ?><section class="sec"><div class="wrap">
 <div class="sec-head"><div><h2>Kata penghuni</h2><p class="lead">Ulasan dari penyewa yang pernah tinggal.</p></div></div>
 <div class="quotes"><?php foreach ($quotes as $q): ?><figure class="quote">
  <div class="stars" role="img" aria-label="Rating <?= (int)$q['rating'] ?> dari 5"><?php for ($i=0;$i<(int)$q['rating'];$i++) echo icon('star',18); ?></div>
  <p><?= e($q['comment']) ?></p><figcaption class="who"><?= e($q['name']) ?> <span class="muted">· <?= e($q['kos']) ?></span></figcaption></figure><?php endforeach; ?></div>
</div></section><?php endif; ?>

<section class="sec" style="padding-top:0"><div class="wrap"><div class="cta">
 <div><h2>Punya kos? Pasang di Juragan Kos.</h2><p class="lead">Kelola kamar, booking, dan pendapatan dari satu tempat.</p></div>
 <a class="btn lg" href="register.php?role=owner">Daftar sebagai pemilik</a></div></div></section>

<?php include 'includes/footer.php';
