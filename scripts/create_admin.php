<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this script from the command line.\n");
}

if ($argc !== 4) {
    fwrite(STDERR, "Usage: php scripts/create_admin.php <email> <password> <full name>\n");
    exit(1);
}

[$script, $email, $password, $name] = $argv;
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || trim($name) === '') {
    fwrite(STDERR, "Provide a valid email, a password of at least 8 characters, and a full name.\n");
    exit(1);
}

$config = require __DIR__ . '/../config.php';
$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    $config['db_host'],
    $config['db_port'],
    $config['db_name']
);
$pdo = new PDO($dsn, $config['db_user'], $config['db_password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
$stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'ADMIN')");
$stmt->execute([trim($name), $email, password_hash($password, PASSWORD_DEFAULT)]);
fwrite(STDOUT, "Administrator account created.\n");
