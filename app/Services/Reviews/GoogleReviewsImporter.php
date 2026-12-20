<?php

namespace App\Services\Reviews;

use App\Models\Content;
use App\Models\Review;
use Carbon\Carbon;
use RuntimeException;
use Throwable;

/**
 * Imports Google Places reviews for a content item and stores the linked
 * Place ID on the item so the nightly command can keep them fresh.
 */
class GoogleReviewsImporter
{
    public function __construct(
        private readonly GooglePlacesClient $client,
    ) {}

    /**
     * Sync external reviews for a place.
     *
     * @return array{imported: int, updated: int, place_id: string, total: int}
     */
    public function sync(Content $content, ?string $placeId = null): array
    {
        $placeId = trim((string) ($placeId ?? $content->googlePlaceId()));

        if ($placeId === '') {
            throw new RuntimeException('No Google Place ID is set for this place.');
        }

        $this->storePlaceId($content, $placeId);

        $reviews = $this->client->fetchReviews($placeId);
        $imported = 0;
        $updated = 0;

        foreach ($reviews as $review) {
            $model = Review::query()->firstOrNew([
                'source' => Review::SOURCE_GOOGLE,
                'external_id' => $review['external_id'],
            ]);

            $model->fill([
                'content_id' => $content->id,
                'author_name' => $review['author_name'],
                'author_avatar_url' => $review['author_avatar_url'],
                'author_url' => $review['author_url'],
                'rating' => $review['rating'],
                'body' => $review['body'],
                'language' => $review['language'],
                'reviewed_at' => $this->parseDate($review['reviewed_at']),
                'status' => Review::STATUS_APPROVED,
            ]);

            if ($model->exists) {
                $updated++;
            } else {
                $imported++;
            }

            $model->save();
        }

        $content->meta()->updateOrCreate(
            ['name' => 'google_reviews_synced_at'],
            ['value' => now()->toDateTimeString()]
        );

        return [
            'imported' => $imported,
            'updated' => $updated,
            'place_id' => $placeId,
            'total' => count($reviews),
        ];
    }

    public function storePlaceId(Content $content, string $placeId): void
    {
        $content->meta()->updateOrCreate(
            ['name' => 'google_place_id'],
            ['value' => trim($placeId)]
        );
    }

    private function parseDate(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}
