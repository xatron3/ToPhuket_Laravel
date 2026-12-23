<?php

namespace App\Support;

/**
 * Google tag (gtag.js / Google Tag Manager) helpers.
 *
 * Values are read from config/analytics.php (env). Nothing is rendered on the
 * site until a valid Google tag ID (G-…, GT-…, GTM-… or AW-…) is configured.
 */
class Analytics
{
    /**
     * The Google tag ID, or an empty string when it is missing or invalid.
     */
    public static function googleTagId(): string
    {
        $id = trim((string) config('analytics.google_tag_id'));

        return preg_match('/^(?:G|GT|GTM|AW)-[A-Z0-9]+$/', $id) ? $id : '';
    }

    /**
     * The tag renders only when the master switch is on and a valid tag ID
     * is configured.
     */
    public static function enabled(): bool
    {
        return filter_var(config('analytics.enabled', true), FILTER_VALIDATE_BOOLEAN)
            && self::googleTagId() !== '';
    }
}
