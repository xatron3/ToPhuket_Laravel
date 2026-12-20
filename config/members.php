<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Public member features
    |--------------------------------------------------------------------------
    |
    | Content types that visitors can save as favorites and review. Pages and
    | blog posts are editorial content and stay read-only.
    |
    */

    'favorite_types' => ['beach', 'activity', 'city', 'club', 'hotel', 'restaurant'],

    'review_types' => ['beach', 'activity', 'city', 'club', 'hotel', 'restaurant'],

    /*
    |--------------------------------------------------------------------------
    | Reviews
    |--------------------------------------------------------------------------
    |
    | When auto_approve is true member reviews publish immediately and admins
    | can reject them later. When false every review waits for moderation.
    |
    */

    'reviews' => [
        'auto_approve' => (bool) env('REVIEWS_AUTO_APPROVE', true),
        'body_min' => 10,
        'body_max' => 3000,
        'title_max' => 120,
    ],

    /*
    |--------------------------------------------------------------------------
    | External reviews
    |--------------------------------------------------------------------------
    |
    | Google Places API (New) is used to import public reviews for a place.
    | Set GOOGLE_PLACES_API_KEY to enable syncing; the admin picker still lets
    | editors store a Place ID per place while the key is missing.
    |
    */

    'google_places' => [
        'key' => env('GOOGLE_PLACES_API_KEY'),
        'endpoint' => 'https://places.googleapis.com/v1/places',
        'timeout' => 10,
    ],

];
