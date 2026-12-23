<?php

namespace App\Models;

use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Base model for every piece of content: pages, articles, beaches,
 * activities, cities, clubs, hotels and restaurants.
 */
class Content extends Model
{
    protected $table = 'contents';

    protected $guarded = [];

    protected $casts = [
        'published_at' => 'datetime',
        'modified_at' => 'datetime',
        'robots_noindex' => 'boolean',
        'robots_nofollow' => 'boolean',
        'menu_order' => 'integer',
    ];

    /**
     * Content type => model class map (used by the route resolver).
     *
     * @var array<string, class-string<Content>>
     */
    public const TYPE_MODELS = [
        'page' => Page::class,
        'post' => Article::class,
        'beach' => Beach::class,
        'activity' => Activity::class,
        'city' => City::class,
        'club' => Club::class,
        'hotel' => Hotel::class,
        'restaurant' => Restaurant::class,
    ];

    public const TYPE_LABELS = [
        'page' => 'Page',
        'post' => 'Guides',
        'beach' => 'Beaches',
        'activity' => 'Activities',
        'city' => 'Cities',
        'club' => 'Clubs & Bars',
        'hotel' => 'Hotels',
        'restaurant' => 'Restaurants',
    ];

    /**
     * Category slugs that act as catch-all buckets on the blog rather than
     * browsable topics. They are skipped when picking a display category.
     *
     * @var array<int, string>
     */
    public const BLOG_UMBRELLA_CATEGORIES = ['guides', 'uncategorized'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /* ---------------------------------------------------------------------
     | Relationships
     | ------------------------------------------------------------------ */

    public function meta(): HasMany
    {
        return $this->hasMany(ContentMeta::class, 'content_id');
    }

    public function terms(): BelongsToMany
    {
        return $this->belongsToMany(Term::class, 'content_term', 'content_id', 'term_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->terms()->where('terms.taxonomy', 'category')->orderBy('terms.name');
    }

    public function tags(): BelongsToMany
    {
        return $this->terms()->where('terms.taxonomy', 'post_tag')->orderBy('terms.name');
    }

    public function locationTypes(): BelongsToMany
    {
        return $this->terms()->where('terms.taxonomy', 'location-type');
    }

    public function barTypes(): BelongsToMany
    {
        return $this->terms()->where('terms.taxonomy', 'bar_type');
    }

    public function featuredImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'featured_image_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class, 'content_id')->orderBy('position');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class, 'content_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'content_id');
    }

    public function approvedReviews(): HasMany
    {
        return $this->reviews()->approved();
    }

    /**
     * Places can be saved by members; pages and blog posts cannot.
     */
    public function isFavoritable(): bool
    {
        return in_array($this->type, (array) config('members.favorite_types', []), true);
    }

    /**
     * Places can be reviewed by members.
     */
    public function isReviewable(): bool
    {
        return in_array($this->type, (array) config('members.review_types', []), true);
    }

    /**
     * Google Places ID stored for external review syncing ('' when unset).
     */
    public function googlePlaceId(): string
    {
        return trim($this->metaString('google_place_id'));
    }

    /**
     * Categories from the already-loaded `terms` relation.
     *
     * @return Collection<int, Term>
     */
    public function categoryList(): Collection
    {
        return $this->terms->where('taxonomy', 'category')->sortBy('name')->values();
    }

    /**
     * Tags from the already-loaded `terms` relation.
     *
     * @return Collection<int, Term>
     */
    public function tagList(): Collection
    {
        return $this->terms->where('taxonomy', 'post_tag')->sortBy('name')->values();
    }

