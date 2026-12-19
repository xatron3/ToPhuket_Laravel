<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Snapshot the site-wide sale discount and volume discount percentages on
     * each order so the order page and admin keep an accurate breakdown even
     * when the discount is changed later.
     */
    public function up(): void
    {
        Schema::table('ad_orders', function (Blueprint $table) {
            $table->unsignedTinyInteger('sale_discount_percent')->default(0)->after('subtotal_cents');
            $table->unsignedTinyInteger('volume_discount_percent')->default(0)->after('sale_discount_percent');
            $table->unsignedInteger('sale_discount_cents')->default(0)->after('volume_discount_percent');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ad_orders', function (Blueprint $table) {
            $table->dropColumn(['sale_discount_percent', 'volume_discount_percent', 'sale_discount_cents']);
        });
    }
};
