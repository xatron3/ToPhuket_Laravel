<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdOrder;
use App\Models\AdProduct;
use App\Models\Content;
use App\Services\Advertise\AdvertiseService;
use App\Support\Advertise;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin advertising orders: list with revenue stats, order detail and the
 * semi-automated fulfilment controls (link content, set run dates, status).
 */
class AdOrderController extends Controller
{
    public function __construct(private readonly AdvertiseService $advertise) {}

    public function index(Request $request): View
    {
        $status = trim((string) $request->query('status', ''));
        $product = trim((string) $request->query('product', ''));
        $search = trim((string) $request->query('q', ''));

        $orders = AdOrder::query()
            ->with(['banner', 'content'])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($product !== '', fn ($query) => $query->where('product_key', $product))
            ->when($search !== '', fn ($query) => $query->where(
                fn ($inner) => $inner->where('reference', 'like', "%{$search}%")
                    ->orWhere('advertiser_name', 'like', "%{$search}%")
                    ->orWhere('advertiser_email', 'like', "%{$search}%")
                    ->orWhere('company', 'like', "%{$search}%")
            ))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $revenueCents = (int) AdOrder::query()
            ->whereNotNull('paid_at')
            ->whereIn('status', AdOrder::PAID_STATUSES)
            ->sum('total_cents');

        $stats = [
            'revenue' => Advertise::moneyExact($revenueCents),
            'needs_fulfilment' => AdOrder::query()->where('status', AdOrder::STATUS_PAID)->count(),
            'active' => AdOrder::query()->where('status', AdOrder::STATUS_ACTIVE)->count(),
            'pending' => AdOrder::query()->where('status', AdOrder::STATUS_PENDING)->count(),
        ];

        return view('admin.advertise.orders.index', [
            'orders' => $orders,
            'stats' => $stats,
            'status' => $status,
            'product' => $product,
            'search' => $search,
            'statuses' => AdOrder::STATUS_LABELS,
            'products' => AdProduct::query()->orderBy('sort_order')->get(['key', 'name']),
        ]);
    }

    public function show(int $id): View
    {
        $order = AdOrder::query()->with(['product', 'content', 'banner'])->findOrFail($id);

        $contentOptions = collect();
        $contentType = $order->contentType();

        if ($contentType !== null) {
            $class = Content::modelClassForType($contentType);

            if ($class !== null) {
                $contentOptions = $class::query()->orderBy('title')->get(['id', 'title', 'slug', 'status']);
            }
        } elseif ($order->product_key === 'backlink') {
            $contentOptions = Content::query()->orderBy('type')->orderBy('title')->get(['id', 'title', 'slug', 'type', 'status']);
        }

        return view('admin.advertise.orders.show', [
            'order' => $order,
            'statuses' => AdOrder::STATUS_LABELS,
            'contentOptions' => $contentOptions,
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $order = AdOrder::query()->with(['banner', 'content'])->findOrFail($id);

        $endsRules = ['nullable', 'date'];

        if ($request->filled('starts_at')) {
            $endsRules[] = 'after_or_equal:starts_at';
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(AdOrder::STATUS_LABELS))],
            'content_id' => ['nullable', 'integer', 'exists:contents,id'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => $endsRules,
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $this->advertise->updateFromAdmin($order, $data);

        return redirect()->route('admin.advertise.orders.show', $order->id)->with('status', 'Order updated.');
    }
}
