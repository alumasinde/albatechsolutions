<?php
declare(strict_types=1);

namespace App\Repositories;

final class AuditLogRepository extends Repository
{
    protected string $table = 'admin_audit_log';
    protected array $fillable = ['user_id', 'user_name', 'action', 'detail', 'ip'];

    public function latest(int $limit = 200): array
    {
        return $this->many('SELECT * FROM admin_audit_log ORDER BY id DESC LIMIT ?', [$limit]);
    }

    public function record(?int $userId, string $userName, string $action, string $detail, string $ip): void
    {
        $this->run(
            'INSERT INTO admin_audit_log (user_id, user_name, action, detail, ip) VALUES (?, ?, ?, ?, ?)',
            [$userId, $userName, $action, mb_substr($detail, 0, 500), $ip]
        );
    }
}
