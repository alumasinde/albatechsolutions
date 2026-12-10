<?php
declare(strict_types=1);

use App\Core\Migration;

/** WhatsApp media, message templates, saved replies and the out-of-hours auto-reply. */
return new class extends Migration {
    public function up(PDO $db): void
    {
        // Photos, voice notes and documents customers send on WhatsApp (files live in storage/media, never in public_html)
        $this->addColumn($db, 'messages', 'media_type', 'VARCHAR(20) NULL AFTER meta');
        $this->addColumn($db, 'messages', 'media_id', 'VARCHAR(100) NULL AFTER media_type');
        $this->addColumn($db, 'messages', 'media_path', 'VARCHAR(255) NULL AFTER media_id');
        $this->addColumn($db, 'messages', 'media_mime', 'VARCHAR(100) NULL AFTER media_path');
        $this->addColumn($db, 'messages', 'media_name', 'VARCHAR(255) NULL AFTER media_mime');
        $this->addColumn($db, 'messages', 'media_size', 'INT UNSIGNED NULL AFTER media_name');

        // So the auto-reply goes out at most once per customer per 12 hours
        $this->addColumn($db, 'contacts', 'last_auto_reply_at', 'DATETIME NULL AFTER notes');

        $db->exec("CREATE TABLE IF NOT EXISTS saved_replies (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(80) NOT NULL,
            body TEXT NOT NULL,
            sort_order INT NOT NULL DEFAULT 100,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at DATETIME NULL,
            INDEX idx_saved_replies_order (deleted_at, sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Copy of the approved templates in WhatsApp Manager (refreshed with "Sync from Meta")
        $db->exec("CREATE TABLE IF NOT EXISTS wa_templates (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            meta_id VARCHAR(40) NULL,
            name VARCHAR(512) NOT NULL,
            language VARCHAR(15) NOT NULL,
            category VARCHAR(30) NULL,
            status VARCHAR(30) NOT NULL,
            param_format VARCHAR(12) NOT NULL DEFAULT 'POSITIONAL',
            header_text VARCHAR(255) NULL,
            body_text TEXT NOT NULL,
            footer_text VARCHAR(255) NULL,
            params JSON NULL,
            unsupported_reason VARCHAR(255) NULL,
            synced_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_wa_templates (name(190), language)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS wa_templates');
        $db->exec('DROP TABLE IF EXISTS saved_replies');
        $this->dropColumn($db, 'contacts', 'last_auto_reply_at');
        foreach (['media_size', 'media_name', 'media_mime', 'media_path', 'media_id', 'media_type'] as $col) {
            $this->dropColumn($db, 'messages', $col);
        }
    }
};
