<?php
require_once __DIR__ . '/../backend/helpers.php';
$title = 'Cari kos yang tepat'; $bare = true;
$sel = "SELECT p.*, MIN(r.price_monthly) min_price, (SELECT path FROM property_images WHERE property_id=p.id ORDER BY is_cover DESC, sort_order LIMIT 1) cover
        FROM properties p LEFT JOIN rooms r ON r.property_id=p.id AND r.status='available' WHERE p.status='active' GROUP BY p.id";
$latest  = db()->query("$sel ORDER BY p.created_at DESC LIMIT 8")->fetchAll();
$popular = db()->query("$sel ORDER BY p.views DESC LIMIT 4")->fetchAll();
$cities  = db()->query("SELECT city, COUNT(*) n FROM properties WHERE status='active' GROUP BY city ORDER BY n DESC LIMIT 6")->fetchAll();
$quotes = db()->query("SELECT r.rating, r.comment, u.name, p.name kos FROM reviews r JOIN users u ON u.id=r.user_id JOIN properties p ON p.id=r.property_id
                       WHERE r.status='visible' AND r.rating>=4 AND CHAR_LENGTH(r.comment)>20 ORDER BY r.created_at DESC LIMIT 3")->fetchAll();
include 'includes/header.php'; ?>

<section class="hero2"><div class="wrap">
 <h1>Temukan kos yang nyaman, <em>langsung dari pemiliknya.</em></h1>
 <p>Bandingkan harga, fasilitas, dan ulasan penghuni sebelum memesan.</p>
 <form class="searchbar" action="kos.php" role="search">
  <span class="pin"><?= icon('pin') ?></span>
  <label for="q" style="position:absolute;left:-9999px">Nama kos atau lokasi</label>
  <input id="q" name="q" placeholder="Nama kos atau lokasi, mis. Pontianak" autocomplete="off">
  <button class="btn">Cari kos</button></form>
</div></section>

<section class="band"><div class="wrap">
 <h2>Lihat langsung isi kosnya</h2><p class="lead">Lorong, kamar tidur, dan kamar mandi: tahu kondisinya sebelum datang.</p>
 <div class="gallery">
  <figure class="g-big"><?= kos_photo('kos-lorong.jpg','Lorong kos dengan pintu kamar bernomor') ?><figcaption>Lorong &amp; pintu kamar</figcaption></figure>
  <figure><?= kos_photo('kamar-tidur.jpg','Kamar tidur kos','kamar') ?><figcaption>Kamar tidur</figcaption></figure>
  <figure><?= kos_photo('kamar-mandi.jpg','Kamar mandi kos','wc') ?><figcaption>Kamar mandi</figcaption></figure>
 </div></div></section>

<section class="band"><div class="wrap">
 <h2>Pilih sesuai kebutuhan</h2><p class="lead">Tiga kategori kos yang bisa langsung Anda telusuri.</p>
 <div class="cats">
  <a class="cat" href="kos.php?type=putra"><span class="badge"><?= icon('male',26) ?></span><div><strong>Kos putra</strong><span class="muted">Khusus penghuni laki-laki</span></div></a>
  <a class="cat" href="kos.php?type=putri"><span class="badge"><?= icon('female',26) ?></span><div><strong>Kos putri</strong><span class="muted">Khusus penghuni perempuan</span></div></a>
  <a class="cat" href="kos.php?type=campur"><span class="badge"><?= icon('users',26) ?></span><div><strong>Kos campur</strong><span class="muted">Terbuka untuk semua</span></div></a>
 </div></div></section>

<?php foreach ([['Rekomendasi kos','Paling banyak dilihat calon penyewa.',$popular,'sage'], ['Kos terbaru','Baru saja tayang di Juragan Kos.',$latest,'white']] as [$label,$sub,$rows,$bg]): ?>
<section class="band <?= $bg ?>"><div class="wrap">
 <div class="sec-head"><div><h2><?= e($label) ?></h2><p class="lead" style="margin:0"><?= e($sub) ?></p></div><a class="btn ghost" href="kos.php">Lihat semua</a></div>
 <?php if (!$rows): ?><div class="empty"><p>Belum ada kos yang tayang. Jadilah pemilik pertama yang memasang kosnya.</p><a class="btn" href="register.php?role=owner">Pasang kos</a></div>
 <?php else: ?><div class="grid"><?php foreach ($rows as $p) include 'includes/card.php'; ?></div><?php endif; ?>
</div></section>
<?php endforeach; ?>

<section class="band cream"><div class="wrap">
 <h2>Sewa kos dalam 3 langkah</h2><p class="lead">Tanpa perlu telepon bolak-balik.</p>
 <div class="steps">
  <div class="step"><div class="n">1</div><h3>Cari &amp; bandingkan</h3><p>Filter berdasarkan harga, fasilitas, dan durasi sewa.</p></div>
  <div class="step"><div class="n">2</div><h3>Ajukan booking</h3><p>Pilih kamar dan tanggal. Pemilik akan mengonfirmasi permintaan Anda.</p></div>
  <div class="step"><div class="n">3</div><h3>Bayar lewat QR</h3><p>Pindai QR e-wallet, unggah bukti, dan pantau statusnya.</p></div>
 </div></div></section>

<section class="band white"><div class="wrap">
 <h2>Kenapa Juragan Kos</h2><p class="lead">Dibuat agar pencari kos dan pemilik sama-sama tenang.</p>
 <div class="feat">
  <div><span class="badge"><?= icon('shield',24) ?></span><h3>Listing terverifikasi</h3><p>Setiap kos ditinjau admin sebelum tayang.</p></div>
  <div><span class="badge"><?= icon('calendar',24) ?></span><h3>Anti pesan ganda</h3><p>Kamar yang sudah dipesan pada suatu periode tidak bisa dipesan orang lain.</p></div>
  <div><span class="badge"><?= icon('qr',24) ?></span><h3>Pembayaran QR e-wallet</h3><p>Cepat, jelas, dan tercatat di riwayat booking Anda.</p></div>
 </div></div></section>

<?php if ($quotes): ?><section class="band sage"><div class="wrap">
 <h2>Kata penghuni</h2><p class="lead">Ulasan nyata dari penyewa yang pernah tinggal.</p>
 <div class="quotes"><?php foreach ($quotes as $q): ?><figure class="quote" style="margin:0">
  <div class="stars" aria-label="Rating <?= (int)$q['rating'] ?> dari 5"><?php for ($i=0;$i<(int)$q['rating'];$i++) echo icon('star',18); ?></div>
  <p><?= e($q['comment']) ?></p><figcaption class="who"><?= e($q['name']) ?> <span class="muted">· <?= e($q['kos']) ?></span></figcaption></figure><?php endforeach; ?></div>
</div></section><?php endif; ?>

<section class="band"><div class="wrap"><div class="cta">
 <h2>Punya kos? Pasang di Juragan Kos.</h2><p>Kelola kamar, booking, dan pendapatan dari satu tempat.</p>
 <a class="btn amber lg" href="register.php?role=owner">Daftar sebagai pemilik</a></div></div></section>

<?php include 'includes/footer.php';
