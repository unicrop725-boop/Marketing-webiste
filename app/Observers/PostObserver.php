<?php

namespace App\Observers;

use App\Models\BlogCategory;
use App\Models\BlogRedirect;
use App\Models\ContentAuthor;
use App\Models\Post;
use App\Services\BlogCache;

class PostObserver
{
    public function saving(Post $post): void
    {
        $post->status = in_array($post->status, Post::STATUSES, true) ? $post->status : 'draft';

        // legacy flag + legacy text columns stay consistent with the new fields
        $post->is_active = $post->status === 'published';
        if ($post->author_id && ($post->isDirty('author_id') || ! $post->exists)) {
            $post->author = ContentAuthor::whereKey($post->author_id)->value('name') ?? $post->author;
        }
        if ($post->isDirty('blog_category_id') || ! $post->exists) {
            $post->category = $post->blog_category_id
                ? BlogCategory::whereKey($post->blog_category_id)->value('name')
                : $post->category;
        }

        // published posts always have a publish time (future = scheduled)
        if ($post->status === 'published' && ! $post->published_at) {
            $post->published_at = now();
        }
    }

    public function updating(Post $post): void
    {
        if ($post->isDirty('slug') && $post->getOriginal('slug')) {
            BlogRedirect::remember('/blog/' . $post->getOriginal('slug'), '/blog/' . $post->slug);
        }
    }

    public function saved(Post $post): void
    {
        BlogCache::flush();
    }

    public function deleted(Post $post): void
    {
        BlogCache::flush();
    }
}
