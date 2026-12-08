<?php

namespace App\Models;

use App\Services\HtmlSanitizer;
use App\Support\ImageMeta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Post extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'noindex' => 'boolean',
        'published_at' => 'datetime',
        'takeaways' => 'array',
        'faqs' => 'array',
        'tags' => 'array',
    ];

    public const STATUSES = ['draft', 'published'];

    /* ───────── relations ───────── */

    /** Named `writer` because the legacy `author` column holds the author's display name. */
    public function writer(): BelongsTo
    {
        return $this->belongsTo(ContentAuthor::class, 'author_id');
    }

    public function blogCategory(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ContentRevision::class)->latest('id');
    }

    /* ───────── THE published scope — used by every public surface ───────── */

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('posts.status', 'published')
            ->whereNotNull('posts.published_at')
            ->where('posts.published_at', '<=', now())
            ->whereIn('posts.author_id', ContentAuthor::query()->where('verified', true)->select('id'));
    }

    /** Published AND allowed to be indexed (sitemap, feed, llms.txt). */
    public function scopeIndexable(Builder $q): Builder
    {
        return $q->published()->where('posts.noindex', false);
    }

    public function scopeWithCardRelations(Builder $q): Builder
    {
        return $q->with(['writer', 'blogCategory']);
    }

    public function isPublic(): bool
    {
        return static::published()->whereKey($this->getKey())->exists();
    }

    /* ───────── sanitise on every write path ───────── */

    public function setBodyAttribute($value): void
    {
        $this->attributes['body'] = app(HtmlSanitizer::class)->clean((string) $value);
    }

    public function setTagsAttribute($value): void
    {
        $list = is_array($value) ? $value : preg_split('/[,\n]+/', (string) $value);
        $slugs = [];
        foreach ($list as $tag) {
            $slug = Str::slug((string) $tag);
            if ($slug !== '' && ! in_array($slug, $slugs, true)) {
                $slugs[] = $slug;
            }
        }
        $this->attributes['tags'] = json_encode($slugs);
    }

    /* ───────── presentation helpers ───────── */

    public function getUrlAttribute(): string
    {
        return route('blog.post', $this->slug);
    }

    /** Image for cards/lists: always with width + height (falls back to the placeholder artwork). */
    public function cardImage(): array
    {
        $src = $this->image ?: '/img/b1.svg';
        $dim = ($this->image && $this->image_width) ? [$this->image_width, $this->image_height] : (ImageMeta::dimensions($src) ?? [900, 600]);

        return ['src' => img($src), 'alt' => $this->image ? ($this->image_alt ?: $this->title) : '', 'w' => $dim[0], 'h' => $dim[1]];
    }

    public function getBodyTextAttribute(): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $this->body), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    public function getWordCountAttribute(): int
    {
        $text = $this->body_text;
        return $text === '' ? 0 : count(preg_split('/\s+/u', $text));
    }

    public function getReadingMinutesAttribute(): int
    {
        return max(1, (int) ceil($this->word_count / 220));
    }

    public static function tagLabel(string $slug): string
    {
        return Str::title(str_replace('-', ' ', $slug));
    }

    /** True when the post was really edited after it went live (drives the "Updated" date). */
    public function getWasUpdatedAttribute(): bool
    {
        return $this->published_at && $this->updated_at && $this->updated_at->toDateString() > $this->published_at->toDateString();
    }

    /** Fields stored in a revision snapshot (and restored from one). */
    public const SNAPSHOT = [
        'title', 'slug', 'status', 'category', 'blog_category_id', 'excerpt', 'image', 'image_alt', 'image_width', 'image_height',
        'body', 'author', 'author_id', 'published_at', 'meta_description', 'takeaways', 'faqs', 'tags',
        'seo_title', 'focus_keyword', 'canonical', 'noindex', 'og_image_path',
    ];

    public function snapshot(?int $userId = null): ContentRevision
    {
        $payload = [];
        foreach (self::SNAPSHOT as $col) {
            $val = $this->getAttribute($col);
            $payload[$col] = $val instanceof \DateTimeInterface ? $val->format('Y-m-d H:i:s') : $val;
        }
        $rev = $this->revisions()->create(['user_id' => $userId, 'payload' => $payload, 'created_at' => now()]);

        // keep the 50 most recent snapshots
        $keep = $this->revisions()->limit(50)->pluck('id');
        $this->revisions()->whereNotIn('id', $keep)->delete();

        return $rev;
    }
}
