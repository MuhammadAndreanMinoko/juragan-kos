<?php
// Konfigurasi terpusat; bisa di-override lewat environment variable.
return [
    'app_name' => 'Juragan Kos',
    'db' => [
        'host' => getenv('JK_DB_HOST') ?: '127.0.0.1',
        'name' => getenv('JK_DB_NAME') ?: 'juragan_kos',
        'user' => getenv('JK_DB_USER') ?: 'root',
        'pass' => getenv('JK_DB_PASS') ?: '',
    ],
];
