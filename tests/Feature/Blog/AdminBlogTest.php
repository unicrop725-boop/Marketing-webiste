<?php

namespace Tests\Feature\Blog;

use App\Models\ContentRevision;
use App\Models\Post;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

class AdminBlogTest extends BlogTestCase
{
    protected function tearDown(): void
    {
        // uploaded test images land in public/uploads/blog — remove the ones created by a test
        foreach (glob(public_path('uploads/blog/*.webp')) ?: [] as $f) {
            if (filemtime($f) >= $this->startedAt) {
                File::delete($f);
            }
        }
        parent::tearDown();
    }

    private int $startedAt = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->startedAt = time() - 1;
    }

    private function payload(array $over = []): array
    {
        return $over + [
            'title' => 'Admin made post', 'status' => 'draft', 'author_id' => $this->author()->id,
            'excerpt' => 'e', 'body' => '<p>Body</p>',
        ];
    }

    public function test_guests_cannot_reach_the_blog_admin(): void
    {
        $this->get(route('admin.blog.index'))->assertRedirect(route('login'));
        $this->post(route('admin.blog.store'), $this->payload())->assertRedirect(route('login'));
        $this->post(route('admin.blog.upload'))->assertRedirect(route('login'));
    }

    public function test_list_filters_and_form_render(): void
    {
        $cat = $this->category('Filter cat');
        $this->makePost(['title' => 'Findable alpha', 'blog_category_id' => $cat->id]);
        $this->makePost(['title' => 'Other beta', 'status' => 'draft']);

        $u = $this->admin();
        $this->actingAs($u)->get(route('admin.blog.index', ['q' => 'alpha']))->assertOk()->assertSee('Findable alpha')->assertDontSee('Other beta');
        $this->actingAs($u)->get(route('admin.blog.index', ['status' => 'draft']))->assertOk()->assertSee('Other beta')->assertDontSee('Findable alpha');
        $this->actingAs($u)->get(route('admin.blog.index', ['category' => $cat->id]))->assertOk()->assertSee('Findable alpha')->assertDontSee('Other beta');
        $this->actingAs($u)->get(route('admin.blog.create'))->assertOk()->assertSee('Search &amp; social', false)->assertSee('serpTitle', false);
        $this->actingAs($u)->get(route('admin.blog.edit', Post::first()))->assertOk();
        // the old generic URL still works and now lands on the new list
        $this->actingAs($u)->get(route('admin.resource.index', 'posts'))->assertOk()->assertSee('Findable alpha');
    }

    public function test_validation_rules(): void
    {
        $u = $this->admin();
        $unverified = $this->author(['verified' => false]);
        $taken = $this->makePost(['slug' => 'taken-slug']);

        // title ≤ 70
        $this->actingAs($u)->post(route('admin.blog.store'), $this->payload(['title' => str_repeat('a', 71)]))->assertSessionHasErrors('title');
        // meta description ≤ 300
        $this->actingAs($u)->post(route('admin.blog.store'), $this->payload(['meta_description' => str_repeat('a', 301)]))->assertSessionHasErrors('meta_description');
        // unique slug
        $this->actingAs($u)->post(route('admin.blog.store'), $this->payload(['slug' => 'Taken Slug']))->assertSessionHasErrors('slug');
        // verified author needed to publish
        $this->actingAs($u)->post(route('admin.blog.store'), $this->payload(['status' => 'published', 'author_id' => $unverified->id]))->assertSessionHasErrors('author_id');
        $this->actingAs($u)->post(route('admin.blog.store'), $this->payload(['status' => 'published', 'author_id' => '']))->assertSessionHasErrors('author_id');
        // …but drafts do not need one
        $this->actingAs($u)->post(route('admin.blog.store'), $this->payload(['title' => 'Draft ok', 'author_id' => $unverified->id]))->assertSessionHasNoErrors();
        // alt text whenever an image is set
        $this->actingAs($u)->post(route('admin.blog.store'), $this->payload(['image' => UploadedFile::fake()->image('a.png', 800, 600)]))->assertSessionHasErrors('image_alt');
        // canonical must be a URL
        $this->actingAs($u)->post(route('admin.blog.store'), $this->payload(['canonical' => 'javascript:alert(1)']))->assertSessionHasErrors('canonical');
    }

    public function test_create_publish_image_conversion_and_missing_field_warnings(): void
    {
        $u = $this->admin();
        $author = $this->author();
        $res = $this->actingAs($u)->post(route('admin.blog.store'), [
            'title' => 'Fresh article', 'status' => 'published', 'author_id' => $author->id,
            'body' => '<p>Hello</p><script>alert(1)</script><img src="/img/b1.svg">',
            'tags' => 'One, two words, One',
            'takeaways' => ['First', '', 'Second'],
            'faqs' => [['question' => 'Q?', 'answer' => 'A.'], ['question' => 'half', 'answer' => '']],
            'image' => UploadedFile::fake()->image('hero.jpg', 2400, 1200),
            'image_alt' => 'Hero alt',
        ]);

        $post = Post::firstWhere('slug', 'fresh-article');
        $res->assertRedirect(route('admin.blog.edit', $post));
        $this->assertNotNull($post->published_at, 'published posts get a publish time');
        $this->assertSame(['one', 'two-words'], $post->tags);
        $this->assertSame(['First', 'Second'], $post->takeaways);
        $this->assertCount(1, $post->faqs);
        $this->assertStringNotContainsString('<script', $post->body);

        // image: WebP, ≤1600 wide, dimensions stored
        $this->assertStringEndsWith('.webp', $post->image);
        $this->assertSame(1600, $post->image_width);
        $this->assertSame(800, $post->image_height);
        $this->assertFileExists(public_path('uploads/' . $post->image));
        $this->assertSame(IMAGETYPE_WEBP, getimagesize(public_path('uploads/' . $post->image))[2]);

        // warnings for missing excerpt / meta description / focus keyword / body image alt
        $warn = implode(' ', session('warn'));
        $this->assertStringContainsString('excerpt', $warn);
        $this->assertStringContainsString('meta description', $warn);
        $this->assertStringContainsString('focus keyword', $warn);
        $this->assertStringContainsString('alt text', $warn);

        $this->get($post->url)->assertOk();
    }

    public function test_every_save_snapshots_a_revision_and_restore_works(): void
    {
        $u = $this->admin();
        $post = $this->makePost(['title' => 'Version one', 'slug' => 'versioned']);

        $this->actingAs($u)->put(route('admin.blog.update', $post), $this->payload([
            'title' => 'Version two', 'slug' => 'versioned', 'status' => 'published', 'author_id' => $post->author_id, 'body' => '<p>Two</p>',
        ]))->assertSessionHasNoErrors();
        $this->actingAs($u)->put(route('admin.blog.update', $post), $this->payload([
            'title' => 'Version three', 'slug' => 'versioned', 'status' => 'published', 'author_id' => $post->author_id, 'body' => '<p>Three</p>',
        ]));

        $revs = ContentRevision::where('post_id', $post->id)->orderBy('id')->get();
        $this->assertCount(2, $revs);
        $this->assertSame('Version two', $revs[0]->payload['title']);
        $this->assertSame($u->id, $revs[0]->user_id);

        $this->actingAs($u)->post(route('admin.blog.restore', [$post, $revs[0]]))->assertRedirect(route('admin.blog.edit', $post));
        $post->refresh();
        $this->assertSame('Version two', $post->title);
        $this->assertStringContainsString('Two', $post->body);
        $this->assertCount(3, ContentRevision::where('post_id', $post->id)->get(), 'restoring is itself recorded');

        // a revision of another post cannot be restored through this one
        $other = $this->makePost();
        $this->actingAs($u)->post(route('admin.blog.restore', [$other, $revs[0]]))->assertNotFound();
    }

    public function test_slug_change_through_the_admin_keeps_the_old_url_alive(): void
    {
        $u = $this->admin();
        $post = $this->makePost(['slug' => 'before-rename']);

        $this->actingAs($u)->put(route('admin.blog.update', $post), $this->payload([
            'slug' => 'after-rename', 'status' => 'published', 'author_id' => $post->author_id,
        ]))->assertSessionHasNoErrors();

        $this->get('/blog/before-rename')->assertStatus(301)->assertRedirect(url('/blog/after-rename'));
        $this->get('/blog/after-rename')->assertOk();
    }

    public function test_editor_image_upload_endpoint_returns_a_webp_url_with_size(): void
    {
        $res = $this->actingAs($this->admin())->postJson(route('admin.blog.upload'), ['image' => UploadedFile::fake()->image('inline.png', 500, 300)]);

        $res->assertOk()->assertJson(['width' => 500, 'height' => 300]);
        $this->assertStringEndsWith('.webp', $res->json('url'));

        $this->actingAs($this->admin())->postJson(route('admin.blog.upload'), ['image' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertStatus(422);
    }

    public function test_an_author_with_articles_cannot_be_deleted_and_unverified_authors_hide_their_posts(): void
    {
        $author = $this->author();
        $post = $this->makePost(['author_id' => $author->id]);
        $u = $this->admin();

        $this->actingAs($u)->delete(route('admin.resource.destroy', ['content_authors', $author->id]))->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('content_authors', ['id' => $author->id]);

        $this->get($post->url)->assertOk();
        $author->update(['verified' => false]);
        $this->get($post->url)->assertNotFound();
    }
}
