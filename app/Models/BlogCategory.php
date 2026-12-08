<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BlogCategory extends Model
{
    protected $guarded = [];

    protected $casts = ['noindex' => 'boolean'];

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'blog_category_id');
    }

    public function getUrlAttribute(): string
    {
        return route('blog.category', $this->slug);
    }

    protected static function booted(): void
    {
        static::updating(function (self $c) {
            if ($c->isDirty('slug') && $c->getOriginal('slug')) {
                BlogRedirect::remember('/blog/category/' . $c->getOriginal('slug'), '/blog/category/' . $c->slug);
            }
        });
        // keep the legacy `posts.category` text column in step with the category name
        static::updated(function (self $c) {
            if ($c->wasChanged('name')) {
                Post::where('blog_category_id', $c->id)->update(['category' => $c->name]);
            }
        });
        static::saved(fn () => \App\Services\BlogCache::flush());
        static::deleted(fn () => \App\Services\BlogCache::flush());
    }
}
