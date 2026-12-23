<?php

/*
|--------------------------------------------------------------------------
| Affiliate links (CJ Affiliate / Booking.com)
|--------------------------------------------------------------------------
|
| Defaults for the affiliate link builder. Every value can be overridden in
| the admin area (Admin -> Affiliate links), which stores overrides in the
| `site_settings` table under the `affiliate.*` keys.
|
| CJ links look like:
|   https://www.anrdoezrs.net/click-<publisher-id>-<link-id>?sid=<sub-id>&url=<destination>
|
| The publisher ID (PID), Booking.com link ID and a CJ Personal Access Token
| are created in the CJ Account Manager / CJ Developer Portal.
|
*/

return [

    // Master switch. Links are only wrapped when this is on and both the
    // publisher ID and Booking.com link ID are filled in.
    'enabled' => filter_var(env('AFFILIATE_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    // CJ publisher ID (PID), e.g. 101899632.
    'publisher_id' => env('CJ_PUBLISHER_ID'),

    // The Booking.com advertiser/link id from a real CJ link
    // (https://<domain>/click-<PID>-<LINK_ID>...).
    'booking_link_id' => env('CJ_BOOKING_LINK_ID'),

    // CJ tracking domain. Any of the CJ click domains works
    // (www.anrdoezrs.net, www.jdoqocy.com, www.tkqlhce.com, ...).
    'click_domain' => env('CJ_CLICK_DOMAIN', 'www.anrdoezrs.net'),

    // CJ company ID (cid) for your publisher account, used by the GraphQL
    // Product Feed API.
    'company_id' => env('CJ_COMPANY_ID'),

    // CJ Personal Access Token (developers.cj.com -> Personal Access Tokens).
    'access_token' => env('CJ_PERSONAL_ACCESS_TOKEN'),

    // Optional Booking.com native aid. When set it is appended to the
    // destination URL before CJ wraps it.
    'booking_aid' => env('BOOKING_AID'),

    // Prefix for the CJ sub-ID (sid) so placements are easy to recognise in
    // CJ reports, e.g. "tophuket-hotel-kata-beach-resort".
    'sid_prefix' => env('AFFILIATE_SID_PREFIX', 'tophuket'),

    // Optional exact link template imported from a real CJ tracking link.
    // Placeholders: {url} (raw destination), {url_encoded} (encoded
    // destination) and {sid} (sub-ID). When empty, the click URL is built
    // from the publisher ID, Booking.com link ID and click domain above.
    'link_template' => env('CJ_LINK_TEMPLATE'),

    // Maximum length of the generated sub-ID.
    'sid_max_length' => 100,

    // Hosts that belong to the Booking.com program. Only URLs on these
    // hosts are wrapped with the Booking.com CJ link.
    'hosts' => [
        'booking.com',
    ],

    'booking_base_url' => 'https://www.booking.com',

    // Default stay dates added to Booking.com hotel/search links so live
    // availability and prices are shown immediately. Dates are calculated in
    // the destination timezone (Phuket), with check-in 30 days ahead and a
    // default stay of 7 nights.
    'booking_timezone' => env('AFFILIATE_BOOKING_TIMEZONE', 'Asia/Bangkok'),
    'booking_checkin_offset_days' => (int) env('AFFILIATE_BOOKING_CHECKIN_OFFSET_DAYS', 30),
    'booking_stay_nights' => (int) env('AFFILIATE_BOOKING_STAY_NIGHTS', 7),

    // GraphQL endpoints (CJ developer portal).
    'endpoints' => [
        'products' => 'https://ads.api.cj.com/query',
        'commissions' => 'https://commissions.api.cj.com/query',
        'programs' => 'https://programs.api.cj.com/query',
    ],

    // Seconds. CJ allows 500 product-search calls per 5 minutes, so search
    // results are cached briefly to stay well inside that limit.
    'timeout' => (int) env('CJ_TIMEOUT', 15),
    'cache_ttl' => (int) env('AFFILIATE_CACHE_TTL', 600),

];
