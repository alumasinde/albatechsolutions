<?php
declare(strict_types=1);

use App\Core\Migration;

return new class extends Migration {
    public function up(PDO $db): void
    {
        $db->exec("CREATE TABLE IF NOT EXISTS mailboxes (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            label VARCHAR(100) NOT NULL,
            email VARCHAR(190) NOT NULL,
            imap_host VARCHAR(190) NOT NULL,
            imap_port SMALLINT UNSIGNED NOT NULL DEFAULT 993,
            imap_encryption ENUM('ssl','tls','none') NOT NULL DEFAULT 'ssl',
            imap_folder VARCHAR(100) NOT NULL DEFAULT 'INBOX',
            smtp_host VARCHAR(190) NOT NULL,
            smtp_port SMALLINT UNSIGNED NOT NULL DEFAULT 465,
            smtp_encryption ENUM('ssl','tls','none') NOT NULL DEFAULT 'ssl',
            username VARCHAR(190) NOT NULL,
            password_enc TEXT NOT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            is_default_sender TINYINT(1) NOT NULL DEFAULT 0,
            last_uid INT UNSIGNED NOT NULL DEFAULT 0,
            uid_validity BIGINT UNSIGNED NULL,
            last_checked_at DATETIME NULL,
            last_error VARCHAR(500) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->exec("CREATE TABLE IF NOT EXISTS contacts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NULL,
            email VARCHAR(190) NULL,
            phone VARCHAR(20) NULL,
            notes TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at DATETIME NULL,
            INDEX idx_contacts_email (email),
            INDEX idx_contacts_phone (phone)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->exec("CREATE TABLE IF NOT EXISTS conversations (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            contact_id INT UNSIGNED NOT NULL,
            channel ENUM('web','email','whatsapp') NOT NULL,
            mailbox_id INT UNSIGNED NULL,
            subject VARCHAR(255) NULL,
            topic VARCHAR(100) NULL,
            status ENUM('open','pending','closed') NOT NULL DEFAULT 'open',
            unread_count INT UNSIGNED NOT NULL DEFAULT 0,
            last_message_at DATETIME NULL,
            last_inbound_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at DATETIME NULL,
            INDEX idx_conv_list (deleted_at, status, last_message_at),
            INDEX idx_conv_contact (contact_id, channel),
            CONSTRAINT fk_conv_contact FOREIGN KEY (contact_id) REFERENCES contacts(id),
            CONSTRAINT fk_conv_mailbox FOREIGN KEY (mailbox_id) REFERENCES mailboxes(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->exec("CREATE TABLE IF NOT EXISTS messages (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            conversation_id INT UNSIGNED NOT NULL,
            direction ENUM('in','out','note') NOT NULL,
            body TEXT NOT NULL,
            body_html MEDIUMTEXT NULL,
            external_id VARCHAR(255) NULL,
            status ENUM('received','sent','delivered','read','failed') NOT NULL DEFAULT 'received',
            error VARCHAR(500) NULL,
            meta JSON NULL,
            sent_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_messages_external (external_id),
            INDEX idx_messages_conv (conversation_id, created_at),
            CONSTRAINT fk_messages_conv FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
            CONSTRAINT fk_messages_user FOREIGN KEY (sent_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS messages');
        $db->exec('DROP TABLE IF EXISTS conversations');
        $db->exec('DROP TABLE IF EXISTS contacts');
        $db->exec('DROP TABLE IF EXISTS mailboxes');
    }
};
