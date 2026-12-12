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

    public function findByPhone(string $phone): ?array
    {
        return $this->one('SELECT * FROM contacts WHERE phone = ? AND deleted_at IS NULL ORDER BY id LIMIT 1', [$phone]);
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

    /** Paginated contact book: every contact with conversation stats + latest chat ids. */
    public function list(array $filters, int $page = 1, int $perPage = 30): array
    {
        $where = ['ct.deleted_at IS NULL'];
        $params = [];
        if (!empty($filters['q'])) {
            $where[] = '(ct.name LIKE ? OR ct.email LIKE ? OR ct.phone LIKE ?)';
            array_push($params, ...array_fill(0, 3, '%' . $filters['q'] . '%'));
        }
        $w = implode(' AND ', $where);
        $total = (int) $this->scalar("SELECT COUNT(*) FROM contacts ct WHERE $w", $params);
        $offset = max(0, ($page - 1) * $perPage);
        $rows = $this->many(
            "SELECT ct.*,
                    COUNT(DISTINCT c.id) AS conversations_count,
                    MAX(c.last_message_at) AS last_activity,
                    COALESCE(SUM(c.unread_count), 0) AS unread,
                    GROUP_CONCAT(DISTINCT c.channel ORDER BY c.channel SEPARATOR ',') AS channels,
                    MAX(CASE WHEN c.channel = 'whatsapp' THEN c.id END) AS wa_conv_id,
                    MAX(c.id) AS last_conv_id
             FROM contacts ct
             LEFT JOIN conversations c ON c.contact_id = ct.id AND c.deleted_at IS NULL
             WHERE $w
             GROUP BY ct.id
             ORDER BY MAX(c.last_message_at) IS NULL, MAX(c.last_message_at) DESC, ct.id DESC
             LIMIT $perPage OFFSET $offset",
            $params
        );
        return ['rows' => $rows, 'total' => $total, 'pages' => (int) ceil($total / $perPage), 'page' => $page];
    }

    /** Contacts for the "merge into…" picker — most recently touched first. */
    public function mergeCandidates(int $exceptId): array
    {
        return $this->many('SELECT id, name, email, phone FROM contacts WHERE deleted_at IS NULL AND id <> ? ORDER BY updated_at DESC LIMIT 400', [$exceptId]);
    }

    /**
     * Folds contact $dropId into $keepId: every conversation moves over, missing
     * name/email/phone/notes are carried across, then the duplicate is soft-deleted.
     */
    public function mergeInto(int $keepId, int $dropId): void
    {
        if ($keepId === $dropId) {
            return;
        }
        $this->db->beginTransaction();
        try {
            $this->run('UPDATE conversations SET contact_id = ? WHERE contact_id = ?', [$keepId, $dropId]);
            $this->run(
                "UPDATE contacts k JOIN contacts d ON d.id = ? SET
                    k.name = COALESCE(k.name, d.name),
                    k.email = COALESCE(k.email, d.email),
                    k.phone = COALESCE(k.phone, d.phone),
                    k.notes = NULLIF(TRIM(CONCAT_WS('\n', k.notes, d.notes)), ''),
                    k.last_auto_reply_at = NULLIF(GREATEST(IFNULL(k.last_auto_reply_at, '1970-01-01'), IFNULL(d.last_auto_reply_at, '1970-01-01')), '1970-01-01')
                 WHERE k.id = ?",
                [$dropId, $keepId]
            );
            $this->softDelete($dropId);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
