<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Review moderation for member reviews and imported external reviews.
 */
class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'status' => (string) $request->query('status', ''),
            'source' => (string) $request->query('source', ''),
            'type' => (string) $request->query('type', ''),
            'q' => trim((string) $request->query('q', '')),
        ];

        if ($filters['status'] !== '' && ! array_key_exists($filters['status'], Review::STATUS_LABELS)) {
            $filters['status'] = '';
        }

        if ($filters['source'] !== '' && ! array_key_exists($filters['source'], Review::SOURCE_LABELS)) {
            $filters['source'] = '';
        }

        if ($filters['type'] !== '' && ! in_array($filters['type'], (array) config('members.review_types', []), true)) {
            $filters['type'] = '';
        }

        $items = Review::query()
            ->with(['user.avatar', 'content'])
            ->when($filters['status'] !== '', fn (Builder $query) => $query->where('status', $filters['status']))
            ->when($filters['source'] === 'site', fn (Builder $query) => $query->fromSite())
            ->when($filters['source'] !== '' && $filters['source'] !== 'site', fn (Builder $query) => $query->where('source', $filters['source']))
            ->when($filters['type'] !== '', fn (Builder $query) => $query->whereHas('content', fn (Builder $content) => $content->where('type', $filters['type'])))
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $like = '%'.$filters['q'].'%';

                $query->where(function (Builder $inner) use ($like): void {
                    $inner->where('author_name', 'like', $like)
                        ->orWhere('title', 'like', $like)
                        ->orWhere('body', 'like', $like)
                        ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', $like)->orWhere('email', 'like', $like))
                        ->orWhereHas('content', fn (Builder $content) => $content->where('title', 'like', $like));
                });
            })
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.reviews.index', [
            'items' => $items,
            'filters' => $filters,
            'statusLabels' => Review::STATUS_LABELS,
            'sourceLabels' => Review::SOURCE_LABELS,
            'types' => collect(Content::TYPE_LABELS)->only((array) config('members.review_types', []))->all(),
            'pendingCount' => Review::query()->pending()->count(),
        ]);
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $review = Review::query()->findOrFail($id);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Review::STATUS_LABELS))],
        ]);

        $review->update(['status' => $data['status']]);

        return back()->with('status', 'Review marked as '.strtolower($review->statusLabel()).'.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $review = Review::query()->findOrFail($id);
        $review->delete();

        return back()->with('status', 'Review deleted.');
    }
}
