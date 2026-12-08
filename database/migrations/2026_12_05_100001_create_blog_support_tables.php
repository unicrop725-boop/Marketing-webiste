<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Blog support tables: authors (E-E-A-T), categories, revision history and
 * slug-change redirects. Additive only — the existing `posts` table is left alone here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_authors', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('bio')->nullable();
            $t->string('credentials')->nullable();
            $t->boolean('verified')->default(false)->index();
            $t->string('schema_type')->default('Person'); // Person | Organization
            $t->timestamps();
        });

        Schema::create('blog_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->string('seo_title')->nullable();
            $t->text('meta_description')->nullable();
            $t->string('focus_keyword')->nullable();
            $t->string('canonical')->nullable();
            $t->boolean('noindex')->default(false);
            $t->string('og_image_path')->nullable();
            $t->timestamps();
        });

        Schema::create('content_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->json('payload');
            $t->timestamp('created_at')->nullable();
            $t->index(['post_id', 'created_at']);
        });

        Schema::create('blog_redirects', function (Blueprint $t) {
            $t->id();
            $t->string('old_path')->unique();
            $t->string('new_path');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['blog_redirects', 'content_revisions', 'blog_categories', 'content_authors'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
