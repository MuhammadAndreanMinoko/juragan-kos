<?php
// Pemakaian: php backend/create_admin.php "Nama" email@contoh.com "kata-sandi-kuat"
require_once __DIR__ . '/../config/database.php';
[$f, $name, $email, $pw] = $argv + [null,null,null,null];
if (!$pw || strlen($pw) < 8) exit("Pemakaian: php backend/create_admin.php \"Nama\" email sandi(min 8)\n");
db()->prepare("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?, 'admin')")->execute([$name, strtolower($email), password_hash($pw, PASSWORD_DEFAULT)]);
echo "Admin dibuat.\n";
