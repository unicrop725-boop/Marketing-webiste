<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Versioned cache for blog-derived data. Works on every cache driver (no tags needed):
 * flush() bumps the version so all old keys become unreachable. Short TTLs also cover
 * scheduled posts going live without a save.
 */
class BlogCache
{
    private const VERSION_KEY = 'blog:version';

    public static function remember(string $key, int $seconds, Closure $callback)
    {
        return Cache::remember('blog:' . self::version() . ':' . $key, $seconds, $callback);
    }

    public static function flush(): void
    {
        try {
            Cache::forever(self::VERSION_KEY, self::version() + 1);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private static function version(): int
    {
        try {
            return (int) Cache::get(self::VERSION_KEY, 1);
        } catch (\Throwable $e) {
            return 1;
        }
    }
}
