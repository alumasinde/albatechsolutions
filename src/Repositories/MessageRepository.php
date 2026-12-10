<?php
declare(strict_types=1);

namespace App\Repositories;

final class MessageRepository extends Repository
{
    protected string $table = 'messages';
    protected array $fillable = ['conversation_id', 'direction', 'body', 'body_html', 'external_id', 'status', 'error', 'meta', 'sent_by', 'media_type', 'media_id', 'media_path', 'media_mime', 'media_name', 'media_size'];

    public function find(int $id): ?array
    {
        return $this->one('SELECT * FROM messages WHERE id = ?', [$id]);
    }

    public function forConversation(int $conversationId): array
    {
        return $this->many(
            "SELECT m.*, u.name AS sender_name,
                    JSON_UNQUOTE(JSON_EXTRACT(m.meta, '$.auto')) AS meta_auto,
                    JSON_UNQUOTE(JSON_EXTRACT(m.meta, '$.template')) AS meta_template,
                    JSON_UNQUOTE(JSON_EXTRACT(m.meta, '$.link')) AS meta_link
             FROM messages m LEFT JOIN users u ON u.id = m.sent_by WHERE m.conversation_id = ? ORDER BY m.created_at, m.id",
            [$conversationId]
        );
    }

    public function externalExists(string $externalId): bool
    {
        return (bool) $this->scalar('SELECT COUNT(*) FROM messages WHERE external_id = ?', [$externalId]);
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

    public function updateStatusByExternal(string $externalId, string $status, ?string $error = null): void
    {
        // never move backwards (read -> delivered)
        $this->run(
            "UPDATE messages SET status = ?, error = COALESCE(?, error) WHERE external_id = ?
             AND FIELD(status,'received','sent','delivered','read','failed') < FIELD(?, 'received','sent','delivered','read','failed')",
            [$status, $error, $externalId, $status]
        );
    }

    public function findByExternal(string $externalId): ?array
    {
        return $this->one('SELECT * FROM messages WHERE external_id = ?', [$externalId]);
    }

    public function setMedia(int $id, string $path, string $mime, int $size): void
    {
        $this->run('UPDATE messages SET media_path = ?, media_mime = ?, media_size = ?, error = NULL WHERE id = ?', [$path, $mime, $size, $id]);
    }

    public function setError(int $id, string $error): void
    {
        $this->run('UPDATE messages SET error = ? WHERE id = ?', [mb_substr($error, 0, 500), $id]);
    }

    /** The customer's latest WhatsApp message in a conversation (used to send blue ticks). */
    public function lastInboundWamid(int $conversationId): ?string
    {
        $id = $this->scalar("SELECT external_id FROM messages WHERE conversation_id = ? AND direction = 'in' AND external_id LIKE 'wamid.%' ORDER BY id DESC LIMIT 1", [$conversationId]);
        return $id ?: null;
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
