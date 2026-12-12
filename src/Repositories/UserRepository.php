<?php
declare(strict_types=1);

namespace App\Repositories;

final class UserRepository extends Repository
{
    protected string $table = 'users';
    protected array $fillable = ['role_id', 'name', 'email', 'password_hash', 'totp_secret_enc', 'totp_enabled', 'is_active'];

    public function find(int $id): ?array
    {
        return $this->one('SELECT u.*, r.name AS role_name, r.label AS role_label FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? AND u.deleted_at IS NULL', [$id]);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->one('SELECT * FROM users WHERE email = ? AND deleted_at IS NULL', [strtolower($email)]);
    }

    public function all(): array
    {
        return $this->many('SELECT u.*, r.label AS role_label FROM users u JOIN roles r ON r.id = u.role_id WHERE u.deleted_at IS NULL ORDER BY u.name');
    }

    public function permissionsFor(int $roleId): array
    {
        $role = $this->scalar('SELECT name FROM roles WHERE id = ?', [$roleId]);
        if ($role === 'admin') {
            return ['*'];
        }
        return array_column($this->many(
            'SELECT p.perm_key FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ?',
            [$roleId]
        ), 'perm_key');
    }

    public function roles(): array
    {
        return $this->many('SELECT * FROM roles ORDER BY id');
    }

    public function touchLogin(int $id): void
    {
        $this->run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$id]);
    }

    public function emailTaken(string $email, int $exceptId = 0): bool
    {
        return (bool) $this->scalar('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [strtolower($email), $exceptId]);
    }

    public function countAdmins(): int
    {
        return (int) $this->scalar("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = 'admin' AND u.is_active = 1 AND u.deleted_at IS NULL");
    }
}
