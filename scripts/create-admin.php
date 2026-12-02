<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/db.php';

$name = trim((string) getenv('KIFARU_ADMIN_NAME'));
$phone = normalize_phone((string) getenv('KIFARU_ADMIN_PHONE'));
$password = (string) getenv('KIFARU_ADMIN_PASSWORD');

if ($name === '' || strlen($name) > 120 || $phone === null) {
    fwrite(STDERR, "Set KIFARU_ADMIN_NAME and a valid Kenyan KIFARU_ADMIN_PHONE.\n");
    exit(1);
}
if (strlen($password) < 14 || common_password($password)) {
    fwrite(STDERR, "KIFARU_ADMIN_PASSWORD must be at least 14 characters and not a common password.\n");
    exit(1);
}

$pdo = db();
$activeAdmin = $pdo->query("SELECT COUNT(*) FROM users WHERE role='super_admin' AND status='active'")->fetchColumn();
if ((int) $activeAdmin > 0) {
    fwrite(STDERR, "An active super administrator already exists; no account was created.\n");
    exit(1);
}

$stmt = $pdo->prepare(
    "INSERT INTO users (full_name,phone,password_hash,role,status,phone_verified_at)
     VALUES (?,?,?,'super_admin','active',CURRENT_TIMESTAMP)"
);
$stmt->execute([$name, $phone, password_hash($password, PASSWORD_DEFAULT)]);
putenv('KIFARU_ADMIN_PASSWORD');

fwrite(STDOUT, "Administrator created for {$phone}.\n");
