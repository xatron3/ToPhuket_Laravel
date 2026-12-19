<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdProduct;
use App\Models\AdProductVariant;
use App\Support\Advertise;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin pricing screen for advertising products and banner placements.
 * Prices are stored in cents and edited in USD on this page.
 */
class AdProductController extends Controller
{
    public function index(): View
    {
        $products = AdProduct::query()->with('variants')->ordered()->get();

        return view('admin.advertise.products.index', [
            'products' => $products,
            'stripeReady' => Advertise::stripeConfigured(),
            'webhookReady' => Advertise::webhookConfigured(),
            'autoActivateBanners' => filter_var(Settings::get('advertise.auto_activate_banners', '1'), FILTER_VALIDATE_BOOLEAN),
            'discountPercent' => Advertise::globalDiscountPercent(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'products' => ['required', 'array'],
            'products.*.name' => ['required', 'string', 'max:190'],
            'products.*.tagline' => ['nullable', 'string', 'max:255'],
            'products.*.description' => ['nullable', 'string', 'max:5000'],
            'products.*.price' => ['required', 'numeric', 'min:0', 'max:100000'],
            'products.*.min_quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'products.*.max_quantity' => ['required', 'integer', 'min:1', 'max:9999'],
            'products.*.is_active' => ['nullable', 'boolean'],
            'products.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'variants' => ['nullable', 'array'],
            'variants.*.label' => ['required', 'string', 'max:190'],
            'variants.*.description' => ['nullable', 'string', 'max:255'],
            'variants.*.price' => ['required', 'numeric', 'min:0', 'max:100000'],
            'variants.*.is_active' => ['nullable', 'boolean'],
            'variants.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'auto_activate_banners' => ['nullable', 'boolean'],
            'discount_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        foreach ($data['products'] as $productId => $row) {
            $product = AdProduct::query()->find((int) $productId);

            if (! $product) {
                continue;
            }

            $min = max(1, (int) $row['min_quantity']);
            $max = max($min, (int) $row['max_quantity']);

            if ($product->unit === 'one_time') {
                $min = 1;
                $max = 1;
            }

            $product->fill([
                'name' => $row['name'],
                'tagline' => $row['tagline'] ?? null,
                'description' => $row['description'] ?? null,
                'price_cents' => (int) round((float) $row['price'] * 100),
                'min_quantity' => $min,
                'max_quantity' => $max,
                'is_active' => ! empty($row['is_active']),
                'sort_order' => (int) ($row['sort_order'] ?? 0),
            ])->save();
        }

        foreach ((array) ($data['variants'] ?? []) as $variantId => $row) {
            $variant = AdProductVariant::query()->find((int) $variantId);

            if (! $variant) {
                continue;
            }

            $variant->fill([
                'label' => $row['label'],
                'description' => $row['description'] ?? null,
                'price_cents' => (int) round((float) $row['price'] * 100),
                'is_active' => ! empty($row['is_active']),
                'sort_order' => (int) ($row['sort_order'] ?? 0),
            ])->save();
        }

        Settings::set('advertise.auto_activate_banners', $request->boolean('auto_activate_banners') ? '1' : '0');

        if ($request->has('discount_percent')) {
            $discountPercent = max(0, min(100, (int) ($data['discount_percent'] ?? 0)));
            Settings::set('advertise.discount_percent', (string) $discountPercent);
        }

        return redirect()->route('admin.advertise.products.index')->with('status', 'Products and pricing saved.');
    }
}
