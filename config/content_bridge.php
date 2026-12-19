<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Content bridge (Spacestation)
    |--------------------------------------------------------------------------
    |
    | Spacestation (the motherboard) pulls this site's content inventory through
    | the token-protected /api/bridge/* endpoints. The same token must be stored
    | in Spacestation's SEO plugin settings. Leave it empty to disable the
    | bridge endpoints entirely.
    |
    */

    'token' => env('CONTENT_BRIDGE_TOKEN'),

];
