<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Log;
use App\Repositories\AuditLogRepository;

/**
 * One-line audit trail for sensitive admin actions:
 *   Audit::log('settings.update', 'ga4_id');
 * Never throws — auditing must not break the action being recorded.
 */
final class Audit
{
    public static function log(string $action, string $detail = '', ?array $user = null): void
    {
        try {
            $user ??= Auth::user();
            (new AuditLogRepository())->record(
                $user['id'] ?? null,
                (string) ($user['name'] ?? ($user['email'] ?? 'system')),
                $action,
                $detail,
                (string) ($_SERVER['REMOTE_ADDR'] ?? '')
            );
        } catch (\Throwable $e) {
            Log::write('error', 'Audit write failed: ' . $e->getMessage(), ['action' => $action]);
        }
    }
}
