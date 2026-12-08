<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContentAuthor extends Model
{
    protected $guarded = [];

    protected $casts = ['verified' => 'boolean'];

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'author_id');
    }

    public function scopeVerified(Builder $q): Builder
    {
        return $q->where('verified', true);
    }

    public function getUrlAttribute(): string
    {
        return route('authors.show', $this->slug);
    }

    public function getIsOrganizationAttribute(): bool
    {
        return $this->schema_type === 'Organization';
    }

    /** Reason this author cannot be deleted right now, or null. */
    public function deleteBlocker(): ?string
    {
        $n = $this->posts()->count();

        return $n ? "{$this->name} still has {$n} article(s). Reassign them to another author first." : null;
    }

    protected static function booted(): void
    {
        static::updating(function (self $a) {
            if ($a->isDirty('slug') && $a->getOriginal('slug')) {
                BlogRedirect::remember('/authors/' . $a->getOriginal('slug'), '/authors/' . $a->slug);
            }
        });
        static::saved(fn () => \App\Services\BlogCache::flush());
        static::deleted(fn () => \App\Services\BlogCache::flush());
    }
}
