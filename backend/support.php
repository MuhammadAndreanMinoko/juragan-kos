<?php
// Fungsi pendukung: unggah gambar aman, QR dummy, label status.
require_once __DIR__ . '/helpers.php';

const UPLOAD_DIR = __DIR__ . '/../public/uploads/';
const UPLOAD_MAX = 5 * 1024 * 1024;

/** Simpan satu gambar unggahan ke public/uploads/<sub>/. Mengembalikan path relatif ('uploads/..') atau melempar RuntimeException. */
function save_image(array $file, string $sub): string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('Gagal mengunggah gambar. Coba lagi.');
    if ($file['size'] > UPLOAD_MAX) throw new RuntimeException('Ukuran gambar maksimal 5 MB.');
    if (!is_uploaded_file($file['tmp_name'])) throw new RuntimeException('Berkas tidak valid.');
    $info = @getimagesize($file['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? null;
    if (!$ext) throw new RuntimeException('Format gambar harus JPG, PNG, atau WebP.');
    $dir = UPLOAD_DIR . $sub . '/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(10)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)) throw new RuntimeException('Gambar tidak dapat disimpan.');
    return 'uploads/' . $sub . '/' . $name;
}

/** Ratakan $_FILES['x'] multi-berkas menjadi daftar berkas yang benar-benar dipilih. */
function files_list(string $key): array {
    $f = $_FILES[$key] ?? null; $out = [];
    if (!$f || !is_array($f['name'])) return $f && ($f['error'] ?? 4) !== UPLOAD_ERR_NO_FILE ? [$f] : [];
    foreach ($f['name'] as $i => $n) {
        if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        $out[] = ['name' => $n, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $out;
}

function delete_upload(?string $path): void {
    if ($path && strpos($path, 'uploads/') === 0 && strpos($path, '..') === false && strpos($path, 'uploads/seed/') !== 0) {
        $full = __DIR__ . '/../public/' . $path; if (is_file($full)) @unlink($full);
    }
}

/** QR DUMMY: pola deterministik dari teks, hanya untuk demo. BUKAN kode QR yang dapat dipindai. */
function qr_dummy_svg(string $seed, int $px = 240): string {
    $n = 29; $bits = '';
    for ($i = 0; strlen($bits) < $n * $n; $i++) {
        foreach (str_split(hash('sha256', $seed . '|' . $i, true)) as $ch) {
            $o = ord($ch);
            for ($k = 0; $k < 8; $k++) $bits .= (($o >> $k) & 1) ? '1' : '0';
        }
    }
    $corners = [[0, 0], [$n - 7, 0], [0, $n - 7]];
    $d = '';
    for ($y = 0; $y < $n; $y++) {
        for ($x = 0; $x < $n; $x++) {
            $on = $bits[$y * $n + $x] === '1';
            foreach ($corners as $c) {
                $fx = $x - $c[0]; $fy = $y - $c[1];
                if ($fx >= -1 && $fx <= 7 && $fy >= -1 && $fy <= 7) {
                    $in = $fx >= 0 && $fx <= 6 && $fy >= 0 && $fy <= 6;
                    $edge = $fx === 0 || $fx === 6 || $fy === 0 || $fy === 6;
                    $core = $fx >= 2 && $fx <= 4 && $fy >= 2 && $fy <= 4;
                    $on = $in && ($edge || $core);
                }
            }
            if ($on) $d .= "M{$x} {$y}h1v1h-1z";
        }
    }
    $vb = $n + 4;
    return '<svg class="qr-svg" width="' . $px . '" height="' . $px . '" viewBox="-2 -2 ' . $vb . ' ' . $vb . '" role="img" aria-label="QR pembayaran contoh (demo)" shape-rendering="crispEdges">'
         . '<rect x="-2" y="-2" width="' . $vb . '" height="' . $vb . '" fill="#fff"/><path d="' . $d . '" fill="#1B1916"/></svg>';
}

function status_badge(string $st): string {
    $t = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan', 'completed' => 'Selesai',
          'unpaid' => 'Belum dibayar', 'waiting_verification' => 'Menunggu verifikasi', 'paid' => 'Lunas', 'failed' => 'Gagal',
          'active' => 'Tayang', 'hidden' => 'Disembunyikan', 'available' => 'Tersedia', 'maintenance' => 'Perawatan'][$st] ?? $st;
    return '<span class="st st-' . e($st) . '">' . e($t) . '</span>';
}

function notify(int $userId, string $title, ?string $link = null): void {
    db()->prepare("INSERT INTO notifications (user_id,title,link) VALUES (?,?,?)")->execute([$userId, $title, $link]);
}

/** Hanya izinkan tujuan kembali berupa halaman lokal sederhana. */
function safe_back(?string $b, string $fallback = 'index.php'): string {
    return $b !== null && preg_match('/^[a-z_]+\.php(\?[a-z_=0-9&]+)?$/', $b) ? $b : $fallback;
}

function cover_of(array $imgs): ?string { return $imgs ? $imgs[0]['path'] : null; }

/** Ubah nomor HP Indonesia (0812…, +62812…, 62812…, 812…) menjadi tautan wa.me; null bila tidak valid. */
function wa_link(?string $phone, string $text = ''): ?string {
    $d = preg_replace('/\D+/', '', (string)$phone);
    if ($d === '') return null;
    if (strpos($d, '0') === 0) $d = '62' . substr($d, 1);
    elseif (strpos($d, '62') !== 0) $d = '62' . $d;
    if (strlen($d) < 10 || strlen($d) > 15) return null;
    return 'https://wa.me/' . $d . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

function wa_icon(): string {
    return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 11.5a8 8 0 0 1-11.9 7L4 20l1.5-4A8 8 0 1 1 20 11.5z"/><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1.2-1.4-2-1-.8.7a3.5 3.5 0 0 1-1.7-1.7l.7-.8-1-2z"/></svg>';
}

/** "3x4", "3 x 4", "3,5X4", "3×4m" → luas dalam m²; angka biasa ("12") diterima apa adanya; null bila tidak valid. */
function parse_room_size(string $raw): ?float {
    $t = mb_strtolower(trim($raw));
    $t = str_replace(['×', '*', ' ', ','], ['x', 'x', '', '.'], $t);
    $t = preg_replace('/(m²|m2|m)$/u', '', $t);
    if (preg_match('/^(\d+(?:\.\d+)?)x(\d+(?:\.\d+)?)$/', $t, $m)) $v = (float)$m[1] * (float)$m[2];
    elseif (preg_match('/^\d+(?:\.\d+)?$/', $t)) $v = (float)$t;
    else return null;
    return ($v > 0 && $v <= 999.9) ? round($v, 1) : null;
}
