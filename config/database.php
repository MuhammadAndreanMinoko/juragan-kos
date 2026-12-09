<?php
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = (require __DIR__ . '/config.php')['db'];
    try {
        $pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        http_response_code(500);
        exit('Layanan sedang tidak tersedia. Silakan coba beberapa saat lagi.');
    }
    return $pdo;
}
