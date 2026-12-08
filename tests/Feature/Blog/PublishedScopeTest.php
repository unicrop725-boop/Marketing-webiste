<?php

namespace Tests\Feature\Blog;

use App\Models\Post;

class PublishedScopeTest extends BlogTestCase
{
    public function test_draft_future_and_unverified_author_posts_are_404_publicly(): void
    {
        $draft = $this->makePost(['status' => 'draft']);
        $future = $this->makePost(['published_at' => now()->addDay()]);
        $unverified = $this->makePost(['author_id' => $this->author(['verified' => false])->id]);
        $live = $this->makePost();

        $this->get($draft->url)->assertNotFound();
        $this->get($future->url)->assertNotFound();
        $this->get($unverified->url)->assertNotFound();
        $this->get($live->url)->assertOk();
    }

    public function test_admin_preview_shows_hidden_posts_as_noindex_and_guests_cannot_see_it(): void
    {
        $draft = $this->makePost(['status' => 'draft']);

        $this->get(route('admin.blog.preview', $draft))->assertRedirect(route('login'));

        $res = $this->actingAs($this->admin())->get(route('admin.blog.preview', $draft));
        $res->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $res->getContent());
        $this->assertStringContainsString($draft->title, $res->getContent());
    }

    public function test_the_published_scope_is_the_only_gate_for_index_sitemap_feed_llms_and_archives(): void
    {
        $cat = $this->category('Visible Cat');
        $hidden = [
            'draft' => $this->makePost(['title' => 'HIDDEN-DRAFT', 'status' => 'draft', 'blog_category_id' => $cat->id, 'tags' => 'leaktag']),
            'future' => $this->makePost(['title' => 'HIDDEN-FUTURE', 'published_at' => now()->addDay(), 'blog_category_id' => $cat->id, 'tags' => 'leaktag']),
            'unverified' => $this->makePost(['title' => 'HIDDEN-UNVERIFIED', 'author_id' => $this->author(['verified' => false])->id, 'blog_category_id' => $cat->id, 'tags' => 'leaktag']),
        ];
        $live = $this->makePost(['title' => 'LIVE-POST', 'blog_category_id' => $cat->id]);

        $this->assertEquals([$live->id], Post::published()->pluck('id')->all());

        foreach (['/blog', '/blog/category/visible-cat', '/sitemap-blog.xml', '/feed.xml', '/llms.txt', '/sitemap-categories.xml', '/sitemap-authors.xml'] as $url) {
            $body = $this->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('HIDDEN-', $body, "$url leaked a hidden post");
            $this->assertStringNotContainsString('hidden-', $body, "$url leaked a hidden slug");
        }
        $this->assertStringContainsString('LIVE-POST', $this->get('/blog')->getContent());
        $this->assertStringContainsString('LIVE-POST', $this->get('/feed.xml')->getContent());
        $this->assertStringContainsString('LIVE-POST', $this->get('/llms.txt')->getContent());

        // a tag used only by hidden posts does not exist publicly, nor in the tag sitemap
        $this->get('/blog/tag/leaktag')->assertNotFound();
        $this->get('/sitemap-tags.xml')->assertNotFound();

        // hidden post's unverified author has no public page
        $this->get(route('authors.show', $hidden['unverified']->writer->slug))->assertNotFound();
    }

    public function test_noindex_posts_stay_reachable_but_are_left_out_of_sitemap_feed_and_llms(): void
    {
        $post = $this->makePost(['title' => 'NOINDEX-POST', 'noindex' => true]);

        $page = $this->get($post->url)->assertOk()->getContent();
        $this->assertStringContainsString('<meta name="robots" content="noindex, follow">', $page);
        foreach (['/sitemap-blog.xml', '/feed.xml', '/llms.txt'] as $url) {
            $this->assertStringNotContainsString('NOINDEX-POST', $this->get($url)->getContent(), $url);
            $this->assertStringNotContainsString($post->slug, $this->get($url)->getContent(), $url);
        }
    }
}
