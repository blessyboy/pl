<?php
declare(strict_types=1);

final class Auth
{
    private static ?bool $lastLoginColumnAvailable = null;
    private static ?bool $staffNameColumnsAvailable = null;

    public static function user(): ?array
    {
        return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
    }

    public static function requireStaff(): array
    {
        $sessionUser = self::user();
        if ($sessionUser === null) {
            redirect('/admin/login');
        }
        $now = time();
        if (isset($_SESSION['last_activity']) && $now - (int)$_SESSION['last_activity'] > 1800) {
            self::logout();
            redirect('/admin/login');
        }
        $_SESSION['last_activity'] = $now;
        $nameColumns = self::hasStaffNameColumns() ? ', first_name, last_name' : '';
        $query = Database::connection()->prepare('SELECT id, email, role' . $nameColumns . ' FROM users WHERE id = :id AND is_active = 1 LIMIT 1');
        $query->execute(['id' => $sessionUser['id']]);
        $user = $query->fetch();
        if (!$user) {
            self::logout();
            redirect('/admin/login');
        }
        $name = trim((string)($user['first_name'] ?? '') . ' ' . (string)($user['last_name'] ?? ''));
        $_SESSION['user'] = ['id' => (int)$user['id'], 'email' => $user['email'], 'role' => $user['role'], 'name' => $name !== '' ? $name : $user['email']];
        return $_SESSION['user'];
    }

    public static function loginRateLimited(string $ip, string $email): bool
    {
        $query = Database::connection()->prepare('SELECT SUM(ip_hash = :ip_hash) AS ip_attempts, SUM(email_hash = :email_hash) AS email_attempts FROM admin_login_attempts WHERE created_at >= (NOW() - INTERVAL 15 MINUTE) AND (ip_hash = :ip_match OR email_hash = :email_match)');
        $secret = (string)app_env('APP_SECRET', 'development-only-change-me');
        $ipHash = hash_hmac('sha256', $ip, $secret);
        $emailHash = hash_hmac('sha256', mb_strtolower(trim($email)), $secret);
        $query->execute(['ip_hash'=>$ipHash,'email_hash'=>$emailHash,'ip_match'=>$ipHash,'email_match'=>$emailHash]);
        $counts = $query->fetch() ?: [];
        return (int)($counts['ip_attempts'] ?? 0) >= 10 || (int)($counts['email_attempts'] ?? 0) >= 8;
    }

    public static function recordLoginFailure(string $ip, string $email): void
    {
        $secret = (string)app_env('APP_SECRET', 'development-only-change-me');
        $query = Database::connection()->prepare('INSERT INTO admin_login_attempts (ip_hash, email_hash) VALUES (:ip_hash, :email_hash)');
        $query->execute([
            'ip_hash'=>hash_hmac('sha256', $ip, $secret),
            'email_hash'=>hash_hmac('sha256', mb_strtolower(trim($email)), $secret),
        ]);
    }

    public static function clearLoginFailures(string $ip, string $email): void
    {
        $secret = (string)app_env('APP_SECRET', 'development-only-change-me');
        $query = Database::connection()->prepare('DELETE FROM admin_login_attempts WHERE ip_hash = :ip_hash OR email_hash = :email_hash');
        $query->execute([
            'ip_hash'=>hash_hmac('sha256', $ip, $secret),
            'email_hash'=>hash_hmac('sha256', mb_strtolower(trim($email)), $secret),
        ]);
    }

    public static function attempt(string $email, string $password): bool
    {
        $nameColumns = self::hasStaffNameColumns() ? ', first_name, last_name' : '';
        $query = Database::connection()->prepare('SELECT id, email, password_hash, role' . $nameColumns . ' FROM users WHERE email = :email AND is_active = 1 LIMIT 1');
        $query->execute(['email' => mb_strtolower(trim($email))]);
        $user = $query->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }
        if (self::hasLastLoginColumn()) {
            try {
                $lastLogin = Database::connection()->prepare('UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = :id');
                $lastLogin->execute(['id' => (int)$user['id']]);
            } catch (PDOException $error) {
                // Keep authentication available if audit timestamp persistence is temporarily unavailable.
                error_log('Could not record staff login timestamp.');
            }
        }
        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);
        $name = trim((string)($user['first_name'] ?? '') . ' ' . (string)($user['last_name'] ?? ''));
        $_SESSION['user'] = ['id' => (int) $user['id'], 'email' => $user['email'], 'role' => $user['role'], 'name' => $name !== '' ? $name : $user['email']];
        return true;
    }

    private static function hasStaffNameColumns(): bool
    {
        if (self::$staffNameColumnsAvailable !== null) return self::$staffNameColumnsAvailable;
        $query = Database::connection()->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME IN ('first_name','last_name')");
        $columns = $query->fetchAll(PDO::FETCH_COLUMN);
        return self::$staffNameColumnsAvailable = in_array('first_name', $columns, true) && in_array('last_name', $columns, true);
    }

    private static function hasLastLoginColumn(): bool
    {
        if (self::$lastLoginColumnAvailable !== null) return self::$lastLoginColumnAvailable;
        $query = Database::connection()->query("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'last_login' LIMIT 1");
        return self::$lastLoginColumnAvailable = (bool)$query->fetchColumn();
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
        }
        session_destroy();
    }
}
