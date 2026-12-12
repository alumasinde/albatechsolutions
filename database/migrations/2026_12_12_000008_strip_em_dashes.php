<?php
declare(strict_types=1);

use App\Core\Migration;

/** Copy cleanup: no em-dashes in stored content. Titles get colons, prose gets commas. */
return new class extends Migration {
    public function up(PDO $db): void
    {
        foreach (['services', 'guides', 'projects'] as $table) {
            $db->exec("UPDATE `$table` SET meta_title = REPLACE(meta_title, ' — ', ': ') WHERE meta_title LIKE '% — %'");
        }
        foreach ([['services', 'summary'], ['services', 'body'], ['services', 'features'],
                  ['guides', 'excerpt'], ['guides', 'body']] as [$table, $col]) {
            $db->exec("UPDATE `$table` SET `$col` = REPLACE(`$col`, ' — ', ', ') WHERE `$col` LIKE '% — %'");
        }
    }

    public function down(PDO $db): void
    {
        // Content cleanup is one-way; restoring em-dashes would be pointless.
    }
};
