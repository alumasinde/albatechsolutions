<?php
declare(strict_types=1);

/*
 * Submit every public URL to IndexNow (Bing, Yandex, Naver and the engines
 * that share their index). Run once after a fresh deploy or a big content
 * update:  php bin/indexnow.php
 * Content saves from the admin do this automatically.
 */

if (PHP_SAPI !== 'cli') {
    exit('CLI only');
}

require dirname(__DIR__) . '/src/bootstrap.php';

$paths = \App\Controllers\Site\SeoController::urlPaths();
echo 'Submitting ' . count($paths) . " URLs to IndexNow...\n";
echo 'Key file: ' . \App\Services\IndexNow::keyLocation() . "\n";

$ok = \App\Services\IndexNow::submit($paths);
echo $ok ? "Submitted OK.\n" : "FAILED, check storage/logs/ for the response.\n";
exit($ok ? 0 : 1);
