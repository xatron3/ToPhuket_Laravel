<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Review;
use App\Services\Reviews\GooglePlacesClient;
use App\Services\Reviews\GoogleReviewsImporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * Links places to a Google Place ID and imports their public reviews.
 */
class GoogleReviewController extends Controller
{
    public function __construct(
        private readonly GoogleReviewsImporter $importer,
        private readonly GooglePlacesClient $client,
    ) {}

    public function index(Request $request): View
    {
        $reviewTypes = (array) config('members.review_types', []);
        $search = trim((string) $request->query('q', ''));
        $type = (string) $request->query('type', '');

        if (! in_array($type, $reviewTypes, true)) {
            $type = '';
        }

        $items = Content::query()
            ->whereIn('type', $reviewTypes)
            ->when($type !== '', fn (Builder $query) => $query->where('type', $type))
            ->when($search !== '', fn (Builder $query) => $query->where('title', 'like', '%'.$search.'%'))
            ->with(['meta', 'featuredImage'])
            ->withCount(['reviews as google_reviews_count' => fn (Builder $query) => $query->where('source', Review::SOURCE_GOOGLE)])
            ->orderBy('type')
            ->orderBy('title')
            ->paginate(20)
            ->withQueryString();

        return view('admin.reviews.google', [
            'items' => $items,
            'search' => $search,
            'type' => $type,
            'types' => collect(Content::TYPE_LABELS)->only($reviewTypes)->all(),
            'googleEnabled' => $this->client->enabled(),
        ]);
    }

    public function sync(Request $request, Content $content): RedirectResponse
    {
        $data = $request->validate([
            'place_id' => ['nullable', 'string', 'max:255'],
        ]);

        $placeId = trim((string) ($data['place_id'] ?? ''));

        if ($placeId === '') {
            if ($content->googlePlaceId() !== '') {
                $content->meta()->where('name', 'google_place_id')->delete();

                return back()->with('status', 'Google Place ID removed for '.$content->title.'.');
            }

            return back()->with('error', 'Enter a Google Place ID to sync reviews.');
        }

        try {
            $result = $this->importer->sync($content, $placeId);
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('status', "Synced {$result['total']} Google reviews for {$content->title} ({$result['imported']} new, {$result['updated']} updated).");
    }
}
