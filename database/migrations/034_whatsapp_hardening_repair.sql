-- 034: Repair WhatsApp hardening (033) on databases where it only partly applied.
-- Older bin/migrate.php ran each file with a single PDO::exec(), which does not report an
-- error raised by a later statement in the file. 033 could therefore be recorded as applied
-- while stopping early (typically at DROP INDEX), leaving whatsapp_contacts, whatsapp_events
-- and whatsapp_consents missing. Every step below is idempotent: on a fully migrated
-- database this file changes nothing.

ALTER TABLE whatsapp_messages MODIFY wa_message_id VARCHAR(100) NULL DEFAULT NULL;
UPDATE whatsapp_messages SET wa_message_id = NULL WHERE wa_message_id = '';
DELETE m1 FROM whatsapp_messages m1
JOIN whatsapp_messages m2 ON m1.direction = m2.direction AND m1.wa_message_id = m2.wa_message_id AND m1.id > m2.id;

-- Indexes
SET @s = IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND INDEX_NAME = 'idx_whatsapp_messages_wamid') > 0,
    'ALTER TABLE whatsapp_messages DROP INDEX idx_whatsapp_messages_wamid', 'DO 0');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @s = IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND INDEX_NAME = 'uq_whatsapp_messages_wamid') = 0,
    'ALTER TABLE whatsapp_messages ADD UNIQUE KEY uq_whatsapp_messages_wamid (direction, wa_message_id)', 'DO 0');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Columns (remember whether origin existed so the backfill only runs when it is new)
SET @had_origin = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND COLUMN_NAME = 'origin');

SET @s = IF(@had_origin = 0,
    'ALTER TABLE whatsapp_messages ADD COLUMN origin VARCHAR(10) NOT NULL DEFAULT ''customer'' AFTER direction', 'DO 0');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @s = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND COLUMN_NAME = 'admin_user_id') = 0,
    'ALTER TABLE whatsapp_messages ADD COLUMN admin_user_id BIGINT UNSIGNED NULL AFTER origin', 'DO 0');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @s = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND COLUMN_NAME = 'error_code') = 0,
    'ALTER TABLE whatsapp_messages ADD COLUMN error_code VARCHAR(20) NULL AFTER status', 'DO 0');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @s = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND COLUMN_NAME = 'error_message') = 0,
    'ALTER TABLE whatsapp_messages ADD COLUMN error_message VARCHAR(500) NULL AFTER error_code', 'DO 0');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @s = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND COLUMN_NAME = 'request_json') = 0,
    'ALTER TABLE whatsapp_messages ADD COLUMN request_json MEDIUMTEXT NULL AFTER payload', 'DO 0');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @s = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND COLUMN_NAME = 'attempts') = 0,
    'ALTER TABLE whatsapp_messages ADD COLUMN attempts TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER request_json', 'DO 0');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @s = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND COLUMN_NAME = 'next_attempt_at') = 0,
    'ALTER TABLE whatsapp_messages ADD COLUMN next_attempt_at DATETIME NULL AFTER attempts', 'DO 0');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @s = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND COLUMN_NAME = 'media_id') = 0,
    'ALTER TABLE whatsapp_messages ADD COLUMN media_id VARCHAR(100) NULL AFTER next_attempt_at', 'DO 0');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @s = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND COLUMN_NAME = 'media_path') = 0,
    'ALTER TABLE whatsapp_messages ADD COLUMN media_path VARCHAR(255) NULL AFTER media_id', 'DO 0');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @s = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND COLUMN_NAME = 'media_mime') = 0,
    'ALTER TABLE whatsapp_messages ADD COLUMN media_mime VARCHAR(100) NULL AFTER media_path', 'DO 0');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @s = IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND INDEX_NAME = 'idx_whatsapp_messages_retry') = 0,
    'ALTER TABLE whatsapp_messages ADD KEY idx_whatsapp_messages_retry (status, next_attempt_at)', 'DO 0');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @s = IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND INDEX_NAME = 'idx_whatsapp_messages_origin') = 0,
    'ALTER TABLE whatsapp_messages ADD KEY idx_whatsapp_messages_origin (wa_number, origin, created_at)', 'DO 0');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Backfill origin only when the column was just added, so bot/agent rows are never overwritten.
SET @s = IF(@had_origin = 0, 'UPDATE whatsapp_messages SET origin = ''system'' WHERE direction = ''out''', 'DO 0');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Tables
CREATE TABLE IF NOT EXISTS whatsapp_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    payload MEDIUMTEXT NOT NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'pending',
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    last_error VARCHAR(500) NULL,
    received_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    processed_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_whatsapp_events_status (status, received_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS whatsapp_contacts (
    wa_number VARCHAR(20) NOT NULL,
    contact_name VARCHAR(150) NOT NULL DEFAULT '',
    topic VARCHAR(20) NULL,
    source_page VARCHAR(255) NULL,
    last_inbound_at DATETIME NULL,
    bot_paused_until DATETIME NULL,
    menu_sent_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (wa_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO whatsapp_contacts (wa_number, contact_name, last_inbound_at)
SELECT wa_number, '', MAX(CASE WHEN direction = 'in' THEN created_at END)
FROM whatsapp_messages GROUP BY wa_number;

CREATE TABLE IF NOT EXISTS whatsapp_consents (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    wa_number VARCHAR(20) NOT NULL,
    source VARCHAR(50) NOT NULL,
    reference VARCHAR(20) NULL,
    page VARCHAR(255) NULL,
    consent_text VARCHAR(500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_whatsapp_consents_number (wa_number, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO site_settings (setting_key, setting_value, value_type, setting_group, is_public) VALUES
('whatsapp_menu_enabled', '1', 'boolean', 'whatsapp', 1),
('whatsapp_business_hours', '', 'string', 'whatsapp', 1),
('whatsapp_after_hours_text', 'We are outside working hours right now. Leave your message and we will reply as soon as we open.', 'text', 'whatsapp', 1),
('whatsapp_reopen_template', '', 'string', 'whatsapp', 1),
('whatsapp_payload_retention_days', '30', 'integer', 'whatsapp', 1),
('whatsapp_media_retention_days', '30', 'integer', 'whatsapp', 1)
ON DUPLICATE KEY UPDATE setting_key = setting_key;
