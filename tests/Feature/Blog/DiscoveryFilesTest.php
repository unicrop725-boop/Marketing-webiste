<?php

namespace Tests\Feature\Blog;

class DiscoveryFilesTest extends BlogTestCase
{
    public function test_sitemap_index_and_blog_sitemap_are_valid_xml_with_lastmod_and_images(): void
    {
        $cat = $this->category();
        $a = $this->makePost(['title' => 'In sitemap', 'image' => '/img/b1.svg', 'blog_category_id' => $cat->id, 'tags' => 'alpha']);
        $b = $this->makePost(['title' => 'Noindexed', 'noindex' => true]);

        $res = $this->get('/sitemap.xml')->assertOk();
        $this->assertStringStartsWith('application/xml', $res->headers->get('Content-Type'));
        $index = simplexml_load_string($res->getContent());
        $locs = array_map('strval', (array) $index->xpath('//*[local-name()="loc"]'));
        foreach (['sitemap-pages.xml', 'sitemap-blog.xml', 'sitemap-categories.xml', 'sitemap-tags.xml', 'sitemap-authors.xml'] as $file) {
            $this->assertContains(url('/' . $file), $locs, $file);
        }

        $res = $this->get('/sitemap-blog.xml')->assertOk();
        $xml = simplexml_load_string($res->getContent());
        $this->assertNotFalse($xml);
        $xml->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $xml->registerXPathNamespace('i', 'http://www.google.com/schemas/sitemap-image/1.1');
        $urls = array_map('strval', $xml->xpath('//s:url/s:loc'));
        $this->assertContains($a->url, $urls);
        $this->assertNotContains($b->url, $urls, 'noindex posts are excluded');
        $this->assertCount(1, $xml->xpath('//s:url/s:lastmod'));
        $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT/', (string) $xml->xpath('//s:url/s:lastmod')[0]);
        $this->assertStringEndsWith('/img/b1.svg', (string) $xml->xpath('//s:url/i:image/i:loc')[0]);

        // no query-string URLs anywhere
        foreach (['/sitemap-pages.xml', '/sitemap-blog.xml', '/sitemap-categories.xml', '/sitemap-tags.xml', '/sitemap-authors.xml'] as $f) {
            $this->assertStringNotContainsString('?', implode(' ', array_map('strval', simplexml_load_string($this->get($f)->getContent())->xpath('//*[local-name()="loc"]'))), $f);
        }
        $this->assertStringContainsString('/blog/tag/alpha', $this->get('/sitemap-tags.xml')->getContent());
        $this->assertStringContainsString('/blog/category/strategy', $this->get('/sitemap-categories.xml')->getContent());
    }

    public function test_feed_is_valid_rss_with_at_most_30_items_and_escapes_content(): void
    {
        $author = $this->author();
        foreach (range(1, 35) as $i) {
            $this->makePost(['author_id' => $author->id, 'title' => $i === 1 ? 'Tom & Jerry <script> "quotes"' : "Feed post {$i}", 'published_at' => now()->subMinutes($i),
                'body' => '<p>Body &amp; <a href="/blog/x">link</a> ]]> end</p>']);
        }

        $res = $this->get('/feed.xml')->assertOk();
        $this->assertStringStartsWith('application/rss+xml', $res->headers->get('Content-Type'));

        $xml = simplexml_load_string($res->getContent());
        $this->assertNotFalse($xml, 'feed must be well-formed XML');
        $this->assertSame('2.0', (string) $xml['version']);
        $this->assertCount(30, $xml->channel->item);
        $this->assertSame('Tom & Jerry <script> "quotes"', (string) $xml->channel->item[0]->title);
        $this->assertNotEmpty((string) $xml->channel->lastBuildDate);

        $item = $xml->channel->item[0];
        $this->assertSame((string) $item->link, (string) $item->guid);
        $this->assertNotFalse(\DateTime::createFromFormat(DATE_RFC2822, (string) $item->pubDate), 'pubDate is RFC 2822');
        $ns = $xml->channel->children('http://www.w3.org/2005/Atom');
        $this->assertSame('self', (string) $ns->link->attributes()['rel']);
        $content = (string) $item->children('http://purl.org/rss/1.0/modules/content/')->encoded;
        $this->assertStringContainsString('href="' . url('/blog/x') . '"', $content, 'relative links become absolute in the feed');
    }

    public function test_llms_txt_and_robots_txt(): void
    {
        $this->makePost(['title' => 'LLM visible']);

        $llms = $this->get('/llms.txt')->assertOk();
        $this->assertStringStartsWith('text/plain', $llms->headers->get('Content-Type'));
        $this->assertStringStartsWith('# ' . cms('site.name'), $llms->getContent());
        $this->assertStringContainsString('## Guides and articles', $llms->getContent());
        $this->assertStringContainsString('LLM visible', $llms->getContent());

        $robots = $this->get('/robots.txt')->assertOk();
        $this->assertStringStartsWith('text/plain', $robots->headers->get('Content-Type'));
        $body = $robots->getContent();
        $this->assertStringContainsString('Disallow: /admin', $body);
        $this->assertStringContainsString('Disallow: /*?q=', $body);
        $this->assertStringContainsString('Sitemap: ' . url('/sitemap.xml'), $body);
        $this->assertStringNotContainsString('Disallow: /blog', $body, 'the blog itself stays crawlable');
    }

    public function test_caches_are_cleared_when_a_post_is_published_updated_or_unpublished(): void
    {
        $post = $this->makePost(['title' => 'Cache me', 'status' => 'draft']);
        $this->assertStringNotContainsString('Cache me', $this->get('/feed.xml')->getContent());

        $post->update(['status' => 'published']);
        $this->assertStringContainsString('Cache me', $this->get('/feed.xml')->getContent());
        $this->assertStringContainsString('Cache me', $this->get('/llms.txt')->getContent());

        $post->update(['title' => 'Cache renamed']);
        $this->assertStringContainsString('Cache renamed', $this->get('/feed.xml')->getContent());

        $post->update(['status' => 'draft']);
        $this->assertStringNotContainsString('Cache renamed', $this->get('/feed.xml')->getContent());
        $this->assertStringNotContainsString($post->slug, $this->get('/sitemap-blog.xml')->getContent());
    }
}
