<?php

namespace App\Services;

use App\Models\Beach;
use App\Models\City;
use App\Models\Content;
use App\Models\ContentMeta;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Site search and autocomplete helpers.
 *
 * Results and suggestions are grouped by content type so a search reads like
 * a categorised directory instead of a flat list of links. Every candidate is
 * scored in PHP across its weighted fields (title, area, excerpt, meta, terms
 * and body) so stronger matches always sort above incidental mentions.
 */
class SearchService
{
    /**
     * Searchable content types in the order their groups are displayed.
     *
     * @var array<string, array{label: string, short: string, icon: string}>
     */
    public const GROUPS = [
        'city' => ['label' => 'Areas & Destinations', 'short' => 'Areas', 'icon' => 'fa-location-dot'],
        'hotel' => ['label' => 'Hotels & Stays', 'short' => 'Hotels', 'icon' => 'fa-bed'],
        'restaurant' => ['label' => 'Restaurants', 'short' => 'Restaurants', 'icon' => 'fa-utensils'],
        'activity' => ['label' => 'Things to Do', 'short' => 'Things to Do', 'icon' => 'fa-compass'],
        'beach' => ['label' => 'Beaches', 'short' => 'Beaches', 'icon' => 'fa-umbrella-beach'],
        'club' => ['label' => 'Nightlife', 'short' => 'Nightlife', 'icon' => 'fa-martini-glass-citrus'],
        'post' => ['label' => 'Travel Guides', 'short' => 'Guides', 'icon' => 'fa-book-open'],
        'page' => ['label' => 'Pages', 'short' => 'Pages', 'icon' => 'fa-file-lines'],
    ];

    /**
     * Curated popular searches shown when the search box is focused empty.
     *
     * @var array<int, array{label: string, query: string, icon: string}>
     */
    public const POPULAR_SEARCHES = [
        ['label' => 'Patong Beach', 'query' => 'Patong Beach', 'icon' => 'fa-umbrella-beach'],
        ['label' => 'Best restaurants', 'query' => 'restaurant', 'icon' => 'fa-utensils'],
        ['label' => 'Island tours', 'query' => 'island', 'icon' => 'fa-compass'],
        ['label' => 'Bangla Road', 'query' => 'Bangla Road', 'icon' => 'fa-martini-glass-citrus'],
        ['label' => 'Kata', 'query' => 'Kata', 'icon' => 'fa-location-dot'],
        ['label' => 'Nightlife', 'query' => 'nightlife', 'icon' => 'fa-music'],
    ];

    public const SUGGESTIONS_PER_GROUP = 4;

    public const RESULTS_PER_GROUP = 6;

    /**
     * Upper bound on candidate rows pulled from SQL before relevance scoring.
     */
    protected const MAX_CANDIDATES = 400;

    /**
     * Within a content group, matches scoring below this fraction of that
     * group's strongest result are dropped.
     */
    protected const RELATIVE_SCORE_CUTOFF = 0.33;

    /**
     * Records matching only in body copy are dropped below this fraction of
     * the overall top score so incidental mentions do not swamp results.
     */
    protected const WEAK_SCORE_CUTOFF = 0.25;

    /**
     * Score floor for the relative cutoffs so narrow queries keep matches.
     */
    protected const MIN_SCORE_CUTOFF = 50;

    /**
     * Filler words that must not exclude a record when they are missing.
     *
     * @var array<int, string>
     */
    protected const SOFT_WORDS = [
        'best', 'top', 'good', 'great', 'nice', 'popular', 'near', 'nearby',
        'around', 'must', 'try', 'famous', 'amazing', 'see', 'visit',
    ];

    /**
     * Function words ignored when matching tokens.
     *
     * @var array<int, string>
     */
    protected const STOP_WORDS = [
        'a', 'an', 'and', 'are', 'as', 'at', 'be', 'by', 'for', 'from', 'how',
        'in', 'is', 'it', 'of', 'on', 'or', 'the', 'to', 'vs', 'what', 'where',
        'which', 'with', 'you', 'your',
    ];

    /**
     * Multiplier applied to a record's relevance according to its content type.
     * Destinations win close calls; guide and page copy ranks just below them.
     *
     * @var array<string, float>
     */
    protected const TYPE_WEIGHTS = [
        'city' => 1.20,
        'beach' => 1.12,
        'hotel' => 1.00,
        'restaurant' => 1.00,
        'activity' => 1.00,
        'club' => 1.00,
        'post' => 0.88,
        'page' => 0.85,
    ];

    /**
     * Category words that identify the content type a visitor is looking for.
     *
     * @var array<string, array<int, string>>
     */
    protected const TYPE_KEYWORDS = [
        'hotel' => ['hotel'],
        'stay' => ['hotel'],
        'resort' => ['hotel'],
        'villa' => ['hotel'],
        'room' => ['hotel'],
        'apartment' => ['hotel'],
        'hostel' => ['hotel'],
        'guesthouse' => ['hotel'],
        'accommodation' => ['hotel'],
        'lodging' => ['hotel'],
        'restaurant' => ['restaurant'],
        'dining' => ['restaurant'],
        'food' => ['restaurant'],
        'eatery' => ['restaurant'],
        'cafe' => ['restaurant'],
        'coffee' => ['restaurant'],
        'brunch' => ['restaurant'],
        'breakfast' => ['restaurant'],
        'lunch' => ['restaurant'],
        'dinner' => ['restaurant'],
        'cuisine' => ['restaurant'],
        'activity' => ['activity'],
        'thing' => ['activity'],
        'tour' => ['activity'],
        'trip' => ['activity'],
        'excursion' => ['activity'],
        'experience' => ['activity'],
        'attraction' => ['activity'],
        'beach' => ['beach'],
        'club' => ['club'],
        'nightclub' => ['club'],
        'nightlife' => ['club'],
        'bar' => ['club'],
        'pub' => ['club'],
        'party' => ['club'],
        'guide' => ['post'],
        'blog' => ['post'],
        'article' => ['post'],
        'tip' => ['post'],
        'city' => ['city'],
        'area' => ['city'],
        'town' => ['city'],
        'destination' => ['city'],
        'neighbourhood' => ['city'],
        'neighborhood' => ['city'],
        'district' => ['city'],
    ];

