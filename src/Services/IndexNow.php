<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Env;
use App\Core\Log;
use App\Repositories\SettingRepository;

/**
 * IndexNow — pings Bing/Yandex/Naver (which feed Yahoo, DuckDuckGo, Copilot
 * and ChatGPT partner results) the moment content changes, instead of
 * waiting days for a crawl.
 *
 * The verification key lives in settings (auto-generated on first use) and
 * is served at /{key}.txt via a route registered in config/routes.php.
 */
final class IndexNow
{
    private const ENDPOINT = 'https://api.indexnow.org/indexnow';
    private const KEY_NAME = 'indexnow_key';

    /** Lazily creates + persists a 32-hex verification key. */
    public static function key(): string
    {
        static $key = null;
        if ($key !== null) {
            return $key;
        }
        $st = \App\Core\Database::connection()->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
        $st->execute([self::KEY_NAME]);
        $key = (string) $st->fetchColumn();
        if ($key === '') {
            $key = bin2hex(random_bytes(16));
            (new SettingRepository())->set(self::KEY_NAME, $key);
        }
        return $key;
    }

    public static function keyLocation(): string
    {
        return rtrim((string) Env::get('APP_URL'), '/') . '/' . self::key() . '.txt';
    }

    /** Ping every public URL — used after any content mutation. */
    public static function submitAll(): void
    {
        self::submit(\App\Controllers\Site\SeoController::urlPaths());
    }

    /**
     * @param string[] $paths site-relative paths like '/guides/foo'
     */
    public static function submit(array $paths): bool
    {
        if ($paths === [] || Env::bool('APP_NOINDEX')) {
            return false;
        }
        $base = rtrim((string) Env::get('APP_URL'), '/');
        $payload = json_encode([
            'host' => parse_url($base, PHP_URL_HOST),
            'key' => self::key(),
            'keyLocation' => self::keyLocation(),
            'urlList' => array_values(array_map(static fn (string $p) => $base . $p, $paths)),
        ]);

        $ch = curl_init(self::ENDPOINT);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 5,
        ]);
        $raw = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        $ok = in_array($status, [200, 202], true);
        Log::write($ok ? 'info' : 'error', sprintf(
            'IndexNow: submitted %d URLs -> HTTP %d%s',
            count($paths),
            $status,
            $ok ? '' : ' ' . trim($err . ' ' . $raw)
        ));
        return $ok;
    }
}
