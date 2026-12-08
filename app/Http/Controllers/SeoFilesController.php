<?php

namespace App\Http\Controllers;

use App\Models\BlogCategory;
use App\Models\ContentAuthor;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Services\BlogCache;
use App\Services\ContentRenderer;
use App\Services\Seo;
use Closure;
use Illuminate\Support\Collection;
use XMLWriter;

/**
 * sitemap.xml (index) + child sitemaps, feed.xml (RSS), llms.txt and robots.txt.
 * Every blog URL listed here comes from Post::indexable() — the same "published" rule as the pages.
 */
class SeoFilesController extends Controller
{
    private const SITEMAP_LIMIT = 50000;
    private const NS_IMAGE = 'http://www.google.com/schemas/sitemap-image/1.1';

    public function __construct(private Seo $seo)
    {
    }

    /* ═══════════ sitemaps ═══════════ */

    public function index()
    {
        return $this->xml('index', function () {
            $maps = [[route('sitemap.pages'), null]];

            $total = $this->sitemapPosts()->count();
            $pages = max(1, (int) ceil($total / self::SITEMAP_LIMIT));
            for ($i = 1; $i <= $pages && $total > 0; $i++) {
                $maps[] = [$i === 1 ? route('sitemap.blog') : route('sitemap.blog.page', $i), $this->lastmod($this->sitemapPosts())];
            }
            if ($this->categoryRows()->isNotEmpty()) {
                $maps[] = [route('sitemap.categories'), $this->categoryRows()->max('lastmod')];
            }
            if ($this->tagRows()->isNotEmpty()) {
                $maps[] = [route('sitemap.tags'), $this->tagRows()->max('lastmod')];
            }
            if ($this->authorRows()->isNotEmpty()) {
                $maps[] = [route('sitemap.authors'), $this->authorRows()->max('lastmod')];
            }

            $w = $this->writer();
            $w->startElement('sitemapindex');
            $w->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
            foreach ($maps as [$loc, $mod]) {
                $w->startElement('sitemap');
                $w->writeElement('loc', $loc);
                if ($mod) {
                    $w->writeElement('lastmod', $mod);
                }
                $w->endElement();
            }

            return $this->finish($w);
        });
    }

    public function pages()
    {
        return $this->xml('pages', function () {
            $urls = [];
            foreach (['home' => '/', 'works' => null, 'services' => null, 'projects' => null, 'studio' => null, 'pricing' => null, 'blog' => null, 'help' => null, 'contact' => null] as $name => $_) {
                $urls[] = [route($name), null];
            }
            foreach (Service::where('is_active', true)->orderBy('sort')->get(['slug', 'updated_at']) as $s) {
                $urls[] = [route('service', $s->slug), optional($s->updated_at)->toAtomString()];
            }
            foreach (Project::where('is_active', true)->orderBy('sort')->get(['slug', 'updated_at']) as $p) {
                $urls[] = [route('project', $p->slug), optional($p->updated_at)->toAtomString()];
            }
            foreach (Page::where('is_active', true)->get(['slug', 'updated_at']) as $p) {
                $urls[] = [route('page', $p->slug), optional($p->updated_at)->toAtomString()];
            }

            $w = $this->urlset();
            foreach ($urls as [$loc, $mod]) {
                $this->url($w, $loc, $mod);
            }

            return $this->finish($w);
        });
    }

    public function blog(int $page = 1)
    {
        abort_if($page < 1, 404);

        return $this->xml('blog:' . $page, function () use ($page) {
            $posts = $this->sitemapPosts()->with('blogCategory')
                ->orderBy('posts.id')->skip(($page - 1) * self::SITEMAP_LIMIT)->take(self::SITEMAP_LIMIT)->get();
            abort_if($posts->isEmpty() && $page > 1, 404);

            $w = $this->urlset(true);
            foreach ($posts as $post) {
                $img = $post->og_image_path ?: $post->image;
                $this->url($w, $post->url, $this->modified($post), $this->seo->abs(img($img)));
            }

            return $this->finish($w);
        });
    }

    public function categories()
    {
        return $this->simple('categories', $this->categoryRows());
    }

