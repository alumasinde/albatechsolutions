<?php
declare(strict_types=1);

/**
 * Pulls new email from every active mailbox into the admin inbox.
 * cPanel cron (every 5 minutes):  php /home/USER/albertmasinde/bin/fetch-mail.php >/dev/null 2>&1
 */

use App\Services\InboxService;

if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}
require dirname(__DIR__) . '/src/bootstrap.php';

$lock = fopen(BASE_PATH . '/storage/fetch-mail.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    exit("Another fetch is running.\n");
}
foreach ((new InboxService())->fetchAllMailboxes() as $label => $result) {
    echo "$label: $result\n";
}
