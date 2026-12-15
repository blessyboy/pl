<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/helpers.php';
require dirname(__DIR__) . '/app/Database.php';

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This command must run in CLI.\n");
    exit(1);
}
$email = $argv[1] ?? '';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php bin/create-admin.php admin@example.com\n");
    exit(1);
}
if (strncasecmp(PHP_OS, 'WIN', 3) === 0) {
    $password = (string)(getenv('PL_ADMIN_PASSWORD') ?: '');
    if ($password === '') {
        fwrite(STDERR, "Set PL_ADMIN_PASSWORD in the current terminal before running this command.\n");
        exit(1);
    }
    putenv('PL_ADMIN_PASSWORD');
} else {
    fwrite(STDOUT, 'New password: ');
    system('stty -echo');
    $password = trim((string)fgets(STDIN));
    system('stty echo');
    fwrite(STDOUT, "\n");
}
if (strlen($password) < 12) {
    fwrite(STDERR, "Use a password with at least 12 characters.\n");
    exit(1);
}
$query = Database::connection()->prepare("INSERT INTO users (email, password_hash, role) VALUES (:email, :hash, 'admin')");
$query->execute(['email' => strtolower($email), 'hash' => password_hash($password, PASSWORD_DEFAULT)]);
fwrite(STDOUT, "Administrator created.\n");