    /**
     * Intent phrases mapped to a content type. Tokens in the phrase count as
     * matched for that type, so "things to do" returns activities directly.
     *
     * @var array<string, array<int, string>>
     */
    protected const TYPE_PHRASES = [
        'things to do' => ['activity'],
        'thing to do' => ['activity'],
        'what to do' => ['activity'],
        'where to stay' => ['hotel'],
        'places to stay' => ['hotel'],
        'where to eat' => ['restaurant'],
        'places to eat' => ['restaurant'],
    ];

    /**
     * Query tokens that match a boolean custom field instead of page copy.
     *
     * @var array<string, string>
     */
    protected const FLAG_TOKENS = [
        'halal' => 'halal',
        'vegetarian' => 'vegetarian',
    ];

    /**
     * Custom fields holding binary flags.
     *
     * @var array<int, string>
     */
    protected const FLAG_META = ['halal', 'vegetarian'];

    /**
     * Custom fields excluded from text matching (identifiers, coordinates, URLs).
     *
     * @var array<int, string>
     */
    protected const IGNORED_META = [
        'city', 'activities', 'latitude', 'longitude', 'website_url',
        'hotel_website_url', 'hotel_booking_url', 'hotel_sources',
        'hotel_phone', 'hotel_email', 'hotel_last_verified', 'hotel_featured',
    ];

    /**
     * Custom field options mapped to their human-readable config labels.
     *
     * @var array<string, string>
     */
    protected const META_CONFIG_LABELS = [
        'hotel_amenities' => 'site.hotel_amenities',
        'hotel_best_for' => 'site.hotel_best_for',
        'hotel_setting' => 'site.hotel_settings',
        'hotel_property_type' => 'site.hotel_property_types',
        'hotel_price_band' => 'site.price_bands',
    ];

    /**
     * @var array<string, true>|null
     */
    protected ?array $vocabularyCache = null;

    /**
     * @return array<int, array{label: string, query: string, icon: string}>
     */
    public static function popularSearches(): array
    {
        return self::POPULAR_SEARCHES;
    }

    /**
     * Trim, collapse whitespace and cap the length of a user supplied query.
     */
    public static function normaliseQuery(mixed $query): string
    {
        $normalised = trim((string) preg_replace('/\s+/u', ' ', (string) $query));

        return mb_substr($normalised, 0, 80);
    }

    /**
     * Search results URL for a query, optionally filtered to one content group.
     */
    public static function resultsUrl(string $query, ?string $type = null): string
    {
        $url = '/?s='.rawurlencode($query);

        if ($type !== null && isset(self::GROUPS[$type])) {
            $url .= '&type='.rawurlencode($type);
        }

        return $url;
    }

    /**
     * Lightweight suggestions for the autocomplete dropdown.
     *
     * @return array<string, mixed>
     */
    public function suggest(string $query, int $perGroup = self::SUGGESTIONS_PER_GROUP): array
    {
        $query = self::normaliseQuery($query);

        if ($query === '') {
            return [
                'query' => '',
                'total' => 0,
                'all_url' => null,
                'groups' => [],
                'popular' => self::popularSearches(),
                'corrected' => null,
            ];
        }

        $ranked = $this->rank($query);
        $entries = $ranked['entries'];
        $resultQuery = $ranked['corrected'] ?? $query;
        $cities = $this->cityNames();

        $groups = $this->groupEntries($entries, $ranked['intent_types'])
            ->map(function (array $group) use ($cities, $perGroup, $resultQuery) {
                $items = $group['items']->take($perGroup);

                return [
                    'key' => $group['key'],
                    'label' => $group['label'],
                    'short' => $group['short'],
                    'icon' => $group['icon'],
                    'total' => $group['total'],
                    'url' => self::resultsUrl($resultQuery, $group['key']),
                    'items' => $items->map(fn (Content $item) => [
                        'title' => (string) $item->title,
                        'subtitle' => $this->subtitle($item, $cities),
                        'url' => $item->urlPath(),
                        'image' => $item->featuredImage?->url('thumbnail'),
                        'icon' => $group['icon'],
                    ])->values()->all(),
                ];
            })
            ->values()
            ->all();

        return [
            'query' => $query,
            'total' => $entries->count(),
            'all_url' => self::resultsUrl($resultQuery),
            'groups' => $groups,
            'popular' => self::popularSearches(),
            'corrected' => $ranked['corrected'],
        ];
    }

