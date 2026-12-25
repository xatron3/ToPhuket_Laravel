<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdOrder;
use App\Models\Content;
use App\Models\FormSubmission;
use App\Models\Media;
use App\Models\NotFoundLog;
use App\Models\Redirect;
use App\Models\Review;
use App\Models\Term;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalByType = Content::query()
            ->selectRaw('type, count(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $publishedByType = Content::query()
            ->published()
            ->selectRaw('type, count(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $recentContent = Content::query()
            ->with(['featuredImage', 'author'])
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get();

        $recentSubmissions = FormSubmission::query()->latest()->limit(5)->get();

        $totalContent = (int) $totalByType->sum();
        $publishedTotal = (int) $publishedByType->sum();

        $libraryStats = [
            ['label' => 'Media files', 'value' => Media::query()->count(), 'icon' => 'fa-images', 'url' => route('admin.media.index')],
            ['label' => 'Terms', 'value' => Term::query()->count(), 'icon' => 'fa-tags', 'url' => route('admin.terms.index')],
            ['label' => 'Redirects', 'value' => Redirect::query()->count(), 'icon' => 'fa-arrows-turn-right', 'url' => route('admin.redirects.index')],
            ['label' => '404 log', 'value' => NotFoundLog::query()->count(), 'icon' => 'fa-link-slash', 'url' => route('admin.not-found.index')],
            ['label' => 'Reviews', 'value' => Review::query()->count(), 'icon' => 'fa-star', 'url' => route('admin.reviews.index')],
            ['label' => 'Ad orders', 'value' => AdOrder::query()->count(), 'icon' => 'fa-receipt', 'url' => route('admin.advertise.orders.index')],
        ];

        return view('admin.dashboard', [
            'types' => Content::TYPE_LABELS,
            'totalByType' => $totalByType,
            'publishedByType' => $publishedByType,
            'totalContent' => $totalContent,
            'publishedTotal' => $publishedTotal,
            'draftsTotal' => max(0, $totalContent - $publishedTotal),
            'messagesCount' => FormSubmission::query()->count(),
            'pendingOrders' => AdOrder::query()->where('status', 'pending')->count(),
            'membersCount' => User::query()->where('is_admin', false)->where('is_author', false)->count(),
            'pendingReviews' => Review::query()->pending()->count(),
            'recentContent' => $recentContent,
            'recentSubmissions' => $recentSubmissions,
            'libraryStats' => $libraryStats,
        ]);
    }
}
