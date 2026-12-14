<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Env;
use App\Core\Log;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;

/*
 * Find the app folder (the one containing src/). Works for:
 *  A) project uploaded to /home/USER (so public_html sits inside it)  → app is one level up
 *  B) project in /home/USER/albertmasinde, public_html copied to /home/USER/public_html
 * If your app folder has another name, add it to the list below.
 */
$appRoot = null;
foreach ([dirname(__DIR__), dirname(__DIR__) . '/albertmasinde', dirname(__DIR__) . '/albatech'] as $candidate) {
    if (is_file($candidate . '/src/bootstrap.php')) {
        $appRoot = $candidate;
        break;
    }
}
if ($appRoot === null) {
    http_response_code(500);
    exit('App folder not found. Edit $appRoot in index.php.');
}
define('PUBLIC_PATH', __DIR__);
require $appRoot . '/src/bootstrap.php';

// Built-in dev server: serve real files directly
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Permitted-Cross-Domain-Policies: none');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
header('Cross-Origin-Opener-Policy: same-origin');
header('Cross-Origin-Resource-Policy: same-origin');
// No inline scripts anywhere, so scripts are limited to this site + analytics
// providers (all loaded only after cookie consent).
header("Content-Security-Policy: default-src 'self'; script-src 'self' https://www.googletagmanager.com https://connect.facebook.net; "
    . "connect-src 'self' https://*.google-analytics.com https://*.analytics.google.com https://www.googletagmanager.com https://stats.g.doubleclick.net https://www.google.com https://www.facebook.com; "
    . "img-src 'self' data: https://*.google-analytics.com https://www.googletagmanager.com https://www.facebook.com; "
    . "style-src 'self' 'unsafe-inline'; font-src 'self'; object-src 'none'; base-uri 'self'; "
    . "form-action 'self'; frame-ancestors 'none'; upgrade-insecure-requests");
$isHttps = (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
if ($isHttps) {
    header('Strict-Transport-Security: max-age=31536000');
}

$request = new Request();

// Gzip PHP output when the host's mod_deflate misses it. Skipped for the media
// streamer, which sets Content-Length then readfile()s a binary blob.
if (!str_starts_with($request->path(), '/admin/media') && str_contains($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip')) {
    ob_start('ob_gzhandler');
}

set_exception_handler(static function (Throwable $e) {
    Log::write('error', $e->getMessage(), ['file' => $e->getFile() . ':' . $e->getLine()]);
    if (APP_DEBUG) {
        http_response_code(500);
        echo '<pre style="padding:20px;white-space:pre-wrap">' . htmlspecialchars((string) $e) . '</pre>';
        exit;
    }
    Response::abort(500);
});

$isWebhook = str_starts_with($request->path(), '/webhooks/');

// Serve cached public pages before the session/DB/render stack spins up.
$pageCacheable = \App\Core\PageCache::cacheable($request->method(), $request->path(), (string) ($_SERVER['QUERY_STRING'] ?? ''));
$pageCacheKey = \App\Core\PageCache::keyFor($request->path(), (string) ($_SERVER['QUERY_STRING'] ?? ''));
if ($pageCacheable && ($cached = \App\Core\PageCache::get($pageCacheKey)) !== null) {
    header('Content-Type: text/html; charset=utf-8');
    header('X-Page-Cache: hit');
    echo \App\Core\PageCache::withToken($cached);
    exit;
}

if (!$isWebhook) {
    Session::start();
}

if ($request->method() === 'POST' && !$isWebhook) {
    $token = $request->input('_token') ?? $request->header('X-CSRF-Token');
    if (!Csrf::verify($token)) {
        Session::flash('error', 'Your session expired. Please try again.');
        $ref = $_SERVER['HTTP_REFERER'] ?? '/';
        Response::redirect(App\Controllers\Controller::isSameHost($ref) ? $ref : '/');
    }
    // Any admin write can change public pages, drop the whole cache.
    if (str_starts_with($request->path(), '/admin')) {
        \App\Core\PageCache::flush();
        // Content mutations: tell IndexNow engines (Bing/Yandex/Naver and
        // the AI search tools that feed off them) to recrawl now.
        if (preg_match('#^/admin/(services|guides|work|pages|settings|redirects|tools)#', $request->path())) {
            \App\Services\IndexNow::submitAll();
        }
    }
}

if ($pageCacheable) {
    ob_start();
}

$router = new Router();
require BASE_PATH . '/config/routes.php';
$router->dispatch($request);

if ($pageCacheable) {
    $body = (string) ob_get_clean();
    if (http_response_code() === 200 && str_contains($body, '</html')) {
        \App\Core\PageCache::put($pageCacheKey, $body);
    }
    echo $body;
}