    /**
     * Full search results grouped by content type and ordered by relevance.
     *
     * @return array{query: string, type: string|null, total: int, counts: array<string, int>, groups: Collection<int, array<string, mixed>>, corrected: string|null}
     */
    public function results(string $query, ?string $type = null): array
    {
        $query = self::normaliseQuery($query);
        $type = $type !== null && isset(self::GROUPS[$type]) ? $type : null;

        if ($query === '') {
            return [
                'query' => '',
                'type' => $type,
                'total' => 0,
                'counts' => [],
                'groups' => collect(),
                'corrected' => null,
            ];
        }

        $ranked = $this->rank($query);
        $entries = $ranked['entries'];

        $groups = $this->groupEntries($entries, $ranked['intent_types'])
            ->filter(fn (array $group) => $type === null || $group['key'] === $type)
            ->map(function (array $group) {
                unset($group['top_score']);

                return $group;
            })
            ->values();

        return [
            'query' => $query,
            'type' => $type,
            'total' => $entries->count(),
            'counts' => $this->groupCounts($entries),
            'groups' => $groups,
            'corrected' => $ranked['corrected'],
        ];
    }

    /**
     * Rank every matching record, falling back to typo correction when the
     * literal query returns nothing.
     *
     * @return array{entries: Collection<int, array{item: Content, score: int, weak: bool}>, intent_types: array<int, string>, corrected: string|null}
     */
    protected function rank(string $query): array
    {
        $context = $this->buildContext($query);

        if ($context === null) {
            return ['entries' => collect(), 'intent_types' => [], 'corrected' => null];
        }

        $entries = $this->rankedEntries($context);
        $corrected = null;

        if ($entries->isEmpty()) {
            $correctedQuery = $this->correctedQuery($query);

            if ($correctedQuery !== null && $correctedQuery !== $query) {
                $correctedContext = $this->buildContext($correctedQuery);

                if ($correctedContext !== null) {
                    $correctedEntries = $this->rankedEntries($correctedContext);

                    if ($correctedEntries->isNotEmpty()) {
                        $entries = $correctedEntries;
                        $context = $correctedContext;
                        $corrected = $correctedQuery;
                    }
                }
            }
        }

        return [
            'entries' => $entries,
            'intent_types' => $context['intent_types'],
            'corrected' => $corrected,
        ];
    }

    /**
     * Load candidates from the database and sort them by relevance score.
     *
     * @param  array<string, mixed>  $context
     * @return Collection<int, array{item: Content, score: int, weak: bool}>
     */
    protected function rankedEntries(array $context): Collection
    {
        $contents = $this->candidateQuery($context)
            ->with(['meta', 'terms', 'featuredImage', 'author'])
            ->limit(self::MAX_CANDIDATES)
            ->get();

        $entries = [];

        $topScore = 0;

        foreach ($contents as $content) {
            $result = $this->scoreContent($content, $context);

            if ($result !== null) {
                $entries[] = ['item' => $content, 'score' => $result['score'], 'weak' => $result['weak']];
                $topScore = max($topScore, $result['score']);
            }
        }

        if ($topScore > 0) {
            $entries = array_values(array_filter($entries, function (array $entry) use ($topScore) {
                if ($entry['weak']) {
                    return $entry['score'] >= max(self::MIN_SCORE_CUTOFF, (int) ceil($topScore * self::WEAK_SCORE_CUTOFF));
                }

                return true;
            }));

            $groupTops = [];

            foreach ($entries as $entry) {
                $type = $entry['item']->type;
                $groupTops[$type] = max($groupTops[$type] ?? 0, $entry['score']);
            }

            $entries = array_values(array_filter($entries, function (array $entry) use ($groupTops) {
                $cutoff = max(self::MIN_SCORE_CUTOFF, (int) ceil(($groupTops[$entry['item']->type] ?? 0) * self::RELATIVE_SCORE_CUTOFF));

                return $entry['score'] >= $cutoff;
            }));
        }

        usort($entries, function (array $a, array $b): int {
            return ($b['score'] <=> $a['score'])
                ?: strcmp(mb_strtolower((string) $a['item']->title), mb_strtolower((string) $b['item']->title));
        });

        return collect($entries);
    }

    /**
     * Group ranked entries by content type, ordering groups by their strongest
     * match (intended content types always come first).
     *
     * @param  Collection<int, array{item: Content, score: int, weak: bool}>  $entries
     * @param  array<int, string>  $intentTypes
     * @return Collection<int, array<string, mixed>>
     */
    protected function groupEntries(Collection $entries, array $intentTypes): Collection
    {
        $grouped = $entries->groupBy(fn (array $entry) => $entry['item']->type);
        $groups = collect();

        foreach (self::GROUPS as $key => $meta) {
            /** @var Collection<int, array{item: Content, score: int, weak: bool}>|null $groupEntries */
            $groupEntries = $grouped->get($key);

            if (! $groupEntries || $groupEntries->isEmpty()) {
                continue;
            }

            $groups->push([
                'key' => $key,
                'label' => $meta['label'],
                'short' => $meta['short'],
                'icon' => $meta['icon'],
                'total' => $groupEntries->count(),
                'top_score' => $groupEntries->first()['score'],
                'items' => $groupEntries->pluck('item')->values(),
            ]);
        }

        return $groups
            ->sort(fn (array $a, array $b) => $this->compareGroups($a, $b, $intentTypes))
            ->values();
    }

