<?php

namespace App\Services\Images;

use RuntimeException;

/**
 * Resizes and compresses photos for the website with PHP's GD extension
 * (no extra packages). Output is always a progressive JPEG: phone photos
 * of several MB become roughly 150-300 KB at full size and 40-80 KB as
 * thumbnails.
 */
class WebImage
{
    public static function available(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatefromjpeg') && function_exists('imagejpeg');
    }

    /**
     * Save $source as a JPEG at $target (absolute path), no larger than
     * $maxEdge on its longest side. Small images are never enlarged.
     *
     * @return array{width:int, height:int}
     */
    public static function save(string $source, string $target, int $maxEdge, int $quality): array
    {
        if (!self::available()) {
            throw new RuntimeException('Image compression is not available on this server (PHP GD extension is off).');
        }

        $info = @getimagesize($source);
        if (!$info) {
            throw new RuntimeException('The file is not a readable image.');
        }

        // Large camera photos need room while they are decoded.
        $limit = ini_get('memory_limit');
        if ($limit !== '-1' && self::bytes($limit) < 512 * 1024 * 1024) {
            @ini_set('memory_limit', '512M');
        }

        $type = $info[2];
        $img = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            IMAGETYPE_PNG  => @imagecreatefrompng($source),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : false,
            default        => false,
        };
        if (!$img) {
            throw new RuntimeException('Only JPG, PNG and WebP photos are supported.');
        }

        if ($type === IMAGETYPE_JPEG) {
            $img = self::applyExifOrientation($img, $source);
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, $maxEdge / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));

        $out = imagecreatetruecolor($nw, $nh);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255)); // flatten transparent PNGs on white
        imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imageinterlace($out, true);

        $dir = dirname($target);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Could not create the upload folder.');
        }
        if (!imagejpeg($out, $target, $quality)) {
            throw new RuntimeException('Could not save the compressed photo.');
        }

        imagedestroy($img);
        imagedestroy($out);

        return ['width' => $nw, 'height' => $nh];
    }

    /** Phones store photos sideways and record the rotation in EXIF. */
    private static function applyExifOrientation($img, string $source)
    {
        if (!function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($source);
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        if ($angle === 0) {
            return $img;
        }
        $rotated = imagerotate($img, $angle, 0);
        if ($rotated === false) {
            return $img;
        }
        imagedestroy($img);

        return $rotated;
    }

    private static function bytes(string $value): int
    {
        $value = trim($value);
        $n = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $n * 1024 ** 3,
            'm' => $n * 1024 ** 2,
            'k' => $n * 1024,
            default => $n,
        };
    }
}
