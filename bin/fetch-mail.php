<?php
declare(strict_types=1);

/**
 * Pulls new email from every active mailbox into the admin inbox.
 * cPanel cron (every 5 minutes):
 *   cd /home/USER/PROJECT && /usr/local/bin/php bin/fetch-mail.php >/dev/null 2>&1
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
$results = (new InboxService())->fetchAllMailboxes();
if ($results === []) {
    echo date('Y-m-d H:i') . " No active mailboxes. Add one in Admin > Mailboxes, or set MAIL_* in .env and run php bin/seed.php\n";
}
foreach ($results as $label => $result) {
    echo date('Y-m-d H:i') . " $label: $result\n";
}
