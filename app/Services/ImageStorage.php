<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Menyimpan gambar unggahan yang SUDAH divalidasi.
 *
 * Gambar dibuat ulang (re-encode) lewat GD sehingga metadata (EXIF/GPS) dan data tersisip
 * terbuang, diputar sesuai orientasi EXIF, dan diperkecil bila melebihi $maxSide.
 * Jika GD tidak tersedia atau gagal, berkas disimpan apa adanya.
 */
class ImageStorage
{
    private const MAX_PIXELS = 16_000_000;

    public function store(UploadedFile $file, string $directory, int $maxSide = 1600, string $disk = 'public'): string|false
    {
        $result = $this->reencode($file, $maxSide);

        if ($result === null) {
            return $file->store($directory, $disk);
        }

        [$data, $extension] = $result;
        $path = trim($directory, '/').'/'.Str::random(40).'.'.$extension;

        return Storage::disk($disk)->put($path, $data) ? $path : false;
    }

    /** @return array{0: string, 1: string}|null [data biner, ekstensi] */
    private function reencode(UploadedFile $file, int $maxSide): ?array
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        $path = $file->getRealPath();
        $info = $path ? @getimagesize($path) : false;

        if ($info === false || ($info[0] * $info[1]) > self::MAX_PIXELS) {
            return null;
        }

        $type = $info[2];

        if (! in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return null;
        }

        if ($type === IMAGETYPE_WEBP && ! function_exists('imagecreatefromwebp')) {
            return null;
        }

        $this->raiseMemoryLimit();

        try {
            $image = match ($type) {
                IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
                IMAGETYPE_PNG => @imagecreatefrompng($path),
                default => @imagecreatefromwebp($path),
            };

            if (! $image instanceof GdImage) {
                return null;
            }

            if ($type === IMAGETYPE_JPEG) {
                $image = $this->orient($image, $path);
            }

            $image = $this->limit($image, $maxSide);

            if ($type !== IMAGETYPE_JPEG) {
                imagealphablending($image, false);
                imagesavealpha($image, true);
            }

            ob_start();

            try {
                $ok = match ($type) {
                    IMAGETYPE_JPEG => imagejpeg($image, null, 85),
                    IMAGETYPE_PNG => imagepng($image, null, 6),
                    default => imagewebp($image, null, 85),
                };
            } finally {
                $data = (string) ob_get_clean();
            }

            if (! $ok || $data === '') {
                return null;
            }

            return [$data, match ($type) {
                IMAGETYPE_JPEG => 'jpg',
                IMAGETYPE_PNG => 'png',
                default => 'webp',
            }];
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /** Putar gambar sesuai orientasi EXIF (foto dari ponsel). */
    private function orient(GdImage $image, string $path): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);

        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        return $rotated instanceof GdImage ? $rotated : $image;
    }

    private function limit(GdImage $image, int $maxSide): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if (max($width, $height) <= $maxSide) {
            return $image;
        }

        $scale = $maxSide / max($width, $height);

        $scaled = imagescale(
            $image,
            max(1, (int) round($width * $scale)),
            max(1, (int) round($height * $scale))
        );

        return $scaled instanceof GdImage ? $scaled : $image;
    }

    private function raiseMemoryLimit(): void
    {
        $current = trim((string) ini_get('memory_limit'));

        if ($current === '-1') {
            return;
        }

        $bytes = (int) $current * match (strtolower(substr($current, -1))) {
            'g' => 1073741824,
            'm' => 1048576,
            'k' => 1024,
            default => 1,
        };

        if ($bytes < 536870912) {
            @ini_set('memory_limit', '512M');
        }
    }
}
