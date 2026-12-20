<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Saved trip-planner itineraries and their scheduled stops.
     */
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('share_token', 64)->unique();
            $table->string('title', 150);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->unsignedTinyInteger('days')->default(3);
            $table->string('party', 16)->default('couple');
            $table->string('pace', 16)->default('balanced');
            $table->string('budget', 16)->default('mid');
            $table->json('interests')->nullable();
            $table->string('base_city_slug', 64)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('trip_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained('trips')->cascadeOnDelete();
            $table->unsignedBigInteger('content_id')->nullable()->index();
            $table->unsignedTinyInteger('day_number')->default(1);
            $table->string('slot', 16)->default('evening');
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('title', 200);
            $table->string('type', 24)->default('restaurant');
            $table->string('url_path', 255)->nullable();
            $table->string('reason', 191)->nullable();
            $table->timestamps();

            // One stop per place in a trip (null content rows are allowed to repeat).
            $table->unique(['trip_id', 'content_id']);
            $table->index(['trip_id', 'day_number', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_items');
        Schema::dropIfExists('trips');
    }
};