    /* ---------------------------------------------------------------------
     | Scopes
     | ------------------------------------------------------------------ */

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'publish');
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeRootLevel(Builder $query): Builder
    {
        return $query->whereIn('type', config('site.root_types'));
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('menu_order')->orderBy('title');
    }

    /* ---------------------------------------------------------------------
     | Custom field (content_meta) helpers
     | ------------------------------------------------------------------ */

    /**
     * All meta rows, loaded once and cached on the model instance.
     */
    public function metaRows(): Collection
    {
        if (! $this->relationLoaded('meta')) {
            $this->load('meta');
        }

        return $this->meta;
    }

    /**
     * Raw decoded custom field value (strings stay strings, JSON arrays are decoded).
     */
    public function metaValue(string $key, mixed $default = null): mixed
    {
        $row = $this->metaRows()->firstWhere('name', $key);

        if (! $row) {
            return $default;
        }

        $value = $row->decodedValue();

        if ($value === null || $value === '') {
            return $default;
        }

        return $value;
    }

    /**
     * Custom field as plain string ('' when missing).
     */
    public function metaString(string $key, string $default = ''): string
    {
        $value = $this->metaValue($key, $default);

        if (is_array($value) || is_object($value)) {
            return $default;
        }

        return (string) $value;
    }

    /**
     * Custom field as list of values (handles single scalar, JSON arrays).
     *
     * @return array<int, mixed>
     */
    public function metaList(string $key): array
    {
        $value = $this->metaValue($key);

        if ($value === null || $value === '') {
            return [];
        }

        if (is_array($value)) {
            return array_values($value);
        }

        return [$value];
    }

    /**
     * Custom field as list of integer IDs (relationship fields).
     *
     * @return array<int, int>
     */
    public function metaIds(string $key): array
    {
        return array_values(array_filter(array_map(
            static fn ($v) => is_numeric($v) ? (int) $v : 0,
            $this->metaList($key)
        )));
    }

    public function metaBool(string $key): bool
    {
        return filter_var($this->metaValue($key), FILTER_VALIDATE_BOOLEAN);
    }

    /* ---------------------------------------------------------------------
     | Coordinates
     | ------------------------------------------------------------------ */

    /**
     * Latitude from the `latitude` custom field (null when missing or invalid).
     */
    public function latitude(): ?float
    {
        return $this->coordinate('latitude', 90);
    }

    /**
     * Longitude from the `longitude` custom field (null when missing or invalid).
     */
    public function longitude(): ?float
    {
        return $this->coordinate('longitude', 180);
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude() !== null && $this->longitude() !== null;
    }

    private function coordinate(string $key, float $limit): ?float
    {
        $value = trim($this->metaString($key));

        if ($value === '' || ! is_numeric($value)) {
            return null;
        }

        $number = (float) $value;

        return abs($number) <= $limit ? $number : null;
    }

    /* ---------------------------------------------------------------------
     | URLs & presentation
     | ------------------------------------------------------------------ */

    /* ---------------------------------------------------------------------
     | Type-specific helpers (safe for any Content instance, including
     | generic collections built by City::relatedContent() and related queries)
     | ------------------------------------------------------------------ */

    /**
     * Related location cities (relationship field `city`).
     *
     * @return array<int, City>
     */
    public function relatedCities(): array
    {
        return City::whereIn('id', $this->metaIds('city'))->get()->all();
    }

    public function locationTypeLabel(): ?string
    {
        $type = $this->metaString('base_fields_location_type');

        return $type ? (config('site.location_types.'.$type) ?? ucfirst($type)) : null;
    }

    public function budgetLabel(): ?string
    {
        $budget = (int) $this->metaString('budget');

        return $budget > 0 ? (config('site.budget_levels.'.$budget) ?? null) : null;
    }

    public function budgetLevel(): int
    {
        return max(0, min(5, (int) $this->metaString('budget')));
    }

    public function budgetSymbol(): string
    {
        $level = $this->budgetLevel();

        return $level > 0 ? str_repeat('฿', $level) : '';
    }

    public function priceBand(): ?string
    {
        $band = $this->metaString('hotel_price_band');

        return $band ? (config('site.price_bands.'.$band) ?? ucfirst($band)) : null;
    }

    /**
     * Nightly "from" price formatted for display ('' when not set).
     */
    public function priceFromLabel(): string
    {
        $price = trim($this->metaString('hotel_price_from'));

        return is_numeric($price) ? '฿'.number_format((int) $price) : '';
    }

    public function starRating(): int
    {
        return (int) $this->metaString('hotel_star_rating');
    }

    public function settingLabel(): ?string
    {
        $setting = $this->metaString('hotel_setting');

        return $setting ? (config('site.hotel_settings.'.$setting) ?? ucwords(str_replace('_', ' ', $setting))) : null;
    }

    public function propertyTypeLabel(): ?string
    {
        $type = $this->metaString('hotel_property_type');

        return $type ? (config('site.hotel_property_types.'.$type) ?? ucwords(str_replace('_', ' ', $type))) : null;
    }

    /**
     * Nearest beach name. Legacy entries stored the beach content ID instead
     * of the beach name, so numeric values are resolved to the beach title.
     */
    public function nearestBeachName(): string
    {
        static $beachNames = [];

        $beach = trim($this->metaString('hotel_nearest_beach'));

        if ($beach === '' || ! ctype_digit($beach)) {
            return $beach;
        }

        $id = (int) $beach;

        if (! array_key_exists($id, $beachNames)) {
            $beachNames[$id] = (string) (Beach::query()->whereKey($id)->value('title') ?? '');
        }

        return $beachNames[$id];
    }

    /**
     * @return array<string, string>
     */
    public static function coastOptions(): array
    {
        return ['western' => 'Western', 'eastern' => 'Eastern', 'southern' => 'Southern', 'northern' => 'Northern'];
    }

    public function coastLabel(): ?string
    {
        $coast = $this->metaString('coast');

        return $coast ? (self::coastOptions()[$coast] ?? ucfirst($coast)) : null;
    }

    /**
     * @return array<int, string>
     */
    public function bestFor(): array
    {
        return array_map('strval', $this->metaList('hotel_best_for'));
    }

    /**
     * @return array<int, string>
     */
    public function bestForLabels(): array
    {
        return array_map(
            fn ($tag) => config('site.hotel_best_for.'.$tag) ?? ucwords(str_replace('_', ' ', (string) $tag)),
            $this->bestFor()
        );
    }

    public function urlPath(): string
    {
        $base = config('site.url_bases.'.$this->type);

        return $base ? "/{$base}/{$this->slug}/" : "/{$this->slug}/";
    }

    public function absoluteUrl(): string
    {
        return rtrim((string) config('app.url'), '/').$this->urlPath();
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? ucfirst((string) $this->type);
    }

    /**
     * Most specific category name for cards and labels. Umbrella categories
     * (Guides, Uncategorized) are skipped unless nothing else is set.
     */
    public function primaryCategoryName(): ?string
    {
        $categories = $this->relationLoaded('terms') ? $this->categoryList() : collect();

        if ($categories->isEmpty() && $this->relationLoaded('categories')) {
            $categories = $this->categories;
        }

        if ($categories->isEmpty()) {
            return null;
        }

        $topics = $categories->reject(
            fn (Term $term): bool => in_array((string) $term->slug, self::BLOG_UMBRELLA_CATEGORIES, true)
        );

        if ($topics->isEmpty()) {
            return $categories
                ->first(fn (Term $term): bool => (string) $term->slug !== 'uncategorized')?->name;
        }

        foreach ((array) config('site.blog_topic_priority', []) as $slug) {
            $match = $topics->first(fn (Term $term): bool => (string) $term->slug === $slug);

            if ($match) {
                return $match->name;
            }
        }

        return $topics->first()->name;
    }

    /**
     * Plain-text summary for cards: the stored excerpt, or the start of the
     * body when no excerpt has been written.
     */
    public function summary(int $limit = 160): string
    {
        $excerpt = trim((string) $this->excerpt);

        return Html::plainText($excerpt !== '' ? $excerpt : (string) $this->content, $limit);
    }

    /**
     * Rendered body HTML. Content is stored as clean HTML; legacy map embeds
     * are removed and the contact form placeholder is replaced at render time
     * so it gets a fresh CSRF token.
     */
    public function renderedContent(): string
    {
        $html = self::stripLegacyMaps((string) $this->content);

        if ($html !== '' && str_contains($html, '<!-- contact-form -->')) {
            $html = str_replace('<!-- contact-form -->', view('partials.contact-form')->render(), $html);
        }

        return $html;
    }

    /**
     * Remove legacy Google Maps embeds imported with the old content. Maps are
     * rendered from the content coordinates by the site templates instead.
     */
    public static function stripLegacyMaps(string $html): string
    {
        if (! str_contains($html, 'content-map') && ! str_contains($html, 'google.com/maps')) {
            return $html;
        }

        $html = (string) preg_replace('#<div[^>]+class=["\'][^"\']*content-map[^"\']*["\'][^>]*>.*?</div>#is', '', $html);
        $html = (string) preg_replace('#<iframe[^>]+google\.com/maps[^>]*>\s*</iframe>#is', '', $html);
        $html = (string) preg_replace('#<p[^>]+class=["\'][^"\']*map-link[^"\']*["\'][^>]*>.*?</p>#is', '', $html);

        return trim($html);
    }

    /**
     * FAQs embedded as <details> accordions in the body HTML (used for JSON-LD).
     *
     * @return array<int, array{question: string, answer: string}>
     */
    public function contentFaqs(): array
    {
        $html = (string) $this->content;

        if ($html === '' || ! str_contains($html, '<details')) {
            return [];
        }

        preg_match_all('/<details[^>]*class="[^"]*faq-item[^"]*"[^>]*>(.*?)<\/details>/is', $html, $matches);

        $faqs = [];

        foreach ($matches[1] as $block) {
            if (! preg_match('/<summary[^>]*>(.*?)<\/summary>/is', $block, $summary)) {
                continue;
            }

            $question = Html::plainText($summary[1], 0);
            $answer = Html::plainText((string) preg_replace('/<summary[^>]*>.*?<\/summary>/is', '', $block), 0);

            if ($question !== '' && $answer !== '') {
                $faqs[] = ['question' => $question, 'answer' => $answer];
            }
        }

        return $faqs;
    }

    /**
     * Reading time in minutes, estimated from the content HTML.
     */
    public function readingTime(): int
    {
        $text = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $this->content)));
        $words = $text === '' ? 0 : count(explode(' ', $text));

        return max(1, (int) ceil($words / 200));
    }

    /**
     * URL of the featured image (or null).
     */
    public function featuredImageUrl(?string $size = null): ?string
    {
        $media = $this->featuredImage;

        return $media ? $media->url($size) : null;
    }

    /**
     * Resolve the model class for a content type string.
     *
     * @return class-string<Content>|null
     */
    public static function modelClassForType(?string $type): ?string
    {
        return $type ? (self::TYPE_MODELS[$type] ?? null) : null;
    }
}
