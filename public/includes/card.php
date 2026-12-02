<a class="card" href="detail.php?id=<?= (int)$p['id'] ?>">
<div class="frame"><?php if ($p['cover']): ?><img class="ph" loading="lazy" width="800" height="600" src="<?= e($p['cover']) ?>" alt="Foto <?= e($p['name']) ?>"><?php else: ?><div class="ph" role="img" aria-label="Belum ada foto"><?= icon('key', 36) ?></div><?php endif; ?></div>
<div class="body"><span class="tag"><?= e(ucfirst($p['type'])) ?></span>
<h3><?= e($p['name']) ?></h3>
<p class="loc"><?= icon('pin', 16) ?><span><?= e($p['district'] ? $p['district'] . ', ' : '') . e($p['city']) ?></span></p>
<div class="price"><?= $p['min_price'] ? '<small>Mulai</small> ' . rupiah((int)$p['min_price']) . ' <small>/bln</small>' : '<small>Harga belum diatur</small>' ?></div></div></a>
