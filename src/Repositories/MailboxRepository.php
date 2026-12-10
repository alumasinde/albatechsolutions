<?php
declare(strict_types=1);

namespace App\Repositories;

final class MailboxRepository extends Repository
{
    protected string $table = 'mailboxes';
    protected array $fillable = [
        'label', 'email', 'imap_host', 'imap_port', 'imap_encryption', 'imap_folder', 'smtp_host', 'smtp_port',
        'smtp_encryption', 'username', 'password_enc', 'is_active', 'is_default_sender',
    ];

    public function all(): array
    {
        return $this->many('SELECT * FROM mailboxes WHERE deleted_at IS NULL ORDER BY is_default_sender DESC, label');
    }

    public function active(): array
    {
        return $this->many('SELECT * FROM mailboxes WHERE is_active = 1 AND deleted_at IS NULL ORDER BY id');
    }

    public function defaultSender(): ?array
    {
        return $this->one('SELECT * FROM mailboxes WHERE is_active = 1 AND deleted_at IS NULL ORDER BY is_default_sender DESC, id LIMIT 1');
    }

    public function clearDefaultSender(int $exceptId): void
    {
        $this->run('UPDATE mailboxes SET is_default_sender = 0 WHERE id <> ?', [$exceptId]);
    }

    public function recordSync(int $id, int $lastUid, ?int $uidValidity, ?string $error): void
    {
        $this->run(
            'UPDATE mailboxes SET last_uid = ?, uid_validity = ?, last_checked_at = NOW(), last_error = ? WHERE id = ?',
            [$lastUid, $uidValidity, $error ? mb_substr($error, 0, 500) : null, $id]
        );
    }

    public function isOwnAddress(string $email): bool
    {
        return (bool) $this->scalar('SELECT COUNT(*) FROM mailboxes WHERE email = ? AND deleted_at IS NULL', [strtolower($email)]);
    }
}
