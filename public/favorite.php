<?php
require_once __DIR__ . '/../backend/support.php';
$u = require_role('tenant', 'owner', 'admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $pid = (int)($_POST['property_id'] ?? 0);
    $s = db()->prepare("SELECT 1 FROM properties WHERE id=? AND status='active'"); $s->execute([$pid]);
    if ($s->fetch()) {
        $d = db()->prepare("DELETE FROM favorites WHERE user_id=? AND property_id=?"); $d->execute([$u['id'], $pid]);
        if ($d->rowCount() === 0) { db()->prepare("INSERT INTO favorites (user_id,property_id) VALUES (?,?)")->execute([$u['id'], $pid]); flash('Disimpan ke favorit.', 'info'); }
        else flash('Dihapus dari favorit.', 'info');
    }
    redirect(safe_back($_POST['back'] ?? null, 'favorites.php'));
}
redirect('favorites.php');
