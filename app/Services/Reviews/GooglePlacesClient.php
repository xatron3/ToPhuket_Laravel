<?php

namespace App\Services\Reviews;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Thin client for the Google Places API (New) used to pull public reviews
 * for a place. Requests are rejected early when no API key is configured.
 */
class GooglePlacesClient
{
    public function enabled(): bool
    {
        return trim((string) config('members.google_places.key')) !== '';
    }

    /**
     * Reviews for a Google Place ID, normalised for the reviews table.
     *
     * @return array<int, array{external_id: string, author_name: string, author_avatar_url: string|null, author_url: string|null, rating: int, body: string, language: string|null, reviewed_at: string|null}>
     */
    public function fetchReviews(string $placeId): array
    {
        if (! $this->enabled()) {
            throw new RuntimeException('Google Places reviews are not configured. Add GOOGLE_PLACES_API_KEY to .env.');
        }

        $placeId = trim($placeId);

        if ($placeId === '') {
            throw new RuntimeException('A Google Place ID is required.');
        }

        try {
            $response = $this->request()->get(
                rtrim((string) config('members.google_places.endpoint'), '/').'/'.rawurlencode($placeId)
            );
        } catch (RequestException|ConnectionException $exception) {
            throw new RuntimeException('Google Places request failed: '.$exception->getMessage(), previous: $exception);
        }

        if ($response->failed()) {
            throw new RuntimeException('Google Places request failed with status '.$response->status().'.');
        }

        $reviews = [];

        foreach ((array) $response->json('reviews', []) as $review) {
            $normalised = is_array($review) ? $this->normalise($review) : null;

            if ($normalised !== null) {
                $reviews[] = $normalised;
            }
        }

        return $reviews;
    }

    private function request(): PendingRequest
    {
        return Http::withHeaders([
            'X-Goog-Api-Key' => (string) config('members.google_places.key'),
            'X-Goog-FieldMask' => 'reviews,rating,userRatingCount',
        ])
            ->acceptJson()
            ->timeout((int) config('members.google_places.timeout', 10))
            ->retry(2, 150);
    }

    /**
     * @param  array<string, mixed>  $review
     * @return array{external_id: string, author_name: string, author_avatar_url: string|null, author_url: string|null, rating: int, body: string, language: string|null, reviewed_at: string|null}|null
     */
    private function normalise(array $review): ?array
    {
        $rating = (int) ($review['rating'] ?? 0);
        $externalId = trim((string) ($review['name'] ?? ''));

        if ($rating < 1 || $rating > 5 || $externalId === '') {
            return null;
        }

        $attribution = is_array($review['authorAttribution'] ?? null) ? $review['authorAttribution'] : [];
        $text = is_array($review['text'] ?? null) ? (string) ($review['text']['text'] ?? '') : (string) ($review['text'] ?? '');
        $language = is_array($review['text'] ?? null) ? ($review['text']['languageCode'] ?? null) : ($review['languageCode'] ?? null);

        return [
            'external_id' => $externalId,
            'author_name' => trim((string) ($attribution['displayName'] ?? '')) ?: 'Google reviewer',
            'author_avatar_url' => isset($attribution['photoUri']) ? (string) $attribution['photoUri'] : null,
            'author_url' => isset($attribution['uri']) ? (string) $attribution['uri'] : null,
            'rating' => $rating,
            'body' => trim($text),
            'language' => $language !== null ? (string) $language : null,
            'reviewed_at' => isset($review['publishTime']) ? (string) $review['publishTime'] : null,
        ];
    }
}
