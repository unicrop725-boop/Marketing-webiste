<?php

namespace App\Providers;

use App\Models\MenuItem;
use App\Models\Post;
use App\Observers\PostObserver;
use App\Services\Seo;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('helpers.php');

        $this->app->singleton(Seo::class);
    }

    public function boot(): void
    {
        Post::observe(PostObserver::class);

        // In production, build every absolute URL (canonical, sitemap, feed, JSON-LD) from APP_URL
        // so a spoofed Host header can never poison them.
        if ($this->app->environment('production') && ($root = config('app.url')) && ! str_contains($root, 'localhost')) {
            URL::forceRootUrl($root);
            if (str_starts_with($root, 'https://')) {
                URL::forceScheme('https');
            }
        }

        // Menus are shared with every public page.
        View::composer('layouts.site', function ($view) {
            // Pages that did not build their own SEO data (home, services…) get it from their legacy $meta.
            if (! ($view->getData()['seo'] ?? null)) {
                $view->with('seo', app(Seo::class)->page($view->getData()['meta'] ?? [], request()->path() === '/'));
            }

            try {
                $load = fn (string $loc) => MenuItem::where('location', $loc)->where('is_active', true)
                    ->whereNull('parent_id')->with('children')->orderBy('sort')->get();
                $view->with([
                    'menuLeft'  => $load('header'),
                    'menuRight' => $load('header_right'),
                    'menuFooter' => $load('footer'),
                    'menuSmall' => $load('footer_small'),
                    'menuSocial' => $load('social'),
                ]);
            } catch (\Throwable $e) {
                $empty = collect();
                $view->with(['menuLeft' => $empty, 'menuRight' => $empty, 'menuFooter' => $empty, 'menuSmall' => $empty, 'menuSocial' => $empty]);
            }
        });
    }
}
