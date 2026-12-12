<?php
declare(strict_types=1);

use App\Core\Migration;

/** Two-factor auth secrets on users, plus the admin audit trail. */
return new class extends Migration {
    public function up(PDO $db): void
    {
        $this->addColumn($db, 'users', 'totp_secret_enc', 'VARCHAR(255) NULL AFTER password_hash');
        $this->addColumn($db, 'users', 'totp_enabled', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER totp_secret_enc');

        $db->exec("CREATE TABLE IF NOT EXISTS admin_audit_log (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NULL,
            user_name VARCHAR(120) NOT NULL DEFAULT '',
            action VARCHAR(60) NOT NULL,
            detail VARCHAR(500) NOT NULL DEFAULT '',
            ip VARCHAR(45) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_audit_time (created_at),
            INDEX idx_audit_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS admin_audit_log');
        $this->dropColumn($db, 'users', 'totp_enabled');
        $this->dropColumn($db, 'users', 'totp_secret_enc');
    }
};
