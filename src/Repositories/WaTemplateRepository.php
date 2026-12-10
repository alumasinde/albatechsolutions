<?php
declare(strict_types=1);

namespace App\Repositories;

final class WaTemplateRepository extends Repository
{
    protected string $table = 'wa_templates';

    public function find(int $id): ?array
    {
        $row = $this->one('SELECT * FROM wa_templates WHERE id = ?', [$id]);
        return $row ? $this->decode($row) : null;
    }

    public function all(): array
    {
        return array_map([$this, 'decode'], $this->many("SELECT * FROM wa_templates ORDER BY status = 'APPROVED' DESC, name, language"));
    }

    /** Approved templates the inbox can send (body variables only). */
    public function usable(): array
    {
        return array_map([$this, 'decode'], $this->many("SELECT * FROM wa_templates WHERE status = 'APPROVED' AND unsupported_reason IS NULL ORDER BY name, language"));
    }

    /** Replace the local copy with what Meta returned; templates deleted in Meta are removed here too. */
    public function replaceAll(array $templates): void
    {
        $this->db->beginTransaction();
        try {
            $keep = [];
            $st = $this->db->prepare(
                'INSERT INTO wa_templates (meta_id, name, language, category, status, param_format, header_text, body_text, footer_text, params, unsupported_reason, synced_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), meta_id = VALUES(meta_id), category = VALUES(category), status = VALUES(status),
                   param_format = VALUES(param_format), header_text = VALUES(header_text), body_text = VALUES(body_text), footer_text = VALUES(footer_text),
                   params = VALUES(params), unsupported_reason = VALUES(unsupported_reason), synced_at = NOW()'
            );
            foreach ($templates as $t) {
                $st->execute([
                    $t['meta_id'], $t['name'], $t['language'], $t['category'], $t['status'], $t['param_format'],
                    $t['header_text'], $t['body_text'], $t['footer_text'], json_encode($t['params']), $t['unsupported_reason'],
                ]);
                $keep[] = (int) $this->db->lastInsertId();
            }
            if ($keep) {
                $this->run('DELETE FROM wa_templates WHERE id NOT IN (' . implode(',', $keep) . ')');
            } else {
                $this->run('DELETE FROM wa_templates');
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function decode(array $row): array
    {
        $row['params'] = json_decode((string) ($row['params'] ?? '[]'), true) ?: [];
        return $row;
    }
}
