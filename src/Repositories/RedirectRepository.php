<?php
declare(strict_types=1);

namespace App\Repositories;

final class RedirectRepository extends Repository
{
    protected string $table = 'redirects';
    protected array $fillable = ['from_path', 'to_path', 'note'];

    public static function normalize(string $path): string
    {
        $p = parse_url(trim($path), PHP_URL_PATH) ?: '/';
        $wild = str_ends_with(trim($p), '/*');
        $p = '/' . trim(strtolower(rawurldecode($wild ? substr(trim($p), 0, -2) : $p)), '/');
        return $wild ? rtrim($p, '/') . '/*' : $p;
    }

    /** Exact match first, then wildcard rules like "/blog/*" (longest prefix wins). */
    public function findTarget(string $path): ?string
    {
        $path = self::normalize($path);
        $row = $this->one('SELECT id, to_path FROM redirects WHERE from_path = ?', [$path]);
        if (!$row) {
            $row = $this->one(
                "SELECT id, to_path FROM redirects WHERE from_path LIKE '%/*' AND ? LIKE CONCAT(LEFT(from_path, CHAR_LENGTH(from_path) - 1), '%') ORDER BY CHAR_LENGTH(from_path) DESC LIMIT 1",
                [$path]
            );
        }
        if (!$row) {
            return null;
        }
        $this->run('UPDATE redirects SET hits = hits + 1, last_hit_at = NOW() WHERE id = ?', [$row['id']]);
        return $row['to_path'];
    }

    public function all(): array
    {
        return $this->many('SELECT * FROM redirects ORDER BY from_path');
    }

    /** Add or update a redirect; avoids loops (A→B when B→A exists) and chains (points old targets at the new one). */
    public function upsert(string $from, string $to, ?string $note = null): void
    {
        $from = self::normalize($from);
        $toNorm = str_starts_with($to, 'http') ? $to : self::normalize($to);
        if ($from === $toNorm) {
            return;
        }
        $this->run('DELETE FROM redirects WHERE from_path = ?', [$toNorm]); // the new target is live again
        $this->run('UPDATE redirects SET to_path = ? WHERE to_path = ?', [$toNorm, $from]); // collapse chains
        $this->run(
            'INSERT INTO redirects (from_path, to_path, note) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE to_path = VALUES(to_path), note = COALESCE(VALUES(note), note)',
            [$from, $toNorm, $note]
        );
    }

    /** Move a redirect to a new target, but only while it still points at $oldTo (an admin edit is kept). */
    public function retarget(string $from, string $oldTo, string $newTo): int
    {
        return $this->run('UPDATE redirects SET to_path = ? WHERE from_path = ? AND to_path = ?', [$newTo, self::normalize($from), $oldTo]);
    }

    public function insertIgnore(string $from, string $to, ?string $note = null): int
    {
        return $this->run('INSERT IGNORE INTO redirects (from_path, to_path, note) VALUES (?, ?, ?)', [self::normalize($from), $to, $note]);
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM redirects WHERE id = ?', [$id]);
    }
}
