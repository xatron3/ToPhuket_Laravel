<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotFoundLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The 404 report: missing URLs ordered by traffic so an admin can turn any
 * path that still gets hits into a redirect.
 */
class NotFoundLogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $items = NotFoundLog::query()
            ->when($search !== '', fn ($query) => $query->where('path', 'like', "%{$search}%"))
            ->orderByDesc('hits')
            ->orderByDesc('last_seen_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.not-found.index', [
            'items' => $items,
            'search' => $search,
            'totalEntries' => NotFoundLog::query()->count(),
            'totalHits' => (int) NotFoundLog::query()->sum('hits'),
        ]);
    }

    public function destroy(int $id): RedirectResponse
    {
        NotFoundLog::query()->findOrFail($id)->delete();

        return redirect()->route('admin.not-found.index')->with('status', '404 log entry removed.');
    }

    public function clear(): RedirectResponse
    {
        NotFoundLog::query()->delete();

        return redirect()->route('admin.not-found.index')->with('status', '404 log cleared.');
    }
}
