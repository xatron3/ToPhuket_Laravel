<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Services\SeoBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Saved places for signed-in members.
 */
class FavoriteController extends Controller
{
    public function index(Request $request): View
    {
        $favorites = $request->user()
            ->favoriteContents()
            ->published()
            ->with(['featuredImage', 'meta'])
            ->orderByDesc('favorites.created_at')
            ->paginate(12)
            ->withQueryString();

        return view('account.favorites', [
            'favorites' => $favorites,
            'seo' => SeoBuilder::simple('My favorites', 'Places you have saved on ToPhuket.', '/account/favorites/'),
        ]);
    }

    public function toggle(Request $request, Content $content): RedirectResponse
    {
        abort_unless($content->isFavoritable() && $content->status === 'publish', 404);

        $user = $request->user();
        $existing = $user->favorites()->where('content_id', $content->id)->first();

        if ($existing) {
            $existing->delete();

            return back()->with('status', 'Removed '.$content->title.' from your favorites.');
        }

        $user->favorites()->create(['content_id' => $content->id]);

        return back()->with('status', 'Saved '.$content->title.' to your favorites.');
    }
}
