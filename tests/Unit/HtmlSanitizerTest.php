<?php

namespace Tests\Unit;

use App\Services\ContentRenderer;
use App\Services\HtmlSanitizer;
use Tests\TestCase;

class HtmlSanitizerTest extends TestCase
{
    private function clean(?string $html): string
    {
        return (new HtmlSanitizer(['example.test']))->clean((string) $html);
    }

    public function test_hostile_html_is_neutralised(): void
    {
        $out = $this->clean(
            '<p onclick="x()">Hi</p><script>alert(1)</script><img src="/ok.webp" alt="a" onerror="alert(1)">' .
            '<a href="javascript:alert(1)">js</a><a href="  JaVa&#x09;Script:alert(1)">js2</a><a href="data:text/html,<script>1</script>">d</a>' .
            '<iframe src="https://evil.test"></iframe><form action="/x"><input name="a"></form><style>p{color:red}</style>' .
            '<svg onload="alert(1)"><script>1</script></svg><object data="x"></object><!-- secret comment -->' .
            '<a href="//evil.test">proto</a><a href="/\\evil.test">slash</a><img src="javascript:alert(1)"><img src="http://insecure.test/a.png">'
        );

        foreach (['<script', 'onerror', 'onclick', 'onload', 'javascript:', 'data:', '<iframe', '<form', '<input', '<style', '<svg', '<object', 'secret comment', '//evil.test', 'insecure.test'] as $bad) {
            $this->assertStringNotContainsStringIgnoringCase($bad, $out, "should have removed: {$bad}");
        }
        $this->assertStringContainsString('<p>Hi</p>', $out);
        $this->assertStringContainsString('<img src="/ok.webp" alt="a">', $out);
        $this->assertStringContainsString('js', $out, 'link text is kept even when the href is dropped');
    }

    public function test_allowed_tags_and_safe_links_are_kept(): void
    {
        $html = '<h2>T</h2><h3>S</h3><h4>X</h4><p><strong>b</strong><em>i</em><u>u</u><s>s</s><sub>2</sub><sup>3</sup><br><span>sp</span></p>' .
            '<ul><li>a</li></ul><ol start="2"><li>b</li></ol><blockquote>q</blockquote><hr>' .
            '<figure><img src="https://cdn.test/a.jpg" alt="x" width="10" height="5"><figcaption>cap</figcaption></figure>' .
            '<table><thead><tr><th scope="col">h</th></tr></thead><tbody><tr><td colspan="2">c</td></tr></tbody></table>' .
            '<a href="/internal">i</a><a href="#top">h</a><a href="mailto:a@b.test">m</a><a href="tel:+123">t</a><a href="https://example.test/x">own</a>';

        $out = $this->clean((string) $html);
        foreach (['<h2>', '<h3>', '<h4>', '<strong>', '<em>', '<u>', '<s>', '<sub>', '<sup>', '<br>', '<span>', '<ul>', '<ol start="2">', '<blockquote>', '<hr>', '<figure>', '<figcaption>', '<table>', '<thead>', '<tbody>', '<th scope="col">', '<td colspan="2">'] as $tag) {
            $this->assertStringContainsString($tag, $out, $tag);
        }
        foreach (['href="/internal"', 'href="#top"', 'href="mailto:a@b.test"', 'href="tel:+123"', 'src="https://cdn.test/a.jpg"'] as $keep) {
            $this->assertStringContainsString($keep, $out, $keep);
        }
        $this->assertStringContainsString('<a href="https://example.test/x">own</a>', $out, 'own-host links are not forced into a new tab');
    }

    public function test_external_links_open_in_a_new_tab_without_nofollow_and_h1_is_downgraded(): void
    {
        $out = $this->clean('<h1>Body title</h1><a href="https://other.test/page" rel="nofollow" target="_self">x</a><b>bold</b><i>it</i>');

        $this->assertStringContainsString('<a href="https://other.test/page" target="_blank" rel="noopener noreferrer">x</a>', $out);
        $this->assertStringNotContainsString('nofollow', $out);
        $this->assertStringNotContainsString('<h1', $out);
        $this->assertStringContainsString('<h2>Body title</h2>', $out);
        $this->assertStringContainsString('<strong>bold</strong><em>it</em>', $out);
    }

    public function test_unicode_survives_and_empty_input_is_safe(): void
    {
        $this->assertSame('<p>Móvana — café 😀</p>', $this->clean('<p>Móvana — café 😀</p>'));
        $this->assertSame('', $this->clean(''));
        $this->assertSame('', $this->clean(null));
    }

    public function test_renderer_sanitises_again_and_adds_lazy_loading_dimensions_and_unique_ids(): void
    {
        $r = app(ContentRenderer::class)->render('<h2>Same</h2><h2>Same</h2><h3>Same</h3><script>1</script><img src="/img/b1.svg"><img src="https://x.test/p.jpg" alt="ok">');

        $this->assertSame(['same', 'same-2', 'same-3'], array_column($r['toc'], 'id'));
        $this->assertStringNotContainsString('<script', $r['html']);
        $this->assertMatchesRegularExpression('#<img src="/img/b1.svg" loading="lazy" decoding="async" alt="" width="900" height="600">#', $r['html']);
        $this->assertStringContainsString('loading="lazy"', $r['html']);
        $this->assertSame(1, $r['missing_alt']);
    }

    public function test_post_body_is_sanitised_on_save_even_when_written_directly(): void
    {
        $post = new \App\Models\Post();
        $post->body = '<p>ok</p><script>alert(1)</script><img src=x onerror=alert(1)>';

        $this->assertStringNotContainsString('script', $post->body);
        $this->assertStringNotContainsString('onerror', $post->body);
        $this->assertStringContainsString('<p>ok</p>', $post->body);
    }
}
