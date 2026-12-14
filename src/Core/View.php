<?php
declare(strict_types=1);

namespace App\Core;

use App\Services\SettingsService;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class View
{
    private static ?Environment $twig = null;

    public static function twig(): Environment
    {
        if (self::$twig) {
            return self::$twig;
        }
        $debug = APP_DEBUG;
        $twig = new Environment(new FilesystemLoader(BASE_PATH . '/templates'), [
            'cache' => BASE_PATH . '/storage/cache/twig',
            // Always re-check template mtimes: one stat per template per request,
            // and stale compiled templates can never 404 a route after a deploy.
            'auto_reload' => true,
            'debug' => $debug,
            'strict_variables' => false,
            'autoescape' => 'html',
        ]);

        $settings = SettingsService::instance();
        $appUrl = rtrim((string) Env::get('APP_URL', ''), '/');

        $host = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
        $isLocal = PHP_SAPI === 'cli' || in_array($host, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($host, '.test') || str_ends_with($host, '.local');
        $twig->addGlobal('debug_live_warning', Env::bool('APP_DEBUG', false) && !$isLocal);

        $twig->addGlobal('app_url', $appUrl);
        $twig->addGlobal('settings', $settings->publicAll());
        $twig->addGlobal('current_path', (new Request())->path());
        $twig->addGlobal('year', date('Y'));
        $twig->addGlobal('login_path', \App\Middleware\AuthMiddleware::loginPath());

        $twig->addFunction(new TwigFunction('csrf_token', [Csrf::class, 'token']));
        $twig->addFunction(new TwigFunction('csrf_field', static fn() => '<input type="hidden" name="_token" value="' . Csrf::token() . '">', ['is_safe' => ['html']]));
        $twig->addFunction(new TwigFunction('asset', static function (string $path): string {
            $file = PUBLIC_PATH . '/' . ltrim($path, '/');
            $v = is_file($file) ? substr(md5((string) filemtime($file)), 0, 8) : '1';
            return '/' . ltrim($path, '/') . '?v=' . $v;
        }));
        $twig->addFunction(new TwigFunction('url', static fn(string $path = '/') => $appUrl . '/' . ltrim($path, '/')));
        $twig->addFunction(new TwigFunction('wa_link', static function (?string $message = null) use ($settings): string {
            $num = Phone::digits((string) $settings->get('whatsapp_number', ''));
            return 'https://wa.me/' . $num . ($message ? '?text=' . rawurlencode($message) : '');
        }));
        $twig->addFunction(new TwigFunction('picture', [self::class, 'picture'], ['is_safe' => ['html']]));
        $twig->addFunction(new TwigFunction('json_ld', static fn(array $data) => '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>', ['is_safe' => ['html']]));
        $twig->addFunction(new TwigFunction('can', [Auth::class, 'can']));
        $twig->addFunction(new TwigFunction('tool_get', [\App\Tools\ToolDataForm::class, 'get']));
        $twig->addFunction(new TwigFunction('tool_value', [\App\Tools\ToolDataForm::class, 'display']));
        $twig->addFunction(new TwigFunction('auth_user', [Auth::class, 'user']));
        $twig->addFunction(new TwigFunction('logo_mark', static fn(string $class = 'w-9 h-8', string $fill = '#078B9A') => '<svg class="' . htmlspecialchars($class) . '" viewBox="0 0 511 443" aria-hidden="true"><path fill="' . htmlspecialchars($fill) . '" fill-rule="evenodd" d="M255 0L511 443H383L319 332C284 392 209 443 129 443H0ZM255 221L192 332H319Z"/></svg>', ['is_safe' => ['html']]));

        $twig->addFunction(new TwigFunction('service_icon', [ServiceIcon::class, 'for']));
        $twig->addFunction(new TwigFunction('price_visible', [\App\Services\SeoService::class, 'pricesVisible']));
        $twig->addGlobal('prices_on', $settings->get('show_prices', '1') !== '0');
        $twig->addFilter(new TwigFilter('kes', static fn($n) => $n === null || $n === '' ? '' : 'KES ' . number_format((float) $n)));
        $twig->addFilter(new TwigFilter('excerpt', [Str::class, 'excerpt']));
        $twig->addFilter(new TwigFilter('lines', [Str::class, 'lines']));
        $twig->addFilter(new TwigFilter('phone', [Phone::class, 'pretty']));
        $twig->addFilter(new TwigFilter('ago', [self::class, 'ago']));
        // Renders text as numeric HTML entities, scraper-unfriendly email addresses
        // that display normally in the browser.
        $twig->addFilter(new TwigFilter('obf', static fn(?string $s) => $s === null ? '' : implode('', array_map(static fn($c) => '&#' . ord($c) . ';', str_split($s)))), ['is_safe' => ['html']]);

        return self::$twig = $twig;
    }

    public static function render(string $template, array $data = []): string
    {
        Session::start();
        $data += Session::pullOld();
        $data['flash'] = Session::pullFlash();
        return self::twig()->render($template, $data);
    }

    /** Renders a fragment without consuming flash/old-input (for polled endpoints). */
    public static function partial(string $template, array $data = []): string
    {
        return self::twig()->render($template, $data);
    }

    /**
     * Responsive <picture> from a media row (see ImageService). Falls back to a plain <img> for static paths.
     */
    public static function picture(?array $media, string $alt = '', string $class = '', string $sizes = '100vw', bool $eager = false): string
    {
        if (!$media) {
            return '';
        }
        $variants = is_string($media['variants'] ?? null) ? json_decode($media['variants'], true) : ($media['variants'] ?? []);
        $alt = htmlspecialchars($alt ?: (string) ($media['alt'] ?? ''), ENT_QUOTES);
        $loading = $eager ? 'eager" fetchpriority="high' : 'lazy';
        $webp = [];
        foreach ($variants['webp'] ?? [] as $w => $path) {
            $webp[] = '/' . $path . ' ' . $w . 'w';
        }
        $fallback = '/' . ($variants['fallback'] ?? $media['path']);
        $out = '<picture>';
        if ($webp) {
            $out .= '<source type="image/webp" srcset="' . htmlspecialchars(implode(', ', $webp)) . '" sizes="' . htmlspecialchars($sizes) . '">';
        }
        $out .= sprintf(
            '<img src="%s" alt="%s" width="%d" height="%d" loading="%s" decoding="async" class="%s">',
            htmlspecialchars($fallback),
            $alt,
            (int) ($media['width'] ?? 0),
            (int) ($media['height'] ?? 0),
            $loading,
            htmlspecialchars($class)
        );
        return $out . '</picture>';
    }

    public static function ago(?string $datetime): string
    {
        if (!$datetime) {
            return '';
        }
        $diff = time() - strtotime($datetime);
        return match (true) {
            $diff < 60 => 'just now',
            $diff < 3600 => floor($diff / 60) . 'm ago',
            $diff < 86400 => floor($diff / 3600) . 'h ago',
            $diff < 604800 => floor($diff / 86400) . 'd ago',
            default => date('j M Y', strtotime($datetime)),
        };
    }
}
