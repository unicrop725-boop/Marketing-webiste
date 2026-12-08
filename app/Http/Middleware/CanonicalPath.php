<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * One canonical URL per blog page: /blogs/… → /blog/…, trailing slash, UPPERCASE and "//" variants
 * all 301 to the lowercase, slash-less path (query string kept).
 */
class CanonicalPath
{
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD'], true)) {
            $path = $request->getPathInfo();
            $first = strtolower(explode('/', ltrim($path, '/'))[0] ?? '');

            if (in_array($first, ['blog', 'blogs', 'authors'], true)) {
                $norm = preg_replace('#/{2,}#', '/', Str::lower(rtrim($path, '/')));
                $norm = preg_replace('#^/blogs(?=/|$)#', '/blog', $norm);

                if ($norm !== '' && $norm !== $path) {
                    $qs = $request->getQueryString();

                    return redirect($norm . ($qs ? '?' . $qs : ''), 301);
                }
            }
        }

        return $next($request);
    }
}
