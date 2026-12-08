<?php

namespace App\Services;

use App\Models\BlogCategory;
use App\Models\ContentAuthor;
use App\Models\MenuItem;
use App\Models\Post;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * THE one place that decides <title>, description, canonical, robots, social image and JSON-LD.
 * Controllers call one method per page type; layouts/site.blade.php only renders the result.
 * Brand, logo, phone, e-mail, social links all come from the CMS settings — nothing is hardcoded.
 */
class Seo
{
    private ?array $org = null;

    /* ═══════════ site-wide pieces ═══════════ */

    public function brand(): string
    {
        return (string) cms('site.name');
    }

    public function locale(): string
    {
        return str_replace('_', '-', app()->getLocale());
    }

    private function root(): string
    {
        return rtrim(url('/'), '/');
    }

    public function orgId(): string
    {
        return $this->root() . '/#organization';
    }

    /** Organization node (same @id on every page so crawlers merge it). */
    public function organization(): array
    {
        if ($this->org !== null) {
            return $this->org;
        }

        $org = ['@type' => 'Organization', '@id' => $this->orgId(), 'name' => $this->brand(), 'url' => $this->root() . '/'];

        if ($logo = $this->abs(img(cms('site.logo')))) {
            $org['logo'] = ['@type' => 'ImageObject', 'url' => $logo];
        }

        try {
            $same = MenuItem::where('location', 'social')->where('is_active', true)->pluck('url')
                // https only, and a real profile path (placeholders like "https://t.me/" are not profiles)
                ->filter(fn ($u) => str_starts_with((string) $u, 'https://') && strlen(trim((string) parse_url($u, PHP_URL_PATH), '/')) > 0)
                ->values()->all();
        } catch (\Throwable $e) {
            $same = [];
        }
        if ($same) {
            $org['sameAs'] = $same;
        }

        $point = array_filter([
            '@type' => 'ContactPoint',
            'contactType' => 'customer support',
            'telephone' => trim((string) cms('contact.phone')) ?: null,
            'email' => trim((string) cms('contact.email')) ?: null,
        ]);
        if (count($point) > 2) {
            $org['contactPoint'] = $point;
        }
        if ($address = trim((string) cms('contact.address'))) {
            $org['address'] = $address;
        }

        return $this->org = $org;
    }

    private function defaultImage(): ?string
    {
        return $this->abs(img(cms('site.og_image'))) ?: $this->abs(img(cms('site.logo')));
    }

    /* ═══════════ generic pages (home, services, contact…) ═══════════ */

    /** @param array{title?:?string,description?:?string,image?:?string,crumb?:?string} $meta */
    public function page(array $meta, bool $home = false): SeoData
    {
        $request = request();
        $title = ($meta['title'] ?? null) ?: ($this->brand() . ' — ' . cms('site.tagline'));
        $desc = $this->clean(($meta['description'] ?? null) ?: cms('home.meta_description'), 160);
        $canonical = $this->root() . ($request->path() === '/' ? '/' : '/' . trim($request->path(), '/'));
        $image = $this->abs($meta['image'] ?? null) ?: $this->defaultImage();

        $graph = [$this->organization()];
        if ($home) {
            $graph[] = [
                '@type' => 'WebSite', '@id' => $this->root() . '/#website', 'url' => $this->root() . '/',
                'name' => $this->brand(), 'inLanguage' => $this->locale(), 'publisher' => ['@id' => $this->orgId()],
            ];
            $crumbs = [['Home', $this->root() . '/']];
        } else {
            $crumbs = [['Home', $this->root() . '/'], [($meta['crumb'] ?? null) ?: Str::before($title, ' — '), $canonical]];
        }
        $graph[] = $this->breadcrumbs($crumbs, $canonical);

        return new SeoData($title, $desc, $canonical, null, $image, null, null, null, 'website', [], $graph);
    }

    /* ═══════════ blog: index / category / tag / author ═══════════ */

    public function blogIndex(LengthAwarePaginator $posts): SeoData
    {
        return $this->listing($posts, [
            'base' => route('blog'),
            'title' => (string) cms('resources.meta_title') ?: ('Blog | ' . $this->brand()),
            'description' => (string) cms('resources.meta_description'),
            'name' => (string) cms('resources.crumb', 'Insights'),
            'crumbs' => [],
        ]);
    }

    public function category(BlogCategory $category, LengthAwarePaginator $posts): SeoData
    {
        $title = $category->seo_title ?: ($category->name . ' | ' . $this->brand());
        $desc = $category->meta_description ?: ($category->description ?: ('Articles about ' . $category->name . ' from ' . $this->brand() . '.'));

        return $this->listing($posts, [
            'base' => $category->url, 'title' => $title, 'description' => $desc, 'name' => $category->name,
            'crumbs' => [[$category->name, $category->url]],
            'noindex' => (bool) $category->noindex,
            'canonical' => $category->canonical ?: null,
            'image' => $category->og_image_path ? img($category->og_image_path) : null,
        ]);
    }

