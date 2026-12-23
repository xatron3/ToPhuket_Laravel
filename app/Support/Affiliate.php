<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Builds tracked affiliate links for outbound Booking.com URLs (CJ Affiliate).
 *
 * Values are read from the `affiliate.*` rows in `site_settings` (managed in
 * Admin -> Affiliate links) with config/affiliate.php (env) as the fallback.
 */
class Affiliate
{
    public const SETTING_PREFIX = 'affiliate.';

    protected const DEFAULT_CLICK_DOMAIN = 'www.anrdoezrs.net';

    /**
     * Whether links are wrapped: the master switch is on and a CJ link
     * template can be built (from the IDs or an imported CJ tracking link).
     */
    public static function enabled(): bool
    {
        return filter_var(self::config('enabled'), FILTER_VALIDATE_BOOLEAN)
            && self::linkTemplate() !== null;
    }

    /**
     * Read an affiliate setting: stored override first, config/env fallback.
     */
    public static function config(string $key, mixed $default = null): mixed
    {
        $value = Settings::get(self::SETTING_PREFIX.$key);

        if ($value === null || $value === '') {
            $value = config('affiliate.'.$key, $default);
        }

        return $value;
    }

    public static function publisherId(): string
    {
        return trim((string) self::config('publisher_id'));
    }

    /**
     * Booking.com advertiser/link ID used in the CJ click URL.
     */
    public static function linkId(): string
    {
        return trim((string) self::config('booking_link_id'));
    }

    public static function clickDomain(): string
    {
        $domain = trim((string) self::config('click_domain'));
        $domain = ltrim((string) preg_replace('#^https?://#i', '', $domain), '/');
        $domain = rtrim($domain, '/');

        return $domain !== '' ? $domain : self::DEFAULT_CLICK_DOMAIN;
    }

    public static function companyId(): string
    {
        return trim((string) self::config('company_id'));
    }

    public static function accessToken(): string
    {
        return trim((string) self::config('access_token'));
    }

    public static function bookingAid(): string
    {
        return trim((string) self::config('booking_aid'));
    }

    public static function sidPrefix(): string
    {
        $prefix = trim((string) self::config('sid_prefix'), '-_ ');

        if ($prefix === '') {
            $prefix = Str::slug((string) config('site.name', 'site')) ?: 'site';
        }

        return $prefix;
    }

    /**
     * Whether the CJ GraphQL Product Feed API can be queried.
     */
    public static function apiConfigured(): bool
    {
        return self::accessToken() !== '' && self::companyId() !== '';
    }

