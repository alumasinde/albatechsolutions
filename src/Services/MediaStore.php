<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Private storage for files customers send (IDs, P9 forms, photos, voice notes).
 * Files live in storage/media, outside the web root, and are only served to logged-in staff.
 */
final class MediaStore
{
    /** mime => [extension, show in the browser?] Anything else downloads as a file. */
    private const TYPES = [
        'image/jpeg' => ['jpg', true],
        'image/png' => ['png', true],
        'image/webp' => ['webp', true],
        'image/gif' => ['gif', true],
        'audio/ogg' => ['ogg', true],
        'audio/opus' => ['opus', true],
        'audio/mpeg' => ['mp3', true],
        'audio/mp4' => ['m4a', true],
        'audio/aac' => ['aac', true],
        'audio/amr' => ['amr', false],
        'video/mp4' => ['mp4', true],
        'video/3gpp' => ['3gp', false],
        'application/pdf' => ['pdf', true],
        'text/plain' => ['txt', false],
        'text/csv' => ['csv', false],
        'application/msword' => ['doc', false],
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['docx', false],
        'application/vnd.ms-excel' => ['xls', false],
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => ['xlsx', false],
        'application/vnd.ms-powerpoint' => ['ppt', false],
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => ['pptx', false],
        'application/zip' => ['zip', false],
    ];

    public static function root(): string
    {
        return BASE_PATH . '/storage/media';
    }

    /** @return string path relative to storage/media */
    public static function save(string $bytes, string $mime): string
    {
        $ext = self::TYPES[$mime][0] ?? 'bin';
        $dir = date('Y/m');
        $abs = self::root() . '/' . $dir;
        if (!is_dir($abs) && !mkdir($abs, 0750, true) && !is_dir($abs)) {
            throw new \RuntimeException('Cannot create storage/media. Check folder permissions.');
        }
        $rel = $dir . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
        if (file_put_contents(self::root() . '/' . $rel, $bytes, LOCK_EX) === false) {
            throw new \RuntimeException('Cannot write to storage/media. Check folder permissions.');
        }
        return $rel;
    }

    /** Absolute path, or null if the stored path is missing or points outside storage/media. */
    public static function absolute(?string $rel): ?string
    {
        if (!$rel || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{32}\.[a-z0-9]{2,5}$#', $rel)) {
            return null;
        }
        $abs = self::root() . '/' . $rel;
        return is_file($abs) ? $abs : null;
    }

    /** Safe Content-Type to send back (unknown types never get a browser-rendered type). */
    public static function servedType(?string $mime): string
    {
        return isset(self::TYPES[(string) $mime]) ? (string) $mime : 'application/octet-stream';
    }

    public static function inline(?string $mime): bool
    {
        return self::TYPES[(string) $mime][1] ?? false;
    }

    public static function extension(?string $mime): string
    {
        return self::TYPES[(string) $mime][0] ?? 'bin';
    }
}