    /**
     * @param  Collection<int, array{item: Content, score: int, weak: bool}>  $entries
     * @return array<string, int>
     */
    protected function groupCounts(Collection $entries): array
    {
        $counts = array_fill_keys(array_keys(self::GROUPS), 0);

        foreach ($entries as $entry) {
            $type = $entry['item']->type;

            if (isset($counts[$type])) {
                $counts[$type]++;
            }
        }

        return $counts;
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     * @param  array<int, string>  $intentTypes
     */
    protected function compareGroups(array $a, array $b, array $intentTypes): int
    {
        $aIsIntent = in_array($a['key'], $intentTypes, true) ? 0 : 1;
        $bIsIntent = in_array($b['key'], $intentTypes, true) ? 0 : 1;

        if ($aIsIntent !== $bIsIntent) {
            return $aIsIntent <=> $bIsIntent;
        }

        if ($a['top_score'] !== $b['top_score']) {
            return $b['top_score'] <=> $a['top_score'];
        }

        return $this->groupOrder($a['key']) <=> $this->groupOrder($b['key']);
    }

    protected function groupOrder(string $type): int
    {
        $order = array_search($type, array_keys(self::GROUPS), true);

        return $order === false ? PHP_INT_MAX : (int) $order;
    }

    /**
     * Translate the raw query into tokens, content type intent, area matches
     * and field flags used by the SQL filter and the relevance scorer.
     *
     * @return array{
     *     phrase: string,
     *     tokens: array<int, string>,
     *     required_tokens: array<int, string>,
     *     token_types: array<string, array<int, string>>,
     *     intent_types: array<int, string>,
     *     token_flags: array<string, string>,
     *     token_cities: array<string, array<int, int>>,
     *     city_strengths: array<int, float>,
     *     content_ids_by_city: array<int, array<int, int>>
     * }|null
     */
    protected function buildContext(string $query): ?array
    {
        $phrase = $this->phraseText($query);
        $tokens = $this->tokens($query);

        if ($phrase === '' || $tokens === []) {
            return null;
        }

        $softTokens = count($tokens) > 1 ? array_values(array_intersect($tokens, self::SOFT_WORDS)) : [];
        $requiredTokens = array_values(array_diff($tokens, $softTokens));

        if ($requiredTokens === []) {
            $requiredTokens = $tokens;
        }

        $tokenTypes = [];

        foreach ($tokens as $token) {
            $types = $this->typesForToken($token);

            if ($types !== []) {
                $tokenTypes[$token] = array_values(array_unique(array_merge($tokenTypes[$token] ?? [], $types)));
            }
        }

        $paddedQuery = ' '.$phrase.' ';

        foreach (self::TYPE_PHRASES as $typePhrase => $types) {
            $normalisedPhrase = $this->phraseText($typePhrase);

            if ($normalisedPhrase === '' || ! str_contains($paddedQuery, ' '.$normalisedPhrase.' ')) {
                continue;
            }

            foreach ($this->tokens($typePhrase) as $phraseToken) {
                $tokenTypes[$phraseToken] = array_values(array_unique(array_merge($tokenTypes[$phraseToken] ?? [], $types)));
            }
        }

        $tokenTypes = array_intersect_key($tokenTypes, array_flip($tokens));

        $tokenFlags = [];

        foreach ($tokens as $token) {
            foreach (array_unique([$token, $this->stem($token)]) as $candidate) {
                if (isset(self::FLAG_TOKENS[$candidate])) {
                    $tokenFlags[$token] = self::FLAG_TOKENS[$candidate];
                    break;
                }
            }
        }

        $tokenCities = [];
        $cityStrengths = [];

        $cities = Content::query()->published()->where('type', 'city')->get(['id', 'title', 'slug']);

        foreach ($cities as $city) {
            $cityText = $this->phraseText((string) $city->title);
            $matched = false;

            foreach ($tokens as $token) {
                if ($this->tokenHits($cityText, $token) > 0) {
                    $matched = true;
                    $tokenCities[$token][] = (int) $city->id;
                }
            }

            if ($matched) {
                $cityStrengths[(int) $city->id] = $this->textContainsPhrase($cityText, $phrase) ? 1.0 : 0.75;
            }
        }

        $contentIdsByCity = [];

        if ($cityStrengths !== []) {
            $matchedCityIds = array_keys($cityStrengths);
            $rows = ContentMeta::query()->where('name', 'city')->get(['content_id', 'value']);

            foreach ($rows as $row) {
                $decoded = ContentMeta::decode($row->value);
                $ids = is_array($decoded) ? $decoded : [$decoded];

                foreach ($ids as $id) {
                    $cityId = is_numeric($id) ? (int) $id : 0;

                    if ($cityId > 0 && in_array($cityId, $matchedCityIds, true)) {
                        $contentIdsByCity[$cityId][] = (int) $row->content_id;
                    }
                }
            }
        }

        $intentTypes = [];

        foreach ($tokenTypes as $types) {
            foreach ($types as $type) {
                $intentTypes[$type] = true;
            }
        }

        return [
            'phrase' => $phrase,
            'tokens' => $tokens,
            'required_tokens' => $requiredTokens,
            'token_types' => $tokenTypes,
            'intent_types' => array_keys($intentTypes),
            'token_flags' => $tokenFlags,
            'token_cities' => $tokenCities,
            'city_strengths' => $cityStrengths,
            'content_ids_by_city' => $contentIdsByCity,
        ];
    }

    /**
     * Base query returning every published record that satisfies the query's
     * required tokens through page copy, metadata, area membership or type.
     *
     * @param  array<string, mixed>  $context
     */
    protected function candidateQuery(array $context): Builder
    {
        $query = Content::query()
            ->select(['id', 'type', 'title', 'slug', 'excerpt', 'content', 'featured_image_id', 'published_at', 'menu_order'])
            ->published()
            ->whereIn('type', array_keys(self::GROUPS));

        foreach ($context['required_tokens'] as $token) {
            $query->where(function (Builder $container) use ($token, $context) {
                $container->where(function (Builder $text) use ($token) {
                    foreach ($this->tokenVariants($token) as $variant) {
                        $like = $this->likePattern($variant);

                        $text->orWhere(function (Builder $field) use ($like) {
                            $field->where('title', 'like', $like)
                                ->orWhere('slug', 'like', $like)
                                ->orWhere('excerpt', 'like', $like)
                                ->orWhere('content', 'like', $like)
                                ->orWhereHas('meta', fn (Builder $meta) => $meta
                                    ->whereNotIn('name', self::IGNORED_META)
                                    ->where('value', 'like', $like))
                                ->orWhereHas('terms', fn (Builder $terms) => $terms->where('name', 'like', $like));
                        });
                    }
                });

                $types = $context['token_types'][$token] ?? [];

                if ($types !== []) {
                    $container->orWhereIn('type', $types);
                }

                $flag = $context['token_flags'][$token] ?? null;

                if ($flag !== null) {
                    $container->orWhereHas('meta', fn (Builder $meta) => $meta
                        ->where('name', $flag)
                        ->whereIn('value', ['1', 'true', 'yes', 'on']));
                }

                $cityIds = $context['token_cities'][$token] ?? [];

                if ($cityIds !== []) {
                    $contentIds = [];

                    foreach ($cityIds as $cityId) {
                        foreach ($context['content_ids_by_city'][$cityId] ?? [] as $contentId) {
                            $contentIds[$contentId] = true;
                        }
                    }

                    if ($contentIds !== []) {
                        $container->orWhereIn('id', array_keys($contentIds));
                    }
                }
            });
        }

        return $query;
    }

    protected function likePattern(string $query): string
    {
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query);

        return '%'.$escaped.'%';
    }

