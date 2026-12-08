<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BlogController as AdminBlogController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\ResourceController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\SeoFilesController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

/* ───────────── Public website ───────────── */
Route::controller(SiteController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/works', 'works')->name('works');
    Route::get('/services', 'services')->name('services');
    Route::get('/services/{slug}', 'service')->name('service');
    Route::get('/projects', 'projects')->name('projects');
    Route::get('/projects/{slug}', 'project')->name('project');
    Route::get('/studio', 'studio')->name('studio');
    Route::get('/pricing', 'pricing')->name('pricing');
    Route::get('/resources', 'resources')->name('resources');
    Route::get('/resources/{slug}', 'resource')->name('resource');
    Route::get('/help', 'help')->name('help');
    Route::get('/contact', 'contact')->name('contact');
    Route::post('/contact', 'contactSend')->middleware('throttle:6,1')->name('contact.send');
    Route::get('/page/{slug}', 'page')->name('page');
});

/* ───────────── Blog (SEO-friendly; old /resources and /blogs URLs 301 to /blog) ───────────── */
Route::controller(BlogController::class)->group(function () {
    Route::get('/blog', 'index')->name('blog');
    Route::get('/blog/category/{slug}', 'category')->name('blog.category');
    Route::get('/blog/tag/{tag}', 'tag')->name('blog.tag');
    Route::get('/blog/{slug}', 'show')->name('blog.post');
    Route::get('/authors/{slug}', 'author')->name('authors.show');
});

/* ───────────── Discovery files ───────────── */
Route::controller(SeoFilesController::class)->group(function () {
    Route::get('/sitemap.xml', 'index')->name('sitemap');
    Route::get('/sitemap-pages.xml', 'pages')->name('sitemap.pages');
    Route::get('/sitemap-blog.xml', 'blog')->name('sitemap.blog');
    Route::get('/sitemap-blog-{page}.xml', 'blog')->whereNumber('page')->name('sitemap.blog.page');
    Route::get('/sitemap-categories.xml', 'categories')->name('sitemap.categories');
    Route::get('/sitemap-tags.xml', 'tags')->name('sitemap.tags');
    Route::get('/sitemap-authors.xml', 'authors')->name('sitemap.authors');
    Route::get('/feed.xml', 'feed')->name('feed');
    Route::get('/llms.txt', 'llms')->name('llms');
    Route::get('/robots.txt', 'robots')->name('robots');
});

/* ───────────── Admin panel ───────────── */
Route::prefix('admin')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');

    Route::middleware('auth')->name('admin.')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('account', [AuthController::class, 'profile'])->name('profile');
        Route::post('account', [AuthController::class, 'updateProfile'])->name('profile.update');

        Route::get('content/{group}', [ContentController::class, 'edit'])->name('content.edit');
        Route::post('content/{group}', [ContentController::class, 'update'])->name('content.update');

        Route::get('messages', [MessageController::class, 'index'])->name('messages.index');
        Route::get('messages/export', [MessageController::class, 'export'])->name('messages.export');
        Route::get('messages/{message}', [MessageController::class, 'show'])->name('messages.show');
        Route::delete('messages/{message}', [MessageController::class, 'destroy'])->name('messages.destroy');

        // Blog articles have their own editor. These are registered BEFORE the generic /r/{res} CRUD,
        // so existing links to /admin/r/posts keep working.
        Route::get('r/posts', [AdminBlogController::class, 'index'])->name('blog.index');
        Route::get('r/posts/create', [AdminBlogController::class, 'create'])->name('blog.create');
        Route::post('r/posts', [AdminBlogController::class, 'store'])->name('blog.store');
        Route::post('r/posts/upload-image', [AdminBlogController::class, 'uploadImage'])->name('blog.upload');
        Route::get('r/posts/{post}/edit', [AdminBlogController::class, 'edit'])->whereNumber('post')->name('blog.edit');
        Route::put('r/posts/{post}', [AdminBlogController::class, 'update'])->whereNumber('post')->name('blog.update');
        Route::delete('r/posts/{post}', [AdminBlogController::class, 'destroy'])->whereNumber('post')->name('blog.destroy');
        Route::post('r/posts/{post}/toggle', [AdminBlogController::class, 'toggle'])->whereNumber('post')->name('blog.toggle');
        Route::get('r/posts/{post}/preview', [BlogController::class, 'preview'])->whereNumber('post')->name('blog.preview');
        Route::post('r/posts/{post}/revisions/{revision}/restore', [AdminBlogController::class, 'restore'])->whereNumber(['post', 'revision'])->name('blog.restore');

        Route::get('r/{res}', [ResourceController::class, 'index'])->name('resource.index');
        Route::get('r/{res}/create', [ResourceController::class, 'create'])->name('resource.create');
        Route::post('r/{res}', [ResourceController::class, 'store'])->name('resource.store');
        Route::get('r/{res}/{id}/edit', [ResourceController::class, 'edit'])->name('resource.edit');
        Route::put('r/{res}/{id}', [ResourceController::class, 'update'])->name('resource.update');
        Route::post('r/{res}/{id}/toggle', [ResourceController::class, 'toggle'])->name('resource.toggle');
        Route::delete('r/{res}/{id}', [ResourceController::class, 'destroy'])->name('resource.destroy');
    });
});