    public function tags()
    {
        return $this->simple('tags', $this->tagRows());
    }

    public function authors()
    {
        return $this->simple('authors', $this->authorRows());
    }

    private function simple(string $key, Collection $rows)
    {
        abort_if($rows->isEmpty(), 404);

        return $this->xml($key, function () use ($rows) {
            $w = $this->urlset();
            foreach ($rows as $r) {
                $this->url($w, $r['url'], $r['lastmod']);
            }

            return $this->finish($w);
        });
    }

    /** Posts that may appear in the sitemap: published, indexable, and their own canonical. */
    private function sitemapPosts()
    {
        return Post::indexable()->where(function ($q) {
            $q->whereNull('posts.canonical')->orWhere('posts.canonical', '');
        });
    }

    private function categoryRows(): Collection
    {
        return BlogCategory::query()->where('noindex', false)
            ->where(fn ($q) => $q->whereNull('canonical')->orWhere('canonical', ''))
            ->get()->map(function ($c) {
                $latest = $this->sitemapPosts()->where('posts.blog_category_id', $c->id)->max('posts.updated_at');

                return $latest ? ['url' => $c->url, 'lastmod' => \Illuminate\Support\Carbon::parse($latest)->toAtomString()] : null;
            })->filter()->values();
    }

    private function tagRows(): Collection
    {
        $tags = [];
        foreach ($this->sitemapPosts()->get(['posts.tags', 'posts.updated_at']) as $p) {
            foreach ((array) $p->tags as $t) {
                $tags[$t] = max($tags[$t] ?? 0, $p->updated_at->timestamp);
            }
        }
        ksort($tags);

        return collect($tags)->map(fn ($ts, $t) => ['url' => route('blog.tag', $t), 'lastmod' => date(DATE_ATOM, $ts)])->values();
    }

    private function authorRows(): Collection
    {
        return ContentAuthor::verified()->get()->map(function ($a) {
            $latest = $this->sitemapPosts()->where('posts.author_id', $a->id)->max('posts.updated_at');

            return $latest ? ['url' => $a->url, 'lastmod' => \Illuminate\Support\Carbon::parse($latest)->toAtomString()] : null;
        })->filter()->values();
    }

    /* ═══════════ RSS ═══════════ */

    public function feed(ContentRenderer $renderer)
    {
        return $this->xml('feed', function () use ($renderer) {
            $posts = Post::indexable()->with(['writer', 'blogCategory'])
                ->orderByDesc('posts.published_at')->orderByDesc('posts.id')->limit(30)->get();
            $root = rtrim(url('/'), '/');
            $built = $posts->map(fn ($p) => $this->modified($p))->max();

            $w = $this->writer();
            $w->startElement('rss');
            $w->writeAttribute('version', '2.0');
            $w->writeAttribute('xmlns:atom', 'http://www.w3.org/2005/Atom');
            $w->writeAttribute('xmlns:content', 'http://purl.org/rss/1.0/modules/content/');
            $w->writeAttribute('xmlns:dc', 'http://purl.org/dc/elements/1.1/');
            $w->startElement('channel');
            $w->writeElement('title', $this->seo->brand() . ' — ' . cms('resources.crumb', 'Insights'));
            $w->writeElement('link', route('blog'));
            $w->writeElement('description', $this->seo->clean(cms('resources.meta_description') ?: cms('resources.subtitle')));
            $w->writeElement('language', strtolower($this->seo->locale()));
            $w->writeElement('lastBuildDate', \Illuminate\Support\Carbon::parse($built ?: now())->toRfc2822String());
            $w->startElement('atom:link');
            $w->writeAttribute('href', url('/feed.xml'));
            $w->writeAttribute('rel', 'self');
            $w->writeAttribute('type', 'application/rss+xml');
            $w->endElement();

            foreach ($posts as $p) {
                $w->startElement('item');
                $w->writeElement('title', $p->title);
                $w->writeElement('link', $p->url);
                $w->startElement('guid');
                $w->writeAttribute('isPermaLink', 'true');
                $w->text($p->url);
                $w->endElement();
                $w->writeElement('pubDate', $p->published_at->toRfc2822String());
                $w->writeElement('description', $this->seo->clean($p->meta_description ?: ($p->excerpt ?: $p->body_text), 300));
                if ($p->blogCategory) {
                    $w->writeElement('category', $p->blogCategory->name);
                }
                if ($p->writer) {
                    $w->writeElement('dc:creator', $p->writer->name);
                }
                // links/images in the body are site-relative; feed readers need absolute URLs
                $html = preg_replace('#(href|src)="/(?!/)#', '$1="' . $root . '/', $renderer->render((string) $p->body)['html']);
                $w->writeElement('content:encoded', $html);
                $w->endElement();
            }

            return $this->finish($w);
        }, 'application/rss+xml');
    }

