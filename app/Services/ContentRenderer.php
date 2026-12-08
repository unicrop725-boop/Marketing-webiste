<?php

namespace App\Services;

use App\Models\Post;
use App\Support\ImageMeta;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Str;

/**
 * Turns a stored post body into render-ready HTML:
 * sanitise again (belt and braces) → stable unique ids on H2/H3 → table of contents →
 * body images lazy/async with alt + width/height.
 */
class ContentRenderer
{
    public function __construct(private HtmlSanitizer $sanitizer)
    {
    }

    /** Cached per post version (updated_at), so the DOM work runs once per edit. */
    public function forPost(Post $post): array
    {
        $key = 'render:' . $post->id . ':' . optional($post->updated_at)->timestamp . ':' . md5((string) $post->body);

        return BlogCache::remember($key, 3600, fn () => $this->render((string) $post->body));
    }

    /**
     * @return array{html:string,toc:array<int,array{id:string,text:string,level:int}>,missing_alt:int}
     */
    public function render(string $html): array
    {
        $clean = $this->sanitizer->clean($html);
        if ($clean === '') {
            return ['html' => '', 'toc' => [], 'missing_alt' => 0];
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $clean . '</body></html>',
            LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xp = new DOMXPath($dom);
        $toc = [];
        $used = [];
        $reserved = ['toc', 'main', 'nav', 'content', 'faq', 'top'];

        /** @var DOMElement $h */
        foreach ($xp->query('//h2 | //h3') as $h) {
            $text = trim(preg_replace('/\s+/u', ' ', $h->textContent));
            if ($text === '') {
                continue;
            }
            $base = Str::slug($text) ?: 'section';
            if (in_array($base, $reserved, true)) {
                $base .= '-section';
            }
            $id = $base;
            for ($i = 2; isset($used[$id]); $i++) {
                $id = $base . '-' . $i;
            }
            $used[$id] = true;
            $h->setAttribute('id', $id);
            $toc[] = ['id' => $id, 'text' => $text, 'level' => (int) substr($h->nodeName, 1)];
        }

        $missingAlt = 0;
        /** @var DOMElement $img */
        foreach ($xp->query('//img') as $img) {
            $img->setAttribute('loading', 'lazy');
            $img->setAttribute('decoding', 'async');
            if (! $img->hasAttribute('alt')) {
                $img->setAttribute('alt', '');
            }
            if (trim($img->getAttribute('alt')) === '') {
                $missingAlt++;
            }
            if (! $img->hasAttribute('width') || ! $img->hasAttribute('height')) {
                if ($dim = ImageMeta::dimensions($img->getAttribute('src'))) {
                    $img->setAttribute('width', (string) $dim[0]);
                    $img->setAttribute('height', (string) $dim[1]);
                }
            }
        }

        $body = $dom->getElementsByTagName('body')->item(0);
        $out = '';
        foreach (iterator_to_array($body->childNodes) as $child) {
            $out .= $dom->saveHTML($child);
        }

        return ['html' => trim($out), 'toc' => $toc, 'missing_alt' => $missingAlt];
    }
}