    /**
     * Whether the given URL points at Booking.com (or one of its subdomains).
     */
    public static function isBookingUrl(?string $url): bool
    {
        $host = self::host($url);

        if ($host === '') {
            return false;
        }

        foreach ((array) config('affiliate.hosts', ['booking.com']) as $allowed) {
            $allowed = strtolower(ltrim((string) $allowed, '.'));

            if ($allowed !== '' && ($host === $allowed || str_ends_with($host, '.'.$allowed))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether a URL is already a CJ tracking URL for this publisher.
     */
    public static function isAffiliateUrl(?string $url): bool
    {
        $url = trim((string) $url);

        if ($url === '' || ! self::enabled()) {
            return false;
        }

        $host = self::host($url);
        $domain = strtolower(self::clickDomain());

        if (($host === $domain || str_ends_with($host, '.'.$domain)) && str_contains($url, '/click-'.self::publisherId().'-')) {
            return true;
        }

        if (self::publisherId() !== '' && str_contains($url, '/links/'.self::publisherId().'/type/dlg')) {
            return true;
        }

        return str_contains($url, '/click-'.self::publisherId().'-') && str_contains($url, 'sid=');
    }

    /**
     * Wrap a Booking.com URL in the CJ click URL. Non-Booking.com URLs are
     * returned unchanged so the Booking.com program link is never misused.
     */
    public static function wrap(?string $url, string $placement = ''): string
    {
        $url = trim((string) $url);

        if ($url === '' || ! self::isBookingUrl($url)) {
            return $url;
        }

        if (! self::enabled() || self::isAffiliateUrl($url)) {
            return $url;
        }

        $template = self::linkTemplate();

        if ($template === null) {
            return $url;
        }

        $destination = self::withBookingAid($url);

        return strtr($template, [
            '{url}' => $destination,
            '{url_encoded}' => rawurlencode($destination),
            '{sid}' => rawurlencode(self::sid($placement)),
        ]);
    }

    /**
     * Tracked link to a Booking.com search, optionally with stay details.
     *
     * @param  array{checkin?: ?string, checkout?: ?string, adults?: ?int, children?: ?int, rooms?: ?int, currency?: ?string, lang?: ?string}  $options
     */
    public static function bookingSearchUrl(string $query, array $options = [], string $placement = 'search'): string
    {
        $defaults = self::defaultStayDates();
        $checkin = $options['checkin'] ?? null;
        $checkout = $options['checkout'] ?? null;

        if ($checkin === null || $checkin === '') {
            $checkin = $defaults['checkin'];
        }

        if ($checkout === null || $checkout === '') {
            $checkout = self::checkoutDate((string) $checkin, $defaults['checkout']);
        }

        $params = array_filter([
            'ss' => trim($query),
            'checkin' => $checkin,
            'checkout' => $checkout,
            'group_adults' => $options['adults'] ?? null,
            'group_children' => $options['children'] ?? null,
            'no_rooms' => $options['rooms'] ?? null,
            'selected_currency' => $options['currency'] ?? null,
            'lang' => $options['lang'] ?? null,
        ], static fn ($value) => $value !== null && $value !== '');

        $base = rtrim((string) config('affiliate.booking_base_url', 'https://www.booking.com'), '/');

        return self::wrap($base.'/searchresults.html?'.http_build_query($params), $placement);
    }

    /**
     * Default Booking.com stay dates: check-in 30 days ahead, 7 nights.
     *
     * @return array{checkin: string, checkout: string}
     */
    public static function defaultStayDates(): array
    {
        $timezone = (string) config('affiliate.booking_timezone', 'Asia/Bangkok');
        $offset = max(0, (int) config('affiliate.booking_checkin_offset_days', 30));
        $nights = max(1, (int) config('affiliate.booking_stay_nights', 7));
        $checkin = now($timezone)->startOfDay()->addDays($offset);

        return [
            'checkin' => $checkin->toDateString(),
            'checkout' => $checkin->copy()->addDays($nights)->toDateString(),
        ];
    }

    /**
     * Append default check-in/check-out dates to a Booking.com hotel or search
     * URL when they are not already present. Other Booking.com URLs (for
     * example attractions) are returned unchanged.
     */
    public static function withStayDates(?string $url): string
    {
        $url = trim((string) $url);

        if ($url === '' || ! self::isBookingUrl($url)) {
            return $url;
        }

        $path = strtolower((string) parse_url($url, PHP_URL_PATH));

        if (! str_contains($path, '/hotel/') && ! str_contains($path, 'searchresults')) {
            return $url;
        }

        $fragment = '';

        if (str_contains($url, '#')) {
            [$url, $fragment] = explode('#', $url, 2);
            $fragment = '#'.$fragment;
        }

        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        if (! empty($query['checkin']) && ! empty($query['checkout'])) {
            return $url.$fragment;
        }

        $defaults = self::defaultStayDates();

        if (empty($query['checkin'])) {
            $query['checkin'] = $defaults['checkin'];
        }

        if (empty($query['checkout'])) {
            $query['checkout'] = self::checkoutDate((string) $query['checkin'], $defaults['checkout']);
        }

        $base = explode('?', $url, 2)[0];

        return $base.'?'.http_build_query($query).$fragment;
    }

    protected static function checkoutDate(string $checkin, string $fallback): string
    {
        try {
            $nights = max(1, (int) config('affiliate.booking_stay_nights', 7));

            return Carbon::parse($checkin)->addDays($nights)->toDateString();
        } catch (\Throwable) {
            return $fallback;
        }
    }

    /**
     * The HTML `rel` attribute for an outbound link. Tracked CJ links are
     * marked `sponsored` (required for paid links by Google).
     */
    public static function rel(?string $url): string
    {
        $url = trim((string) $url);

        if ($url === '' || ! preg_match('#^https?://#i', $url)) {
            return '';
        }

        return self::isAffiliateUrl($url)
            ? 'sponsored nofollow noopener'
            : 'noopener nofollow';
    }

    /**
     * Normalised CJ sub-ID built from the prefix and placement, e.g.
     * "tophuket-hotel-kata-beach-resort".
     */
    public static function sid(string $placement = ''): string
    {
        $prefix = self::sidPrefix();
        $placement = trim($placement);
        $raw = $placement === '' ? $prefix : $prefix.'-'.$placement;

        $slug = strtolower((string) preg_replace('/[^A-Za-z0-9._-]+/', '-', $raw));
        $slug = trim((string) preg_replace('/-+/', '-', $slug), '-');

        $max = max(8, (int) config('affiliate.sid_max_length', 100));

        return $slug === '' ? 'site' : substr($slug, 0, $max);
    }

    /**
     * The CJ link template used to wrap destinations, or null when the
     * publisher ID / link ID are missing.
     *
     * Placeholders: {url} (raw destination), {url_encoded} (encoded
     * destination) and {sid} (sub-ID).
     */
    public static function linkTemplate(): ?string
    {
        $template = trim((string) self::config('link_template'));

        if ($template !== '' && (str_contains($template, '{url}') || str_contains($template, '{url_encoded}'))) {
            return $template;
        }

        $publisherId = self::publisherId();
        $linkId = self::linkId();

        if ($publisherId === '' || $linkId === '') {
            return null;
        }

        return 'https://'.self::clickDomain().'/click-'.$publisherId.'-'.$linkId.'?sid={sid}&url={url_encoded}';
    }

    /**
     * Extract the publisher ID, link ID, click domain and a reusable link
     * template from a real tracking link copied out of CJ's deep link builder.
     *
     * Supports both shapes:
     *   https://<domain>/click-<PID>-<LINK_ID>?url=...&sid=...
     *   https://<domain>/links/<PID>/type/dlg/sid/<sid>/<destination>
     *
     * @return array{style: string, publisher_id: string, link_id: ?string, click_domain: string, link_template: string, sid: ?string}|null
     */
    public static function parseTrackingLink(string $link): ?array
    {
        $link = trim($link);

        if ($link === '') {
            return null;
        }

        if (preg_match('~^https?://([A-Za-z0-9.-]+)/click-(\d+)-(\d+)(?:\?(.*))?$~', $link, $matches)) {
            $domain = strtolower($matches[1]);
            $publisherId = $matches[2];
            $linkId = $matches[3];

            parse_str((string) ($matches[4] ?? ''), $query);

            return [
                'style' => 'click',
                'publisher_id' => $publisherId,
                'link_id' => $linkId,
                'click_domain' => $domain,
                'link_template' => 'https://'.$domain.'/click-'.$publisherId.'-'.$linkId.'?sid={sid}&url={url_encoded}',
                'sid' => isset($query['sid']) ? (string) $query['sid'] : null,
            ];
        }

        if (preg_match('~^https?://([A-Za-z0-9.-]+)/links/(\d+)/type/dlg/(?:sid/([^/]+)/)?(.+)$~', $link, $matches)) {
            $domain = strtolower($matches[1]);
            $publisherId = $matches[2];
            $sid = $matches[3] ?? '';
            $destination = $matches[4] ?? '';
            $encoded = str_starts_with(strtolower($destination), 'http%3a') || str_starts_with(strtolower($destination), 'https%3a');

            return [
                'style' => 'path',
                'publisher_id' => $publisherId,
                'link_id' => null,
                'click_domain' => $domain,
                'link_template' => 'https://'.$domain.'/links/'.$publisherId.'/type/dlg/sid/{sid}/'.($encoded ? '{url_encoded}' : '{url}'),
                'sid' => $sid !== '' ? $sid : null,
            ];
        }

        return null;
    }

    /**
     * Append the optional Booking.com `aid` parameter when configured.
     */
    protected static function withBookingAid(string $url): string
    {
        $aid = self::bookingAid();

        if ($aid === '') {
            return $url;
        }

        $fragment = '';

        if (str_contains($url, '#')) {
            [$url, $fragment] = explode('#', $url, 2);
            $fragment = '#'.$fragment;
        }

        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        if (! isset($query['aid'])) {
            $url .= (str_contains($url, '?') ? '&' : '?').'aid='.rawurlencode($aid);
        }

        return $url.$fragment;
    }

    protected static function host(?string $url): string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return '';
        }

        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) && $host !== '' ? strtolower($host) : '';
    }
}
