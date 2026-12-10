<?php
declare(strict_types=1);

/** php bin/create-admin.php "Albert Masinde" you@example.com  (prompts for password) */

use App\Core\Database;

if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}
require dirname(__DIR__) . '/src/bootstrap.php';

[$name, $email] = [$argv[1] ?? null, $argv[2] ?? null];
if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Usage: php bin/create-admin.php \"Full Name\" email@example.com\n");
}
echo 'Password (min 10 chars): ';
$hide = PHP_OS_FAMILY !== 'Windows' && stream_isatty(STDIN);
if ($hide) {
    system('stty -echo');
}
$password = trim((string) fgets(STDIN));
if ($hide) {
    system('stty echo');
    echo "\n";
}
if (strlen($password) < 10) {
    exit("Password too short.\n");
}

$db = Database::connection();
$roleId = $db->query("SELECT id FROM roles WHERE name = 'admin'")->fetchColumn();
if (!$roleId) {
    exit("Run php bin/seed.php first (roles missing).\n");
}
$db->prepare('INSERT INTO users (role_id, name, email, password_hash) VALUES (?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE name = VALUES(name), password_hash = VALUES(password_hash), role_id = VALUES(role_id), is_active = 1, deleted_at = NULL')
    ->execute([$roleId, $name, strtolower($email), password_hash($password, PASSWORD_DEFAULT)]);
echo "Admin ready: $email — log in at " . App\Middleware\AuthMiddleware::loginPath() . "\n";
