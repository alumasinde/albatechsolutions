<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\MediaRepository;

/**
 * Re-encodes every upload (strips EXIF/GPS, blocks disguised files) and writes
 * responsive WebP variants + one JPEG fallback. Typical 4 MB phone photo -> ~60–150 KB WebP.
 */
final class ImageService
{
    private const WIDTHS = [480, 960, 1440];
    private const MAX_BYTES = 8 * 1024 * 1024;
    private const WEBP_QUALITY = 78;
    private const JPEG_QUALITY = 80;

    /** @return int media id */
    public function store(array $file, string $alt = '', string $nameHint = 'image'): int
    {
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Upload failed (code ' . $file['error'] . '). Max size is 8 MB.');
        }
        if (($file['size'] ?? 0) > self::MAX_BYTES) {
            throw new \RuntimeException('Image is larger than 8 MB.');
        }
        $info = @getimagesize($file['tmp_name']);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new \RuntimeException('Upload a JPG, PNG or WebP image.');
        }
        @ini_set('memory_limit', '256M');
        if ($info[0] * $info[1] > 25_000_000) {
            throw new \RuntimeException('Image dimensions are too large.');
        }

        $src = match ($info[2]) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($file['tmp_name']),
            IMAGETYPE_PNG => imagecreatefrompng($file['tmp_name']),
            IMAGETYPE_WEBP => imagecreatefromwebp($file['tmp_name']),
        };
        if (!$src) {
            throw new \RuntimeException('Could not read that image.');
        }
        if ($info[2] === IMAGETYPE_JPEG) {
            $src = $this->autoRotate($src, $file['tmp_name']);
        }
        $w = imagesx($src);
        $h = imagesy($src);

        $dir = 'uploads/' . date('Y/m');
        $abs = PUBLIC_PATH . '/' . $dir;
        if (!is_dir($abs)) {
            mkdir($abs, 0775, true);
        }
        $base = substr(\App\Core\Str::slug($nameHint), 0, 50) . '-' . bin2hex(random_bytes(4));

        $variants = ['webp' => []];
        foreach (self::WIDTHS as $target) {
            if ($target > $w && $target !== self::WIDTHS[0]) {
                continue; // never upscale beyond smallest variant
            }
            $img = $this->resize($src, $w, $h, min($target, $w));
            $path = "$dir/$base-{$target}w.webp";
            imagewebp($img, PUBLIC_PATH . '/' . $path, self::WEBP_QUALITY);
            imagedestroy($img);
            $variants['webp'][min($target, $w)] = $path;
        }
        // JPEG fallback for very old browsers / social previews
        $fbW = min(1200, $w);
        $img = $this->resize($src, $w, $h, $fbW, true);
        $fallback = "$dir/$base.jpg";
        imagejpeg($img, PUBLIC_PATH . '/' . $fallback, self::JPEG_QUALITY);
        imagedestroy($img);
        imagedestroy($src);
        $variants['fallback'] = $fallback;

        return (new MediaRepository())->insert([
            'path' => $fallback,
            'variants' => json_encode($variants),
            'original_name' => mb_substr((string) ($file['name'] ?? ''), 0, 255),
            'mime' => 'image/webp',
            'width' => $fbW,
            'height' => (int) round($h * $fbW / $w),
            'size_bytes' => (int) filesize(PUBLIC_PATH . '/' . $fallback),
            'alt' => mb_substr($alt, 0, 255) ?: null,
        ]);
    }

    private function resize(\GdImage $src, int $w, int $h, int $targetW, bool $flatten = false): \GdImage
    {
        $targetH = (int) round($h * $targetW / $w);
        $dst = imagecreatetruecolor($targetW, $targetH);
        if ($flatten) {
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        } else {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetW, $targetH, $w, $h);
        return $dst;
    }

    private function autoRotate(\GdImage $img, string $path): \GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($path);
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        return $angle ? (imagerotate($img, $angle, 0) ?: $img) : $img;
    }
}