    /* ═══════════ llms.txt / robots.txt ═══════════ */

    public function llms()
    {
        $body = BlogCache::remember('llms:' . request()->getSchemeAndHttpHost(), 600, function () {
            $brand = $this->seo->brand();
            $summary = $this->seo->clean(cms('home.meta_description'));
            $out = "# {$brand}\n\n> {$summary}\n\n";

            $out .= "## Main pages\n";
            foreach ([['Home', route('home')], ['Services', route('services')], ['Projects', route('projects')], ['Pricing', route('pricing')], ['Studio', route('studio')], ['Help / FAQ', route('help')], ['Contact', route('contact')]] as [$label, $url]) {
                $out .= "- [{$label}]({$url})\n";
            }

            $posts = Post::indexable()->orderByDesc('posts.published_at')->limit(50)->get();
            $out .= "\n## Guides and articles\n";
            foreach ($posts as $p) {
                $desc = $this->seo->clean($p->meta_description ?: ($p->excerpt ?: $p->body_text), 160);
                $out .= '- [' . str_replace(['[', ']'], '', $p->title) . "]({$p->url})" . ($desc ? ': ' . $desc : '') . "\n";
            }
            $out .= "\n- [All articles](" . route('blog') . ")\n- [RSS feed](" . url('/feed.xml') . ")\n";

            return $out;
        });

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function robots()
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
        ];
        // search / filter / sort variants are duplicates of the clean URLs
        foreach (['q', 'sort', 'filter', 'cat'] as $param) {
            $lines[] = "Disallow: /*?{$param}=";
            $lines[] = "Disallow: /*&{$param}=";
        }
        $lines[] = '';
        $lines[] = 'Sitemap: ' . url('/sitemap.xml');

        return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /* ═══════════ XML helpers ═══════════ */

    private function xml(string $key, Closure $build, string $type = 'application/xml')
    {
        $body = BlogCache::remember('xml:' . $key . ':' . request()->getSchemeAndHttpHost(), 600, $build);

        return response($body, 200, ['Content-Type' => $type . '; charset=UTF-8']);
    }

    private function writer(): XMLWriter
    {
        $w = new XMLWriter();
        $w->openMemory();
        $w->setIndent(true);
        $w->startDocument('1.0', 'UTF-8');

        return $w;
    }

    private function finish(XMLWriter $w): string
    {
        $w->endDocument();

        return $w->outputMemory();
    }

    private function urlset(bool $images = false): XMLWriter
    {
        $w = $this->writer();
        $w->startElement('urlset');
        $w->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        if ($images) {
            $w->writeAttribute('xmlns:image', self::NS_IMAGE);
        }

        return $w;
    }

    private function url(XMLWriter $w, string $loc, ?string $lastmod, ?string $image = null): void
    {
        $w->startElement('url');
        $w->writeElement('loc', $loc);
        if ($lastmod) {
            $w->writeElement('lastmod', $lastmod);
        }
        if ($image) {
            $w->startElement('image:image');
            $w->writeElement('image:loc', $image);
            $w->endElement();
        }
        $w->endElement();
    }

    private function modified(Post $post): string
    {
        $pub = $post->published_at;
        $mod = $post->updated_at && $post->updated_at->gt($pub) ? $post->updated_at : $pub;

        return $mod->toAtomString();
    }

    private function lastmod($query): ?string
    {
        $max = (clone $query)->max('posts.updated_at');

        return $max ? \Illuminate\Support\Carbon::parse($max)->toAtomString() : null;
    }
}
