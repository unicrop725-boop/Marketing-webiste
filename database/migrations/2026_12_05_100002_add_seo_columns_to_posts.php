<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extends the existing `posts` table (we keep it instead of creating `blog_posts`
 * so no post, slug or URL changes). Legacy columns `body`, `author`, `category`,
 * `is_active` and `meta_description` stay and are kept in sync by PostObserver.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $t) {
            $t->string('status', 20)->default('draft')->index()->after('slug');
            $t->foreignId('blog_category_id')->nullable()->after('category')->constrained('blog_categories')->nullOnDelete();
            $t->foreignId('author_id')->nullable()->after('author')->constrained('content_authors')->nullOnDelete();
            $t->string('image_alt')->nullable()->after('image');
            $t->unsignedInteger('image_width')->nullable()->after('image_alt');
            $t->unsignedInteger('image_height')->nullable()->after('image_width');
            $t->json('takeaways')->nullable();
            $t->json('faqs')->nullable();
            $t->json('tags')->nullable();
            $t->string('seo_title')->nullable();
            $t->string('focus_keyword')->nullable();
            $t->string('canonical')->nullable();
            $t->boolean('noindex')->default(false);
            $t->string('og_image_path')->nullable();
        });

        // `published_at` was a DATE; scheduled posts need a time as well.
        Schema::table('posts', function (Blueprint $t) {
            $t->dateTime('published_at')->nullable()->change();
        });
        Schema::table('posts', function (Blueprint $t) {
            $t->index('published_at');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $t) {
            $t->dropIndex(['published_at']);
            $t->dropForeign(['blog_category_id']);
            $t->dropForeign(['author_id']);
            $t->dropIndex(['status']);
            $t->dropColumn([
                'status', 'blog_category_id', 'author_id', 'image_alt', 'image_width', 'image_height',
                'takeaways', 'faqs', 'tags', 'seo_title', 'focus_keyword', 'canonical', 'noindex', 'og_image_path',
            ]);
        });
    }
};
