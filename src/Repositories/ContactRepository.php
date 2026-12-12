<?php
declare(strict_types=1);

namespace App\Repositories;

final class ContactRepository extends Repository
{
    protected string $table = 'contacts';
    protected array $fillable = ['name', 'email', 'phone', 'notes'];

    /** Find an existing contact by email or phone, or create one. Fills in missing details. */
    public function resolve(?string $name, ?string $email, ?string $phone): int
    {
        $name = $name !== null ? mb_substr(trim($name), 0, 150) : null;
        $email = $email ? mb_substr(strtolower(trim($email)), 0, 190) : null;
        $phone = $phone !== null ? mb_substr($phone, 0, 20) : null;
        $row = null;
        if ($email) {
            $row = $this->one('SELECT * FROM contacts WHERE email = ? AND deleted_at IS NULL ORDER BY id LIMIT 1', [$email]);
        }
        if (!$row && $phone) {
            $row = $this->one('SELECT * FROM contacts WHERE phone = ? AND deleted_at IS NULL ORDER BY id LIMIT 1', [$phone]);
        }
        if (!$row) {
            return $this->insert(['name' => $name ?: null, 'email' => $email, 'phone' => $phone]);
        }
        $patch = [];
        if (!$row['name'] && $name) {
            $patch['name'] = $name;
        }
        if (!$row['email'] && $email) {
            $patch['email'] = $email;
        }
        if (!$row['phone'] && $phone) {
            $patch['phone'] = $phone;
        }
        if ($patch) {
            $this->update((int) $row['id'], $patch);
        }
        return (int) $row['id'];
    }

    public function lastAutoReplyAt(int $id): ?string
    {
        $v = $this->scalar('SELECT last_auto_reply_at FROM contacts WHERE id = ?', [$id]);
        return $v ?: null;
    }

    public function markAutoReplied(int $id): void
    {
        $this->run('UPDATE contacts SET last_auto_reply_at = NOW() WHERE id = ?', [$id]);
    }
}
