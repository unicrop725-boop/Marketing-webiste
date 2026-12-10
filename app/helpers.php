<?php

use App\Models\Setting;
use Illuminate\Support\Str;

if (! function_exists('cms_schema')) {
    /** Flattened map of every content key => [type,label,default,help] */
    function cms_schema(): array
    {
        static $flat = null;
        if ($flat === null) {
            $flat = [];
            foreach (config('cms.groups') as $group) {
                foreach ($group['sections'] as $fields) {
                    foreach ($fields as $key => $def) {
                        $flat[$key] = $def;
                    }
                }
            }
        }
        return $flat;
    }
}

if (! function_exists('cms')) {
    /** Read an editable content value (database first, then built-in default). */
    function cms(string $key, $default = null)
    {
        static $store = null;
        if ($store === null) {
            try {
                $store = Setting::query()->pluck('value', 'key')->all();
            } catch (\Throwable $e) {
                $store = [];
            }
        }
        if (array_key_exists($key, $store) && $store[$key] !== null) {
            return $store[$key];
        }
        $schema = cms_schema();
        return $schema[$key][2] ?? $default;
    }
}

if (! function_exists('img')) {
    /** Public URL for an uploaded / seeded image path. */
    function img(?string $path, ?string $fallback = null): ?string
    {
        if (! $path) {
            return $fallback ? asset($fallback) : null;
        }
        if (Str::startsWith($path, ['http://', 'https://', '//', 'data:'])) {
            return $path;
        }
        if (Str::startsWith($path, '/')) {
            return asset(ltrim($path, '/'));
        }
        return asset('uploads/' . $path);
    }
}

if (! function_exists('service_icon')) {
    /** Tabler icon name for a service: matched by what its slug mentions, else cycled by position. */
    function service_icon(?string $slug, int $index = 0): string
    {
        $map = ['brand' => 'palette', 'identity' => 'palette', 'design' => 'brush', 'performance' => 'target-arrow', 'ads' => 'speakerphone',
                'social' => 'speakerphone', 'content' => 'camera', 'creative' => 'camera', 'video' => 'camera', 'analytic' => 'chart-bar',
                'data' => 'chart-bar', 'seo' => 'seo', 'web' => 'device-desktop', 'strategy' => 'compass', 'email' => 'send', 'growth' => 'trending-up'];
        foreach ($map as $needle => $icon) {
            if ($slug && str_contains($slug, $needle)) {
                return $icon;
            }
        }
        $fallback = ['compass', 'rocket', 'sparkles', 'chart-line', 'bolt', 'world'];

        return $fallback[$index % count($fallback)];
    }
}

if (! function_exists('lines')) {
    /** Split a textarea into rows; each row split by "|". */
    function lines(?string $text, int $parts = 1): array
    {
        $rows = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $cells = array_map('trim', explode('|', $line, max($parts, 1)));
            $rows[] = $parts > 1 ? array_pad($cells, $parts, '') : $cells[0];
        }
        return $rows;
    }
}

if (! function_exists('href')) {
    /** Normalise a link typed in admin (relative links get the app url). */
    function href(?string $url): string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return '#';
        }
        if (Str::startsWith($url, ['http://', 'https://', 'mailto:', 'tel:', '#'])) {
            return $url;
        }
        return url($url);
    }
}

if (! function_exists('headline')) {
    /** Escape then convert line breaks to <br>. */
    function headline(?string $text): \Illuminate\Support\HtmlString
    {
        return new \Illuminate\Support\HtmlString(nl2br(e((string) $text)));
    }
}

if (! function_exists('upload_image')) {
    /** Store an uploaded file in public/uploads and return its relative name. */
    function upload_image(\Illuminate\Http\UploadedFile $file): string
    {
        $dir = public_path('uploads');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = Str::random(24) . '.' . strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $file->move($dir, $name);
        return $name;
    }
}

if (! function_exists('delete_image')) {
    function delete_image(?string $path): void
    {
        if ($path && ! Str::startsWith($path, ['/', 'http', '//', 'data:'])) {
            $full = public_path('uploads/' . $path);
            if (is_file($full)) {
                @unlink($full);
            }
        }
    }
}
