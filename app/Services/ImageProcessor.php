<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use InvalidArgumentException;

/** Blog image pipeline: jpg/png/webp in → resized (max 1600px wide) WebP out, with dimensions. */
class ImageProcessor
{
    public const MAX_WIDTH = 1600;

    private const TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    /** @return array{path:string,width:int,height:int} path is relative to public/uploads */
    public function store(UploadedFile $file, string $dir = 'blog'): array
    {
        $info = @getimagesize($file->getRealPath());
        if (! $info || ! in_array($info[2], self::TYPES, true)) {
            throw new InvalidArgumentException('Only JPG, PNG and WebP images are accepted.');
        }

        $src = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file->getRealPath()),
            IMAGETYPE_PNG => @imagecreatefrompng($file->getRealPath()),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file->getRealPath()),
        };
        if (! $src) {
            throw new InvalidArgumentException('That image could not be read.');
        }

        imagepalettetotruecolor($src);
        imagealphablending($src, false);
        imagesavealpha($src, true);

        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($file->getRealPath());
            $rot = match ($exif['Orientation'] ?? 1) { 3 => 180, 6 => -90, 8 => 90, default => 0 };
            if ($rot) {
                $src = imagerotate($src, $rot, 0) ?: $src;
            }
        }

        if (imagesx($src) > self::MAX_WIDTH) {
            $src = imagescale($src, self::MAX_WIDTH, -1, IMG_BICUBIC) ?: $src;
            imagealphablending($src, false);
            imagesavealpha($src, true);
        }

        $folder = public_path('uploads/' . $dir);
        if (! is_dir($folder)) {
            mkdir($folder, 0775, true);
        }
        $name = Str::random(24) . '.webp';
        imagewebp($src, $folder . DIRECTORY_SEPARATOR . $name, 82);

        $width = imagesx($src);
        $height = imagesy($src);
        imagedestroy($src);

        return ['path' => $dir . '/' . $name, 'width' => $width, 'height' => $height];
    }
}
