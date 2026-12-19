<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Insert the default advertise products and banner placements from
     * config/advertise.php. Prices and active state can then be edited in
     * Admin -> Advertise -> Products & pricing.
     */
    public function up(): void
    {
        $now = now();

        foreach ((array) config('advertise.products', []) as $key => $definition) {
            $existingId = DB::table('ad_products')->where('key', $key)->value('id');

            $product = [
                'key' => $key,
                'name' => (string) ($definition['name'] ?? ucfirst(str_replace('_', ' ', $key))),
                'slug' => (string) ($definition['slug'] ?? str_replace('_', '-', $key)),
                'tagline' => $definition['tagline'] ?? null,
                'description' => $definition['description'] ?? null,
                'unit' => (string) ($definition['unit'] ?? 'month'),
                'price_cents' => (int) ($definition['price_cents'] ?? 0),
                'min_quantity' => (int) ($definition['min_quantity'] ?? 1),
                'max_quantity' => isset($definition['max_quantity']) ? (int) $definition['max_quantity'] : null,
                'is_active' => true,
                'sort_order' => (int) ($definition['sort_order'] ?? 0),
                'updated_at' => $now,
            ];

            if ($existingId) {
                DB::table('ad_products')->where('id', $existingId)->update($product);
                $productId = (int) $existingId;
            } else {
                $product['created_at'] = $now;
                $productId = (int) DB::table('ad_products')->insertGetId($product);
            }

            foreach ((array) ($definition['variants'] ?? []) as $variantKey => $variant) {
                $existingVariantId = DB::table('ad_product_variants')
                    ->where('ad_product_id', $productId)
                    ->where('key', $variantKey)
                    ->value('id');

                $row = [
                    'ad_product_id' => $productId,
                    'key' => $variantKey,
                    'label' => (string) ($variant['label'] ?? ucfirst($variantKey)),
                    'description' => $variant['description'] ?? null,
                    'price_cents' => (int) ($variant['price_cents'] ?? 0),
                    'is_active' => true,
                    'sort_order' => (int) ($variant['sort_order'] ?? 0),
                    'updated_at' => $now,
                ];

                if ($existingVariantId) {
                    DB::table('ad_product_variants')->where('id', $existingVariantId)->update($row);
                } else {
                    $row['created_at'] = $now;
                    DB::table('ad_product_variants')->insert($row);
                }
            }
        }
    }

    /**
     * Remove the seeded products (and their variants/orders) on rollback.
     */
    public function down(): void
    {
        $keys = array_keys((array) config('advertise.products', []));
        $ids = DB::table('ad_products')->whereIn('key', $keys)->pluck('id')->all();

        if ($ids !== []) {
            DB::table('ad_product_variants')->whereIn('ad_product_id', $ids)->delete();
            DB::table('ad_products')->whereIn('id', $ids)->delete();
        }
    }
};
