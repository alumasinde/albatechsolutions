<?php
declare(strict_types=1);

/**
 * Usage:
 *   php bin/migrate.php up              Run pending migrations (safe to rerun)
 *   php bin/migrate.php down            Roll back the last batch
 *   php bin/migrate.php down --steps=2  Roll back the last 2 migrations
 *   php bin/migrate.php down --all      Roll back everything
 *   php bin/migrate.php fresh           Drop everything and migrate again (asks first)
 *   php bin/migrate.php status          Show what has run
 */

use App\Core\Database;

if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}
require dirname(__DIR__) . '/src/bootstrap.php';

$db = Database::connection();
$db->exec("CREATE TABLE IF NOT EXISTS migrations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    migration VARCHAR(191) NOT NULL UNIQUE,
    batch INT UNSIGNED NOT NULL,
    ran_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$files = glob(BASE_PATH . '/database/migrations/*.php') ?: [];
sort($files);
$all = [];
foreach ($files as $f) {
    $all[basename($f, '.php')] = $f;
}
$ran = $db->query('SELECT migration, batch FROM migrations ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);

$cmd = $argv[1] ?? 'up';
$opts = implode(' ', array_slice($argv, 2));

$load = static function (string $file) {
    $m = require $file;
    if (!$m instanceof App\Core\Migration) {
        throw new RuntimeException("$file must return an instance of App\\Core\\Migration");
    }
    return $m;
};

$runUp = static function () use ($db, $all, &$ran, $load): void {
    $pending = array_diff_key($all, $ran);
    if (!$pending) {
        echo "Nothing to migrate. Database is up to date.\n";
        return;
    }
    $batch = (int) $db->query('SELECT COALESCE(MAX(batch),0)+1 FROM migrations')->fetchColumn();
    foreach ($pending as $name => $file) {
        echo "Migrating: $name ... ";
        $load($file)->up($db);
        $db->prepare('INSERT IGNORE INTO migrations (migration, batch) VALUES (?, ?)')->execute([$name, $batch]);
        $ran[$name] = $batch;
        echo "done\n";
    }
};

$runDown = static function (array $names) use ($db, $all, $load): void {
    if (!$names) {
        echo "Nothing to roll back.\n";
        return;
    }
    $db->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach ($names as $name) {
        echo "Rolling back: $name ... ";
        if (isset($all[$name])) {
            $load($all[$name])->down($db);
        } else {
            echo "(file missing, record removed) ";
        }
        $db->prepare('DELETE FROM migrations WHERE migration = ?')->execute([$name]);
        echo "done\n";
    }
    $db->exec('SET FOREIGN_KEY_CHECKS = 1');
};

switch ($cmd) {
    case 'up':
        $runUp();
        break;

    case 'down':
        if (str_contains($opts, '--all')) {
            $names = $db->query('SELECT migration FROM migrations ORDER BY id DESC')->fetchAll(PDO::FETCH_COLUMN);
        } elseif (preg_match('/--steps=(\d+)/', $opts, $m)) {
            $stmt = $db->prepare('SELECT migration FROM migrations ORDER BY id DESC LIMIT ?');
            $stmt->bindValue(1, (int) $m[1], PDO::PARAM_INT);
            $stmt->execute();
            $names = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } else {
            $names = $db->query('SELECT migration FROM migrations WHERE batch = (SELECT MAX(batch) FROM migrations) ORDER BY id DESC')->fetchAll(PDO::FETCH_COLUMN);
        }
        $runDown($names);
        break;

    case 'fresh':
        if (!str_contains($opts, '--force')) {
            echo "This deletes ALL data. Type 'yes' to continue: ";
            if (trim((string) fgets(STDIN)) !== 'yes') {
                exit("Cancelled.\n");
            }
        }
        // Roll back everything we know about, newest first, then migrate again
        $runDown(array_reverse(array_keys($all)));
        $ran = [];
        $runUp();
        break;

    case 'status':
        foreach ($all as $name => $_) {
            printf("%-8s %s\n", isset($ran[$name]) ? "[b{$ran[$name]}]" : '[ -- ]', $name);
        }
        break;

    default:
        echo "Unknown command. Use: up | down [--steps=N|--all] | fresh [--force] | status\n";
        exit(1);
}

// A migrate run means new code just deployed — drop cached pages so stale
// renders don't survive the release.
\App\Core\PageCache::flush();
