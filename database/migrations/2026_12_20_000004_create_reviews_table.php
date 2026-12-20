<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Member reviews (source `site`) and reviews imported from external
     * sources such as Google Places (user_id null, source `google`).
     */
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
            $table->string('source', 24)->default('site')->index();
            $table->string('external_id')->nullable();
            $table->string('author_name', 120)->nullable();
            $table->string('author_avatar_url', 500)->nullable();
            $table->string('author_url', 500)->nullable();
            $table->unsignedTinyInteger('rating');
            $table->string('title', 150)->nullable();
            $table->text('body')->nullable();
            $table->string('status', 16)->default('pending')->index();
            $table->string('language', 12)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            // One review per member per place; external rows have a null user.
            $table->unique(['user_id', 'content_id']);
            $table->unique(['source', 'external_id']);
            $table->index(['content_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
