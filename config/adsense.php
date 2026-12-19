<?php

/*
|--------------------------------------------------------------------------
| Google AdSense
|--------------------------------------------------------------------------
|
| Defaults for the AdSense ad units. Every value can be overridden in the
| admin area (Admin -> Site settings), which stores overrides in the
| `site_settings` table under the `adsense.*` keys.
|
| Nothing is rendered on the site until a valid publisher ID (ca-pub-…) is
| set, so these defaults can ship safely before the account is approved.
|
| Ad unit slot IDs are created in AdSense -> Ads -> By ad unit (Display ads,
| responsive). Use one unit per placement so reports show which placement
| earns what.
|
*/

return [

    // Master switch. Ads only render when this is on and the publisher ID
    // below is filled in.
    'enabled' => filter_var(env('ADSENSE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),

    // Publisher ID, e.g. ca-pub-1234567890123456 (a bare pub-… is accepted).
    'client' => env('ADSENSE_CLIENT'),

    // Numeric ad unit slot IDs, one per placement.
    'slots' => [
        'in_article' => env('ADSENSE_SLOT_IN_ARTICLE'),
        'article_end' => env('ADSENSE_SLOT_ARTICLE_END'),
        'sidebar' => env('ADSENSE_SLOT_SIDEBAR'),
        'in_feed' => env('ADSENSE_SLOT_IN_FEED'),
        'footer' => env('ADSENSE_SLOT_FOOTER'),
    ],

    // In-article placement: the first unit is inserted after this many
    // top-level paragraphs, then one every `every` paragraphs, up to `max`
    // units per article. Keeps ads away from the intro and inside the copy.
    'in_article' => [
        'first_after' => 3,
        'every' => 6,
        'max' => 2,
    ],

];
