<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Content push (dev / staging -> live)
    |--------------------------------------------------------------------------
    |
    | The dev or staging site pushes content entries to the live site through
    | the token-protected /api/push/* endpoints. Both sites share the same
    | secret in CONTENT_PUSH_TOKEN: the live site accepts pushes with it and
    | the pushing site sends it as a bearer token. Leave the token empty to
    | disable the receive endpoints.
    |
    | CONTENT_PUSH_URL is the base URL of the live site and is only needed on
    | the site that pushes content (e.g. https://tophuket.com).
    |
    */

    'token' => env('CONTENT_PUSH_TOKEN'),

    'target_url' => env('CONTENT_PUSH_URL'),

    // Seconds. Media pushes send image files as base64, so allow a generous
    // timeout on slow connections.
    'connect_timeout' => (int) env('CONTENT_PUSH_CONNECT_TIMEOUT', 10),
    'timeout' => (int) env('CONTENT_PUSH_TIMEOUT', 120),

];
