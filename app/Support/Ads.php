<?php

namespace App\Support;

use Illuminate\Support\Facades\Blade;

/**
 * Google AdSense configuration, placement helpers and in-article ad injection.
 *
 * Values are read from the `adsense.*` rows in `site_settings` (managed in
 * Admin -> Site settings) with config/adsense.php (env) as the fallback.
 * Nothing is rendered on the site until a valid publisher ID is configured.
 */
class Ads
{
    public const SETTING_PREFIX = 'adsense.';

    /**
     * Placements exposed in the admin settings: key => description.
     *
     * @var array<string, string>
     */
    public const PLACEMENTS = [
        'in_article' => 'In-article (inside the content body)',
        'article_end' => 'End of article (below the content body)',
        'sidebar' => 'Sidebar (sticky sidebar card)',
        'in_feed' => 'In-feed (between listing cards)',
        'footer' => 'Footer banner (above the site footer)',
    ];

    /**
     * Read an AdSense setting: stored override first, config/env fallback.
     */
    public static function config(string $key, mixed $default = null): mixed
    {
        $value = Settings::get(self::SETTING_PREFIX.$key);

        if ($value === null || $value === '') {
            $value = config('adsense.'.$key, $default);
        }

        return $value;
    }

    /**
     * The publisher ID in the `ca-pub-1234567890123456` form, or an empty
     * string when it is missing or invalid.
     */
    public static function client(): string
    {
        $client = trim((string) self::config('client'));

        if ($client === '' || ! preg_match('/^(?:ca-)?pub-\d{16}$/', $client)) {
            return '';
        }

        return str_starts_with($client, 'ca-') ? $client : 'ca-'.$client;
    }

    /**
     * Ads render only when the master switch is on and a valid publisher ID
     * is configured.
     */
    public static function enabled(): bool
    {
        return filter_var(self::config('enabled', true), FILTER_VALIDATE_BOOLEAN)
            && self::client() !== '';
    }

    /**
     * The numeric ad unit slot ID for a placement, or an empty string.
     */
    public static function slot(string $placement): string
    {
        if (! array_key_exists($placement, self::PLACEMENTS)) {
            return '';
        }

        $slot = trim((string) self::config('slots.'.$placement));

        return preg_match('/^\d+$/', $slot) ? $slot : '';
    }

    /**
     * Whether a placement has a usable ad unit and should be rendered.
     */
    public static function has(string $placement): bool
    {
        return self::enabled() && self::slot($placement) !== '';
    }

    /**
     * Contents of the /ads.txt file for this publisher, or an empty string
     * when AdSense is not configured.
     */
    public static function adsTxt(): string
    {
        if (! self::enabled()) {
            return '';
        }

        return 'google.com, '.str_replace('ca-', '', self::client()).", DIRECT, f08c47fec0942fa0\n";
    }

    /**
     * Insert in-article ad units between top-level paragraphs of stored HTML.
     *
     * Ads are only placed after paragraphs that sit at the top level of the
     * content — never inside lists, tables, blockquotes or embedded cards, so
     * the markup stays valid. The first unit appears after
     * `adsense.in_article.first_after` paragraphs, then every
     * `adsense.in_article.every` paragraphs, up to `adsense.in_article.max`
     * units.
     */
    public static function injectIntoContent(string $html, string $placement = 'in_article'): string
    {
        if ($html === '' || ! self::has($placement)) {
            return $html;
        }

        $max = max(0, (int) self::config('in_article.max', 2));
        $firstAfter = max(1, (int) self::config('in_article.first_after', 3));
        $every = max(1, (int) self::config('in_article.every', 6));

        if ($max === 0) {
            return $html;
        }

        $ad = trim(Blade::render('<x-ad placement="'.$placement.'" class="my-8" />'));

        if ($ad === '') {
            return $html;
        }

        $tokens = preg_split('/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);

        if ($tokens === false) {
            return $html;
        }

        $containers = [
            'div', 'section', 'article', 'aside', 'main', 'header', 'footer', 'nav',
            'ul', 'ol', 'li', 'dl', 'dt', 'dd', 'table', 'thead', 'tbody', 'tfoot',
            'tr', 'td', 'th', 'blockquote', 'figure', 'form', 'details',
        ];

        $void = [
            'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link',
            'meta', 'param', 'source', 'track', 'wbr',
        ];

        $depth = 0;
        $paragraphs = 0;
        $inserted = 0;
        $nextAt = $firstAfter;

        foreach ($tokens as $index => $token) {
            if (! str_starts_with($token, '<')) {
                continue;
            }

            if (preg_match('#^</([a-z0-9]+)#i', $token, $matches)) {
                $tag = strtolower($matches[1]);

                if (in_array($tag, $containers, true)) {
                    $depth = max(0, $depth - 1);
                }

                if ($tag === 'p' && $depth === 0) {
                    $paragraphs++;

                    if ($inserted < $max && $paragraphs === $nextAt) {
                        $tokens[$index] = $token."\n".$ad;
                        $inserted++;
                        $nextAt += $every;
                    }
                }

                continue;
            }

            if (preg_match('#^<([a-z0-9]+)#i', $token, $matches)) {
                $tag = strtolower($matches[1]);
                $selfClosing = str_ends_with(rtrim($token, '>'), '/') || in_array($tag, $void, true);

                if (! $selfClosing && in_array($tag, $containers, true)) {
                    $depth++;
                }
            }
        }

        return implode('', $tokens);
    }
}