    /**
     * Score a candidate against the query. Returns null when a required token
     * is not actually present or the match is too weak for a type query.
     *
     * @param  array<string, mixed>  $context
     * @return array{score: int, weak: bool}|null
     */
    protected function scoreContent(Content $item, array $context): ?array
    {
        $titleText = $this->phraseText((string) $item->title);
        $slugText = $this->phraseText(str_replace('-', ' ', (string) $item->slug));
        $excerptText = $this->phraseText((string) $item->excerpt);
        $bodyText = $this->phraseText(Html::plainText((string) $item->content, 0));
        $editorialText = $this->editorialText($item);

        if ($editorialText !== '') {
            $bodyText = trim($bodyText.' '.$editorialText);
        }

        $metaText = $this->metaText($item);
        $termsText = $item->relationLoaded('terms')
            ? $this->phraseText($item->terms->pluck('name')->implode(' '))
            : '';

        $requiredTokens = $context['required_tokens'];
        $tokenCount = max(1, count($requiredTokens));

        $fieldHits = [];

        foreach ($requiredTokens as $token) {
            $fieldHits[$token] = [
                'title' => $this->tokenHits($titleText, $token),
                'slug' => $this->tokenHits($slugText, $token),
                'excerpt' => $this->tokenHits($excerptText, $token),
                'body' => $this->tokenHits($bodyText, $token),
                'meta' => $this->tokenHits($metaText, $token),
                'terms' => $this->tokenHits($termsText, $token),
            ];
        }

        $itemCityIds = $item->metaIds('city');
        $flagMeta = [];

        if ($item->relationLoaded('meta')) {
            foreach ($item->meta as $row) {
                if (in_array($row->name, self::FLAG_META, true) && filter_var($row->value, FILTER_VALIDATE_BOOLEAN)) {
                    $flagMeta[(string) $row->name] = true;
                }
            }
        }

        $isTypeQuery = $context['intent_types'] !== [];

        foreach ($requiredTokens as $token) {
            if (! isset($context['token_types'][$token])) {
                $isTypeQuery = false;
                break;
            }
        }

        if ($isTypeQuery && ! in_array($item->type, $context['intent_types'], true)) {
            $titleHit = false;

            foreach ($requiredTokens as $token) {
                if ($fieldHits[$token]['title'] > 0) {
                    $titleHit = true;
                    break;
                }
            }

            if (! $titleHit) {
                return null;
            }
        }

        $areaStrength = 0.0;

        foreach ($itemCityIds as $cityId) {
            $strength = $context['city_strengths'][$cityId] ?? 0.0;

            if ($strength > $areaStrength) {
                $areaStrength = $strength;
            }
        }

        foreach ($requiredTokens as $token) {
            if (! $this->requiredTokenMatches($token, $item, $fieldHits[$token], $itemCityIds, $flagMeta, $context)) {
                return null;
            }
        }

        $score = 0.0;
        $phrase = $context['phrase'];

        $titleMatchedCount = 0;
        $allTitleMatched = true;

        foreach ($requiredTokens as $token) {
            if ($fieldHits[$token]['title'] > 0) {
                $titleMatchedCount++;
            } else {
                $allTitleMatched = false;
            }
        }

        $titleCoverage = $titleMatchedCount / $tokenCount;
        $titleExact = $titleText !== '' && $titleText === $phrase;
        $titleSameWords = ! $titleExact
            && $allTitleMatched
            && $titleText !== ''
            && count(explode(' ', $titleText)) === $tokenCount;
        $titleStarts = ! $titleExact && $this->textStartsWithPhrase($titleText, $phrase);
        $titlePhrase = ! $titleExact && ! $titleStarts && $this->textContainsPhrase($titleText, $phrase);

        if ($titleExact) {
            $score += 1000;
        } elseif ($titleSameWords) {
            $score += 900;
        } elseif ($titleStarts) {
            $score += 750;
        } elseif ($titlePhrase) {
            $score += 500;
        } elseif ($allTitleMatched) {
            $score += 380;
        } elseif ($titleCoverage > 0) {
            $score += 220 * $titleCoverage;
        }

        $slugCoverage = $this->coverage($fieldHits, 'slug', $requiredTokens);

        if ($this->textContainsPhrase($slugText, $phrase)) {
            $score += 150;
        } elseif ($slugCoverage > 0) {
            $score += 80 * $slugCoverage;
        }

        $excerptCoverage = $this->coverage($fieldHits, 'excerpt', $requiredTokens);

        if ($this->textContainsPhrase($excerptText, $phrase)) {
            $score += 220;
        } elseif ($excerptCoverage > 0) {
            $score += 150 * $excerptCoverage;
        }

        $metaCoverage = $this->coverage($fieldHits, 'meta', $requiredTokens);

        if ($this->textContainsPhrase($metaText, $phrase)) {
            $score += 140;
        } elseif ($metaCoverage > 0) {
            $score += 95 * $metaCoverage;
        }

        $termsCoverage = $this->coverage($fieldHits, 'terms', $requiredTokens);

        if ($this->textContainsPhrase($termsText, $phrase)) {
            $score += 110;
        } elseif ($termsCoverage > 0) {
            $score += 70 * $termsCoverage;
        }

        $bodyMatchedCount = 0;
        $bodyOccurrences = 0;

        foreach ($requiredTokens as $token) {
            $hits = $fieldHits[$token]['body'];

            if ($hits > 0) {
                $bodyMatchedCount++;
                $bodyOccurrences += min(4, $hits);
            }
        }

        if ($bodyMatchedCount > 0) {
            $bodyCoverage = $bodyMatchedCount / $tokenCount;
            $score += $bodyCoverage >= 1 ? 70 : 45 * $bodyCoverage;
            $score += min(20, $bodyOccurrences * 2);

            if ($this->textContainsPhrase($bodyText, $phrase)) {
                $score += 30;
            }
        }

        $typeIntent = $isTypeQuery && in_array($item->type, $context['intent_types'], true);

        if ($typeIntent) {
            $score += 350;
        }

        $flagMatched = false;

        foreach ($context['token_flags'] as $metaName) {
            if (isset($flagMeta[$metaName])) {
                $score += 350;
                $flagMatched = true;
                break;
            }
        }

        $canonical = 0;

        if (in_array($item->type, ['city', 'beach'], true)) {
            if ($titleExact || $titleSameWords || $titleStarts || $titlePhrase) {
                $canonical = 350;
            } elseif ($allTitleMatched) {
                $canonical = 150;
            }
        }

        $strongMatch = $typeIntent
            || $flagMatched
            || $areaStrength > 0
            || $canonical > 0
            || $allTitleMatched
            || ($item->type === 'city' && $titleMatchedCount > 0);

        if (! $strongMatch && ! in_array($item->type, ['city', 'page'], true)) {
            foreach (['excerpt', 'meta', 'terms'] as $field) {
                if ($this->coverage($fieldHits, $field, $requiredTokens) >= 1.0) {
                    $strongMatch = true;
                    break;
                }
            }
        }

        $total = $score * (self::TYPE_WEIGHTS[$item->type] ?? 1.0);

        if ($areaStrength > 0) {
            $total += 300 * $areaStrength;
        }

        return [
            'score' => (int) round($total + $canonical),
            'weak' => ! $strongMatch,
        ];
    }

