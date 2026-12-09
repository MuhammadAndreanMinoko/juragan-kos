</main>
<?php $root = $base ?? ''; ?>
<footer class="foot"><div class="wrap">
<div class="cols">
<div><a class="logo" href="<?= $root ?>index.php" aria-label="Juragan Kos, beranda"><svg class="logo-mark" viewBox="0 0 26 32" aria-hidden="true"><rect x="1" y="1" width="24" height="30" rx="3" fill="#BF2E1C"/><rect x="5" y="5" width="16" height="10" rx="1.5" fill="none" stroke="#F4F0E6" stroke-width="1.6"/><rect x="5" y="18" width="16" height="9" rx="1.5" fill="none" stroke="#F4F0E6" stroke-width="1.6"/><circle cx="20" cy="16.5" r="1.3" fill="#F4F0E6"/></svg><span class="wm">Juragan <span>Kos</span></span></a>
<p class="about">Cari dan pesan kos langsung dari pemiliknya, dengan harga dan kondisi kamar yang jelas.</p></div>
<div><h2>Cari kos</h2><a href="<?= $root ?>kos.php?type=putra">Kos putra</a><a href="<?= $root ?>kos.php?type=putri">Kos putri</a><a href="<?= $root ?>kos.php?type=campur">Kos campur</a></div>
<div><h2>Akun</h2><a href="<?= $root ?>login.php">Masuk</a><a href="<?= $root ?>register.php">Daftar</a><a href="<?= $root ?>register.php?role=owner">Pasang kos</a></div>
</div>
<div class="base">© <?= date('Y') ?> Juragan Kos</div></div></footer>
<script src="<?= $root ?>assets/js/app.js" defer></script>
</body></html>
