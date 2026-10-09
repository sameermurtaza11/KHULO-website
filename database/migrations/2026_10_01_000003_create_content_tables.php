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
            $t->text('value')->nullable();
            $t->string('group', 30)->default('general');
            $t->timestamps();
        });

        Schema::create('content_pages', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('type', 20)->default('page'); // industry | policy | page
            $t->string('title');
            $t->string('meta_title')->nullable();
            $t->string('meta_description')->nullable();
            $t->string('hero_heading')->nullable();
            $t->string('hero_sub')->nullable();
            $t->longText('body')->nullable();
            $t->string('product_slug')->nullable();
            $t->json('faqs')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('blog_posts', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('title');
            $t->string('excerpt', 400)->nullable();
            $t->longText('body');
            $t->string('image')->nullable();
            $t->string('meta_title')->nullable();
            $t->string('meta_description')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
        });

        Schema::create('faqs', function (Blueprint $t) {
            $t->id();
            $t->string('question');
            $t->text('answer');
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('page', 20)->default('faq'); // home | faq | pricing
            $t->unsignedSmallInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('business')->nullable();
            $t->text('quote');
            $t->unsignedTinyInteger('rating')->default(5);
            $t->boolean('has_permission')->default(false);
            $t->boolean('is_active')->default(false);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('gallery_items', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('image');
            $t->string('caption')->nullable();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['gallery_items', 'testimonials', 'faqs', 'blog_posts', 'content_pages', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
