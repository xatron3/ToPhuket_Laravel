<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Review;
use App\Services\SeoBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Member reviews: writing, editing and removing a review for a place.
 */
class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $reviews = $request->user()
            ->reviews()
            ->with(['content.featuredImage', 'content.meta'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('account.reviews', [
            'reviews' => $reviews,
            'seo' => SeoBuilder::simple('My reviews', 'Reviews you have written on ToPhuket.', '/account/reviews/'),
        ]);
    }

    public function store(Request $request, Content $content): RedirectResponse
    {
        abort_unless($content->isReviewable() && $content->status === 'publish', 404);

        $user = $request->user();

        if ($content->reviews()->where('user_id', $user->getKey())->exists()) {
            return back()->withFragment('reviews')
                ->with('error', 'You have already reviewed '.$content->title.'. Edit your review below.');
        }

        $data = $this->validateReview($request);
        $approved = (bool) config('members.reviews.auto_approve', true);

        $content->reviews()->create([
            'user_id' => $user->getKey(),
            'source' => Review::SOURCE_SITE,
            'rating' => $data['rating'],
            'title' => $data['title'] ?? null,
            'body' => $data['body'],
            'status' => $approved ? Review::STATUS_APPROVED : Review::STATUS_PENDING,
            'reviewed_at' => now(),
            'ip_address' => $request->ip(),
        ]);

        return back()->withFragment('reviews')->with(
            'status',
            $approved
                ? 'Thanks! Your review is now live.'
                : 'Thanks! Your review has been submitted and is awaiting moderation.'
        );
    }

    public function update(Request $request, Review $review): RedirectResponse
    {
        abort_unless($review->user_id !== null && (int) $review->user_id === (int) $request->user()->getKey(), 403);

        $data = $this->validateReview($request);
        $approved = (bool) config('members.reviews.auto_approve', true);

        $review->update([
            'rating' => $data['rating'],
            'title' => $data['title'] ?? null,
            'body' => $data['body'],
            'status' => $approved ? Review::STATUS_APPROVED : Review::STATUS_PENDING,
            'ip_address' => $request->ip(),
        ]);

        return back()->withFragment('reviews')->with('status', 'Your review has been updated.');
    }

    public function destroy(Request $request, Review $review): RedirectResponse
    {
        abort_unless($review->user_id !== null && (int) $review->user_id === (int) $request->user()->getKey(), 403);

        $title = $review->content?->title;
        $review->delete();

        return back()->withFragment('reviews')->with('status', 'Your review'.($title ? ' of '.$title : '').' has been deleted.');
    }

    /**
     * @return array{rating: int, title: string|null, body: string}
     */
    private function validateReview(Request $request): array
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['nullable', 'string', 'max:'.(int) config('members.reviews.title_max', 120)],
            'body' => [
                'required',
                'string',
                'min:'.(int) config('members.reviews.body_min', 10),
                'max:'.(int) config('members.reviews.body_max', 3000),
            ],
        ]);

        return [
            'rating' => (int) $data['rating'],
            'title' => isset($data['title']) ? trim((string) $data['title']) : null,
            'body' => trim((string) $data['body']),
        ];
    }
}
