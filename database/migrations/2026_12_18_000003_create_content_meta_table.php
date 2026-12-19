<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Flexible custom fields for content entries (hotel details, city guides,
     * relationships, page section copy, ...). Array values are stored as JSON.
     */
    public function up(): void
    {
        Schema::create('content_meta', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('content_id')->index();
            $table->string('name')->index();
            $table->longText('value')->nullable();
            $table->timestamps();

            $table->index(['content_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_meta');
    }
};
