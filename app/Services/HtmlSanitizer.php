<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Allowlist HTML sanitiser for stored article bodies. Runs on save (Post::setBodyAttribute)
 * AND on render (ContentRenderer), so even rows written by other means are safe.
 *
 *  - unknown tags are unwrapped (text kept); dangerous tags are removed with their content
 *  - every attribute not on the per-tag allowlist is dropped (so no on*, style, class, id…)
 *  - URLs: /relative, #anchor, https, mailto, tel only (images: /relative or https)
 *  - external https links get rel="noopener noreferrer" + target="_blank" (never nofollow)
 *  - H1 is downgraded to H2 (the page title is the only H1)
 */
class HtmlSanitizer
{
    private const ALLOWED = [
        'p', 'h2', 'h3', 'h4', 'strong', 'em', 'u', 's', 'sub', 'sup', 'ul', 'ol', 'li', 'a', 'blockquote',
        'figure', 'figcaption', 'img', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'br', 'hr', 'span',
    ];

    private const ALIASES = [
        'b' => 'strong', 'i' => 'em', 'strike' => 's', 'del' => 's',
        'h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4',
    ];

    /** Removed together with everything inside them. */
    private const DROP = [
        'script', 'style', 'iframe', 'frame', 'frameset', 'form', 'object', 'embed', 'applet', 'link', 'meta',
        'base', 'noscript', 'template', 'svg', 'math', 'video', 'audio', 'canvas', 'button', 'input', 'textarea',
        'select', 'option', 'head', 'title', 'xml', 'portal', 'dialog',
    ];

    private const ATTRS = [
        'a' => ['href', 'title'],
        'img' => ['src', 'alt', 'width', 'height'],
        'td' => ['colspan', 'rowspan'],
        'th' => ['colspan', 'rowspan', 'scope'],
        'ol' => ['start'],
    ];

    /** @var string[] hosts treated as "this site" (their https links open in the same tab) */
    private array $ownHosts;

    public function __construct(?array $ownHosts = null)
    {
        $hosts = $ownHosts ?? [parse_url((string) config('app.url'), PHP_URL_HOST)];
        if ($ownHosts === null && app()->bound('request')) {
            $hosts[] = request()->getHost();
        }
        $this->ownHosts = array_values(array_filter(array_map('strtolower', $hosts)));
    }

    public function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>',
            LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $dom->getElementsByTagName('body')->item(0);
        if (! $body) {
            return '';
        }

        $this->walk($body, $dom);

        $out = '';
        foreach (iterator_to_array($body->childNodes) as $child) {
            $out .= $dom->saveHTML($child);
        }

        return trim($out);
    }

    private function walk(DOMNode $parent, DOMDocument $dom): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node->nodeType === XML_TEXT_NODE) {
                continue;
            }
            if ($node->nodeType !== XML_ELEMENT_NODE) {
                $parent->removeChild($node); // comments, processing instructions, CDATA
                continue;
            }

            /** @var DOMElement $node */
            $name = strtolower($node->localName);

            if (in_array($name, self::DROP, true)) {
                $parent->removeChild($node);
                continue;
            }

            if (isset(self::ALIASES[$name])) {
                $node = $this->rename($node, self::ALIASES[$name], $dom);
                $name = $node->localName;
            }

            if (! in_array($name, self::ALLOWED, true)) {
                $this->walk($node, $dom);
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
                continue;
            }

            $this->cleanAttributes($node, $name);

            if ($name === 'a' && ! $node->hasAttribute('href')) {
                // a link without a safe target is just text
                $this->walk($node, $dom);
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
                continue;
            }
            if ($name === 'img' && ! $node->hasAttribute('src')) {
                $parent->removeChild($node);
                continue;
            }

            if (! in_array($name, ['img', 'br', 'hr'], true)) {
                $this->walk($node, $dom);
            }
        }
    }

    private function rename(DOMElement $node, string $to, DOMDocument $dom): DOMElement
    {
        $new = $dom->createElement($to);
        foreach (iterator_to_array($node->attributes) as $attr) {
            $new->setAttribute($attr->name, $attr->value);
        }
        while ($node->firstChild) {
            $new->appendChild($node->firstChild);
        }
        $node->parentNode->replaceChild($new, $node);

        return $new;
    }

    private function cleanAttributes(DOMElement $node, string $name): void
    {
        $allowed = self::ATTRS[$name] ?? [];
        foreach (iterator_to_array($node->attributes) as $attr) {
            if (! in_array(strtolower($attr->name), $allowed, true)) {
                $node->removeAttribute($attr->name);
            }
        }

        if ($name === 'a') {
            $href = $this->safeUrl($node->getAttribute('href'), true);
            if ($href === null) {
                $node->removeAttribute('href');
            } else {
                $node->setAttribute('href', $href);
                if ($this->isExternal($href)) {
                    $node->setAttribute('target', '_blank');
                    $node->setAttribute('rel', 'noopener noreferrer');
                }
            }
        }

        if ($name === 'img') {
            $src = $this->safeUrl($node->getAttribute('src'), false);
            if ($src === null) {
                $node->removeAttribute('src');
            } else {
                $node->setAttribute('src', $src);
            }
            foreach (['width', 'height'] as $dim) {
                if ($node->hasAttribute($dim) && ! preg_match('/^\d{1,5}$/', $node->getAttribute($dim))) {
                    $node->removeAttribute($dim);
                }
            }
        }

        foreach (['colspan', 'rowspan', 'start'] as $num) {
            if ($node->hasAttribute($num) && ! preg_match('/^\d{1,3}$/', $node->getAttribute($num))) {
                $node->removeAttribute($num);
            }
        }
        if ($node->hasAttribute('scope') && ! in_array($node->getAttribute('scope'), ['row', 'col', 'rowgroup', 'colgroup'], true)) {
            $node->removeAttribute('scope');
        }
    }

    /** Returns the cleaned URL or null when it is not allowed. */
    public function safeUrl(string $url, bool $allowContactSchemes): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        // browsers ignore whitespace/control characters inside the scheme ("java\tscript:")
        $probe = preg_replace('/[\x00-\x20\x7f]+/', '', $url);

        if (str_starts_with($probe, '#')) {
            return $allowContactSchemes ? $url : null;
        }
        if (str_starts_with($probe, '/')) {
            // "//host" and "/\host" are protocol-relative in browsers
            return preg_match('#^/[/\\\\]#', $probe) ? null : $url;
        }
        if (preg_match('#^https://[^\s/]+#i', $probe)) {
            return $url;
        }
        if ($allowContactSchemes && preg_match('/^(mailto|tel):/i', $probe)) {
            return $url;
        }

        return null;
    }

    private function isExternal(string $href): bool
    {
        if (! preg_match('#^https://#i', $href)) {
            return false;
        }
        $host = strtolower((string) parse_url($href, PHP_URL_HOST));

        return $host !== '' && ! in_array($host, $this->ownHosts, true);
    }
}
