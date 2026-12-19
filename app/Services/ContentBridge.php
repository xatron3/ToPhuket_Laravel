<?php

namespace App\Services;

use App\Models\City;
use App\Models\Content;
use App\Models\Term;
use App\Support\Html;
use App\Support\Site;

/**
 * Builds the read-only content inventory exposed through the content bridge
 * endpoints. Spacestation (the motherboard) pulls this payload to combine the
 * site's posts, pages and internal links with Google Analytics and Search
 * Console data.
 */
class ContentBridge
{
    private const MAX_HEADINGS = 40;

    private const MAX_INTERNAL_LINKS = 60;

    private const MAX_EXTERNAL_LINKS = 30;

    private const EXCERPT_LIMIT = 320;

    /**
     * Cities keyed by id, loaded once per request.
     *
     * @var array<int, array{name: string, slug: string, path: string}>|null
     */
    private ?array $cities = null;

    /**
     * Full inventory payload: site identity, taxonomies, totals and one entry
     * per content item.
     *
     * @param  array<int, string>|null  $types
     * @return array<string, mixed>
     */
    public function inventory(string $status = 'publish', ?array $types = null): array
    {
        $contents = Content::query()
            ->with(['meta', 'terms:id,name,slug,taxonomy', 'featuredImage:id,file_path,sizes,alt,title'])
            ->withCount('faqs')
            ->orderBy('type')
            ->orderBy('id')
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($types !== null && $types !== [], fn ($query) => $query->whereIn('type', $types))
            ->get();

        $items = $contents->map(fn (Content $content) => $this->item($content))->values()->all();

        $stats = Content::query()
            ->selectRaw('type, status, count(*) as total')
            ->groupBy('type', 'status')
            ->get();

        $byType = [];
        $byStatus = [];

        foreach ($stats as $row) {
            $byType[$row->type] = ($byType[$row->type] ?? 0) + (int) $row->total;
            $byStatus[$row->status] = ($byStatus[$row->status] ?? 0) + (int) $row->total;
        }

        ksort($byType);
        ksort($byStatus);

        $revision = sha1((string) json_encode([
            'types' => $byType,
            'statuses' => $byStatus,
            'terms' => Term::query()->max('updated_at'),
            'contents' => Content::query()->max('updated_at'),
        ]));

        return [
            'site' => [
                'name' => Site::name(),
                'tagline' => Site::tagline(),
                'url' => rtrim((string) config('app.url'), '/'),
                'homePageId' => Site::homePageId(),
                'urlBases' => config('site.url_bases', []),
                'typeLabels' => Content::TYPE_LABELS,
            ],
            'generatedAt' => now()->toIso8601String(),
            'revision' => $revision,
            'totals' => [
                'items' => array_sum($byType),
                'matched' => count($items),
                'byType' => $byType,
                'byStatus' => $byStatus,
            ],
            'terms' => $this->terms(),
            'items' => $items,
        ];
    }

    /**
     * One content item including its HTML body, FAQs and custom fields.
     *
     * @return array<string, mixed>
     */
    public function detail(Content $content): array
    {
        $content->loadCount('faqs');

        return $this->item($content, true);
    }

    /**
     * Inventory entry for one content item.
     *
     * @return array<string, mixed>
     */
    public function item(Content $content, bool $includeContent = false): array
    {
        $html = (string) $content->content;
        $seoTitle = trim((string) $content->seo_title);
        $seoDescription = trim((string) $content->seo_description);

        $item = [
            'id' => $content->id,
            'type' => $content->type,
            'typeLabel' => $content->typeLabel(),
            'status' => $content->status,
            'title' => (string) $content->title,
            'slug' => (string) $content->slug,
            'path' => $content->urlPath(),
            'url' => $content->absoluteUrl(),
            'excerpt' => $this->excerpt($content),
            'seoTitle' => $seoTitle !== '' ? $seoTitle : null,
            'seoDescription' => $seoDescription !== '' ? $seoDescription : null,
            'effectiveTitle' => $this->effectiveTitle($content, $seoTitle),
            'effectiveDescription' => $this->effectiveDescription($content, $seoDescription, $html),
            'canonicalUrl' => $content->canonical_url ?: null,
            'noindex' => (bool) $content->robots_noindex,
            'nofollow' => (bool) $content->robots_nofollow,
            'wordCount' => $this->wordCount($html),
            'readingTime' => $this->readingTime($html),
            'headings' => $this->headings($html),
            'links' => $this->links($html),
            'categories' => $this->termsFor($content, 'category'),
            'tags' => $this->termsFor($content, 'post_tag'),
            'locationTypes' => $this->termsFor($content, 'location-type'),
            'barTypes' => $this->termsFor($content, 'bar_type'),
            'cities' => $this->citiesFor($content),
            'locationType' => $content->locationTypeLabel(),
            'coast' => $content->coastLabel(),
            'budget' => $content->budgetLabel(),
            'featuredImage' => $content->featuredImage?->absoluteUrl(),
            'faqCount' => $includeContent
                ? (int) ($content->faqs_count ?? $content->faqs?->count() ?? 0)
                : (int) ($content->faqs_count ?? 0),
            'publishedAt' => $content->published_at?->toIso8601String(),
            'modifiedAt' => ($content->modified_at ?? $content->published_at)?->toIso8601String(),
            'updatedAt' => $content->updated_at?->toIso8601String(),
        ];

        if ($includeContent) {
            $content->loadMissing(['meta', 'faqs', 'author:id,name']);

            $item['content'] = $html;
            $item['text'] = $this->plainText($html);
            $item['faqs'] = $content->faqs
                ->map(fn ($faq) => [
                    'question' => (string) $faq->question,
                    'answer' => Html::plainText($faq->answer, 0),
                ])
                ->values()
                ->all();
            $item['meta'] = $content->meta
                ->mapWithKeys(fn ($meta) => [$meta->name => $meta->decodedValue()])
                ->all();
            $item['author'] = $content->author?->name;
        }

        return $item;
    }

