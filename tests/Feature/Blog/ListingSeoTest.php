<?php

namespace Tests\Feature\Blog;

class ListingSeoTest extends BlogTestCase
{
    public function test_index_is_indexable_with_self_canonical_and_collection_schema(): void
    {
        $this->makePost();
        $html = $this->get('/blog')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<link rel="canonical" href="' . url('/blog') . '">', $html);
        $this->assertStringNotContainsString('name="robots"', $html);
        $this->assertStringContainsString('type="application/rss+xml"', $html);
        $types = $this->types($html);
        $this->assertContains('CollectionPage', $types);
        $this->assertContains('BreadcrumbList', $types);
        $collection = collect($this->graph($html))->firstWhere('@type', 'CollectionPage');
        $this->assertSame('ItemList', $collection['mainEntity']['@type']);
        $this->assertCount(1, $collection['mainEntity']['itemListElement']);
    }

    public function test_search_results_are_noindex_follow_and_canonicalise_to_the_clean_index(): void
    {
        $this->makePost(['title' => 'Searchable thing']);

        $html = $this->get('/blog?q=Searchable')->assertOk()->getContent();
        $this->assertStringContainsString('<meta name="robots" content="noindex, follow">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="' . url('/blog') . '">', $html);
        $this->assertStringContainsString('Searchable thing', $html);

        // any other query variant (sort, filter …) is treated the same way
        $html = $this->get('/blog?sort=oldest')->getContent();
        $this->assertStringContainsString('<meta name="robots" content="noindex, follow">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="' . url('/blog') . '">', $html);
    }

    public function test_page_two_is_indexable_with_its_own_canonical_title_suffix_and_prev_next(): void
    {
        $author = $this->author();
        foreach (range(1, 12) as $i) {
            $this->makePost(['author_id' => $author->id, 'published_at' => now()->subMinutes($i)]);
        }

        $p1 = $this->get('/blog')->getContent();
        $this->assertStringContainsString('<link rel="next" href="' . url('/blog') . '?page=2">', $p1);
        $this->assertStringNotContainsString('rel="prev"', $p1);

        $p2 = $this->get('/blog?page=2')->assertOk()->getContent();
        $this->assertStringContainsString('<link rel="canonical" href="' . url('/blog') . '?page=2">', $p2);
        $this->assertMatchesRegularExpression('#<title>[^<]*Page 2</title>#', $p2);
        $this->assertStringContainsString('<link rel="prev" href="' . url('/blog') . '">', $p2);
        $this->assertStringNotContainsString('rel="next"', $p2);
        $this->assertStringNotContainsString('name="robots"', $p2);

        $this->get('/blog?page=9')->assertNotFound();
        $this->get('/blog?page=1')->assertRedirect(url('/blog'))->assertStatus(301);
    }

    public function test_empty_archives_are_noindex_and_categories_with_posts_are_not(): void
    {
        $empty = $this->category('Empty cat');
        $full = $this->category('Full cat');
        $this->makePost(['blog_category_id' => $full->id]);

        $html = $this->get('/blog/category/empty-cat')->assertOk()->getContent();
        $this->assertStringContainsString('<meta name="robots" content="noindex, follow">', $html);
        $this->assertSame(1, substr_count($html, '<h1'));

        $html = $this->get('/blog/category/full-cat')->assertOk()->getContent();
        $this->assertStringNotContainsString('name="robots"', $html);
        $this->assertStringContainsString('<link rel="canonical" href="' . url('/blog/category/full-cat') . '">', $html);
        $this->assertStringNotContainsString('<a class="post-card"', $this->get('/blog/category/empty-cat')->getContent());
    }

    public function test_tag_and_author_archives(): void
    {
        $author = $this->author(['name' => 'Jane Writer', 'slug' => 'jane-writer', 'bio' => 'Bio text']);
        $this->makePost(['author_id' => $author->id, 'tags' => 'growth-tips']);

        $tag = $this->get('/blog/tag/growth-tips')->assertOk()->getContent();
        $this->assertContains('CollectionPage', $this->types($tag));
        $this->assertSame(1, substr_count($tag, '<h1'));

        $page = $this->get('/authors/jane-writer')->assertOk()->getContent();
        $this->assertContains('ProfilePage', $this->types($page));
        $this->assertContains('BreadcrumbList', $this->types($page));
        $this->assertStringContainsString('Jane Writer', $page);
    }

    public function test_other_public_pages_use_the_central_seo_service_too(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertContains('WebSite', $this->types($html));
        $this->assertContains('Organization', $this->types($html));
        $this->assertSame(1, preg_match_all('#<link rel="canonical"#', $html));
        $this->assertStringNotContainsString('rel="alternate" type="application/rss+xml"', $html, 'the RSS link is for blog pages');
    }
}
