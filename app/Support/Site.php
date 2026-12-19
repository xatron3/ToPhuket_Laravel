<?php

namespace App\Support;

use App\Models\Content;
use App\Models\Media;

/**
 * Site-wide identity helpers.
 */
class Site
{
    public static function name(): string
    {
        return (string) config('site.name');
    }

    public static function tagline(): string
    {
        return (string) config('site.tagline');
    }

    public static function url(string $path = ''): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }

    public static function absolute(string $path): string
    {
        return self::url($path);
    }

    /**
     * Site logo media item.
     *
     * @return array{url: string, width: int|null, height: int|null, alt: string}
     */
    public static function logo(): array
    {
        $logoId = (int) config('site.logo_media_id');
        $media = $logoId ? Media::query()->find($logoId) : null;

        if (! $media) {
            return ['url' => '', 'width' => null, 'height' => null, 'alt' => self::name()];
        }

        return [
            'url' => $media->url(),
            'width' => $media->width,
            'height' => $media->height,
            'alt' => self::name(),
        ];
    }

    public static function logoUrl(): string
    {
        return self::logo()['url'];
    }

    public static function homePageId(): int
    {
        return (int) config('site.home_page_id');
    }

    public static function homePage(): ?Content
    {
        $id = self::homePageId();

        return $id ? Content::query()->published()->with('meta')->find($id) : null;
    }

    /**
     * Social profile links.
     *
     * @return array<int, array{name: string, icon: string, url: string}>
     */
    public static function social(): array
    {
        return config('site.social', []);
    }
}
