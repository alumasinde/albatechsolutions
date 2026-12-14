<?php
declare(strict_types=1);

namespace App\Tools;

use App\Core\Database;
use App\Core\Log;

/**
 * Rates and listings for the free tools. Admin edits are stored in the
 * tool_data table; when a key has no row (or the database is unreachable)
 * the matching config/<key>.php file is the source, so the site works the
 * same before and after anyone touches the admin.
 */
final class ToolData
{
    /** Keys that can be overridden, each backed by config/<key>.php. */
    public const KEYS = ['tools', 'paye-rates', 'paye-proposals', 'mpesa-rates', 'fuliza-rates', 'kra-penalties', 'energy-prices', 'website-cost'];

    /** @var array<string,array> */
    private static array $cache = [];
    /** @var array<string,array{data:array,updated_by:?string,updated_at:string}>|null */
    private static ?array $rows = null;

    public static function get(string $key): array
    {
        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }
        $row = self::rows()[$key] ?? null;
        return self::$cache[$key] = $row['data'] ?? self::defaults($key);
    }

    /** The shipped values from config/<key>.php. */
    public static function defaults(string $key): array
    {
        if (!in_array($key, self::KEYS, true)) {
            throw new \InvalidArgumentException("Unknown tool data key '$key'");
        }
        $data = require BASE_PATH . '/config/' . $key . '.php';
        return is_array($data) ? $data : [];
    }

    public static function isOverridden(string $key): bool
    {
        return isset(self::rows()[$key]);
    }

    /** @return array{updated_by:?string,updated_at:string}|null */
    public static function meta(string $key): ?array
    {
        $row = self::rows()[$key] ?? null;
        return $row ? ['updated_by' => $row['updated_by'], 'updated_at' => $row['updated_at']] : null;
    }

    /** Y-m-d the values last changed: admin save, else the config file's mtime. */
    public static function modified(string $key): ?string
    {
        $meta = self::meta($key);
        if ($meta) {
            return date('Y-m-d', (int) strtotime($meta['updated_at']));
        }
        $f = BASE_PATH . '/config/' . $key . '.php';
        return is_file($f) ? date('Y-m-d', (int) filemtime($f)) : null;
    }

    public static function save(string $key, array $data, ?string $by): void
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
        $stmt = Database::connection()->prepare(
            'INSERT INTO tool_data (data_key, data, updated_by) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE data = VALUES(data), updated_by = VALUES(updated_by), updated_at = NOW()'
        );
        $stmt->execute([$key, $json, $by]);
        self::forget();
    }

    public static function reset(string $key): void
    {
        Database::connection()->prepare('DELETE FROM tool_data WHERE data_key = ?')->execute([$key]);
        self::forget();
    }

    public static function forget(): void
    {
        self::$cache = [];
        self::$rows = null;
    }

    private static function rows(): array
    {
        if (self::$rows !== null) {
            return self::$rows;
        }
        self::$rows = [];
        try {
            foreach (Database::connection()->query('SELECT data_key, data, updated_by, updated_at FROM tool_data')->fetchAll() as $r) {
                $data = json_decode((string) $r['data'], true);
                if (is_array($data)) {
                    self::$rows[$r['data_key']] = ['data' => $data, 'updated_by' => $r['updated_by'], 'updated_at' => $r['updated_at']];
                }
            }
        } catch (\Throwable $e) {
            // Table not migrated yet or DB down: fall back to the config files.
            Log::write('warning', 'tool_data unavailable, using config files: ' . $e->getMessage());
        }
        return self::$rows;
    }
}
