<?php
require_once __DIR__ . '/../backend/BookingService.php';
require_once __DIR__ . '/../backend/support.php';
$u = require_role('tenant', 'owner');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('kos.php');
csrf_check();
$roomId = (int)($_POST['room_id'] ?? 0);
$s = db()->prepare("SELECT property_id FROM rooms WHERE id=?"); $s->execute([$roomId]); $pid = (int)$s->fetchColumn();
$back = $pid ? "detail.php?id=$pid" : 'kos.php';
try {
    $b = BookingService::create((int)$u['id'], $roomId, trim($_POST['start'] ?? ''), (int)($_POST['months'] ?? 0));
    flash('Booking ' . $b['code'] . ' dibuat. Lanjutkan dengan pembayaran.', 'info');
    redirect('pay.php?code=' . $b['code']);
} catch (InvalidArgumentException | RuntimeException $e) {
    flash($e->getMessage(), 'error'); redirect($back);
} catch (Throwable $e) {
    error_log($e->getMessage()); flash('Booking gagal diproses. Coba lagi.', 'error'); redirect($back);
}