    public function tag(string $tag, LengthAwarePaginator $posts): SeoData
    {
        $label = Post::tagLabel($tag);
        $url = route('blog.tag', $tag);

        return $this->listing($posts, [
            'base' => $url,
            'title' => $label . ' articles | ' . $this->brand(),
            'description' => 'Articles tagged ' . $label . ' from ' . $this->brand() . '.',
            'name' => $label, 'crumbs' => [[$label, $url]],
        ]);
    }

    public function author(ContentAuthor $author, LengthAwarePaginator $posts): SeoData
    {
        $seo = $this->listing($posts, [
            'base' => $author->url,
            'title' => $author->name . ' | ' . $this->brand(),
            'description' => $author->bio ?: ('Articles by ' . $author->name . ' on ' . $this->brand() . '.'),
            'name' => $author->name,
            'crumbs' => [[$author->name, $author->url]],
            'no_blog_crumb' => true,
        ]);

        // replace the CollectionPage with a ProfilePage about the author
        $person = array_filter([
            '@type' => $author->schema_type === 'Organization' ? 'Organization' : 'Person',
            '@id' => $author->url . '#' . ($author->schema_type === 'Organization' ? 'organization' : 'person'),
            'name' => $author->name,
            'url' => $author->url,
            'description' => $author->bio ?: null,
            'jobTitle' => ($author->schema_type !== 'Organization' && $author->credentials) ? $author->credentials : null,
        ]);
        $seo->graph = array_values(array_filter($seo->graph, fn ($n) => ($n['@type'] ?? '') !== 'CollectionPage'));
        $seo->graph[] = [
            '@type' => 'ProfilePage', '@id' => $seo->canonical . '#profile', 'url' => $seo->canonical,
            'name' => $author->name, 'inLanguage' => $this->locale(), 'mainEntity' => $person,
            'isPartOf' => ['@id' => $this->root() . '/#website'],
        ];

        return $seo;
    }

    /**
     * Shared rules for every paginated archive:
     *  - ?q= and any other query variant (sort, filter…) → noindex,follow, canonical = clean base URL
     *  - ?page=N (N>1) → indexable, self-referencing canonical incl. ?page=N, "Page N" title suffix, prev/next
     *  - an empty archive → noindex,follow
     */
    private function listing(LengthAwarePaginator $posts, array $o): SeoData
    {
        $request = request();
        $base = $o['base'];
        $page = $posts->currentPage();

        $variant = collect($request->query())->except('page')->isNotEmpty();
        $noindex = $variant || $posts->total() === 0 || ! empty($o['noindex']);

        $canonical = $o['canonical'] ?? $base;
        if (empty($o['canonical']) && $page > 1 && ! $variant) {
            $canonical = $base . '?page=' . $page;
        }

        $title = $o['title'];
        if ($page > 1) {
            $title .= ' | Page ' . $page;
        }

        $crumbs = [['Home', $this->root() . '/']];
        if (empty($o['no_blog_crumb'])) {
            $crumbs[] = [(string) cms('resources.crumb', 'Insights'), route('blog')];
        }
        foreach ($o['crumbs'] as $c) {
            $crumbs[] = $c;
        }

        $items = [];
        foreach (array_values($posts->items()) as $i => $p) {
            $items[] = ['@type' => 'ListItem', 'position' => ($posts->firstItem() ?? 1) + $i, 'url' => $p->url, 'name' => $p->title];
        }

        $graph = [
            $this->organization(),
            [
                '@type' => 'CollectionPage', '@id' => $canonical . '#collection', 'url' => $canonical,
                'name' => $o['name'], 'inLanguage' => $this->locale(),
                'isPartOf' => ['@id' => $this->root() . '/#website'],
                'mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => count($items), 'itemListElement' => $items],
            ],
            $this->breadcrumbs($crumbs, $canonical),
        ];

        $prev = $next = null;
        if (! $variant) {
            if ($page > 1) {
                $prev = $page === 2 ? $base : $base . '?page=' . ($page - 1);
            }
            if ($posts->hasMorePages()) {
                $next = $base . '?page=' . ($page + 1);
            }
        }

        return new SeoData(
            $title, $this->clean($o['description'], 160), $canonical, $noindex ? 'noindex, follow' : null,
            $this->abs($o['image'] ?? null) ?: $this->defaultImage(), null, null, null, 'website', [], $graph, $prev, $next, true
        );
    }

    /* ═══════════ blog: single post ═══════════ */

