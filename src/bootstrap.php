<?php
declare(strict_types=1);

use App\Core\Env;

define('BASE_PATH', dirname(__DIR__));

// Own PSR-4 autoloader for App\ so CLI tools (migrate, seed, fetch-mail) run even before `composer install`.
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = BASE_PATH . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});
if (is_file(BASE_PATH . '/vendor/autoload.php')) {
    require BASE_PATH . '/vendor/autoload.php';
} elseif (PHP_SAPI !== 'cli') {
    http_response_code(500);
    exit("Dependencies missing. Run: composer install\n");
}

Env::load(BASE_PATH . '/.env');

date_default_timezone_set(Env::get('APP_TIMEZONE', 'Africa/Nairobi'));
mb_internal_encoding('UTF-8');

// APP_DEBUG only works on the CLI or local hosts, so a forgotten APP_DEBUG=true can never
// show stack traces (paths, queries) on the live site.
$host = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
$isLocal = PHP_SAPI === 'cli' || in_array($host, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($host, '.test') || str_ends_with($host, '.local');
$debug = Env::bool('APP_DEBUG', false) && $isLocal;
define('APP_DEBUG', $debug);
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');

// Web root: set by public/index.php (works when public/ is copied into cPanel's public_html).
// CLI falls back to PUBLIC_PATH in .env, then <app>/public_html.
if (!defined('PUBLIC_PATH')) {
    define('PUBLIC_PATH', rtrim((string) Env::get('PUBLIC_PATH', BASE_PATH . '/public_html'), '/'));
}

foreach ([BASE_PATH . '/storage/cache/twig', BASE_PATH . '/storage/logs', PUBLIC_PATH . '/uploads'] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}
