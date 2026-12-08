<?php

namespace App\Services;

/** Everything the layout needs to render <head> SEO. Built only by App\Services\Seo. */
final class SeoData
{
    /**
     * @param array<int,array{0:string,1:string}> $meta extra <meta property="…" content="…"> pairs (article:*, og:image:width…)
     * @param array<int,array<string,mixed>> $graph JSON-LD @graph nodes
     */
    public function __construct(
        public string $title,
        public string $description,
        public string $canonical,
        public ?string $robots = null,
        public ?string $image = null,
        public ?int $imageWidth = null,
        public ?int $imageHeight = null,
        public ?string $imageAlt = null,
        public string $ogType = 'website',
        public array $meta = [],
        public array $graph = [],
        public ?string $prev = null,
        public ?string $next = null,
        public bool $feed = false,
    ) {
    }

    /** One <script> payload. JSON_HEX_* makes "</script>" (and any <, >, &, ', ") impossible to break out with. */
    public function jsonLd(): ?string
    {
        if (! $this->graph) {
            return null;
        }

        return json_encode(
            ['@context' => 'https://schema.org', '@graph' => array_values($this->graph)],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
    }
}