    /**
     * @param  array<string, int>  $hits
     * @param  array<int, int>  $itemCityIds
     * @param  array<string, bool>  $flagMeta
     * @param  array<string, mixed>  $context
     */
    protected function requiredTokenMatches(
        string $token,
        Content $item,
        array $hits,
        array $itemCityIds,
        array $flagMeta,
        array $context
    ): bool {
        if (array_sum($hits) > 0) {
            return true;
        }

        if (isset($context['token_types'][$token]) && in_array($item->type, $context['token_types'][$token], true)) {
            return true;
        }

        if (isset($context['token_flags'][$token]) && isset($flagMeta[$context['token_flags'][$token]])) {
            return true;
        }

        if (isset($context['token_cities'][$token]) && array_intersect($itemCityIds, $context['token_cities'][$token]) !== []) {
            return true;
        }

        return false;
    }

    /**
     * @param  array<string, array<string, int>>  $fieldHits
     * @param  array<int, string>  $tokens
     */
    protected function coverage(array $fieldHits, string $field, array $tokens): float
    {
        if ($tokens === []) {
            return 0.0;
        }

        $matched = 0;

        foreach ($tokens as $token) {
            if (($fieldHits[$token][$field] ?? 0) > 0) {
                $matched++;
            }
        }

        return $matched / count($tokens);
    }

    protected function textContainsPhrase(string $text, string $phrase): bool
    {
        return $text !== '' && $phrase !== '' && str_contains(' '.$text.' ', ' '.$phrase.' ');
    }

