<?php
declare(strict_types=1);

/**
 * Dumps the whole database to a gzipped .sql file in storage/backups/ and
 * prunes old ones. Pure PHP — works on hosts where mysqldump/exec are off.
 *
 * cPanel cron (nightly):  php /home/USER/albertmasinde/bin/backup.php >/dev/null 2>&1
 * Optional arg: number of backups to keep (default 14).
 */

if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}
require dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Database;

$keep = max(1, (int) ($argv[1] ?? 14));
$dir = BASE_PATH . '/storage/backups';
if (!is_dir($dir) && !mkdir($dir, 0750, true)) {
    exit("Cannot create $dir\n");
}

// Stop the web from ever serving a dump if storage ends up reachable.
file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");

$db = Database::connection();
$tables = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$out = fopen('php://temp', 'w+');
fwrite($out, "-- AlbaTech database backup " . date('Y-m-d H:i:s') . "\nSET FOREIGN_KEY_CHECKS=0;\n\n");

foreach ($tables as $table) {
    $create = $db->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_ASSOC);
    fwrite($out, "DROP TABLE IF EXISTS `$table`;\n" . $create['Create Table'] . ";\n\n");

    $rows = $db->query("SELECT * FROM `$table`");
    while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
        $vals = array_map(static fn($v) => $v === null ? 'NULL' : $db->quote((string) $v), $row);
        fwrite($out, "INSERT INTO `$table` VALUES (" . implode(',', $vals) . ");\n");
    }
    fwrite($out, "\n");
}
fwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n");

$path = "$dir/db-" . date('Ymd-His') . '.sql.gz';
rewind($out);
$gz = gzopen($path, 'wb9');
stream_copy_to_stream($out, $gz);
gzclose($gz);
fclose($out);

// Prune: keep the newest $keep backups.
$files = glob("$dir/db-*.sql.gz") ?: [];
rsort($files);
foreach (array_slice($files, $keep) as $old) {
    unlink($old);
}

echo "Backup written: $path (" . round(filesize($path) / 1024) . " KB), kept " . min($keep, count($files)) . " of " . count($files) . "\n";
