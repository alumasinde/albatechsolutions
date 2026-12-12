<?php
declare(strict_types=1);

namespace App\Repositories;

final class SettingRepository extends Repository
{
    protected string $table = 'settings';

    public function all(): array
    {
        return $this->many('SELECT setting_key, setting_value, is_secret FROM settings');
    }

    public function set(string $key, ?string $value, bool $secret = false): void
    {
        $this->run(
            'INSERT INTO settings (setting_key, setting_value, is_secret) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), is_secret = VALUES(is_secret)',
            [$key, $value, (int) $secret]
        );
    }

    public function setIfMissing(string $key, ?string $value): void
    {
        $this->run('INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)', [$key, $value]);
    }

    /** Timestamp of the most recent signature-verified webhook delivery, or null. */
    public static function lastWebhookAt(): ?string
    {
        $v = (new self())->scalar('SELECT setting_value FROM settings WHERE setting_key = ?', ['wa_last_webhook_at']);
        return $v ?: null;
    }
}
