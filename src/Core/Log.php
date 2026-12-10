<?php
declare(strict_types=1);

namespace App\Core;

final class Log
{
    public static function write(string $channel, string $message, array $context = []): void
    {
        $line = sprintf("[%s] %s: %s %s\n", date('Y-m-d H:i:s'), strtoupper($channel), $message, $context ? json_encode($context, JSON_UNESCAPED_SLASHES) : '');
        @file_put_contents(BASE_PATH . '/storage/logs/app-' . date('Y-m') . '.log', $line, FILE_APPEND | LOCK_EX);
    }
}
