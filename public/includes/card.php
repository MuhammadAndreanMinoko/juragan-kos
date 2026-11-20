<a class="card" href="detail.php?id=<?= (int)$p['id'] ?>">
<?php if ($p['cover']): ?><img class="ph" loading="lazy" src="<?= e($p['cover']) ?>" alt="Foto <?= e($p['name']) ?>"><?php else: ?><div class="ph" role="img" aria-label="Belum ada foto"></div><?php endif; ?>
<div class="body"><span class="tag"><?= e(ucfirst($p['type'])) ?></span>
<h3 style="margin:8px 0 2px;font-size:1.05rem"><?= e($p['name']) ?></h3>
<div class="muted"><?= e($p['district'] ? $p['district'] . ', ' : '') . e($p['city']) ?></div>
<div class="price" style="margin-top:8px"><?= $p['min_price'] ? 'Mulai ' . rupiah((int)$p['min_price']) . '/bln' : 'Harga belum diatur' ?></div></div></a>
