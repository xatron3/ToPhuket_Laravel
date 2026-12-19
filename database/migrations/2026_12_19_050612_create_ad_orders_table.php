<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ad_orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('ad_product_id')->nullable()->constrained('ad_products')->nullOnDelete();
            $table->string('product_key');
            $table->string('product_name');
            $table->string('variant_key')->nullable();
            $table->string('variant_label')->nullable();
            $table->string('advertiser_name');
            $table->string('advertiser_email');
            $table->string('company')->nullable();
            $table->string('website_url')->nullable();
            $table->string('phone')->nullable();
            $table->string('target_url')->nullable();
            $table->string('anchor_text')->nullable();
            $table->string('listing_name')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->string('unit')->default('month');
            $table->unsignedInteger('unit_price_cents');
            $table->unsignedInteger('subtotal_cents');
            $table->unsignedInteger('discount_cents')->default(0);
            $table->unsignedInteger('total_cents');
            $table->string('currency', 3)->default('usd');
            $table->string('status')->default('pending')->index();
            $table->string('payment_status')->default('unpaid');
            $table->string('stripe_checkout_session_id')->nullable()->index();
            $table->string('stripe_payment_intent_id')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedBigInteger('content_id')->nullable()->index();
            $table->text('admin_notes')->nullable();
            $table->string('ip_address')->nullable();
            $table->timestamps();

            $table->index(['product_key', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ad_orders');
    }
};
