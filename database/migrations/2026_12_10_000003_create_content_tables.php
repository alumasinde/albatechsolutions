<?php
declare(strict_types=1);

use App\Core\Migration;

return new class extends Migration {
    public function up(PDO $db): void
    {
        $db->exec("CREATE TABLE IF NOT EXISTS services (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            category ENUM('website','system','compliance','bundle','addon') NOT NULL,
            name VARCHAR(150) NOT NULL,
            slug VARCHAR(160) NOT NULL,
            tagline VARCHAR(120) NULL,
            summary VARCHAR(300) NOT NULL,
            body MEDIUMTEXT NULL,
            features TEXT NULL,
            audience VARCHAR(190) NULL,
            price_from INT UNSIGNED NULL,
            price_compare INT UNSIGNED NULL,
            price_suffix VARCHAR(40) NULL,
            price_label VARCHAR(60) NULL,
            timeline VARCHAR(80) NULL,
            badge VARCHAR(40) NULL,
            cta_label VARCHAR(60) NULL,
            wa_message VARCHAR(300) NULL,
            icon VARCHAR(20) NULL,
            image_id INT UNSIGNED NULL,
            meta_title VARCHAR(70) NULL,
            meta_description VARCHAR(170) NULL,
            focus_keyword VARCHAR(100) NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_featured TINYINT(1) NOT NULL DEFAULT 0,
            is_published TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at DATETIME NULL,
            UNIQUE KEY uq_services_slug (slug),
            INDEX idx_services_cat (category, is_published, sort_order),
            CONSTRAINT fk_services_image FOREIGN KEY (image_id) REFERENCES media(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->exec("CREATE TABLE IF NOT EXISTS projects (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(150) NOT NULL,
            slug VARCHAR(160) NOT NULL,
            client_name VARCHAR(150) NULL,
            industry VARCHAR(80) NULL,
            location VARCHAR(80) NULL,
            summary VARCHAR(300) NOT NULL,
            body MEDIUMTEXT NULL,
            highlights TEXT NULL,
            live_url VARCHAR(255) NULL,
            service_id INT UNSIGNED NULL,
            image_id INT UNSIGNED NULL,
            meta_title VARCHAR(70) NULL,
            meta_description VARCHAR(170) NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_featured TINYINT(1) NOT NULL DEFAULT 0,
            is_published TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at DATETIME NULL,
            UNIQUE KEY uq_projects_slug (slug),
            CONSTRAINT fk_projects_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL,
            CONSTRAINT fk_projects_image FOREIGN KEY (image_id) REFERENCES media(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->exec("CREATE TABLE IF NOT EXISTS faqs (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            service_id INT UNSIGNED NULL,
            question VARCHAR(255) NOT NULL,
            answer TEXT NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_published TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at DATETIME NULL,
            INDEX idx_faqs_service (service_id, is_published, sort_order),
            CONSTRAINT fk_faqs_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS faqs');
        $db->exec('DROP TABLE IF EXISTS projects');
        $db->exec('DROP TABLE IF EXISTS services');
    }
};