    /**
     * Taxonomies with their archive URLs.
     *
     * @return array<int, array<string, mixed>>
     */
    private function terms(): array
    {
        return Term::query()
            ->orderBy('taxonomy')
            ->orderBy('name')
            ->get(['id', 'taxonomy', 'name', 'slug', 'description', 'count', 'parent_id'])
            ->map(fn (Term $term) => [
                'id' => $term->id,
                'taxonomy' => $term->taxonomy,
                'name' => $term->name,
                'slug' => $term->slug,
                'description' => $term->description ? Html::plainText($term->description, 300) : null,
                'count' => (int) $term->count,
                'parentId' => $term->parent_id,
                'path' => $term->urlPath(),
                'url' => $term->absoluteUrl(),
            ])
            ->all();
    }

    /**
     * @return array<int, array{name: string, slug: string, path: string}>
     */
    private function termsFor(Content $content, string $taxonomy): array
    {
        return $content->terms
            ->where('taxonomy', $taxonomy)
            ->sortBy('name')
            ->map(fn (Term $term) => [
                'name' => (string) $term->name,
                'slug' => (string) $term->slug,
                'path' => $term->urlPath(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{name: string, slug: string, path: string}>
     */
    private function citiesFor(Content $content): array
    {
        $ids = $content->metaIds('city');

        if ($ids === []) {
            return [];
        }

        $cities = $this->cities();

        return array_values(array_filter(array_map(
            static fn (int $id) => $cities[$id] ?? null,
            $ids
        )));
    }

    /**
     * @return array<int, array{name: string, slug: string, path: string}>
     */
    private function cities(): array
    {
        if ($this->cities === null) {
            $this->cities = City::query()
                ->orderBy('title')
                ->get(['id', 'title', 'slug'])
                ->mapWithKeys(fn (City $city) => [
                    $city->id => [
                        'name' => (string) $city->title,
                        'slug' => (string) $city->slug,
                        'path' => $city->urlPath(),
                    ],
                ])
                ->all();
        }

        return $this->cities;
    }

    private function excerpt(Content $content): ?string
    {
        $text = Html::plainText((string) ($content->excerpt ?: $content->content), self::EXCERPT_LIMIT);

        return $text !== '' ? $text : null;
    }

    /**
     * The title tag the site actually renders (custom SEO title or the config
     * title template), mirroring SeoBuilder::content().
     */
    private function effectiveTitle(Content $content, string $seoTitle): string
    {
        $template = $seoTitle !== ''
            ? $seoTitle
            : (string) config('site.titles.'.$content->type, (string) config('site.titles.page'));

        $separator = (string) config('site.title_separator', '-');
        $title = strtr($template, [
            '%%title%%' => (string) $content->title,
            '%%sitename%%' => Site::name(),
            '%%sitedesc%%' => Site::tagline(),
            '%%sep%%' => $separator,
            '%%page%%' => '',
            '%%term_title%%' => '',
            '%%searchphrase%%' => '',
            '%%focuskw%%' => '',
            '%%name%%' => '',
        ]);
        $title = trim((string) preg_replace('/\s+/', ' ', $title));
        $quoted = preg_quote($separator, '/');
        $title = (string) preg_replace('/\s*'.$quoted.'\s*'.$quoted.'\s*/', ' '.$separator.' ', $title);
        $title = (string) preg_replace('/^\s*'.$quoted.'\s*|\s*'.$quoted.'\s*$/', '', $title);

        return trim($title) !== '' ? trim($title) : (string) $content->title;
    }

    private function effectiveDescription(Content $content, string $seoDescription, string $html): string
    {
        if ($seoDescription !== '') {
            return $seoDescription;
        }

        return Html::plainText($content->excerpt ?: $html, 155);
    }

    /**
     * @return array<int, array{level: int, text: string}>
     */
    private function headings(string $html): array
    {
        if ($html === '' || ! preg_match_all('/<(h[1-6])\b[^>]*>(.*?)<\/\1>/is', $html, $matches, PREG_SET_ORDER)) {
            return [];
        }

        $headings = [];

        foreach ($matches as $match) {
            $text = Html::plainText($match[2], 0);

            if ($text === '') {
                continue;
            }

            $headings[] = [
                'level' => (int) substr(strtolower($match[1]), 1),
                'text' => $text,
            ];

            if (count($headings) >= self::MAX_HEADINGS) {
                break;
            }
        }

        return $headings;
    }

    /**
     * Internal and external links found in the content body HTML.
     *
     * @return array{internal: array<int, array{path: string, text: string}>, external: array<int, array{url: string, text: string}>}
     */
    private function links(string $html): array
    {
        $internal = [];
        $external = [];

        if ($html === '' || ! preg_match_all('/<a\b[^>]*href=(["\'])(.*?)\1[^>]*>(.*?)<\/a>/is', $html, $matches, PREG_SET_ORDER)) {
            return ['internal' => [], 'external' => []];
        }

        $siteHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

        foreach ($matches as $match) {
            $href = trim(html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $text = Html::plainText($match[3], 100);

            if ($href === '' || str_starts_with($href, '#') || preg_match('/^(mailto|tel|javascript|data):/i', $href)) {
                continue;
            }

            $path = $this->internalPath($href, $siteHost);

            if ($path !== null) {
                if (! isset($internal[$path])) {
                    $internal[$path] = ['path' => $path, 'text' => $text];
                }
            } elseif (preg_match('#^https?://#i', $href) && ! isset($external[$href])) {
                $external[$href] = ['url' => $href, 'text' => $text];
            }

            if (count($internal) >= self::MAX_INTERNAL_LINKS && count($external) >= self::MAX_EXTERNAL_LINKS) {
                break;
            }
        }

        return [
            'internal' => array_values($internal),
            'external' => array_slice(array_values($external), 0, self::MAX_EXTERNAL_LINKS),
        ];
    }

    /**
     * Resolves an anchor href to a site-relative path when it points at this
     * site; null for external URLs.
     */
    private function internalPath(string $href, string $siteHost): ?string
    {
        $relative = Html::relativeUrl($href);

        if ($relative === '') {
            return null;
        }

        if (str_starts_with($relative, '/') && ! str_starts_with($relative, '//')) {
            $path = (string) parse_url($relative, PHP_URL_PATH);

            return $path !== '' ? $this->normalizePath($path) : null;
        }

        if (preg_match('#^https?://#i', $relative)) {
            $host = strtolower((string) parse_url($relative, PHP_URL_HOST));

            if ($siteHost !== '' && $this->isSameHost($host, $siteHost)) {
                $path = (string) parse_url($relative, PHP_URL_PATH);

                return $path !== '' ? $this->normalizePath($path) : null;
            }
        }

        return null;
    }

    private function isSameHost(string $host, string $siteHost): bool
    {
        $bareHost = (string) preg_replace('/^www\./', '', $host);
        $bareSiteHost = (string) preg_replace('/^www\./', '', $siteHost);

        return $bareHost === $bareSiteHost;
    }

    private function normalizePath(string $path): string
    {
        $path = '/'.ltrim($path, '/');

        if ($path !== '/' && ! str_contains(basename($path), '.')) {
            $path = rtrim($path, '/').'/';
        }

        return $path;
    }

    private function wordCount(string $html): int
    {
        $text = $this->plainText($html);

        if ($text === '') {
            return 0;
        }

        return count(preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: []);
    }

    private function readingTime(string $html): int
    {
        return max(1, (int) ceil($this->wordCount($html) / 200));
    }

    /**
     * Plain text from content HTML with block elements separated by spaces so
     * adjacent words do not merge.
     */
    private function plainText(string $html): string
    {
        if ($html === '') {
            return '';
        }

        $spaced = (string) preg_replace(
            '#</?(?:p|div|br|li|ul|ol|h[1-6]|tr|td|th|section|article|blockquote|figure|figcaption)\b[^>]*>#i',
            ' ',
            $html
        );
        $text = html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
