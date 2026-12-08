<?php

namespace App\Http\Controllers;

use App\Models\BlogCategory;
use App\Models\BlogRedirect;
use App\Models\ContentAuthor;
use App\Models\Post;
use App\Models\Service;
use App\Services\BlogCache;
use App\Services\ContentRenderer;
use App\Services\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BlogController extends Controller
{
    /** 1 featured card + 9 grid cards on page 1 of the index. */
    private const PER_PAGE = 10;

    public function __construct(private Seo $seo, private ContentRenderer $renderer)
    {
    }

    /* ───────────── listings ───────────── */

    public function index(Request $request)
    {
        // old filter URLs (?cat=Name) → the category archive
        if (($cat = trim((string) $request->query('cat'))) !== '') {
            if ($c = BlogCategory::where('name', $cat)->orWhere('slug', Str::slug($cat))->first()) {
                return redirect($c->url . $this->query($request, ['cat']), 301);
            }
        }
        if ($redirect = $this->cleanQuery($request, route('blog'))) {
            return $redirect;
        }

        $q = $this->searchTerm($request);
        $query = Post::published()->withCardRelations()->orderByDesc('posts.published_at')->orderByDesc('posts.id');
        if ($q !== '') {
            $like = '%' . $q . '%';
            $query->where(fn ($w) => $w->where('posts.title', 'like', $like)->orWhere('posts.excerpt', 'like', $like)->orWhere('posts.category', 'like', $like));
        }

        $posts = $this->paginate($query, $request);

        return view('blog.index', $this->listingData($request, $posts, $this->seo->blogIndex($posts), [
            'q' => $q,
            'heading' => cms('resources.title'),
            'intro' => cms('resources.subtitle'),
            'eyebrow' => cms('resources.crumb', 'Insights'),
            'featured' => ($posts->currentPage() === 1 && $q === '') ? $posts->first() : null,
        ]));
    }

    public function category(Request $request, string $slug)
    {
        if ($slug !== Str::lower($slug)) {
            return redirect(route('blog.category', Str::lower($slug)) . $this->query($request), 301);
        }
        $category = BlogCategory::where('slug', $slug)->first();
        if (! $category) {
            return $this->missing('/blog/category/' . $slug);
        }
        if ($redirect = $this->cleanQuery($request, $category->url)) {
            return $redirect;
        }

        $posts = $this->paginate(
            Post::published()->withCardRelations()->where('posts.blog_category_id', $category->id)
                ->orderByDesc('posts.published_at')->orderByDesc('posts.id'),
            $request
        );

        return view('blog.index', $this->listingData($request, $posts, $this->seo->category($category, $posts), [
            'q' => '', 'category' => $category,
            'heading' => $category->name,
            'intro' => $category->description,
            'eyebrow' => cms('resources.crumb', 'Insights'),
            'featured' => null,
        ]));
    }

    public function tag(Request $request, string $tag)
    {
        if ($tag !== Str::lower($tag)) {
            return redirect(route('blog.tag', Str::lower($tag)) . $this->query($request), 301);
        }
        $base = Post::published()->whereJsonContains('tags', $tag);
        abort_unless((clone $base)->exists(), 404);
        if ($redirect = $this->cleanQuery($request, route('blog.tag', $tag))) {
            return $redirect;
        }

        $posts = $this->paginate($base->withCardRelations()->orderByDesc('posts.published_at')->orderByDesc('posts.id'), $request);

        return view('blog.index', $this->listingData($request, $posts, $this->seo->tag($tag, $posts), [
            'q' => '', 'tag' => $tag,
            'heading' => Post::tagLabel($tag),
            'intro' => 'Articles tagged “' . Post::tagLabel($tag) . '”.',
            'eyebrow' => cms('resources.crumb', 'Insights'),
            'featured' => null,
        ]));
    }

    public function author(Request $request, string $slug)
    {
        if ($slug !== Str::lower($slug)) {
            return redirect(route('authors.show', Str::lower($slug)) . $this->query($request), 301);
        }
        $author = ContentAuthor::verified()->where('slug', $slug)->first();
        if (! $author) {
            return $this->missing('/authors/' . $slug);
        }
        if ($redirect = $this->cleanQuery($request, $author->url)) {
            return $redirect;
        }

        $posts = $this->paginate(
            Post::published()->withCardRelations()->where('posts.author_id', $author->id)
                ->orderByDesc('posts.published_at')->orderByDesc('posts.id'),
            $request
        );

        return view('blog.index', $this->listingData($request, $posts, $this->seo->author($author, $posts), [
            'q' => '', 'author' => $author,
            'heading' => $author->name,
            'intro' => $author->bio,
            'eyebrow' => $author->is_organization ? 'Author' : ($author->credentials ?: 'Author'),
            'featured' => null,
        ]));
    }

    /* ───────────── single post ───────────── */

    public function show(Request $request, string $slug)
    {
        if ($slug !== Str::lower($slug)) {
            return redirect(route('blog.post', Str::lower($slug)) . $this->query($request), 301);
        }
        $post = Post::published()->with(['writer', 'blogCategory'])->where('posts.slug', $slug)->first();
        if (! $post) {
            return $this->missing('/blog/' . $slug);
        }

        return $this->renderPost($post, false);
    }

    /** Admin-only (auth middleware on the route): drafts, scheduled and unverified-author posts. Always noindex. */
    public function preview(int $id)
    {
        $post = Post::with(['writer', 'blogCategory'])->findOrFail($id);

        return $this->renderPost($post, true)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }

    private function renderPost(Post $post, bool $preview)
    {
        $rendered = $this->renderer->forPost($post);

        $related = collect();
        if ($post->blog_category_id) {
            $related = Post::published()->withCardRelations()->where('posts.id', '!=', $post->id)
                ->where('posts.blog_category_id', $post->blog_category_id)
                ->orderByDesc('posts.published_at')->limit(3)->get();
        }
        if ($related->count() < 3) {
            $fill = Post::published()->withCardRelations()->where('posts.id', '!=', $post->id)
                ->whereNotIn('posts.id', $related->pluck('id'))
                ->orderByDesc('posts.published_at')->limit(3 - $related->count())->get();
            $related = $related->concat($fill);
        }

        $older = $newer = null;
        if ($post->published_at) {
            $older = Post::published()->where('posts.published_at', '<', $post->published_at)->orderByDesc('posts.published_at')->first(['posts.id', 'posts.slug', 'posts.title']);
            $newer = Post::published()->where('posts.published_at', '>', $post->published_at)->orderBy('posts.published_at')->first(['posts.id', 'posts.slug', 'posts.title']);
        }

        $services = Service::where('is_active', true)->orderBy('sort')->limit(3)->get(['title', 'slug', 'summary']);

        return response()->view('blog.show', [
            'post' => $post,
            'body' => $rendered['html'],
            'toc' => $rendered['toc'],
            'faqs' => $this->seo->visibleFaqs($post),
            'related' => $related,
            'services' => $services,
            'older' => $older, 'newer' => $newer,
            'preview' => $preview,
            'sidebar' => $this->sidebar(),
            'seo' => $this->seo->post($post, $preview),
        ]);
    }

    /* ───────────── helpers ───────────── */

    private function listingData(Request $request, $posts, $seo, array $extra): array
    {
        return $extra + [
            'posts' => $posts,
            'seo' => $seo,
            'sidebar' => $this->sidebar(),
            'q' => '', 'featured' => null,
            'categoryChips' => $this->sidebar()['categories'],
        ];
    }

    /** Cached sidebar data: categories with counts + latest posts (plain arrays, no models in the cache). */
    private function sidebar(): array
    {
        return BlogCache::remember('sidebar', 600, function () {
            $categories = BlogCategory::query()
                ->withCount(['posts as published_count' => fn ($q) => $q->published()])
                ->orderBy('name')->get()
                ->filter(fn ($c) => $c->published_count > 0)
                ->map(fn ($c) => ['name' => $c->name, 'url' => $c->url, 'slug' => $c->slug, 'count' => $c->published_count])
                ->values()->all();

            $latest = Post::published()->orderByDesc('posts.published_at')->limit(5)->get(['posts.id', 'posts.slug', 'posts.title', 'posts.published_at'])
                ->map(fn ($p) => ['title' => $p->title, 'url' => $p->url, 'date' => $p->published_at->format('M d, Y')])
                ->all();

            return ['categories' => $categories, 'latest' => $latest];
        });
    }

    private function searchTerm(Request $request): string
    {
        // % and _ are LIKE wildcards; treating them as plain spaces keeps the query safe and simple
        return trim(Str::limit(str_replace(['%', '_', '\\'], ' ', (string) $request->query('q', '')), 100, ''));
    }

    private function paginate($query, Request $request)
    {
        $posts = $query->paginate(self::PER_PAGE)->withQueryString();
        if ($posts->currentPage() > 1 && $posts->isEmpty()) {
            abort(404);
        }

        return $posts;
    }

    /** ?page=1, ?page=abc, ?q= (empty) are duplicates of the clean URL → 301 to it. */
    private function cleanQuery(Request $request, string $base)
    {
        $drop = [];
        if ($request->query->has('page') && (! ctype_digit((string) $request->query('page')) || (int) $request->query('page') <= 1)) {
            $drop[] = 'page';
        }
        foreach (['q', 'cat'] as $key) {
            if ($request->query->has($key) && trim((string) $request->query($key)) === '') {
                $drop[] = $key;
            }
        }

        return $drop ? redirect($base . $this->query($request, $drop), 301) : null;
    }

    private function query(Request $request, array $except = []): string
    {
        $rest = collect($request->query())->except($except)->all();

        return $rest ? '?' . http_build_query($rest) : '';
    }

    /** Renamed slug → 301 to the new URL; anything else → 404. Never a dead end for an old link. */
    private function missing(string $path)
    {
        if ($to = BlogRedirect::target($path)) {
            return redirect($to, 301);
        }
        abort(404);
    }
}
