<?php
declare(strict_types=1);

use App\Core\Migration;

return new class extends Migration {
    public function up(PDO $db): void
    {
        $db->exec("CREATE TABLE IF NOT EXISTS redirects (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            from_path VARCHAR(255) NOT NULL,
            to_path VARCHAR(500) NOT NULL,
            hits INT UNSIGNED NOT NULL DEFAULT 0,
            last_hit_at DATETIME NULL,
            note VARCHAR(150) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_redirects_from (from_path)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->exec("CREATE TABLE IF NOT EXISTS guides (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(160) NOT NULL,
            slug VARCHAR(170) NOT NULL,
            excerpt VARCHAR(300) NOT NULL,
            body MEDIUMTEXT NULL,
            topic VARCHAR(60) NULL,
            service_id INT UNSIGNED NULL,
            image_id INT UNSIGNED NULL,
            focus_keyword VARCHAR(100) NULL,
            meta_title VARCHAR(70) NULL,
            meta_description VARCHAR(170) NULL,
            is_published TINYINT(1) NOT NULL DEFAULT 1,
            published_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at DATETIME NULL,
            UNIQUE KEY uq_guides_slug (slug),
            INDEX idx_guides_pub (is_published, published_at),
            CONSTRAINT fk_guides_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL,
            CONSTRAINT fk_guides_image FOREIGN KEY (image_id) REFERENCES media(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Per-service "quote only" switch (hide the price, show "Get a quote")
        $this->addColumn($db, 'services', 'quote_only', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER price_label');
    }

    public function down(PDO $db): void
    {
        $this->dropColumn($db, 'services', 'quote_only');
        $db->exec('DROP TABLE IF EXISTS guides');
        $db->exec('DROP TABLE IF EXISTS redirects');
    }
};
