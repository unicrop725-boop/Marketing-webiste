<?php

namespace App\Support;

/** Reads width/height of locally stored images (including SVG viewBox) so <img> always has dimensions. */
class ImageMeta
{
    private static array $memo = [];

    /** @return array{0:int,1:int}|null */
    public static function dimensions(?string $src): ?array
    {
        if (! $src) {
            return null;
        }
        if (array_key_exists($src, self::$memo)) {
            return self::$memo[$src];
        }

        return self::$memo[$src] = self::read($src);
    }

    private static function read(string $src): ?array
    {
        $file = self::localPath($src);
        if (! $file || ! is_file($file)) {
            return null;
        }
        if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'svg') {
            $svg = (string) file_get_contents($file, false, null, 0, 2048);
            if (preg_match('/viewBox="[\d.\-]+[ ,]+[\d.\-]+[ ,]+([\d.]+)[ ,]+([\d.]+)"/', $svg, $m)) {
                return [(int) round($m[1]), (int) round($m[2])];
            }
            if (preg_match('/\swidth="([\d.]+)"/', $svg, $w) && preg_match('/\sheight="([\d.]+)"/', $svg, $h)) {
                return [(int) round($w[1]), (int) round($h[1])];
            }
            return null;
        }
        $info = @getimagesize($file);

        return $info ? [(int) $info[0], (int) $info[1]] : null;
    }

    private static function localPath(string $src): ?string
    {
        if (preg_match('#^https?://#i', $src)) {
            $host = parse_url($src, PHP_URL_HOST);
            $own = [parse_url((string) config('app.url'), PHP_URL_HOST), app()->bound('request') ? request()->getHost() : null];
            if (! in_array($host, array_filter($own), true)) {
                return null;
            }
            $src = parse_url($src, PHP_URL_PATH) ?: '';
        }
        $src = rawurldecode(strtok($src, '?#'));
        if (str_contains($src, '..')) {
            return null;
        }

        return str_starts_with($src, '/')
            ? public_path(ltrim($src, '/'))
            : public_path('uploads/' . $src);
    }
}
