<?php
declare(strict_types=1);

use App\Core\Migration;

/**
 * Admin-edited overrides for the free tools' rates and listings. A row
 * replaces the matching config/*.php file; no row means the file is used.
 */
return new class extends Migration {
    public function up(PDO $db): void
    {
        $db->exec("CREATE TABLE IF NOT EXISTS tool_data (
            data_key VARCHAR(60) NOT NULL PRIMARY KEY,
            data JSON NOT NULL,
            updated_by VARCHAR(120) NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS tool_data');
    }
};
