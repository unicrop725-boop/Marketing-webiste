<?php

namespace Tests\Feature\Blog;

use App\Models\BlogCategory;
use App\Models\ContentAuthor;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class BlogTestCase extends TestCase
{
    use RefreshDatabase;

    protected function author(array $over = []): ContentAuthor
    {
        static $n = 0;
        $n++;

        return ContentAuthor::create($over + ['name' => "Author {$n}", 'slug' => "author-{$n}", 'verified' => true, 'schema_type' => 'Person']);
    }

    protected function category(string $name = 'Strategy'): BlogCategory
    {
        return BlogCategory::firstOrCreate(['slug' => \Illuminate\Support\Str::slug($name)], ['name' => $name]);
    }

    /** A published, verified-author post unless overridden. */
    protected function makePost(array $over = []): Post
    {
        static $n = 0;
        $n++;
        $over += [
            'title' => "Test post {$n}",
            'slug' => "test-post-{$n}",
            'status' => 'published',
            'published_at' => now()->subHour(),
            'excerpt' => "Excerpt for test post {$n}.",
            'body' => '<p>Hello world body text.</p>',
        ];
        $over['author_id'] ??= $this->author()->id;

        return Post::create($over);
    }

    protected function admin(): \App\Models\User
    {
        return \App\Models\User::factory()->create();
    }

    /** All JSON-LD nodes on a page. */
    protected function graph(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $this->assertCount(1, $m[1], 'exactly one JSON-LD script expected');
        $json = json_decode($m[1][0], true, 512, JSON_THROW_ON_ERROR);

        return $json['@graph'];
    }

    protected function types(string $html): array
    {
        return array_column($this->graph($html), '@type');
    }
}
