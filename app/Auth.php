<?php
declare(strict_types=1);

final class Auth
{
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
        $query = Database::connection()->prepare('SELECT id, email, role FROM users WHERE id = :id AND is_active = 1 LIMIT 1');
        $query->execute(['id' => $sessionUser['id']]);
        $user = $query->fetch();
        if (!$user) {
            self::logout();
            redirect('/admin/login');
        }
        $_SESSION['user'] = ['id' => (int)$user['id'], 'email' => $user['email'], 'role' => $user['role']];
        return $_SESSION['user'];
    }

    public static function loginRateLimited(string $ip, string $email): bool
    {
        $query = Database::connection()->prepare('SELECT SUM(ip_hash = :ip_hash) AS ip_attempts, SUM(email_hash = :email_hash) AS email_attempts FROM admin_login_attempts WHERE created_at >= (NOW() - INTERVAL 15 MINUTE) AND (ip_hash = :ip_match OR email_hash = :email_match)');
        $secret = (string)(getenv('APP_SECRET') ?: 'development-only-change-me');
        $ipHash = hash_hmac('sha256', $ip, $secret);
        $emailHash = hash_hmac('sha256', mb_strtolower(trim($email)), $secret);
        $query->execute(['ip_hash'=>$ipHash,'email_hash'=>$emailHash,'ip_match'=>$ipHash,'email_match'=>$emailHash]);
        $counts = $query->fetch() ?: [];
        return (int)($counts['ip_attempts'] ?? 0) >= 10 || (int)($counts['email_attempts'] ?? 0) >= 8;
    }

    public static function recordLoginFailure(string $ip, string $email): void
    {
        $secret = (string)(getenv('APP_SECRET') ?: 'development-only-change-me');
        $query = Database::connection()->prepare('INSERT INTO admin_login_attempts (ip_hash, email_hash) VALUES (:ip_hash, :email_hash)');
        $query->execute([
            'ip_hash'=>hash_hmac('sha256', $ip, $secret),
            'email_hash'=>hash_hmac('sha256', mb_strtolower(trim($email)), $secret),
        ]);
    }

    public static function clearLoginFailures(string $ip, string $email): void
    {
        $secret = (string)(getenv('APP_SECRET') ?: 'development-only-change-me');
        $query = Database::connection()->prepare('DELETE FROM admin_login_attempts WHERE ip_hash = :ip_hash OR email_hash = :email_hash');
        $query->execute([
            'ip_hash'=>hash_hmac('sha256', $ip, $secret),
            'email_hash'=>hash_hmac('sha256', mb_strtolower(trim($email)), $secret),
        ]);
    }

    public static function attempt(string $email, string $password): bool
    {
        $query = Database::connection()->prepare('SELECT id, email, password_hash, role FROM users WHERE email = :email AND is_active = 1 LIMIT 1');
        $query->execute(['email' => mb_strtolower(trim($email))]);
        $user = $query->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }
        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);
        $_SESSION['user'] = ['id' => (int) $user['id'], 'email' => $user['email'], 'role' => $user['role']];
        return true;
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
