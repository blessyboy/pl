<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/app/helpers.php';
load_local_environment(APP_ROOT . '/.env');

define('APP_ENV', app_env('APP_ENV', 'development'));
if (APP_ENV === 'production' && strlen((string)app_env('APP_SECRET')) < 32) {
    http_response_code(500);
    exit('Application secret is not configured.');
}

if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

require_once APP_ROOT . '/app/Database.php';
require_once APP_ROOT . '/app/Auth.php';
require_once APP_ROOT . '/app/PropertyRepository.php';
require_once APP_ROOT . '/app/MediaRepository.php';
require_once APP_ROOT . '/app/NavigationRepository.php';
require_once APP_ROOT . '/app/PropertyAuditRepository.php';
require_once APP_ROOT . '/app/StaffUserRepository.php';
require_once APP_ROOT . '/app/ActivityLogRepository.php';

session_name('pl_session');
$sessionPath = app_env('SESSION_SAVE_PATH', APP_ROOT . '/var/sessions');
if (!is_dir($sessionPath) && !mkdir($sessionPath, 0700, true) && !is_dir($sessionPath)) {
    throw new RuntimeException('Could not create the session storage directory.');
}
if (!is_writable($sessionPath)) {
    throw new RuntimeException('The session storage directory is not writable by PHP.');
}
ini_set('session.save_path', $sessionPath);
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

if (APP_ENV === 'production' && (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off')) {
    http_response_code(400);
    exit('HTTPS is required.');
}
