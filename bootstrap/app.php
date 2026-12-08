<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // one canonical URL per blog page (/blogs → /blog, trailing slash, UPPERCASE)
        $middleware->prepend(\App\Http\Middleware\CanonicalPath::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
