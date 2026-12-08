<?php

namespace Tests\Feature\Blog;

class SlugRedirectTest extends BlogTestCase
{
    public function test_changing_a_post_slug_creates_a_working_301_and_chains_collapse(): void
    {
        $post = $this->makePost(['slug' => 'old-slug']);

        $post->update(['slug' => 'new-slug']);
        $this->get('/blog/old-slug')->assertStatus(301)->assertRedirect(url('/blog/new-slug'));
        $this->get('/blog/new-slug')->assertOk();

        // a second rename: the first old URL goes straight to the final one (no chain)
        $post->update(['slug' => 'newest-slug']);
        $this->get('/blog/old-slug')->assertStatus(301)->assertRedirect(url('/blog/newest-slug'));
        $this->get('/blog/new-slug')->assertStatus(301)->assertRedirect(url('/blog/newest-slug'));

        // going back to an earlier slug removes the redirect that would loop
        $post->update(['slug' => 'old-slug']);
        $this->get('/blog/old-slug')->assertOk();
    }

    public function test_category_and_author_slug_changes_redirect_too(): void
    {
        $cat = $this->category('Growth');
        $author = $this->author(['slug' => 'old-author']);
        $this->makePost(['blog_category_id' => $cat->id, 'author_id' => $author->id]);

        $cat->update(['slug' => 'growth-hacks']);
        $this->get('/blog/category/growth')->assertStatus(301)->assertRedirect(url('/blog/category/growth-hacks'));

        $author->update(['slug' => 'new-author']);
        $this->get('/authors/old-author')->assertStatus(301)->assertRedirect(url('/authors/new-author'));
    }

    public function test_duplicate_url_variants_301_to_the_single_canonical_url(): void
    {
        $cat = $this->category('Growth');
        $post = $this->makePost(['slug' => 'canon-post', 'blog_category_id' => $cat->id]);

        // the test client strips trailing slashes, so exercise the middleware with a raw request
        $res = app(\App\Http\Middleware\CanonicalPath::class)->handle(
            \Illuminate\Http\Request::create('/blog/canon-post/?page=2'),
            fn () => response('should not be reached')
        );
        $this->assertSame(301, $res->getStatusCode());
        $this->assertSame('/blog/canon-post?page=2', $res->headers->get('Location') === null ? null : preg_replace('#^https?://[^/]+#', '', $res->headers->get('Location')));
        $this->get('/blog/Canon-Post')->assertStatus(301)->assertRedirect(url('/blog/canon-post'));
        $this->get('/blogs/canon-post')->assertStatus(301)->assertRedirect(url('/blog/canon-post'));
        $this->get('/blogs')->assertStatus(301)->assertRedirect(url('/blog'));
        $this->get('/blog//canon-post')->assertStatus(301)->assertRedirect(url('/blog/canon-post'));
        $this->get('/blog/Category/GROWTH')->assertStatus(301)->assertRedirect(url('/blog/category/growth'));
        $this->get('/blog?cat=Growth')->assertStatus(301)->assertRedirect(url('/blog/category/growth'));
        $this->get('/resources/canon-post')->assertStatus(301)->assertRedirect(url('/blog/canon-post'));
        $this->get('/blog/canon-post?utm_source=x')->assertOk();

        $this->get('/blog/never-existed')->assertNotFound();
    }
}
