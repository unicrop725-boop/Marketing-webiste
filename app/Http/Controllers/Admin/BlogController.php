<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\ContentAuthor;
use App\Models\ContentRevision;
use App\Models\Post;
use App\Services\ContentRenderer;
use App\Services\ImageProcessor;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class BlogController extends Controller
{
    public function __construct(private ImageProcessor $images, private ContentRenderer $renderer)
    {
    }

    /* ───────────── list ───────────── */

    public function index(Request $request)
    {
        $query = Post::query()->with(['writer', 'blogCategory']);

        if (($q = trim((string) $request->query('q'))) !== '') {
            $like = '%' . str_replace(['%', '_'], ' ', $q) . '%';
            $query->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('slug', 'like', $like)->orWhere('focus_keyword', 'like', $like));
        }
        match ($request->query('status')) {
            'published' => $query->where('status', 'published')->where('published_at', '<=', now()),
            'scheduled' => $query->where('status', 'published')->where('published_at', '>', now()),
            'draft' => $query->where('status', 'draft'),
            default => null,
        };
        if ($cat = $request->query('category')) {
            $cat === 'none' ? $query->whereNull('blog_category_id') : $query->where('blog_category_id', (int) $cat);
        }
        match ($request->query('sort')) {
            'oldest' => $query->orderBy('published_at')->orderBy('id'),
            'title' => $query->orderBy('title'),
            'updated' => $query->orderByDesc('updated_at'),
            default => $query->orderByRaw('published_at is null desc')->orderByDesc('published_at')->orderByDesc('id'),
        };

        return view('admin.blog.index', [
            'rows' => $query->paginate(30)->withQueryString(),
            'categories' => BlogCategory::orderBy('name')->get(),
            'filters' => $request->only(['q', 'status', 'category', 'sort']),
        ]);
    }

    /* ───────────── create / edit ───────────── */

    public function create()
    {
        $post = new Post(['status' => 'draft']);
        $post->setRelation('writer', null);

        return view('admin.blog.form', $this->formData($post));
    }

    public function edit(Post $post)
    {
        return view('admin.blog.form', $this->formData($post));
    }

    public function store(Request $request)
    {
        return $this->persist($request, new Post());
    }

    public function update(Request $request, Post $post)
    {
        return $this->persist($request, $post);
    }

    public function destroy(Post $post)
    {
        foreach (['image', 'og_image_path'] as $col) {
            delete_image($post->{$col});
        }
        $post->revisions()->delete();
        $post->delete();

        return redirect()->route('admin.blog.index')->with('ok', 'Article deleted.');
    }

    public function toggle(Post $post)
    {
        if ($post->status !== 'published') {
            if (! optional($post->writer)->verified) {
                return back()->withErrors(['author_id' => 'Verify the author before publishing this article.']);
            }
            $post->status = 'published';
            $post->published_at = $post->published_at ?: now();
        } else {
            $post->status = 'draft';
        }
        $post->save();
        $post->snapshot(auth()->id());

        return back()->with('ok', $post->status === 'published' ? 'Article published.' : 'Article moved back to draft.');
    }

    /** Inline image from the editor: converted to WebP, resized, returns URL + size. */
    public function uploadImage(Request $request)
    {
        $request->validate(['image' => 'required|file|mimes:jpg,jpeg,png,webp|max:8192']);
        try {
            $saved = $this->images->store($request->file('image'), 'blog');
        } catch (InvalidArgumentException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json(['url' => img($saved['path']), 'width' => $saved['width'], 'height' => $saved['height']]);
    }

    public function restore(Post $post, ContentRevision $revision)
    {
        abort_unless($revision->post_id === $post->id, 404);

        $payload = $revision->payload;
        // never restore a slug that another article has taken in the meantime
        if (isset($payload['slug']) && Post::where('slug', $payload['slug'])->where('id', '!=', $post->id)->exists()) {
            unset($payload['slug']);
        }
        // a restored author must still exist; fall back to the current one
        if (! empty($payload['author_id']) && ! ContentAuthor::whereKey($payload['author_id'])->exists()) {
            unset($payload['author_id']);
        }
        if (! empty($payload['blog_category_id']) && ! BlogCategory::whereKey($payload['blog_category_id'])->exists()) {
            $payload['blog_category_id'] = null;
        }
        // a restored version never goes live by itself if its author is not verified
        $author = ContentAuthor::find($payload['author_id'] ?? $post->author_id);
        if (($payload['status'] ?? 'draft') === 'published' && ! optional($author)->verified) {
            $payload['status'] = 'draft';
        }

        $post->fill(collect($payload)->only(Post::SNAPSHOT)->all())->save();
        $post->snapshot(auth()->id());

        return redirect()->route('admin.blog.edit', $post)->with('ok', 'Version from ' . $revision->created_at->format('M d, Y H:i') . ' restored.');
    }

    /* ───────────── save ───────────── */

    private function persist(Request $request, Post $post)
    {
        $data = $this->validated($request, $post);
        $isNew = ! $post->exists;

        // images (processed first so a bad file fails validation, not half a save)
        foreach (['image' => 'featured', 'og_image' => 'social'] as $field => $label) {
            $column = $field === 'image' ? 'image' : 'og_image_path';
            if ($request->hasFile($field)) {
                try {
                    $saved = $this->images->store($request->file($field), 'blog');
                } catch (InvalidArgumentException $e) {
                    throw ValidationException::withMessages([$field => $e->getMessage()]);
                }
                delete_image($post->{$column});
                $data[$column] = $saved['path'];
                if ($field === 'image') {
                    $data['image_width'] = $saved['width'];
                    $data['image_height'] = $saved['height'];
                }
            } elseif ($request->boolean("remove_{$field}")) {
                delete_image($post->{$column});
                $data[$column] = null;
                if ($field === 'image') {
                    $data['image_width'] = $data['image_height'] = null;
                    $data['image_alt'] = null;
                }
            }
        }

        $post->fill($data)->save();
        $post->snapshot(auth()->id());

        return redirect()->route('admin.blog.edit', $post)
            ->with('ok', $isNew ? 'Article created.' : 'Article saved.')
            ->with('warn', $this->warnings($post));
    }

    private function validated(Request $request, Post $post): array
    {
        $rules = [
            'title' => 'required|string|max:70',
            'slug' => 'nullable|string|max:150',
            'status' => 'required|in:draft,published',
            'published_at' => 'nullable|date',
            'blog_category_id' => 'nullable|integer|exists:blog_categories,id',
            'author_id' => 'nullable|integer|exists:content_authors,id',
            'excerpt' => 'nullable|string|max:1000',
            'body' => 'nullable|string',
            'tags' => 'nullable|string|max:500',
            'takeaways' => 'nullable|array|max:12',
            'takeaways.*' => 'nullable|string|max:300',
            'faqs' => 'nullable|array|max:30',
            'faqs.*.question' => 'nullable|string|max:300',
            'faqs.*.answer' => 'nullable|string|max:3000',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:8192',
            'og_image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:8192',
            'image_alt' => 'nullable|string|max:200',
            'meta_description' => 'nullable|string|max:300',
            'seo_title' => 'nullable|string|max:120',
            'focus_keyword' => 'nullable|string|max:120',
            'canonical' => 'nullable|url:http,https|max:500',
            'noindex' => 'nullable|boolean',
        ];

        $validator = Validator::make($request->all(), $rules, [
            'title.max' => 'The title is limited to 70 characters so it fits in search results.',
            'meta_description.max' => 'The meta description is limited to 300 characters.',
        ]);

        $slug = Str::slug((string) $request->input('slug')) ?: '';
        $validator->after(function ($v) use ($request, $post, $slug) {
            // unique slug (only when typed; a blank slug is generated and made unique below)
            if ($slug !== '' && Post::where('slug', $slug)->where('id', '!=', $post->id ?? 0)->exists()) {
                $v->errors()->add('slug', 'That URL slug is already used by another article.');
            }

            // a verified author is required before publishing
            if ($request->input('status') === 'published') {
                $author = $request->filled('author_id') ? ContentAuthor::find($request->input('author_id')) : null;
                if (! $author) {
                    $v->errors()->add('author_id', 'Choose an author before publishing.');
                } elseif (! $author->verified) {
                    $v->errors()->add('author_id', "{$author->name} is not verified yet. Verify the author (Blog authors) before publishing.");
                }
            }

            // alt text whenever a featured image is set
            $hasImage = $request->hasFile('image') || ($post->image && ! $request->boolean('remove_image'));
            if ($hasImage && trim((string) $request->input('image_alt')) === '') {
                $v->errors()->add('image_alt', 'Describe the featured image (alt text is required).');
            }
        });

        $input = $validator->validate();

        $title = trim($input['title']);
        $slug = $slug !== '' ? $slug : $this->uniqueSlug(Str::slug($title) ?: 'article', $post->id);

        $published = ! empty($input['published_at']) ? Carbon::parse($input['published_at']) : null;
        if ($input['status'] === 'published' && ! $published) {
            $published = now();
        }

        $clean = fn ($v) => ($t = trim((string) $v)) === '' ? null : $t;

        return [
            'title' => $title,
            'slug' => $slug,
            'status' => $input['status'],
            'published_at' => $published,
            'blog_category_id' => $input['blog_category_id'] ?? null,
            'author_id' => $input['author_id'] ?? null,
            'excerpt' => $clean($input['excerpt'] ?? null),
            'body' => (string) ($input['body'] ?? ''), // sanitised by Post::setBodyAttribute
            'tags' => $input['tags'] ?? '',
            'takeaways' => collect($input['takeaways'] ?? [])->map(fn ($t) => trim((string) $t))->filter()->values()->all(),
            'faqs' => collect($input['faqs'] ?? [])
                ->map(fn ($f) => ['question' => trim((string) ($f['question'] ?? '')), 'answer' => trim((string) ($f['answer'] ?? ''))])
                ->filter(fn ($f) => $f['question'] !== '' && $f['answer'] !== '')->values()->all(),
            'image_alt' => $clean($input['image_alt'] ?? null),
            'meta_description' => $clean($input['meta_description'] ?? null),
            'seo_title' => $clean($input['seo_title'] ?? null),
            'focus_keyword' => $clean($input['focus_keyword'] ?? null),
            'canonical' => $clean($input['canonical'] ?? null),
            'noindex' => (bool) ($input['noindex'] ?? false),
        ];
    }

    private function uniqueSlug(string $slug, ?int $ignore): string
    {
        $candidate = $slug;
        for ($i = 2; Post::where('slug', $candidate)->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))->exists(); $i++) {
            $candidate = $slug . '-' . $i;
        }

        return $candidate;
    }

    /** Non-blocking reminders shown after a save. */
    private function warnings(Post $post): array
    {
        $w = [];
        if (! $post->excerpt) {
            $w[] = 'No excerpt — cards, the RSS feed and the meta description fallback will look thin.';
        }
        if (! $post->meta_description) {
            $w[] = 'No meta description — the excerpt will be used (about 160 characters).';
        }
        if (! $post->focus_keyword) {
            $w[] = 'No focus keyword set.';
        }
        if ($n = $this->renderer->render((string) $post->body)['missing_alt']) {
            $w[] = "{$n} image(s) in the article body have no alt text.";
        }
        if ($post->status === 'published' && $post->published_at && $post->published_at->isFuture()) {
            $w[] = 'Scheduled: this article goes live on ' . $post->published_at->format('M d, Y H:i') . ' (' . config('app.timezone') . ').';
        }

        return $w;
    }

    private function formData(Post $post): array
    {
        return [
            'post' => $post,
            'authors' => ContentAuthor::orderBy('name')->get(),
            'categories' => BlogCategory::orderBy('name')->get(),
            'revisions' => $post->exists ? $post->revisions()->with('user')->limit(20)->get() : collect(),
            'brand' => (string) cms('site.name'),
            'domain' => parse_url(url('/'), PHP_URL_HOST),
        ];
    }
}
