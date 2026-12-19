<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdBanner;
use App\Models\AdOrder;
use App\Services\Advertise\AdvertiseService;
use App\Support\Advertise;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin banner management: review uploaded creatives, pause/activate
 * campaigns and see click/impression performance.
 */
class AdBannerController extends Controller
{
    public function __construct(private readonly AdvertiseService $advertise) {}

    public function index(Request $request): View
    {
        $status = trim((string) $request->query('status', ''));
        $placement = trim((string) $request->query('placement', ''));
        $search = trim((string) $request->query('q', ''));

        $banners = AdBanner::query()
            ->with('order')
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($placement !== '', fn ($query) => $query->where('placement', $placement))
            ->when($search !== '', fn ($query) => $query->where(
                fn ($inner) => $inner->where('advertiser_name', 'like', "%{$search}%")
                    ->orWhere('link_url', 'like', "%{$search}%")
            ))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'active' => AdBanner::query()->active()->count(),
            'pending' => AdBanner::query()->where('status', AdBanner::STATUS_PENDING)->count(),
            'impressions' => (int) AdBanner::query()->sum('impressions'),
            'clicks' => (int) AdBanner::query()->sum('clicks'),
        ];

        return view('admin.advertise.banners.index', [
            'banners' => $banners,
            'stats' => $stats,
            'status' => $status,
            'placement' => $placement,
            'search' => $search,
            'statuses' => AdBanner::STATUS_LABELS,
            'placements' => Advertise::placements(),
        ]);
    }

    public function edit(int $id): View
    {
        return view('admin.advertise.banners.edit', [
            'banner' => AdBanner::query()->with('order')->findOrFail($id),
            'statuses' => AdBanner::STATUS_LABELS,
            'placements' => Advertise::placements(),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $banner = AdBanner::query()->with('order')->findOrFail($id);

        $endsRules = ['nullable', 'date'];

        if ($request->filled('starts_at')) {
            $endsRules[] = 'after_or_equal:starts_at';
        }

        $data = $request->validate([
            'placement' => ['required', Rule::in(array_keys(Advertise::placements()))],
            'link_url' => ['required', 'url:http,https', 'max:500'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(array_keys(AdBanner::STATUS_LABELS))],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => $endsRules,
        ]);

        $banner->fill([
            'placement' => $data['placement'],
            'link_url' => $data['link_url'],
            'alt_text' => $data['alt_text'] ?? null,
            'status' => $data['status'],
            'starts_at' => $request->filled('starts_at') ? Carbon::parse((string) $request->input('starts_at')) : $banner->starts_at,
            'ends_at' => $request->filled('ends_at') ? Carbon::parse((string) $request->input('ends_at')) : $banner->ends_at,
        ]);

        $order = $banner->order;

        if ($banner->status === AdBanner::STATUS_ACTIVE) {
            $banner->starts_at = $banner->starts_at ?? now();

            if ($banner->ends_at === null && $order) {
                $banner->ends_at = $this->advertise->calculateEndsAt($order, $banner->starts_at);
            }
        }

        $banner->save();

        if ($order) {
            if ($banner->status === AdBanner::STATUS_ACTIVE && in_array($order->status, [AdOrder::STATUS_PENDING, AdOrder::STATUS_PAID], true)) {
                $order->forceFill([
                    'status' => AdOrder::STATUS_ACTIVE,
                    'starts_at' => $order->starts_at ?? $banner->starts_at,
                    'ends_at' => $order->ends_at ?? $banner->ends_at,
                ])->save();
            } elseif ($banner->status === AdBanner::STATUS_EXPIRED && $order->status === AdOrder::STATUS_ACTIVE) {
                $order->forceFill(['status' => AdOrder::STATUS_COMPLETED])->save();
            } elseif ($banner->status === AdBanner::STATUS_REJECTED && $order->status !== AdOrder::STATUS_COMPLETED) {
                $order->forceFill(['status' => AdOrder::STATUS_CANCELLED])->save();
            }
        }

        return redirect()->route('admin.advertise.banners.edit', $banner->id)->with('status', 'Banner updated.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $banner = AdBanner::query()->findOrFail($id);

        if ($banner->image_path !== '' && Storage::disk('public')->exists($banner->image_path)) {
            Storage::disk('public')->delete($banner->image_path);
        }

        $banner->delete();

        return redirect()->route('admin.advertise.banners.index')->with('status', 'Banner deleted.');
    }
}
