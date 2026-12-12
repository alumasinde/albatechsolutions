<?php
declare(strict_types=1);

namespace App\Repositories;

final class ConversationRepository extends Repository
{
    protected string $table = 'conversations';
    protected array $fillable = ['contact_id', 'channel', 'mailbox_id', 'subject', 'topic', 'status'];

    public function list(array $filters, int $page = 1, int $perPage = 25): array
    {
        $where = ['c.deleted_at IS NULL'];
        $params = [];
        if (!empty($filters['channel'])) {
            $where[] = 'c.channel = ?';
            $params[] = $filters['channel'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'c.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['unread'])) {
            $where[] = 'c.unread_count > 0';
        }
        if (!empty($filters['q'])) {
            $where[] = '(ct.name LIKE ? OR ct.email LIKE ? OR ct.phone LIKE ? OR c.subject LIKE ?
                OR EXISTS (SELECT 1 FROM messages mq WHERE mq.conversation_id = c.id AND mq.body LIKE ?))';
            array_push($params, ...array_fill(0, 5, '%' . $filters['q'] . '%'));
        }
        $w = implode(' AND ', $where);
        $total = (int) $this->scalar("SELECT COUNT(*) FROM conversations c JOIN contacts ct ON ct.id = c.contact_id WHERE $w", $params);
        $offset = max(0, ($page - 1) * $perPage);
        $rows = $this->many(
            "SELECT c.*, ct.name AS contact_name, ct.email AS contact_email, ct.phone AS contact_phone,
                    (SELECT m.body FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS preview,
                    mb.label AS mailbox_label
             FROM conversations c
             JOIN contacts ct ON ct.id = c.contact_id
             LEFT JOIN mailboxes mb ON mb.id = c.mailbox_id
             WHERE $w
             ORDER BY c.unread_count > 0 DESC, c.last_message_at DESC
             LIMIT $perPage OFFSET $offset",
            $params
        );
        return ['rows' => $rows, 'total' => $total, 'pages' => (int) ceil($total / $perPage), 'page' => $page];
    }

    public function findWithContact(int $id): ?array
    {
        return $this->one(
            'SELECT c.*, ct.name AS contact_name, ct.email AS contact_email, ct.phone AS contact_phone, ct.id AS contact_id,
                    mb.label AS mailbox_label, mb.email AS mailbox_email
             FROM conversations c JOIN contacts ct ON ct.id = c.contact_id LEFT JOIN mailboxes mb ON mb.id = c.mailbox_id
             WHERE c.id = ? AND c.deleted_at IS NULL',
            [$id]
        );
    }

    /** The contact's most recent conversation on a channel, any status. */
    public function latestFor(int $contactId, string $channel): ?array
    {
        return $this->one(
            'SELECT * FROM conversations WHERE contact_id = ? AND channel = ? AND deleted_at IS NULL ORDER BY last_message_at DESC, id DESC LIMIT 1',
            [$contactId, $channel]
        );
    }

    public function findOpenFor(int $contactId, string $channel, ?int $mailboxId = null): ?array
    {
        return $this->one(
            "SELECT * FROM conversations WHERE contact_id = ? AND channel = ? AND (mailbox_id <=> ?) AND status <> 'closed' AND deleted_at IS NULL ORDER BY id DESC LIMIT 1",
            [$contactId, $channel, $mailboxId]
        );
    }

    public function otherForContact(int $contactId, int $exceptId): array
    {
        return $this->many('SELECT id, channel, subject, status, last_message_at FROM conversations WHERE contact_id = ? AND id <> ? AND deleted_at IS NULL ORDER BY last_message_at DESC LIMIT 10', [$contactId, $exceptId]);
    }

    public function touchInbound(int $id): void
    {
        $this->run("UPDATE conversations SET unread_count = unread_count + 1, last_message_at = NOW(), last_inbound_at = NOW(), status = IF(status = 'closed', 'open', status) WHERE id = ?", [$id]);
    }

    public function touchOutbound(int $id): void
    {
        $this->run("UPDATE conversations SET last_message_at = NOW(), status = IF(status = 'open', 'pending', status) WHERE id = ?", [$id]);
    }

    public function markRead(int $id): void
    {
        $this->run('UPDATE conversations SET unread_count = 0 WHERE id = ?', [$id]);
    }

    public function setStatus(int $id, string $status): void
    {
        $this->run('UPDATE conversations SET status = ? WHERE id = ?', [$status, $id]);
    }

    public function unreadTotal(): int
    {
        return (int) $this->scalar('SELECT COALESCE(SUM(unread_count),0) FROM conversations WHERE deleted_at IS NULL');
    }

    public function stats(): array
    {
        $row = $this->one(
            "SELECT
                SUM(status = 'open') AS open_count,
                SUM(status = 'pending') AS pending_count,
                SUM(unread_count > 0) AS unread_conversations,
                SUM(created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS new_7d,
                SUM(created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) AS new_30d
             FROM conversations WHERE deleted_at IS NULL"
        ) ?? [];
        return array_map('intval', $row);
    }

    public function byChannelSince(int $days): array
    {
        $rows = $this->many('SELECT channel, COUNT(*) AS n FROM conversations WHERE deleted_at IS NULL AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY) GROUP BY channel', [$days]);
        return array_column($rows, 'n', 'channel') + ['web' => 0, 'email' => 0, 'whatsapp' => 0];
    }

    public function byTopicSince(int $days): array
    {
        return $this->many("SELECT COALESCE(topic,'General') AS topic, COUNT(*) AS n FROM conversations WHERE deleted_at IS NULL AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY) GROUP BY topic ORDER BY n DESC LIMIT 6", [$days]);
    }

    /** Daily inbound message counts per channel for the chart. */
    public function dailyInbound(int $days): array
    {
        return $this->many(
            "SELECT DATE(m.created_at) AS d, c.channel, COUNT(*) AS n
             FROM messages m JOIN conversations c ON c.id = m.conversation_id
             WHERE m.direction = 'in' AND m.created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY) AND c.deleted_at IS NULL
             GROUP BY d, c.channel",
            [$days - 1]
        );
    }

    /** Average first-response time in minutes over the last 30 days. */
    public function avgFirstResponseMinutes(): ?int
    {
        $v = $this->scalar(
            "SELECT AVG(TIMESTAMPDIFF(MINUTE, fi.first_in, fo.first_out)) FROM
               (SELECT conversation_id, MIN(created_at) AS first_in FROM messages WHERE direction = 'in' GROUP BY conversation_id) fi
             JOIN (SELECT conversation_id, MIN(created_at) AS first_out FROM messages WHERE direction = 'out' AND status <> 'failed' GROUP BY conversation_id) fo
               ON fo.conversation_id = fi.conversation_id AND fo.first_out >= fi.first_in
             WHERE fi.first_in >= DATE_SUB(NOW(), INTERVAL 30 DAY)"
        );
        return $v === null || $v === false ? null : (int) round((float) $v);
    }
}
