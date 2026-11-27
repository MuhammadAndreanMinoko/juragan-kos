<?php
require_once __DIR__ . '/../config/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function rupiah(int $n): string { return 'Rp ' . number_format($n, 0, ',', '.'); }
function redirect(string $to): never { header("Location: $to"); exit; }
function flash(?string $msg = null, string $type = 'info') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419); exit('Sesi tidak valid. Muat ulang halaman dan coba lagi.');
    }
}
function current_user(): ?array {
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $s = db()->prepare("SELECT id,name,email,phone,role FROM users WHERE id=? AND status='active'");
            $s->execute([$_SESSION['uid']]); $u = $s->fetch() ?: null;
        }
    }
    return $u;
}
function require_role(string ...$roles): array {
    $u = current_user();
    if (!$u) { flash('Silakan masuk terlebih dahulu.', 'error'); redirect('login.php'); }
    if (!in_array($u['role'], $roles, true)) { http_response_code(403); exit('Anda tidak memiliki akses ke halaman ini.'); }
    return $u;
}

function icon(string $n, int $size = 24): string {
    $p = [
      'search'=>'<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
      'shield'=>'<path d="M12 3 5 6v6c0 4.5 3 7.5 7 9 4-1.5 7-4.5 7-9V6z"/><path d="m9 12 2 2 4-4"/>',
      'calendar'=>'<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M8 3v4M16 3v4M4 10h16"/>',
      'qr'=>'<rect x="4" y="4" width="6" height="6"/><rect x="14" y="4" width="6" height="6"/><rect x="4" y="14" width="6" height="6"/><path d="M14 14h2v2h-2zM18 18h2M14 20h2"/>',
      'male'=>'<circle cx="10" cy="14" r="5"/><path d="M14 10l6-6M15 4h5v5"/>',
      'female'=>'<circle cx="12" cy="9" r="5"/><path d="M12 14v7M9 18h6"/>',
      'users'=>'<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.5 3-6 6.5-6s6.5 2.5 6.5 6"/><path d="M16 5a3.5 3.5 0 0 1 0 6.5M18 14c2.2.6 3.5 2.6 3.5 6"/>',
      'pin'=>'<path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
      'key'=>'<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M16 7l3 3"/>',
      'check'=>'<path d="m5 12 5 5 9-10"/>',
      'star'=>'<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
    ];
    return '<svg class="ico" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($p[$n] ?? '').'</svg>';
}

/** Foto kos dari public/assets/img/. Jika file belum ada, tampilkan ilustrasi pengganti. */
function kos_photo(string $file, string $alt, string $fallback = ''): string {
    if (is_file(__DIR__ . '/../public/assets/img/' . $file))
        return '<img src="assets/img/' . e($file) . '" alt="' . e($alt) . '" loading="lazy">';
    $svg = [
      'kamar' => '<svg viewBox="0 0 400 300" preserveAspectRatio="xMidYMid slice" role="img" aria-label="Ilustrasi kamar tidur"><rect width="400" height="300" fill="#E9E2D0"/><rect y="215" width="400" height="85" fill="#B99A70"/><rect x="250" y="40" width="100" height="110" rx="6" fill="#BFD9E6"/><path d="M300 40v110M250 95h100" stroke="#E9E2D0" stroke-width="6"/><rect x="40" y="150" width="190" height="70" rx="8" fill="#0F5D4E"/><rect x="40" y="120" width="40" height="100" rx="8" fill="#0B3D33"/><rect x="90" y="132" width="60" height="26" rx="10" fill="#F4F1E8"/><rect x="40" y="185" width="190" height="35" rx="6" fill="#14705E"/><rect x="40" y="220" width="12" height="28" fill="#0B3D33"/><rect x="218" y="220" width="12" height="28" fill="#0B3D33"/><rect x="262" y="180" width="56" height="40" rx="4" fill="#8A6A44"/><rect x="284" y="150" width="12" height="30" fill="#F2B84B"/></svg>',
      'wc' => '<svg viewBox="0 0 400 300" preserveAspectRatio="xMidYMid slice" role="img" aria-label="Ilustrasi kamar mandi"><rect width="400" height="300" fill="#D5E3E8"/><g stroke="#B7CBD2" stroke-width="2"><path d="M0 60h400M0 120h400M0 180h400M0 240h400"/><path d="M80 0v300M160 0v300M240 0v300M320 0v300"/></g><rect y="250" width="400" height="50" fill="#9DB3B8"/><path d="M300 30h60v14h-60z" fill="#7C8F94"/><path d="M330 44v24" stroke="#7C8F94" stroke-width="6"/><g stroke="#6FA8C4" stroke-width="3" stroke-linecap="round"><path d="M312 80v22M330 84v26M348 80v22"/></g><rect x="90" y="120" width="70" height="60" rx="8" fill="#F4F1E8"/><rect x="82" y="176" width="86" height="22" rx="10" fill="#F4F1E8"/><path d="M100 198c0 40 10 52 25 52s25-12 25-52z" fill="#F4F1E8"/><rect x="262" y="168" width="14" height="82" fill="#7C8F94"/><circle cx="269" cy="160" r="10" fill="#F2B84B"/></svg>',
    ];
    return $svg[$fallback] ?? '';
}
