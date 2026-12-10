<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Every migration must be safe to run twice:
 *  - up():   CREATE TABLE IF NOT EXISTS / addColumn() helpers that check first
 *  - down(): DROP TABLE IF EXISTS / dropColumn() helpers that check first
 */
abstract class Migration
{
    abstract public function up(PDO $db): void;

    abstract public function down(PDO $db): void;

    protected function hasColumn(PDO $db, string $table, string $column): bool
    {
        $stmt = $db->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $stmt->execute([$table, $column]);
        return (int) $stmt->fetchColumn() > 0;
    }

    protected function hasIndex(PDO $db, string $table, string $index): bool
    {
        $stmt = $db->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?');
        $stmt->execute([$table, $index]);
        return (int) $stmt->fetchColumn() > 0;
    }

    protected function addColumn(PDO $db, string $table, string $column, string $definition): void
    {
        if (!$this->hasColumn($db, $table, $column)) {
            $db->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
        }
    }

    protected function dropColumn(PDO $db, string $table, string $column): void
    {
        if ($this->hasColumn($db, $table, $column)) {
            $db->exec("ALTER TABLE `$table` DROP COLUMN `$column`");
        }
    }
}
