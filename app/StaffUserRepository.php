<?php
declare(strict_types=1);

final class StaffUserRepository
{
    private ?bool $nameFieldsAvailable = null;
    private ?bool $lastLoginAvailable = null;

    public function __construct(private readonly PDO $db) {}

    public function all(): array
    {
        $nameFields = $this->hasNameFields() ? 'first_name, last_name' : 'NULL AS first_name, NULL AS last_name';
        $lastLogin = $this->hasLastLoginField() ? 'last_login' : 'NULL AS last_login';
        return $this->db->query('SELECT id, ' . $nameFields . ', ' . $lastLogin . ', email, role, is_active, created_at FROM users ORDER BY created_at DESC, id DESC')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $nameFields = $this->hasNameFields() ? 'first_name, last_name' : 'NULL AS first_name, NULL AS last_name';
        $query = $this->db->prepare('SELECT id, ' . $nameFields . ', email, role, is_active, created_at FROM users WHERE id = :id LIMIT 1');
        $query->execute(['id' => $id]);
        $user = $query->fetch();
        return $user ?: null;
    }

    public function hasNameFields(): bool
    {
        if ($this->nameFieldsAvailable !== null) return $this->nameFieldsAvailable;
        $query = $this->db->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME IN ('first_name','last_name')");
        $columns = $query->fetchAll(PDO::FETCH_COLUMN);
        return $this->nameFieldsAvailable = in_array('first_name', $columns, true) && in_array('last_name', $columns, true);
    }

    public function hasLastLoginField(): bool
    {
        if ($this->lastLoginAvailable !== null) return $this->lastLoginAvailable;
        $query = $this->db->query("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'last_login' LIMIT 1");
        return $this->lastLoginAvailable = (bool)$query->fetchColumn();
    }

    public static function assignableRoles(array $staff): array
    {
        return ($staff['role'] ?? '') === 'admin' ? ['admin', 'editor'] : [];
    }

    public function create(string $firstName, string $lastName, string $email, string $password, string $role, array $actor): void
    {
        if (!$this->hasNameFields()) {
            throw new InvalidArgumentException('The staff name database migration has not been applied. Ask the database administrator to apply database/migrations/006_staff_user_names.sql.');
        }
        $firstName = self::normalizeName($firstName, 'First name');
        $lastName = self::normalizeName($lastName, 'Last name');
        $email = mb_strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            throw new InvalidArgumentException('Enter a valid email address.');
        }
        if (!in_array($role, self::assignableRoles($actor), true)) {
            throw new InvalidArgumentException('You are not permitted to assign that role.');
        }
        if (strlen($password) < 12 || strlen($password) > 72) {
            throw new InvalidArgumentException('Use a password of at least 12 characters and no more than 72 bytes.');
        }

        try {
            $query = $this->db->prepare('INSERT INTO users (first_name, last_name, email, password_hash, role, is_active) VALUES (:first_name, :last_name, :email, :password_hash, :role, 1)');
            $query->execute(['first_name' => $firstName, 'last_name' => $lastName, 'email' => $email, 'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'role' => $role]);
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') throw new InvalidArgumentException('An account with this email address already exists.');
            throw $error;
        }
    }

    private static function normalizeName(string $value, string $label): string
    {
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? '';
        if ($value === '' || mb_strlen($value) > 100 || !preg_match('/^[\p{L}\p{M}][\p{L}\p{M}\p{Zs}\'\x{2019}.-]*$/u', $value)) {
            throw new InvalidArgumentException($label . ' is required. Use letters, spaces, apostrophes, periods, or hyphens (up to 100 characters).');
        }
        return $value;
    }

    public function updateProfile(int $id, string $firstName, string $lastName, string $email): void
    {
        if (!$this->hasNameFields()) {
            throw new InvalidArgumentException('The staff name database migration has not been applied.');
        }
        if ($id < 1) throw new InvalidArgumentException('Choose a valid account.');
        $firstName = self::normalizeName($firstName, 'First name');
        $lastName = self::normalizeName($lastName, 'Last name');
        $email = mb_strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            throw new InvalidArgumentException('Enter a valid email address.');
        }
        try {
            $query = $this->db->prepare('UPDATE users SET first_name = :first_name, last_name = :last_name, email = :email WHERE id = :id');
            $query->execute(['first_name' => $firstName, 'last_name' => $lastName, 'email' => $email, 'id' => $id]);
            if ($query->rowCount() === 0 && !$this->find($id)) throw new InvalidArgumentException('That account no longer exists.');
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') throw new InvalidArgumentException('An account with this email address already exists.');
            throw $error;
        }
    }

    public function updateAccess(int $id, string $role, bool $active, int $actorId): void
    {
        if ($id < 1 || !in_array($role, ['admin', 'editor'], true)) {
            throw new InvalidArgumentException('Choose a valid account and role.');
        }
        if ($id === $actorId && (!$active || $role !== 'admin')) {
            throw new InvalidArgumentException('You cannot deactivate or remove administrator access from your own account.');
        }

        $this->db->beginTransaction();
        try {
            $currentQuery = $this->db->prepare('SELECT id, role, is_active FROM users WHERE id = :id FOR UPDATE');
            $currentQuery->execute(['id' => $id]);
            $current = $currentQuery->fetch();
            if (!$current) throw new InvalidArgumentException('That account no longer exists.');

            if ($current['role'] === 'admin' && (int)$current['is_active'] === 1 && ($role !== 'admin' || !$active)) {
                $admins = $this->db->query('SELECT id FROM users WHERE role = \'admin\' AND is_active = 1 FOR UPDATE')->fetchAll(PDO::FETCH_COLUMN);
                if (count($admins) <= 1) throw new InvalidArgumentException('At least one active administrator must remain.');
            }

            $update = $this->db->prepare('UPDATE users SET role = :role, is_active = :active WHERE id = :id');
            $update->execute(['role' => $role, 'active' => $active ? 1 : 0, 'id' => $id]);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
