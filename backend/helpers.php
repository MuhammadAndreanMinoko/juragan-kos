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
