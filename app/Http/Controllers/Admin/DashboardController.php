<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdOrder;
use App\Models\Content;
use App\Models\FormSubmission;
use App\Models\Media;
use App\Models\Redirect;
use App\Models\Term;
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

        $libraryStats = [
            ['label' => 'Ad orders', 'value' => AdOrder::query()->count(), 'icon' => 'fa-receipt', 'url' => route('admin.advertise.orders.index')],
            ['label' => 'Media files', 'value' => Media::query()->count(), 'icon' => 'fa-images', 'url' => route('admin.media.index')],
            ['label' => 'Terms', 'value' => Term::query()->count(), 'icon' => 'fa-tags', 'url' => route('admin.terms.index')],
            ['label' => 'Redirects', 'value' => Redirect::query()->count(), 'icon' => 'fa-arrows-turn-right', 'url' => route('admin.redirects.index')],
            ['label' => 'Messages', 'value' => FormSubmission::query()->count(), 'icon' => 'fa-inbox', 'url' => route('admin.submissions.index')],
        ];

        return view('admin.dashboard', [
            'types' => Content::TYPE_LABELS,
            'totalByType' => $totalByType,
            'publishedByType' => $publishedByType,
            'recentContent' => $recentContent,
            'recentSubmissions' => $recentSubmissions,
            'libraryStats' => $libraryStats,
        ]);
    }
}
