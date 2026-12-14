<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Full-page HTML cache for anonymous GETs. Serves rendered pages without
 * touching the session, DB or Twig, the difference between ~1.9s TTFB on
 * shared hosting and a static file read.
 *
 * Safety rules:
 *  - only GET + 200 + full HTML responses are stored
 *  - /admin, /webhooks and /contact are never cached (session, CSRF, flashes)
 *  - every POST under /admin flushes the whole cache, so content changes
 *    go live immediately; TTL bounds any other staleness to 1 hour
 */
final class PageCache
{
    private const TTL = 3600;
    private const DIR = '/storage/cache/pages/';
    private const MAX_FILES = 500;
    private const TOKEN_SLOT = '__PAGE_CACHE_CSRF__'; // query strings mint new keys, bound disk use against ?param= fuzzing

    public static function keyFor(string $path, string $query): string
    {
        return sha1($path . '|' . $query);
    }

    public static function cacheable(string $method, string $path, string $query = ''): bool
    {
        // Calculator results are cheap to compute and every keystroke is a
        // new query string; caching them would fill MAX_FILES and lock real
        // pages out of the cache for up to an hour.
        if ($query !== '' && str_starts_with($path, '/tools/')) {
            return false;
        }
        return $method === 'GET'
            && $path !== '/contact'
            && !preg_match('/\.[a-z0-9]+$/i', $path) // sitemap.xml, robots.txt, llms.txt, *.json, keep their own content types
            && !str_starts_with($path, '/admin')
            // The login page may live at a hidden LOGIN_PATH outside /admin;
            // a cached copy would hand everyone the first visitor's CSRF token.
            && $path !== \App\Middleware\AuthMiddleware::loginPath()
            && !str_starts_with($path, '/webhooks');
    }

    public static function get(string $key): ?string
    {
        $f = self::path($key);
        return (is_file($f) && filemtime($f) > time() - self::TTL) ? file_get_contents($f) : null;
    }

    public static function put(string $key, string $html): void
    {
        // The CSRF token is per session: store a placeholder and fill in the
        // visitor's own token when serving (see withToken()). Storing the
        // real one handed the first visitor's token to everyone, so contact
        // forms on cached pages failed with "session expired".
        $html = (string) preg_replace('/name="_token" value="[^"]*"/', 'name="_token" value="' . self::TOKEN_SLOT . '"', $html);
        $dir = BASE_PATH . self::DIR;
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($dir . '.htaccess', "Require all denied\nDeny from all\n");
        $files = glob($dir . '*.html') ?: [];
        if (count($files) >= self::MAX_FILES) {
            $cutoff = time() - self::TTL;
            foreach ($files as $f) {
                if (@filemtime($f) < $cutoff) {
                    @unlink($f);
                }
            }
            if (count(glob($dir . '*.html') ?: []) >= self::MAX_FILES) {
                return;
            }
        }
        file_put_contents(self::path($key), $html, LOCK_EX);
    }

    /** Put the current visitor's CSRF token into a cached page, starting the session only if the page has a form. */
    public static function withToken(string $html): string
    {
        if (!str_contains($html, self::TOKEN_SLOT)) {
            return $html;
        }
        Session::start();
        return str_replace(self::TOKEN_SLOT, Csrf::token(), $html);
    }

    public static function flush(): void
    {
        foreach (glob(BASE_PATH . self::DIR . '*.html') ?: [] as $f) {
            @unlink($f);
        }
    }

    private static function path(string $key): string
    {
        return BASE_PATH . self::DIR . $key . '.html';
    }
}
