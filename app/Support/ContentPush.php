<?php

namespace App\Support;

/**
 * Connection settings for pushing content from a dev or staging site to the
 * live site. Values are read from the `push.*` rows in `site_settings`
 * (managed in Admin -> Push to live) with config/push.php (env) as the
 * fallback.
 */
class ContentPush
{
    public const SETTING_PREFIX = 'push.';

    /**
     * Read a push setting: stored override first, config/env fallback.
     */
    public static function config(string $key, mixed $default = null): mixed
    {
        $value = Settings::get(self::SETTING_PREFIX.$key);

        if ($value === null || $value === '') {
            $value = config('push.'.$key, $default);
        }

        return $value;
    }

    /**
     * Shared secret for the /api/push/* endpoints.
     */
    public static function token(): string
    {
        return trim((string) self::config('token'));
    }

    /**
     * Base URL of the live site content is pushed to (no trailing slash).
     */
    public static function targetUrl(): string
    {
        return rtrim(trim((string) self::config('target_url')), '/');
    }

    /**
     * Whether this site can push content to the live site.
     */
    public static function configured(): bool
    {
        $url = self::targetUrl();

        return $url !== '' && preg_match('#^https?://#i', $url) === 1 && self::token() !== '';
    }

    /**
     * Whether this site can accept pushed content.
     */
    public static function receiveConfigured(): bool
    {
        return self::token() !== '';
    }
}
