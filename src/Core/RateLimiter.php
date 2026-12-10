<?php
declare(strict_types=1);

namespace App\Core;

/** Fixed-window limiter stored in the rate_limits table. */
final class RateLimiter
{
    public static function tooMany(string $key, int $max, int $windowSeconds): bool
    {
        $db = Database::connection();
        $db->prepare('DELETE FROM rate_limits WHERE expires_at < NOW()')->execute();
        $stmt = $db->prepare('SELECT hits FROM rate_limits WHERE rl_key = ?');
        $stmt->execute([$key]);
        return (int) $stmt->fetchColumn() >= $max;
    }

    public static function hit(string $key, int $windowSeconds): void
    {
        Database::connection()->prepare(
            'INSERT INTO rate_limits (rl_key, hits, expires_at) VALUES (?, 1, DATE_ADD(NOW(), INTERVAL ? SECOND))
             ON DUPLICATE KEY UPDATE hits = hits + 1'
        )->execute([$key, $windowSeconds]);
    }

    public static function clear(string $key): void
    {
        Database::connection()->prepare('DELETE FROM rate_limits WHERE rl_key = ?')->execute([$key]);
    }
}
