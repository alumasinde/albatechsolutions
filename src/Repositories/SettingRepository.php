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
}
