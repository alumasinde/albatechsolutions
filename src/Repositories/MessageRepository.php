<?php
declare(strict_types=1);

namespace App\Repositories;

final class MessageRepository extends Repository
{
    protected string $table = 'messages';
    protected array $fillable = ['conversation_id', 'direction', 'body', 'body_html', 'external_id', 'status', 'error', 'meta', 'sent_by', 'created_at'];

    public function find(int $id): ?array
    {
        return $this->one('SELECT * FROM messages WHERE id = ?', [$id]);
    }

    public function forConversation(int $conversationId): array
    {
        return $this->many(
            'SELECT m.*, u.name AS sender_name FROM messages m LEFT JOIN users u ON u.id = m.sent_by WHERE m.conversation_id = ? ORDER BY m.created_at, m.id',
            [$conversationId]
        );
    }

    /** Messages newer than $afterId — feeds the live tail poll on the conversation page. */
    public function since(int $conversationId, int $afterId): array
    {
        return $this->many(
            'SELECT m.*, u.name AS sender_name FROM messages m LEFT JOIN users u ON u.id = m.sent_by WHERE m.conversation_id = ? AND m.id > ? ORDER BY m.id LIMIT 100',
            [$conversationId, $afterId]
        );
    }

    public function externalExists(string $externalId): bool
    {
        return (bool) $this->scalar('SELECT COUNT(*) FROM messages WHERE external_id = ?', [$externalId]);
    }

    public function findByExternal(string $externalId): ?array
    {
        return $this->one('SELECT * FROM messages WHERE external_id = ? ORDER BY id DESC LIMIT 1', [$externalId]);
    }

    /** Shallow-merges keys into messages.meta (decoded JSON object). */
    public function updateMeta(int $id, array $patch): void
    {
        $row = $this->find($id);
        if (!$row) {
            return;
        }
        $meta = json_decode((string) ($row['meta'] ?? ''), true) ?: [];
        $meta = array_replace_recursive($meta, $patch);
        $this->run('UPDATE messages SET meta = ? WHERE id = ?', [json_encode($meta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), $id]);
    }

    public function conversationIdForExternal(array $externalIds): ?int
    {
        $externalIds = array_values(array_filter($externalIds));
        if (!$externalIds) {
            return null;
        }
        $id = $this->scalar(
            'SELECT conversation_id FROM messages WHERE external_id IN (' . implode(',', array_fill(0, count($externalIds), '?')) . ') ORDER BY id DESC LIMIT 1',
            $externalIds
        );
        return $id ? (int) $id : null;
    }

    public function lastExternalIds(int $conversationId, int $limit = 10): array
    {
        return array_column($this->many('SELECT external_id FROM messages WHERE conversation_id = ? AND external_id IS NOT NULL ORDER BY id DESC LIMIT ' . (int) $limit, [$conversationId]), 'external_id');
    }

    /** Records a resend attempt on a failed message — new wamid/status/error on the same row. */
    public function retried(int $id, ?string $externalId, string $status, ?string $error): void
    {
        $this->run('UPDATE messages SET external_id = COALESCE(?, external_id), status = ?, error = ? WHERE id = ?', [$externalId, $status, $error, $id]);
    }

    public function updateStatusByExternal(string $externalId, string $status, ?string $error = null): void
    {
        // never move backwards (read -> delivered)
        $this->run(
            "UPDATE messages SET status = ?, error = COALESCE(?, error) WHERE external_id = ?
             AND FIELD(status,'received','sent','delivered','read','failed') < FIELD(?, 'received','sent','delivered','read','failed')",
            [$status, $error, $externalId, $status]
        );
    }

    /** Last inbound wamid in this conversation — used to send the blue-tick read receipt. */
    public function lastInboundWamid(int $conversationId): ?string
    {
        $id = $this->scalar("SELECT external_id FROM messages WHERE conversation_id = ? AND direction = 'in' AND external_id LIKE 'wamid.%' ORDER BY id DESC LIMIT 1", [$conversationId]);
        return $id ?: null;
    }

    /** Inbound messages in a conversation within the last N seconds (burst throttle). */
    public function recentInboundCount(int $conversationId, int $seconds): int
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM messages WHERE conversation_id = ? AND direction = 'in' AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)",
            [$conversationId, $seconds]
        );
    }

    /** When this contact last messaged us on WhatsApp (starts Meta's 24-hour reply window). */
    public function lastWhatsAppInboundAt(int $contactId): ?string
    {
        $row = $this->one(
            "SELECT MAX(m.created_at) AS at FROM messages m
             JOIN conversations c ON c.id = m.conversation_id
             WHERE c.contact_id = ? AND c.channel = 'whatsapp' AND m.direction = 'in'",
            [$contactId]
        );
        return $row['at'] ?? null;
    }

    public function recent(int $limit = 8): array
    {
        return $this->many(
            "SELECT m.id, m.body, m.created_at, c.id AS conversation_id, c.channel, ct.name AS contact_name, ct.email AS contact_email, ct.phone AS contact_phone
             FROM messages m JOIN conversations c ON c.id = m.conversation_id JOIN contacts ct ON ct.id = c.contact_id
             WHERE m.direction = 'in' AND c.deleted_at IS NULL ORDER BY m.id DESC LIMIT " . (int) $limit
        );
    }
}
