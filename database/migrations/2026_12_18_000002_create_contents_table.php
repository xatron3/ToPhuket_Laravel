<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Unified content table for pages, articles, beaches, activities, cities,
     * clubs, hotels and restaurants. `content` holds clean HTML.
     */
    public function up(): void
    {
        Schema::create('contents', function (Blueprint $table) {
            $table->id();
            $table->string('type', 32)->index();
            $table->string('status', 20)->default('publish')->index();
            $table->string('title')->nullable();
            $table->string('slug')->index();
            $table->text('excerpt')->nullable();
            $table->longText('content')->nullable();
            $table->string('view')->nullable(); // custom Blade view (e.g. pages.home)
            $table->unsignedBigInteger('parent_id')->nullable()->index();
            $table->unsignedBigInteger('author_id')->nullable()->index();
            $table->unsignedBigInteger('featured_image_id')->nullable();
            $table->integer('menu_order')->default(0);
            $table->dateTime('published_at')->nullable()->index();
            $table->dateTime('modified_at')->nullable();

            // SEO fields
            $table->string('seo_title')->nullable();
            $table->text('seo_description')->nullable();
            $table->string('canonical_url', 2048)->nullable();
            $table->boolean('robots_noindex')->default(false);
            $table->boolean('robots_nofollow')->default(false);

            $table->timestamps();

            $table->index(['type', 'slug']);
            $table->index(['type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contents');
    }
};
