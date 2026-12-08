<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->longText('value')->nullable();
            $t->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $t) {
            $t->id();
            $t->string('location')->default('header')->index();
            $t->foreignId('parent_id')->nullable()->constrained('menu_items')->nullOnDelete();
            $t->string('label');
            $t->string('url')->default('/');
            $t->boolean('new_tab')->default(false);
            $t->integer('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('subtitle')->nullable();
            $t->longText('body')->nullable();
            $t->string('meta_title')->nullable();
            $t->text('meta_description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('hero_cards', function (Blueprint $t) {
            $t->id();
            $t->string('label');
            $t->text('title');
            $t->string('url')->default('/');
            $t->string('image')->nullable();
            $t->integer('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('logos', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('image')->nullable();
            $t->string('font_style')->default('sans');
            $t->string('url')->nullable();
            $t->integer('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('highlights', function (Blueprint $t) {
            $t->id();
            $t->string('type')->default('stat');
            $t->string('value')->nullable();
            $t->string('label')->nullable();
            $t->string('badge')->nullable();
            $t->text('text')->nullable();
            $t->string('image')->nullable();
            $t->integer('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('services', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('summary')->nullable();
            $t->string('image')->nullable();
            $t->string('image_2')->nullable();
            $t->string('image_3')->nullable();
            $t->longText('body')->nullable();
            $t->text('meta_description')->nullable();
            $t->boolean('show_home')->default(true);
            $t->integer('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('projects', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('tags')->nullable();
            $t->string('client')->nullable();
            $t->string('year')->nullable();
            $t->string('image')->nullable();
            $t->text('summary')->nullable();
            $t->longText('body')->nullable();
            $t->string('url')->nullable();
            $t->boolean('show_home')->default(true);
            $t->integer('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('team_members', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('role')->nullable();
            $t->string('photo')->nullable();
            $t->text('bio')->nullable();
            $t->string('link')->nullable();
            $t->boolean('show_avatar')->default(true);
            $t->integer('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('price')->nullable();
            $t->string('period')->nullable();
            $t->text('description')->nullable();
            $t->text('features')->nullable();
            $t->string('cta_label')->default('Get started');
            $t->string('cta_url')->default('/contact');
            $t->boolean('is_featured')->default(false);
            $t->integer('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('category')->nullable();
            $t->text('excerpt')->nullable();
            $t->string('image')->nullable();
            $t->longText('body')->nullable();
            $t->string('author')->nullable();
            $t->date('published_at')->nullable();
            $t->text('meta_description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('faqs', function (Blueprint $t) {
            $t->id();
            $t->string('question');
            $t->longText('answer');
            $t->integer('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email');
            $t->string('phone')->nullable();
            $t->string('subject')->nullable();
            $t->text('message');
            $t->string('ip')->nullable();
            $t->boolean('is_read')->default(false);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['messages', 'faqs', 'posts', 'plans', 'team_members', 'projects', 'services', 'highlights', 'logos', 'hero_cards', 'pages', 'menu_items', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
