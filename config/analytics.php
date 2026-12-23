<?php

/*
|--------------------------------------------------------------------------
| Analytics
|--------------------------------------------------------------------------
|
| Google tag (gtag.js / Google Tag Manager) settings. The tag is output in
| the <head> of every public page as soon as a valid tag ID is configured,
| so analytics works without any further setup.
|
| Set GOOGLE_TAG_ENABLED=false to keep local or staging traffic out of the
| reports. The ID can be changed without touching code by setting
| GOOGLE_TAG_ID in the .env file.
|
*/

return [

    // Master switch. The tag only renders when this is on and the tag ID
    // below is valid.
    'enabled' => filter_var(env('GOOGLE_TAG_ENABLED', true), FILTER_VALIDATE_BOOLEAN),

    // Google tag ID, e.g. G-71LW8B6PL1 (GA4), GT-…, GTM-… or AW-… (Ads).
    'google_tag_id' => env('GOOGLE_TAG_ID', 'G-71LW8B6PL1'),

];
