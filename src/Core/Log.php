<?php
declare(strict_types=1);

namespace App\Core;

final class Log
{
    private const KEEP_DAYS = 30;

    public static function write(string $channel, string $message, array $context = []): void
    {
        $line = sprintf("[%s] %s: %s %s\n", date('Y-m-d H:i:s'), strtoupper($channel), $message, $context ? json_encode($context, JSON_UNESCAPED_SLASHES) : '');
        @file_put_contents(BASE_PATH . '/storage/logs/app-' . date('Y-m') . '.log', $line, FILE_APPEND | LOCK_EX);
        self::prune();
    }

    /** Deletes log files older than KEEP_DAYS, at most once per day. */
    private static function prune(): void
    {
        $dir = BASE_PATH . '/storage/logs';
        $marker = $dir . '/.last_prune';
        if (@filemtime($marker) > strtotime('today')) {
            return;
        }
        @touch($marker);
        $cutoff = strtotime('-' . self::KEEP_DAYS . ' days');
        foreach (glob($dir . '/app-*.log') ?: [] as $file) {
            if (@filemtime($file) < $cutoff) {
                @unlink($file);
            }
        }
    }
}
