<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Key/value site settings stored in the `settings` table. Values override the
 * defaults in config/site.php so the admin area can edit site identity and
 * footer copy without touching files.
 */
class Settings
{
    public const CACHE_KEY = 'site.settings';

    /**
     * Every stored setting, raw values keyed by setting name.
     *
     * @return array<string, string|null>
     */
    public static function all(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()->pluck('value', 'key')->all());
        } catch (\Throwable) {
            return [];
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::all()[$key] ?? null;

        if ($value === null || $value === '') {
            return $default;
        }

        return $value;
    }

    /**
     * Stored value decoded from JSON (used for arrays such as social links).
     *
     * @return array<int|string, mixed>
     */
    public static function array(string $key, array $default = []): array
    {
        $raw = self::get($key);

        if (! is_string($raw)) {
            return $default;
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : $default;
    }

    /**
     * Store a setting. Arrays are JSON encoded; null removes the override.
     */
    public static function set(string $key, mixed $value): void
    {
        if ($value === null || $value === '' || $value === []) {
            Setting::query()->whereKey($key)->delete();
        } else {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => is_array($value) ? json_encode(array_values($value), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : (string) $value]
            );
        }

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Copy stored overrides into the `site` config for the current request.
     */
    public static function apply(): void
    {
        $overrides = self::all();

        if ($overrides === []) {
            return;
        }

        if (isset($overrides['site.name'])) {
            config(['site.name' => $overrides['site.name']]);
        }

        if (isset($overrides['site.tagline'])) {
            config(['site.tagline' => $overrides['site.tagline']]);
        }

        if (isset($overrides['site.logo_media_id'])) {
            config(['site.logo_media_id' => (int) $overrides['site.logo_media_id']]);
        }

        if (isset($overrides['site.home_page_id'])) {
            config(['site.home_page_id' => (int) $overrides['site.home_page_id']]);
        }

        if (isset($overrides['site.social'])) {
            $social = json_decode((string) $overrides['site.social'], true);

            if (is_array($social)) {
                config(['site.social' => $social]);
            }
        }

        $footer = config('site.footer', []);

        if (isset($overrides['site.footer.about'])) {
            $footer['about'] = $overrides['site.footer.about'];
        }

        foreach (['guides', 'quick_links'] as $linkGroup) {
            $key = 'site.footer.'.$linkGroup;

            if (isset($overrides[$key])) {
                $links = json_decode((string) $overrides[$key], true);

                if (is_array($links)) {
                    $footer[$linkGroup] = $links;
                }
            }
        }

        config(['site.footer' => $footer]);
    }
}