    protected function textStartsWithPhrase(string $text, string $phrase): bool
    {
        if ($text === '' || $phrase === '') {
            return false;
        }

        if (str_starts_with($text.' ', $phrase.' ')) {
            return true;
        }

        if (! str_contains($phrase, ' ') && mb_strlen($phrase) >= 3) {
            $firstWord = explode(' ', $text)[0];

            return str_starts_with($firstWord, $phrase);
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    protected function typesForToken(string $token): array
    {
        foreach (array_unique([$token, $this->stem($token)]) as $candidate) {
            if (isset(self::TYPE_KEYWORDS[$candidate])) {
                return self::TYPE_KEYWORDS[$candidate];
            }
        }

        return [];
    }

    /**
     * Split a query into lowercase, unique, meaningful tokens.
     *
     * @return array<int, string>
     */
    protected function tokens(string $query): array
    {
        $parts = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($query), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = [];

        foreach ($parts as $part) {
            if (mb_strlen($part) < 2 || in_array($part, self::STOP_WORDS, true)) {
                continue;
            }

            $tokens[$part] = true;
        }

        return array_keys($tokens);
    }

    protected function stem(string $word): string
    {
        $word = mb_strtolower($word);

        if (mb_strlen($word) > 4 && str_ends_with($word, 'ies')) {
            return mb_substr($word, 0, -3).'y';
        }

        if (mb_strlen($word) > 4 && preg_match('/(?:ches|shes|xes|zes|sses|ses)$/', $word) === 1) {
            return mb_substr($word, 0, -2);
        }

        if (mb_strlen($word) > 3 && str_ends_with($word, 's') && ! str_ends_with($word, 'ss')) {
            return mb_substr($word, 0, -1);
        }

        return $word;
    }

    /**
     * Substring forms of a token used in SQL LIKE and word matching. A stem
     * that prefixes the token ("restaurants" -> "restaurant") covers both forms.
     *
     * @return array<int, string>
     */
    protected function tokenVariants(string $token): array
    {
        $stem = $this->stem($token);

        if ($stem !== $token && mb_strlen($stem) >= 3 && str_starts_with($token, $stem)) {
            return [$stem];
        }

        return array_values(array_unique([$token, $stem]));
    }

    /**
     * Number of word-level occurrences of a token in already normalised text.
     * Long tokens match the start of a word so partial autocomplete queries
     * work; short tokens require a whole word (plus optional plural "s").
     */
    protected function tokenHits(string $text, string $token): int
    {
        if ($text === '') {
            return 0;
        }

        $hits = 0;

        foreach ($this->tokenVariants($token) as $variant) {
            $quoted = preg_quote($variant, '/');
            $pattern = mb_strlen($variant) >= 3
                ? '/(?<![\p{L}\p{N}])'.$quoted.'/u'
                : '/(?<![\p{L}\p{N}])'.$quoted.'s?(?![\p{L}\p{N}])/u';

            $count = preg_match_all($pattern, $text);

            if (is_int($count)) {
                $hits += $count;
            }
        }

        return $hits;
    }

    /**
     * Lowercase, punctuation-free text with single spaces so phrase and token
     * matching can use simple padded substring checks.
     */
    protected function phraseText(string $text): string
    {
        $text = mb_strtolower($text);
        $text = (string) preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $text);
        $text = (string) preg_replace("/(?<=[\p{L}])['’]s(?![\p{L}])/u", 's', $text);
        $text = (string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Searchable text from custom fields (addresses, amenities, tags, copy).
     */
    protected function metaText(Content $item): string
    {
        if (! $item->relationLoaded('meta') || in_array($item->type, ['city', 'page'], true)) {
            return '';
        }

        $parts = [];

        foreach ($item->meta as $row) {
            $name = (string) $row->name;

            if (in_array($name, self::IGNORED_META, true) || str_starts_with($name, 'city_')) {
                continue;
            }

            if (in_array($name, self::FLAG_META, true)) {
                if (filter_var($row->value, FILTER_VALIDATE_BOOLEAN)) {
                    $parts[] = $name;
                }

                continue;
            }

            $decoded = $row->decodedValue();
            $values = is_array($decoded) ? $decoded : [$decoded];

            foreach ($values as $entry) {
                if (is_array($entry) || is_object($entry)) {
                    continue;
                }

                $entry = trim((string) $entry);

                if ($entry === '') {
                    continue;
                }

                if ($name === 'budget' && is_numeric($entry)) {
                    $label = config('site.budget_levels.'.(int) $entry);

                    if (is_string($label)) {
                        $parts[] = $label;
                    }

                    continue;
                }

                if (is_numeric($entry)) {
                    continue;
                }

                $label = $this->metaLabel($name, $entry);

                if ($label !== null) {
                    $parts[] = $label;
                }

                $parts[] = str_replace('_', ' ', $entry);
            }
        }

        return $this->phraseText(Html::plainText(implode(' ', $parts), 0));
    }

    protected function metaLabel(string $name, string $value): ?string
    {
        $configKey = self::META_CONFIG_LABELS[$name] ?? null;

        if ($configKey === null) {
            return null;
        }

        $label = config($configKey.'.'.$value);

        return is_string($label) ? $label : null;
    }

    /**
     * Long editorial copy stored in city custom fields. It describes the area
     * as a whole, so it is scored like body copy rather than metadata.
     */
    protected function editorialText(Content $item): string
    {
        if (! $item->relationLoaded('meta')) {
            return '';
        }

        $parts = [];
        $editorialTypes = in_array($item->type, ['city', 'page'], true);

        foreach ($item->meta as $row) {
            $name = (string) $row->name;
            $isEditorial = str_starts_with($name, 'city_')
                || ($editorialTypes && ! in_array($name, self::IGNORED_META, true) && ! in_array($name, self::FLAG_META, true));

            if (! $isEditorial) {
                continue;
            }

            $decoded = $row->decodedValue();
            $values = is_array($decoded) ? $decoded : [$decoded];

            foreach ($values as $entry) {
                if (! is_array($entry) && ! is_object($entry) && ! is_numeric($entry)) {
                    $parts[] = (string) $entry;
                }
            }
        }

        return $parts === [] ? '' : $this->phraseText(Html::plainText(implode(' ', $parts), 0));
    }

    /**
     * Nudge a zero-result query towards the closest known words so typos such
     * as "patnog" still land on the Patong pages.
     */
    protected function correctedQuery(string $query): ?string
    {
        $tokens = $this->tokens($query);

        if ($tokens === []) {
            return null;
        }

        $vocabulary = $this->vocabulary();
        $changed = false;

        foreach ($tokens as $index => $token) {
            if (mb_strlen($token) < 4 || preg_match('/[^\x20-\x7E]/', $token) === 1 || isset($vocabulary[$token])) {
                continue;
            }

            $closest = $this->closestVocabularyWord($token, $vocabulary);

            if ($closest !== null) {
                $tokens[$index] = $closest;
                $changed = true;
            }
        }

        return $changed ? implode(' ', $tokens) : null;
    }

    /**
     * @return array<string, true>
     */
    protected function vocabulary(): array
    {
        if ($this->vocabularyCache !== null) {
            return $this->vocabularyCache;
        }

        $words = [];

        $contents = Content::query()
            ->published()
            ->whereIn('type', array_keys(self::GROUPS))
            ->get(['title', 'slug']);

        foreach ($contents as $content) {
            $text = ((string) $content->title).' '.str_replace('-', ' ', (string) $content->slug);

            foreach ($this->tokens($text) as $token) {
                if (mb_strlen($token) >= 4 && preg_match('/^[a-z]+$/', $token) === 1) {
                    $words[$token] = true;
                }
            }
        }

        foreach (array_keys(self::TYPE_KEYWORDS) as $keyword) {
            $words[$keyword] = true;
        }

        foreach (array_keys(self::FLAG_TOKENS) as $keyword) {
            $words[$keyword] = true;
        }

        $this->vocabularyCache = $words;

        return $words;
    }

    /**
     * @param  array<string, true>  $vocabulary
     */
    protected function closestVocabularyWord(string $token, array $vocabulary): ?string
    {
        $maxDistance = mb_strlen($token) >= 6 ? 2 : 1;
        $best = null;
        $bestDistance = $maxDistance + 1;
        $firstLetter = $token[0];
        $length = mb_strlen($token);

        foreach (array_keys($vocabulary) as $word) {
            $word = (string) $word;

            if (mb_strlen($word) < 4 || preg_match('/[^\x20-\x7E]/', $word) === 1) {
                continue;
            }

            if ($word[0] !== $firstLetter || abs(mb_strlen($word) - $length) > $maxDistance) {
                continue;
            }

            $distance = levenshtein($token, $word);

            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $best = $word;
            }
        }

        return $bestDistance <= $maxDistance ? $best : null;
    }

    /**
     * Human friendly second line for a suggestion, built from real metadata.
     *
     * @param  array<int, string>  $cities
     */
    protected function subtitle(Content $item, array $cities): string
    {
        $cityList = $this->cityList($item, $cities);
        $coast = Beach::coastOptions()[$item->metaString('coast')] ?? null;

        $parts = match ($item->type) {
            'city' => [$item->metaString('city_atmosphere'), 'Area guide'],
            'hotel' => [
                $item->starRating() > 0
                    ? $item->starRating().'-star '.Str::lower($item->propertyTypeLabel() ?: 'hotel')
                    : $item->propertyTypeLabel(),
                $item->priceBand(),
                $cityList,
            ],
            'restaurant' => [
                $item->budgetLabel(),
                $item->metaString('vegetarian') === '1' ? 'Vegetarian' : null,
                $item->metaString('halal') === '1' ? 'Halal' : null,
                $cityList,
            ],
            'activity' => [$item->metaString('activity_price'), $cityList],
            'beach' => [$coast ? $coast.' coast' : null],
            'club' => [$cityList],
            'post' => [$this->firstCategoryName($item)],
            default => [Html::plainText((string) $item->excerpt, 70)],
        };

        $parts = array_values(array_unique(array_filter(array_map(
            static fn ($part) => is_string($part) ? trim($part) : '',
            $parts
        ), static fn (string $part) => $part !== '')));

        return implode(' · ', array_slice($parts, 0, 3));
    }

    protected function firstCategoryName(Content $item): ?string
    {
        if ($item->relationLoaded('terms')) {
            return $item->categoryList()->first()?->name;
        }

        if ($item->relationLoaded('categories')) {
            return $item->categories->first()?->name;
        }

        return null;
    }

    /**
     * Comma separated list of the areas (cities) a content item belongs to.
     *
     * @param  array<int, string>  $cities
     */
    protected function cityList(Content $item, array $cities): string
    {
        $names = [];

        foreach ($item->metaIds('city') as $id) {
            $name = $cities[$id] ?? null;

            if ($name !== null && ! in_array($name, $names, true)) {
                $names[] = $name;
            }
        }

        return implode(', ', array_slice($names, 0, 2));
    }

    /**
     * @return array<int, string>
     */
    protected function cityNames(): array
    {
        return City::query()->published()->pluck('title', 'id')->all();
    }
}
