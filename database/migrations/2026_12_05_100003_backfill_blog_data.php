<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Data backfill so existing posts keep working under the new rules:
 *  - status / published_at come from the old is_active / date
 *  - author strings become verified content_authors (otherwise every live post would 404,
 *    because a post is only public when its author is verified) — review them in admin
 *  - category strings become blog_categories
 *  - image width/height are measured for local images
 * Nothing is deleted or rewritten; legacy columns are left as they were.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $posts = DB::table('posts')->get();
        if ($posts->isEmpty()) {
            return;
        }

        $siteName = DB::table('settings')->where('key', 'site.name')->value('value') ?: 'Editorial Team';
        $authors = [];
        $categories = [];

        foreach ($posts as $p) {
            $update = [];

            // status + publish time
            $update['status'] = $p->is_active ? 'published' : 'draft';
            if ($p->is_active && ! $p->published_at) {
                $update['published_at'] = $p->created_at ?: $now;
            }

            // author
            $authorName = trim((string) $p->author) !== '' ? trim($p->author) : $siteName;
            if (! isset($authors[$authorName])) {
                $slug = $this->unique('content_authors', Str::slug($authorName) ?: 'author');
                $isOrg = (bool) preg_match('/team|studio|agency|editorial|staff|' . preg_quote(Str::lower($siteName), '/') . '/i', $authorName);
                $authors[$authorName] = DB::table('content_authors')->insertGetId([
                    'name' => $authorName, 'slug' => $slug, 'verified' => true,
                    'schema_type' => $isOrg ? 'Organization' : 'Person',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            $update['author_id'] = $authors[$authorName];
            if (trim((string) $p->author) === '') {
                $update['author'] = $authorName;
            }

            // category
            $cat = trim((string) $p->category);
            if ($cat !== '') {
                if (! isset($categories[$cat])) {
                    $categories[$cat] = DB::table('blog_categories')->insertGetId([
                        'name' => $cat, 'slug' => $this->unique('blog_categories', Str::slug($cat) ?: 'category'),
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
                $update['blog_category_id'] = $categories[$cat];
            }

            // image dimensions + alt (alt falls back to the title so no image is served without one)
            if ($p->image) {
                if ($size = $this->measure($p->image)) {
                    [$update['image_width'], $update['image_height']] = $size;
                }
                if (! $p->image_alt) {
                    $update['image_alt'] = $p->title;
                }
            }

            DB::table('posts')->where('id', $p->id)->update($update);
        }
    }

    public function down(): void
    {
        // Data backfill is intentionally not reversed.
    }

    private function unique(string $table, string $slug): string
    {
        $candidate = $slug;
        $i = 2;
        while (DB::table($table)->where('slug', $candidate)->exists()) {
            $candidate = $slug . '-' . $i++;
        }
        return $candidate;
    }

    /** @return array{0:int,1:int}|null */
    private function measure(string $path): ?array
    {
        if (preg_match('#^(https?:)?//#', $path)) {
            return null;
        }
        $file = str_starts_with($path, '/') ? public_path(ltrim($path, '/')) : public_path('uploads/' . $path);
        if (! is_file($file)) {
            return null;
        }
        if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'svg') {
            $svg = (string) file_get_contents($file, false, null, 0, 2048);
            if (preg_match('/viewBox="[\d.\-]+[ ,]+[\d.\-]+[ ,]+([\d.]+)[ ,]+([\d.]+)"/', $svg, $m)) {
                return [(int) round($m[1]), (int) round($m[2])];
            }
            if (preg_match('/width="([\d.]+)"/', $svg, $w) && preg_match('/height="([\d.]+)"/', $svg, $h)) {
                return [(int) round($w[1]), (int) round($h[1])];
            }
            return null;
        }
        $info = @getimagesize($file);
        return $info ? [$info[0], $info[1]] : null;
    }
};
