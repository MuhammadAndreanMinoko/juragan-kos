<?php
// Data dummy: php backend/seed.php   (aman dijalankan ulang; tidak menggandakan data)
require_once __DIR__ . '/../config/database.php';
$pdo = db();
if ($pdo->query("SELECT 1 FROM users WHERE email='pemilik@juragankos.test'")->fetch()) exit("Data dummy sudah ada. Tidak ada yang diubah.\n");
$pdo->beginTransaction();
$pw = password_hash('demo12345', PASSWORD_DEFAULT);
$mk = function ($name, $email, $phone, $role) use ($pdo, $pw) { $pdo->prepare("INSERT INTO users (name,email,phone,password_hash,role) VALUES (?,?,?,?,?)")->execute([$name, $email, $phone, $pw, $role]); return (int)$pdo->lastInsertId(); };
$owner = $mk('Hendra Wijaya', 'pemilik@juragankos.test', '081250000001', 'owner');
$pdo->prepare("INSERT INTO owner_profiles (user_id,business_name,address,verified_at) VALUES (?,?,?,NOW())")->execute([$owner, 'Hendra Property', 'Pontianak']);
$admin = $mk('Admin Juragan', 'admin@juragankos.test', '081250000002', 'admin');
$tn = [$mk('Sari Lestari', 'sari@juragankos.test', '081250000003', 'tenant'), $mk('Budi Santoso', 'budi@juragankos.test', '081250000004', 'tenant'), $mk('Rina Marlina', 'rina@juragankos.test', '081250000005', 'tenant')];
$fac = $pdo->query("SELECT name,id FROM facilities")->fetchAll(PDO::FETCH_KEY_PAIR);
$kos = [
 ['Kos Pintu Merah', 'putra', 'Pontianak', 'Pontianak Selatan', 'Jl. Ahmad Yani, dekat kampus', 'Kos putra dengan lorong lebar dan pintu kamar merah bernomor. Lima menit ke kampus, warung makan di ujung gang.', "Tamu dilarang menginap.\nJam malam 23.00.\nJaga kebersihan lorong.", ['Wi-Fi', 'Kasur', 'Lemari', 'Parkir motor', 'CCTV'], [['A1', 650000, 9, 1], ['A2', 700000, 12, 1], ['A3', 650000, 9, 3]]],
 ['Griya Anggrek', 'putri', 'Pontianak', 'Pontianak Kota', 'Jl. Gajah Mada', 'Kos putri bersih dan tenang di pusat kota, dekat pasar dan halte. Pemilik tinggal di lokasi.', "Khusus putri.\nTamu pria sampai teras.\nJam malam 22.00.", ['Wi-Fi', 'AC', 'Kamar mandi dalam', 'Kasur', 'Lemari', 'Laundry', 'CCTV'], [['B1', 950000, 12, 1], ['B2', 900000, 10, 3]]],
 ['Kos Mawar Residence', 'campur', 'Pontianak', 'Pontianak Barat', 'Jl. Putri Candramidi', 'Kos campur dengan kamar luas, dapur bersama, dan parkir lapang. Cocok untuk pekerja dan mahasiswa.', "Pasangan bukan suami istri tidak diizinkan sekamar.\nListrik token mandiri.", ['Wi-Fi', 'AC', 'Kamar mandi dalam', 'Dapur bersama', 'Parkir motor', 'Listrik termasuk'], [['C1', 1250000, 16, 1], ['C2', 1200000, 15, 6]]],
 ['Kos Khatulistiwa', 'putra', 'Pontianak', 'Pontianak Utara', 'Jl. Khatulistiwa', 'Kos putra sederhana yang murah, 10 menit dari Tugu Khatulistiwa. Kamar mandi luar bersih.', "Jam malam 24.00.\nDilarang merokok di dalam kamar.", ['Kasur', 'Lemari', 'Parkir motor'], [['K1', 550000, 8, 1], ['K2', 550000, 8, 1]]],
 ['Wisma Kapuas', 'putri', 'Pontianak', 'Pontianak Tenggara', 'Jl. Danau Sentarum', 'Kos putri dekat Sungai Kapuas, akses mudah ke kampus dan pusat belanja.', "Khusus putri.\nJam malam 22.00.", ['Wi-Fi', 'AC', 'Kasur', 'Lemari', 'Dapur bersama', 'CCTV'], [['W1', 800000, 10, 1], ['W2', 850000, 12, 3], ['W3', 800000, 10, 1]]],
 ['Kos Bumi Raya', 'campur', 'Kubu Raya', 'Sungai Raya', 'Jl. Arteri Supadio', 'Kos campur bersih dekat bandara dan kawasan perkantoran. Kamar mandi dalam di semua kamar.', "Listrik dan air sudah termasuk.\nTamu lapor pengelola.", ['Wi-Fi', 'Kamar mandi dalam', 'Kasur', 'Listrik termasuk', 'Parkir motor'], [['R1', 700000, 9, 1], ['R2', 750000, 12, 1]]],
];
$roomIds = [];
foreach ($kos as $i => [$n, $t, $c, $d, $a, $desc, $rules, $fs, $rooms]) {
    $pdo->prepare("INSERT INTO properties (owner_id,name,type,city,district,address,description,rules,status,views) VALUES (?,?,?,?,?,?,?,?, 'active', ?)")->execute([$owner, $n, $t, $c, $d, $a, $desc, $rules, 120 - $i * 17]);
    $pid = (int)$pdo->lastInsertId();
    foreach ($fs as $f) $pdo->prepare("INSERT INTO property_facilities VALUES (?,?)")->execute([$pid, $fac[$f]]);
    foreach ($rooms as [$rn, $price, $size, $min]) { $pdo->prepare("INSERT INTO rooms (property_id,name,price_monthly,size_m2,min_duration_months) VALUES (?,?,?,?,?)")->execute([$pid, $rn, $price, $size, $min]); $roomIds[$i][] = (int)$pdo->lastInsertId(); }
    foreach ([1, 2, 3] as $k) { $f = __DIR__ . "/../public/uploads/seed/kos" . ($i + 1) . "-$k.jpg";
        if (is_file($f)) $pdo->prepare("INSERT INTO property_images (property_id,path,is_cover,sort_order) VALUES (?,?,?,?)")->execute([$pid, "uploads/seed/kos" . ($i + 1) . "-$k.jpg", $k === 1 ? 1 : 0, $k]); }
    $props[$i] = $pid;
}
// booking selesai + ulasan (contoh), satu booking berjalan agar status "terisi" terlihat
$bk = function ($code, $tenant, $room, $start, $end, $months, $total, $status, $pay) use ($pdo) {
    $pdo->prepare("INSERT INTO bookings (code,tenant_id,room_id,start_date,end_date,duration_months,total_price,status) VALUES (?,?,?,?,?,?,?,?)")->execute([$code, $tenant, $room, $start, $end, $months, $total, $status]);
    $id = (int)$pdo->lastInsertId();
    $pdo->prepare("INSERT INTO payments (booking_id,amount,status,paid_at) VALUES (?,?,?,?)")->execute([$id, $total, $pay, $pay === 'paid' ? date('Y-m-d H:i:s') : null]); return $id;
};
$rv = [[0, 0, 0, 5, 'Lorongnya bersih dan terang, pemilik cepat menanggapi kalau ada yang rusak. Betah tinggal di sini.'], [1, 0, 1, 5, 'Kos putri yang tenang dan aman, dekat pasar. Air lancar dan kamar sesuai foto.'], [2, 1, 0, 4, 'Kamar luas dan dapur bersama cukup lengkap. Parkir motor lapang, hanya Wi-Fi kadang lambat.'], [4, 2, 1, 4, 'Lokasi strategis dekat kampus, kamar bersih, dan penjaga kos ramah terhadap penghuni.']];
foreach ($rv as $n => [$ki, $ti, $ri, $rating, $cm]) {
    $id = $bk('JKSEED' . str_pad((string)($n + 1), 4, '0', STR_PAD_LEFT), $tn[$ti], $roomIds[$ki][$ri], date('Y-m-d', strtotime('-5 months')), date('Y-m-d', strtotime('-2 months')), 3, 3 * 700000, 'completed', 'paid');
    $pdo->prepare("INSERT INTO reviews (booking_id,property_id,user_id,rating,comment) VALUES (?,?,?,?,?)")->execute([$id, $props[$ki], $tn[$ti], $rating, $cm]);
}
$bk('JKSEED0010', $tn[0], $roomIds[1][1], date('Y-m-d', strtotime('-10 days')), date('Y-m-d', strtotime('+50 days')), 2, 1800000, 'approved', 'paid');
$pdo->commit();
echo "Data dummy dibuat.\nPemilik : pemilik@juragankos.test / demo12345\nPenyewa : sari@juragankos.test / demo12345\nAdmin   : admin@juragankos.test / demo12345\n";
