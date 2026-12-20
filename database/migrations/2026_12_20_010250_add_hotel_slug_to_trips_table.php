<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The hotel a member has already booked for this trip, when they told us.
     */
    public function up(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            $table->string('hotel_slug', 190)->nullable()->after('base_city_slug');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            $table->dropColumn('hotel_slug');
        });
    }
};
