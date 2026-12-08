<?php

namespace Tests\Feature\Blog;

class PostPageSeoTest extends BlogTestCase
{
    public function test_post_page_has_one_h1_one_canonical_article_og_type_and_valid_json_ld(): void
    {
        $post = $this->makePost([
            'title' => 'A solid title',
            'blog_category_id' => $this->category()->id,
            'tags' => 'seo, email',
            'body' => '<h1>Body h1 must be downgraded</h1><h2>First</h2><p>text</p><h2>First</h2><h3>Deep</h3>',
        ]);

        $html = $this->get($post->url)->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'), 'exactly one <h1>');
        $this->assertSame(1, preg_match_all('#<link rel="canonical"#', $html));
        $this->assertStringContainsString('<link rel="canonical" href="' . $post->url . '">', $html);
        $this->assertStringContainsString('<meta property="og:type" content="article">', $html);
        $this->assertStringContainsString('<meta property="article:section" content="Strategy">', $html);
        $this->assertStringContainsString('<meta property="article:tag" content="Seo">', $html);
        $this->assertStringContainsString('<meta name="twitter:card"', $html);
        $this->assertStringNotContainsString('name="robots"', $html, 'no robots tag on a normal indexable page');
        $this->assertStringContainsString('<html lang="en">', $html);

        $types = $this->types($html);
        $this->assertContains('BlogPosting', $types);
        $this->assertContains('BreadcrumbList', $types);
        $this->assertContains('Organization', $types);
        $this->assertNotContains('FAQPage', $types);

        $article = collect($this->graph($html))->firstWhere('@type', 'BlogPosting');
        $this->assertSame($post->url, $article['mainEntityOfPage']['@id']);
        $this->assertSame(['@id' => url('/') . '/#organization'], $article['publisher']);
        $this->assertArrayHasKey('datePublished', $article);
        $this->assertArrayHasKey('dateModified', $article);

        // TOC ids: stable + unique even for duplicate headings
        $this->assertStringContainsString('id="first"', $html);
        $this->assertStringContainsString('id="first-2"', $html);
        $this->assertStringContainsString('href="#first-2"', $html);
    }

    public function test_faq_schema_appears_only_with_faqs_and_matches_the_visible_text(): void
    {
        $post = $this->makePost(['faqs' => [
            ['question' => 'Does it work?', 'answer' => "Yes, it does.\nReally."],
            ['question' => '', 'answer' => 'orphan answer without a question is dropped'],
        ]]);

        $html = $this->get($post->url)->getContent();
        $this->assertContains('FAQPage', $this->types($html));

        $faq = collect($this->graph($html))->firstWhere('@type', 'FAQPage');
        $this->assertCount(1, $faq['mainEntity']);
        $this->assertSame('Does it work?', $faq['mainEntity'][0]['name']);
        // the question and answer text are visible on the page
        $this->assertStringContainsString('Does it work?', $html);
        $this->assertStringContainsString('Yes, it does.<br />', $html);
        $this->assertStringNotContainsString('orphan answer', $html);
    }

    public function test_json_ld_cannot_be_broken_out_of_with_a_script_closing_tag(): void
    {
        $post = $this->makePost(['title' => 'Evil </script><script>alert(1)</script>', 'excerpt' => 'x </script><b>']);

        $html = $this->get($post->url)->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'application/ld+json'));
        $this->assertStringNotContainsString('</script><script>alert(1)', $html);
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $this->assertStringNotContainsString('<', $m[1], 'every < inside the JSON payload is escaped');
        $this->graph($html); // still parses
    }

    public function test_seo_fields_are_used_and_the_canonical_can_be_overridden(): void
    {
        $post = $this->makePost([
            'seo_title' => 'Custom SEO title',
            'meta_description' => 'Custom meta <b>description</b>   with   spaces.',
            'canonical' => 'https://example.org/original',
        ]);

        $html = $this->get($post->url)->getContent();
        $this->assertStringContainsString('<title>Custom SEO title</title>', $html);
        $this->assertStringContainsString('<meta name="description" content="Custom meta description with spaces.">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="https://example.org/original">', $html);
    }

    public function test_title_falls_back_to_title_pipe_brand_and_description_to_the_excerpt(): void
    {
        $post = $this->makePost(['title' => 'Short one', 'excerpt' => '<p>The   excerpt</p>']);

        $html = $this->get($post->url)->getContent();
        $this->assertStringContainsString('<title>Short one | ' . cms('site.name') . '</title>', $html);
        $this->assertStringContainsString('<meta name="description" content="The excerpt">', $html);
    }

    public function test_featured_image_is_a_real_eager_img_with_alt_and_size_while_body_images_are_lazy(): void
    {
        $post = $this->makePost([
            'image' => '/img/b1.svg', 'image_alt' => 'A descriptive alt', 'image_width' => 900, 'image_height' => 600,
            'body' => '<p>x</p><img src="/img/b2.svg" alt="Body alt">',
        ]);

        $html = $this->get($post->url)->getContent();
        $this->assertMatchesRegularExpression('#<img src="[^"]*b1\.svg" alt="A descriptive alt" width="900" height="600" fetchpriority="high" decoding="async">#', $html);
        $this->assertDoesNotMatchRegularExpression('#<img[^>]*b1\.svg[^>]*loading="lazy"#', $html);
        $this->assertMatchesRegularExpression('#<img[^>]*b2\.svg[^>]*loading="lazy"[^>]*>#', $html);
        $this->assertMatchesRegularExpression('#<img[^>]*b2\.svg[^>]*width="\d+"[^>]*height="\d+"#', $html);
    }

    public function test_page_links_to_related_posts_services_author_and_cta(): void
    {
        $cat = $this->category();
        $main = $this->makePost(['blog_category_id' => $cat->id]);
        $rel = $this->makePost(['title' => 'RELATED-ONE', 'blog_category_id' => $cat->id]);
        \App\Models\Service::create(['title' => 'SVC-ONE', 'slug' => 'svc-one', 'summary' => 's', 'is_active' => true]);

        $html = $this->get($main->url)->getContent();
        $this->assertStringContainsString('RELATED-ONE', $html);
        $this->assertStringContainsString('/services/svc-one', $html);
        $this->assertStringContainsString($main->writer->url, $html);
        $this->assertStringContainsString(href(cms('resources.cta_url')), $html);
        $this->assertStringContainsString('aria-label="Breadcrumb"', $html);
    }
}