    public function post(Post $post, bool $preview = false): SeoData
    {
        $brand = $this->brand();
        $title = trim((string) $post->seo_title);
        if ($title === '') {
            $title = $post->title . ' | ' . $brand;
            if (mb_strlen($title) > 60) {
                $title = $post->title; // keep the title tag short where possible
            }
        }

        $desc = trim((string) $post->meta_description) !== ''
            ? $this->clean($post->meta_description)
            : $this->clean($post->excerpt ?: $post->body_text, 160);

        $url = $post->url;
        $canonical = $post->canonical ?: $url;

        $imgPath = $post->og_image_path ?: $post->image;
        $image = $this->abs(img($imgPath));
        $dim = $post->og_image_path ? \App\Support\ImageMeta::dimensions($post->og_image_path) : ($post->image_width ? [$post->image_width, $post->image_height] : \App\Support\ImageMeta::dimensions($post->image));
        $image = $image ?: $this->defaultImage();

        $robots = ($preview || $post->noindex) ? ($preview ? 'noindex, nofollow' : 'noindex, follow') : null;

        $published = $post->published_at ?: $post->created_at;
        $modified = $post->updated_at && $post->updated_at->gt($published) ? $post->updated_at : $published;
        $writer = $post->writer;
        $category = $post->blogCategory;
        $tags = (array) $post->tags;

        $meta = [
            ['article:published_time', $published->toIso8601String()],
            ['article:modified_time', $modified->toIso8601String()],
        ];
        if ($writer) {
            $meta[] = ['article:author', $writer->url];
        }
        if ($category) {
            $meta[] = ['article:section', $category->name];
        }
        foreach ($tags as $t) {
            $meta[] = ['article:tag', Post::tagLabel($t)];
        }

        $graph = [$this->organization()];

        $article = [
            '@type' => 'BlogPosting', '@id' => $canonical . '#article',
            'headline' => Str::limit($post->title, 110, ''),
            'description' => $desc,
            'datePublished' => $published->toIso8601String(),
            'dateModified' => $modified->toIso8601String(),
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonical],
            'url' => $canonical,
            'inLanguage' => $this->locale(),
            'wordCount' => $post->word_count,
            'publisher' => ['@id' => $this->orgId()],
        ];
        if ($image) {
            $article['image'] = [$image];
        }
        if ($writer) {
            $article['author'] = array_filter([
                '@type' => $writer->schema_type === 'Organization' ? 'Organization' : 'Person',
                'name' => $writer->name, 'url' => $writer->url,
            ]);
        }
        if ($category) {
            $article['articleSection'] = $category->name;
        }
        if ($tags) {
            $article['keywords'] = implode(', ', array_map([Post::class, 'tagLabel'], $tags));
        }
        $graph[] = $article;

        $faqs = $this->visibleFaqs($post);
        if ($faqs) {
            $graph[] = [
                '@type' => 'FAQPage', '@id' => $canonical . '#faq',
                'mainEntity' => array_map(fn ($f) => [
                    '@type' => 'Question', 'name' => $f['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['answer']],
                ], $faqs),
            ];
        }

        $graph[] = $this->breadcrumbs([
            ['Home', $this->root() . '/'],
            [(string) cms('resources.crumb', 'Insights'), route('blog')],
            [$post->title, $url],
        ], $canonical);

        $seo = new SeoData($title, $desc, $canonical, $robots, $image, $dim[0] ?? null, $dim[1] ?? null,
            $post->image_alt ?: $post->title, 'article', $meta, $graph, null, null, true);

        return $seo;
    }

    /** FAQs exactly as they are shown on the page (plain text, both parts filled in). */
    public function visibleFaqs(Post $post): array
    {
        return collect((array) $post->faqs)
            ->map(fn ($f) => ['question' => trim((string) ($f['question'] ?? '')), 'answer' => trim((string) ($f['answer'] ?? ''))])
            ->filter(fn ($f) => $f['question'] !== '' && $f['answer'] !== '')
            ->values()->all();
    }

    /* ═══════════ helpers ═══════════ */

    /** @param array<int,array{0:string,1:string}> $crumbs [name, url] */
    private function breadcrumbs(array $crumbs, string $id): array
    {
        return [
            '@type' => 'BreadcrumbList', '@id' => $id . '#breadcrumb',
            'itemListElement' => collect($crumbs)->values()->map(fn ($c, $i) => [
                '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1],
            ])->all(),
        ];
    }

    /** Strip tags, collapse whitespace, optionally trim to ~$limit chars on a word boundary. */
    public function clean(?string $text, ?int $limit = null): string
    {
        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text));

        return $limit ? Str::limit($text, $limit, '…', true) : $text;
    }

    /** Absolute URL for a stored/relative image URL. */
    public function abs(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }
        if (str_starts_with($url, '//')) {
            return 'https:' . $url;
        }

        return $this->root() . '/' . ltrim($url, '/');
    }
}
