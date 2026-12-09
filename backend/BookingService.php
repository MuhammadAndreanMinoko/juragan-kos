<?php
require_once __DIR__ . '/helpers.php';

class BookingService {
    /** Kamar bebas bila tidak ada booking pending/approved yang beririsan dengan periode. */
    public static function isRoomFree(int $roomId, string $start, string $end): bool {
        $s = db()->prepare("SELECT COUNT(*) FROM bookings WHERE room_id=? AND status IN ('pending','approved') AND start_date < ? AND end_date > ?");
        $s->execute([$roomId, $end, $start]);
        return (int)$s->fetchColumn() === 0;
    }

    /** Row kamar dikunci (FOR UPDATE) agar dua request bersamaan tidak lolos double booking. */
    public static function create(int $tenantId, int $roomId, string $start, int $months): array {
        $d = DateTime::createFromFormat('Y-m-d', $start);
        if (!$d || $d->format('Y-m-d') !== $start || $d < new DateTime('today')) throw new InvalidArgumentException('Tanggal mulai tidak valid.');
        if ($months < 1 || $months > 24) throw new InvalidArgumentException('Durasi sewa harus 1–24 bulan.');
        $end = (clone $d)->modify("+$months months")->format('Y-m-d');

        $pdo = db(); $pdo->beginTransaction();
        try {
            $r = $pdo->prepare("SELECT r.id, r.price_monthly, r.min_duration_months, r.status, p.owner_id FROM rooms r JOIN properties p ON p.id=r.property_id WHERE r.id=? AND p.status='active' FOR UPDATE");
            $r->execute([$roomId]); $room = $r->fetch();
            if (!$room || $room['status'] !== 'available') throw new RuntimeException('Kamar tidak tersedia.');
            if ($room['owner_id'] == $tenantId) throw new RuntimeException('Anda tidak dapat memesan kos milik sendiri.');
            if ($months < $room['min_duration_months']) throw new InvalidArgumentException("Durasi minimal kamar ini {$room['min_duration_months']} bulan.");
            if (!self::isRoomFree($roomId, $start, $end)) throw new RuntimeException('Kamar sudah dipesan pada periode tersebut.');

            $total = $room['price_monthly'] * $months;
            $code = 'JK' . strtoupper(bin2hex(random_bytes(4)));
            $pdo->prepare("INSERT INTO bookings (code,tenant_id,room_id,start_date,end_date,duration_months,total_price) VALUES (?,?,?,?,?,?,?)")
                ->execute([$code, $tenantId, $roomId, $start, $end, $months, $total]);
            $id = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT INTO payments (booking_id, amount) VALUES (?,?)")->execute([$id, $total]);
            $pdo->prepare("INSERT INTO notifications (user_id,title,link) VALUES (?,?,?)")
                ->execute([$room['owner_id'], "Booking baru $code menunggu konfirmasi", "owner/bookings.php"]);
            $pdo->commit();
            return ['id' => $id, 'code' => $code, 'total' => $total];
        } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
    }
}
