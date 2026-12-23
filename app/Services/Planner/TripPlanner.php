<?php

namespace App\Services\Planner;

use App\Models\Article;
use App\Models\City;
use App\Models\Content;
use App\Models\Favorite;
use App\Models\Trip;
use App\Models\User;
use App\Support\Html;
use App\Support\MonthlyGuide;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Builds personalised day-by-day Phuket trip plans from the content library.
 *
 * The planner scores every published beach, activity, restaurant, club and
 * hotel against the traveller's answers (party, pace, budget, interests, base
 * area and favorites), then fills each day's slots with the strongest unused
 * picks. The same deterministic inputs always produce the same trip plan so a
 * preview can be saved without surprises.
 */
class TripPlanner
{
    /**
     * Normalise raw planner input (query string or request payload).
     *
     * @param  array<string, mixed>  $input
     * @return array{days: int, start_date: string|null, end_date: string|null, party: string, pace: string, budget: string, interests: array<int, string>, base_city: string|null, hotel: string|null}
     */
    public function normalize(array $input): array
    {
        $partyKeys = array_keys((array) config('trips.party', []));
        $paceKeys = array_keys((array) config('trips.pace', []));
        $budgetKeys = array_keys((array) config('trips.budget', []));
        $interestKeys = array_keys((array) config('trips.interests', []));

        $party = (string) ($input['party'] ?? 'couple');
        $party = in_array($party, $partyKeys, true) ? $party : 'couple';

        $pace = (string) ($input['pace'] ?? 'balanced');
        $pace = in_array($pace, $paceKeys, true) ? $pace : 'balanced';

        $budget = (string) ($input['budget'] ?? 'mid');
        $budget = in_array($budget, $budgetKeys, true) ? $budget : 'mid';

        $minDays = (int) config('trips.days.min', 1);
        $maxDays = (int) config('trips.days.max', 14);
        $days = (int) ($input['days'] ?? config('trips.days.default', 4));

        $start = $this->parseDate($input['start_date'] ?? null);
        $end = $this->parseDate($input['end_date'] ?? null);

        if ($start && $end && $end->lt($start)) {
            $end = null;
        }

        if ($start && $end) {
            $days = (int) ($start->diffInDays($end) + 1);

            if ($days > $maxDays) {
                $days = $maxDays;
                $end = $start->copy()->addDays($maxDays - 1);
            }
        }

        $days = max($minDays, min($maxDays, $days));

        $interests = array_values(array_intersect(
            $interestKeys,
            array_map('strval', is_array($input['interests'] ?? null) ? $input['interests'] : [])
        ));

        if ($interests === []) {
            $interests = ['beaches', 'food'];
        }

        $baseCity = trim((string) ($input['base_city'] ?? ''));

        if ($baseCity !== '' && ! City::query()->published()->where('slug', $baseCity)->exists()) {
            $baseCity = '';
        }

        $hotel = trim((string) ($input['hotel'] ?? ''));

        if ($hotel !== '' && ! Content::query()->published()->where('type', 'hotel')->where('slug', $hotel)->exists()) {
            $hotel = '';
        }

        return [
            'days' => $days,
            'start_date' => $start?->toDateString(),
            'end_date' => $end?->toDateString(),
            'party' => $party,
            'pace' => $pace,
            'budget' => $budget,
            'interests' => $interests,
            'base_city' => $baseCity !== '' ? $baseCity : null,
            'hotel' => $hotel !== '' ? $hotel : null,
        ];
    }

    /**
     * Build a complete plan for the planner page and preview.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function plan(array $input): array
    {
        $preferences = $this->normalize($input);
        $context = $this->context($preferences);
        $days = $this->attachStaySuggestions($this->buildDays($preferences, $context), $context);

        $usedIds = collect($days)
            ->flatMap(static fn (array $day): array => collect($day['slots'])->flatten(1)->pluck('content_id')->all())
            ->map(static fn ($id): int => (int) $id)
            ->all();

        if ($context['hotel'] !== null) {
            $usedIds[] = (int) $context['hotel']->id;
        }

        return [
            'preferences' => $preferences,
            'base_city' => $context['base_city'],
            'base_city_reason' => $context['base_city_reason'],
            'days' => $days,
            'hotel' => $this->chosenStay($context),
            'stay_suggestions' => $context['hotel'] === null,
            'recommendations' => $this->recommendationsFor($preferences, $context, $usedIds),
            'guides' => $this->guides($preferences, $context),
            'tips' => $this->tips($preferences, $context),
            'summary' => $this->summarise($days),
        ];
    }

    /**
     * Persist a generated plan as a saved trip for a member.
     *
     * @param  array<string, mixed>  $input
     */
    public function createTrip(User $user, array $input, ?string $title = null): Trip
    {
        $plan = $this->plan($input);
        $preferences = $plan['preferences'];

        return DB::transaction(function () use ($user, $plan, $preferences, $title): Trip {
            $trip = $user->trips()->create([
                'title' => trim((string) ($title !== null && trim($title) !== '' ? $title : $this->defaultTitle($preferences))),
                'start_date' => $preferences['start_date'],
                'end_date' => $preferences['end_date'],
                'days' => $preferences['days'],
                'party' => $preferences['party'],
                'pace' => $preferences['pace'],
                'budget' => $preferences['budget'],
                'interests' => $preferences['interests'],
                'base_city_slug' => $preferences['base_city'],
                'hotel_slug' => $preferences['hotel'],
            ]);

            foreach ($plan['days'] as $day) {
                foreach ($day['slots'] as $slot => $stops) {
                    foreach ($stops as $position => $stop) {
                        $trip->items()->create([
                            'content_id' => $stop['content_id'],
                            'day_number' => $day['number'],
                            'slot' => $slot,
                            'position' => $position,
                            'title' => Str::limit($stop['title'], 190, ''),
                            'type' => $stop['type'],
                            'url_path' => $stop['url'],
                            'reason' => $stop['reason'] !== null ? Str::limit($stop['reason'], 185, '') : null,
                        ]);
                    }
                }
            }

            return $trip->load(['items.content.featuredImage', 'items.content.meta']);
        });
    }

    /**
     * Fresh suggestions for adding stops to an existing saved trip.
     *
     * @return array<string, Collection<int, array<string, mixed>>>
     */
    public function recommendationsForTrip(Trip $trip): array
    {
        $preferences = $this->normalize($trip->preferences());
        $context = $this->context($preferences);
        $existingIds = $trip->items()->whereNotNull('content_id')->pluck('content_id')->all();

        return $this->recommendationsFor($preferences, $context, $existingIds);
    }

    /**
     * A hotel idea for each day of a saved trip that does not have a hotel yet.
     *
     * @return array<int, array<string, mixed>> Keyed by day number.
     */
    public function staySuggestionsForTrip(Trip $trip): array
    {
        if ($trip->hasHotel()) {
            return [];
        }

        $preferences = $this->normalize($trip->preferences());
        $context = $this->context($preferences);
        $pool = $context['pools']['hotel'] ?? collect();

        if ($pool->isEmpty()) {
            return [];
        }

        $count = $pool->count();
        $suggestions = [];

        for ($day = 1; $day <= $trip->dayCount(); $day++) {
            $suggestions[$day] = $this->presentStay($pool[($day - 1) % $count], $context);
        }

        return $suggestions;
    }

    /**
     * Saved trip days with a hotel idea on each day when no hotel is booked yet.
     *
     * @return array<int, array<string, mixed>>
     */
    public function planDaysForTrip(Trip $trip): array
    {
        $days = $trip->planDays();
        $stays = $this->staySuggestionsForTrip($trip);

        return array_map(static function (array $day) use ($stays): array {
            $day['hotel'] = $stays[$day['number']] ?? null;

            return $day;
        }, $days);
    }

    /**
     * The hotel the traveller already booked, scored like a recommendation.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>|null
     */
    private function chosenStay(array $context): ?array
    {
        if ($context['hotel'] === null) {
            return null;
        }

        $entry = ($context['pools']['hotel'] ?? collect())->first(
            static fn (array $entry): bool => (int) $entry['item']->id === (int) $context['hotel']->id
        );

        if ($entry === null) {
            $entry = [
                'item' => $context['hotel'],
                'score' => 0.0,
                'title' => (string) $context['hotel']->title,
                'reasons' => ['Your chosen hotel'],
                'reason' => 'Your chosen hotel',
            ];
        }

        return $this->presentStay($entry, $context);
    }

    /**
     * Attach a suggested stay to every day unless the traveller already has a hotel.
     *
     * @param  array<int, array<string, mixed>>  $days
     * @param  array<string, mixed>  $context
     * @return array<int, array<string, mixed>>
     */
    private function attachStaySuggestions(array $days, array $context): array
    {
        $pool = $context['hotel'] === null ? ($context['pools']['hotel'] ?? collect()) : collect();

        if ($pool->isEmpty()) {
            return $days;
        }

        $count = $pool->count();

        foreach ($days as $index => $day) {
            $days[$index]['hotel'] = $this->presentStay($pool[$index % $count], $context);
        }

        return $days;
    }

    /**
     * @param  array<string, mixed>  $preferences
     */
    private function defaultTitle(array $preferences): string
    {
        $city = $preferences['base_city']
            ? City::query()->where('slug', $preferences['base_city'])->value('title')
            : null;

        $base = $preferences['days'].' days in Phuket';

        return $city ? $base.' · based in '.$city : $base;
    }

    private function parseDate(mixed $value): ?Carbon
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Load and score every candidate place once for this set of preferences.
     *
     * @param  array<string, mixed>  $preferences
     * @return array<string, mixed>
     */
    private function context(array $preferences): array
    {
        $cities = City::query()->published()->with(['meta'])->ordered()->get();

        $userId = Auth::id();
        $favoriteIds = $userId
            ? Favorite::query()->where('user_id', $userId)->pluck('content_id')->map(static fn ($id): int => (int) $id)->all()
            : [];

        $places = Content::query()
            ->published()
            ->whereIn('type', ['beach', 'activity', 'restaurant', 'club', 'hotel'])
            ->with(['meta', 'featuredImage', 'terms'])
            ->withAvg(['reviews as approved_rating_avg' => fn ($query) => $query->approved()], 'rating')
            ->withCount(['reviews as approved_reviews_count' => fn ($query) => $query->approved()])
            ->orderBy('title')
            ->get();

        $baseCity = $preferences['base_city'] ? $cities->firstWhere('slug', $preferences['base_city']) : null;
        $chosenHotel = $preferences['hotel']
            ? $places->first(static fn (Content $item): bool => $item->type === 'hotel' && $item->slug === $preferences['hotel'])
            : null;

        if ($baseCity) {
            $reason = 'Your chosen base area';
        } elseif (($hotelCity = $chosenHotel ? $this->cityForHotel($chosenHotel, $cities) : null) !== null) {
            $baseCity = $hotelCity;
            $reason = 'Your hotel area';
        } else {
            [$baseCity, $reason] = $this->suggestBaseCity($preferences, $cities, $places);
        }

        $pools = [];

        foreach (['beach', 'activity', 'restaurant', 'club', 'hotel'] as $type) {
            $pools[$type] = $places->where('type', $type)
                ->map(fn (Content $item): array => $this->scoreItem($item, $type, $preferences, $baseCity, $cities, $favoriteIds))
                ->sortBy([['score', 'desc'], ['title', 'asc']])
                ->values();
        }

        return [
            'cities' => $cities,
            'base_city' => $baseCity,
            'base_city_reason' => $reason,
            'pools' => $pools,
            'favorite_ids' => $favoriteIds,
            'hotel' => $chosenHotel,
        ];
    }

    /**
     * The first published city linked to a hotel, used as its base area.
     *
     * @param  Collection<int, City>  $cities
     */
    private function cityForHotel(Content $hotel, Collection $cities): ?City
    {
        foreach ($hotel->metaIds('city') as $cityId) {
            $city = $cities->firstWhere('id', $cityId);

            if ($city !== null) {
                return $city;
            }
        }

        return null;
    }

    /**
     * Pick the best base area when the traveller has not chosen one.
     *
     * @param  array<string, mixed>  $preferences
     * @param  Collection<int, City>  $cities
     * @param  Collection<int, Content>  $places
     * @return array{0: City|null, 1: string}
     */
    private function suggestBaseCity(array $preferences, Collection $cities, Collection $places): array
    {
        $labelMap = (array) config('trips.city_best_for_map', []);
        $wanted = [];

        foreach ($preferences['interests'] as $interest) {
            $wanted[$interest] = ($wanted[$interest] ?? 0.0) + 3.0;
        }

        $partyBoost = match ($preferences['party']) {
            'family' => ['family' => 2.6, 'beaches' => 0.8],
            'couple' => ['beaches' => 1.2, 'wellness' => 1.0],
            'friends' => ['nightlife' => 2.0, 'food' => 0.8],
            default => ['food' => 1.0, 'culture' => 0.8],
        };

        foreach ($partyBoost as $interest => $weight) {
            $wanted[$interest] = ($wanted[$interest] ?? 0.0) + $weight;
        }

        $best = null;
        $bestScore = -INF;
        $bestMatched = [];

        foreach ($cities as $city) {
            $score = 0.0;
            $matched = [];

            foreach ($city->bestFor() as $label) {
                $interest = $labelMap[strtolower(trim((string) $label))] ?? null;

                if ($interest !== null && isset($wanted[$interest])) {
                    $score += $wanted[$interest];
                    $matched[$interest] = true;
                }
            }

            $coverage = $places->filter(
                static fn (Content $item): bool => in_array((int) $city->id, array_map('intval', $item->metaIds('city')), true)
            )->count();

            $score += min($coverage, 20) * 0.3;

            if ($coverage < 4) {
                $score -= 2.0;
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $city;
                $bestMatched = array_keys($matched);
            }
        }

        if ($bestMatched !== []) {
            $labels = array_map(
                static fn (string $key): string => strtolower((string) config('trips.interests.'.$key.'.label', $key)),
                array_slice($bestMatched, 0, 3)
            );

            return [$best, 'Best match for '.implode(', ', $labels)];
        }

        return [$best, 'A great all-round base for your trip'];
    }

    /**
     * @param  array<string, mixed>  $preferences
     * @param  Collection<int, City>  $cities
     * @param  array<int, int>  $favoriteIds
     * @return array{item: Content, score: float, title: string, reasons: array<int, string>, reason: string|null}
     */
    private function scoreItem(Content $item, string $type, array $preferences, ?City $baseCity, Collection $cities, array $favoriteIds): array
    {
        $score = 0.0;
        $haystack = $this->haystack($item);
        $interests = $preferences['interests'];
        $party = $preferences['party'];
        $budget = $preferences['budget'];
        $isFavorite = in_array((int) $item->id, $favoriteIds, true);
        $interestReason = null;
        $partyReason = null;
        $budgetReason = null;
        $locationReason = null;
        $topRated = false;

        if ($isFavorite) {
            $score += 5.0;
        }

        // Interests: type affinity plus keyword matches.
        $bestInterestKey = null;
        $bestInterestScore = 0.0;

        foreach ((array) config('trips.interests', []) as $key => $definition) {
            if (! in_array($key, $interests, true)) {
                continue;
            }

            $added = (float) ($definition['types'][$type] ?? 0.0);
            $added += min(2.2, $this->keywordMatches($haystack, (array) ($definition['keywords'] ?? [])) * 0.9);

            if ($added > 0.0) {
                $score += $added;

                if ($added > $bestInterestScore) {
                    $bestInterestScore = $added;
                    $bestInterestKey = $key;
                }
            }
        }

        if ($bestInterestKey !== null) {
            $interestReason = 'Great for '.strtolower((string) config('trips.interests.'.$bestInterestKey.'.label', $bestInterestKey));
        }

        // Location: beaches are scored by coast, everything else by linked cities.
        $itemCityIds = array_map('intval', $item->metaIds('city'));

        if ($type === 'beach') {
            $coast = $item->metaString('coast');
            $baseCoast = $baseCity ? config('trips.city_coasts.'.$baseCity->slug) : null;

            if ($coast !== '' && $baseCoast && $coast === $baseCoast) {
                $score += 2.4;
                $locationReason = ucfirst($coast).' coast near '.$baseCity->title;
            }
        } elseif ($baseCity && $itemCityIds !== []) {
            if (in_array((int) $baseCity->id, $itemCityIds, true)) {
                if (count($itemCityIds) <= 4) {
                    $score += $type === 'hotel' ? 4.6 : 3.2;
                    $locationReason = 'In '.$baseCity->title;
                } else {
                    $score += 1.0;
                    $locationReason = 'Pickup available from '.$baseCity->title;
                }
            } elseif (count($itemCityIds) <= 4) {
                $score -= 0.4;
            }
        }

        // Who is travelling.
        $goodFor = strtolower(implode(' ', array_map('strval', $item->metaList('good_for'))));
        $bestFor = array_map('strtolower', array_map('strval', $item->metaList('hotel_best_for')));

        if ($party === 'family') {
            if ($type === 'activity') {
                $familyFriendly = $item->metaString('activity_family_friendly');

                if ($familyFriendly === '1') {
                    $score += 2.8;
                    $partyReason = 'Family-friendly';
                } elseif ($familyFriendly === '0') {
                    $score -= 4.0;
                }
            }

            if ($type === 'club') {
                $score -= 8.0;
            }

            if ($type === 'hotel' && array_intersect(['families', 'beach', 'wellness'], $bestFor) !== []) {
                $score += 2.0;
            }

            if ($type === 'restaurant' && (str_contains($goodFor, 'famil') || str_contains($haystack, 'family'))) {
                $score += 1.2;
            }

            if ($type === 'beach') {
                $score += 0.5;
            }
        } elseif ($party === 'couple') {
            if ($type === 'hotel' && array_intersect(['couples', 'honeymoon', 'luxury', 'wellness'], $bestFor) !== []) {
                $score += 2.0;
                $partyReason = 'Great for couples';
            }

            if ($type === 'activity' && $this->keywordMatches($haystack, ['sunset', 'cruise', 'cooking class', 'spa', 'viewpoint', 'romantic', 'picnic', 'dinner']) > 0) {
                $score += 1.3;
            }

            if ($type === 'restaurant' && preg_match('/date night|romantic|couples?|sunset|sea view|rooftop|fine dining/', $haystack) === 1) {
                $score += 1.0;
            }
        } elseif ($party === 'friends') {
            if ($type === 'club') {
                $score += 2.0;
                $partyReason = 'Great for a night out with friends';
            }

            if ($type === 'activity' && $this->keywordMatches($haystack, ['atv', 'zipline', 'diving', 'snorkel', 'surf', 'kayak', 'party', 'boat', 'island', 'speedway', 'parasail']) > 0) {
                $score += 1.2;
            }

            if ($type === 'restaurant' && str_contains($goodFor, 'group')) {
                $score += 1.0;
            }
        } else {
            if ($type === 'activity' && $this->keywordMatches($haystack, ['cooking class', 'walking', 'temple', 'market', 'muay thai', 'diving', 'snorkel']) > 0) {
                $score += 1.0;
            }

            if ($type === 'restaurant' && $item->budgetLevel() > 0 && $item->budgetLevel() <= 2) {
                $score += 0.5;
            }
        }

        // Budget fit.
        $budgetLabel = strtolower((string) config('trips.budget.'.$budget.'.label', $budget));
        $budgetFitReason = $budget === 'budget'
            ? 'Great value on a budget'
            : 'Fits your '.$budgetLabel.' budget';

        if ($type === 'restaurant') {
            $level = $item->budgetLevel();

            if ($level > 0) {
                $budgetScore = (float) (config('trips.restaurant_budget_scores.'.$budget.'.'.$level) ?? 0.0);
                $score += $budgetScore;

                if ($budgetScore >= 2.0) {
                    $budgetReason = $budgetFitReason;
                }
            }
        } elseif ($type === 'hotel') {
            $band = $item->metaString('hotel_price_band');

            if ($band !== '') {
                $budgetScore = (float) (config('trips.hotel_band_scores.'.$budget.'.'.$band) ?? 0.0);
                $score += $budgetScore;

                if ($budgetScore >= 2.0) {
                    $budgetReason = $budgetFitReason;
                }
            }
        } elseif ($type === 'club') {
            $level = (int) $item->metaString('club_price_level');

            if ($level > 0 && (($budget === 'budget' && $level <= 1) || ($budget === 'luxury' && $level >= 3))) {
                $score += 0.6;
            }
        } elseif ($type === 'activity') {
            $tier = $this->priceTier($item->metaString('activity_price'));

            if ($tier > 0 && (($budget === 'budget' && $tier <= 1) || ($budget === 'luxury' && $tier >= 2))) {
                $score += 0.4;
            }
        }

        // Visitor ratings (member + imported reviews).
        $reviewCount = (int) ($item->approved_reviews_count ?? 0);
        $ratingAvg = $item->approved_rating_avg !== null ? (float) $item->approved_rating_avg : null;

        if ($reviewCount > 0 && $ratingAvg !== null) {
            $score += ($ratingAvg - 3.0) * 1.2 + min($reviewCount, 8) * 0.2;

            if ($ratingAvg >= 4.5) {
                $topRated = true;
            }
        }

        if ($item->featuredImage) {
            $score += 0.15;
        }

        $reasons = array_values(array_unique(array_filter([
            $isFavorite ? 'Saved in your favorites' : null,
            $topRated ? 'Top rated by visitors' : null,
            $interestReason,
            $partyReason,
            $budgetReason,
            $locationReason,
        ])));

        if ($reasons === []) {
            $reasons[] = match ($type) {
                'beach' => 'A great beach stop',
                'activity' => 'A Phuket highlight',
                'restaurant' => 'Popular dining pick',
                'club' => 'A lively night out',
                'hotel' => 'A great base for your trip',
                default => 'Recommended for your trip',
            };
        }

        return [
            'item' => $item,
            'score' => round($score, 3),
            'title' => (string) $item->title,
            'reasons' => $reasons,
            'reason' => implode(' · ', array_slice($reasons, 0, 2)),
        ];
    }

    /**
     * Lowercased text used for keyword matching.
     */
    private function haystack(Content $item): string
    {
        $termNames = $item->relationLoaded('terms')
            ? $item->terms->pluck('name')->all()
            : [];

        $parts = array_filter([
            $item->title,
            $item->excerpt,
            $item->metaString('cuisine'),
            $item->metaString('good_for'),
            $item->metaString('activity_type'),
            $item->metaString('club_vibe'),
            $item->metaString('location_text'),
            $item->locationTypeLabel() ?? '',
            implode(' ', array_map('strval', $item->metaList('hotel_amenities'))),
            implode(' ', array_map('strval', $item->metaList('hotel_best_for'))),
            implode(' ', array_map('strval', $item->metaList('features'))),
            implode(' ', array_map('strval', $termNames)),
        ]);

        return mb_strtolower(Html::plainText(implode(' ', $parts), 0));
    }

    /**
     * @param  array<int, string>  $keywords
     */
    private function keywordMatches(string $haystack, array $keywords): int
    {
        $matches = 0;

        foreach ($keywords as $keyword) {
            $keyword = mb_strtolower(trim((string) $keyword));

            if ($keyword !== '' && str_contains($haystack, $keyword)) {
                $matches++;
            }
        }

        return $matches;
    }

    private function priceTier(string $value): int
    {
        if ($value === '') {
            return 0;
        }

        $cleaned = str_replace(',', '', $value);

        if (preg_match('/(\d+)/', $cleaned, $matches) !== 1) {
            return 0;
        }

        $amount = (int) $matches[1];

        return match (true) {
            $amount <= 0 => 0,
            $amount <= 600 => 1,
            $amount <= 1500 => 2,
            default => 3,
        };
    }

    /**
     * Fill every day of the trip with the best unused stops.
     *
     * @param  array<string, mixed>  $preferences
     * @param  array<string, mixed>  $context
     * @return array<int, array{number: int, date: Carbon|null, slots: array<string, array<int, array<string, mixed>>>, hotel: array<string, mixed>|null}>
     */
    private function buildDays(array $preferences, array $context): array
    {
        $slots = (array) config('trips.pace.'.$preferences['pace'].'.slots', ['morning', 'afternoon', 'evening']);

        if (in_array('night', $slots, true) && ! $this->wantsNightlife($preferences)) {
            $slots = array_values(array_diff($slots, ['night']));
        }

        $pools = $context['pools'];
        $cursors = ['beach' => 0, 'activity' => 0, 'restaurant' => 0, 'club' => 0];
        $used = [];
        $preferBeach = $preferences['party'] === 'family'
            || array_intersect(['beaches', 'nature'], $preferences['interests']) !== [];
        $morningSequence = $preferBeach ? ['beach', 'activity'] : ['activity', 'beach'];
        $startDate = $preferences['start_date'] ? Carbon::parse($preferences['start_date']) : null;
        $days = [];

        for ($day = 1; $day <= $preferences['days']; $day++) {
            $date = $startDate?->copy()->addDays($day - 1);
            $morningRole = $morningSequence[($day - 1) % 2];
            $daySlots = [];

            foreach ($slots as $slot) {
                $role = match ($slot) {
                    'morning' => $morningRole,
                    'afternoon' => $morningRole === 'beach' ? 'activity' : 'beach',
                    'evening' => 'restaurant',
                    'night' => 'club',
                    default => 'activity',
                };

                $picked = $this->take($pools, $cursors, $used, $role);

                if ($picked === null && in_array($slot, ['morning', 'afternoon'], true)) {
                    $fallbackRole = $role === 'beach' ? 'activity' : 'beach';
                    $picked = $this->take($pools, $cursors, $used, $fallbackRole)
                        ?? $this->take($pools, $cursors, $used, 'activity')
                        ?? $this->take($pools, $cursors, $used, 'restaurant');
                } elseif ($picked === null && $slot === 'evening') {
                    $picked = $this->take($pools, $cursors, $used, 'activity')
                        ?? $this->take($pools, $cursors, $used, 'beach');
                }

                if ($picked === null) {
                    continue;
                }

                $daySlots[$slot][] = $this->presentStop($picked, $context);
            }

            $days[] = [
                'number' => $day,
                'date' => $date,
                'slots' => $daySlots,
                'hotel' => null,
            ];
        }

        return $days;
    }

    /**
     * @param  array<string, Collection<int, array<string, mixed>>>  $pools
     * @param  array<string, int>  $cursors
     * @param  array<int, bool>  $used
     * @return array<string, mixed>|null
     */
    private function take(array $pools, array &$cursors, array &$used, string $role): ?array
    {
        if (! isset($pools[$role])) {
            return null;
        }

        $pool = $pools[$role];
        $index = $cursors[$role] ?? 0;

        while ($index < $pool->count()) {
            $entry = $pool[$index];
            $index++;
            $id = (int) $entry['item']->id;

            if (isset($used[$id])) {
                continue;
            }

            $cursors[$role] = $index;
            $used[$id] = true;

            return $entry;
        }

        $cursors[$role] = $index;

        return null;
    }

    /**
     * @param  array<string, mixed>  $entry
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function presentStop(array $entry, array $context): array
    {
        /** @var Content $item */
        $item = $entry['item'];
        $reviewCount = (int) ($item->approved_reviews_count ?? 0);

        return [
            'content_id' => (int) $item->id,
            'title' => (string) $item->title,
            'url' => $item->urlPath(),
            'type' => (string) $item->type,
            'type_label' => $item->typeLabel(),
            'excerpt' => Html::plainText((string) $item->excerpt, 125),
            'image' => $item->featuredImage?->url('medium_large'),
            'rating' => $reviewCount > 0 && $item->approved_rating_avg !== null
                ? round((float) $item->approved_rating_avg, 1)
                : null,
            'review_count' => $reviewCount,
            'reason' => $entry['reason'],
            'city' => $this->cityLabelFor($item, $context),
        ];
    }

    /**
     * A hotel stop plus the details shown on the day-by-day stay card.
     *
     * @param  array<string, mixed>  $entry
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function presentStay(array $entry, array $context): array
    {
        /** @var Content $item */
        $item = $entry['item'];
        $stars = $item->starRating();

        return $this->presentStop($entry, $context) + [
            'stars' => $stars > 0 ? $stars : null,
            'price_band' => $item->priceBand(),
            'price_from' => $item->priceFromLabel(),
            'best_for' => array_slice($item->bestForLabels(), 0, 2),
        ];
    }

    /**
     * @param  array<string, mixed>  $preferences
     */
    private function wantsNightlife(array $preferences): bool
    {
        if ($preferences['party'] === 'family') {
            return false;
        }

        return in_array('nightlife', $preferences['interests'], true) || $preferences['party'] === 'friends';
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function cityLabelFor(Content $item, array $context): string
    {
        if ($item->type === 'beach') {
            $coast = $item->coastLabel();

            return $coast ? $coast.' coast' : '';
        }

        $cityIds = array_map('intval', $item->metaIds('city'));

        if ($cityIds === []) {
            return '';
        }

        return $context['cities']->whereIn('id', $cityIds)->pluck('title')->take(2)->implode(', ');
    }

    /**
     * @param  array<string, mixed>  $preferences
     * @param  array<string, mixed>  $context
     * @param  array<int, int|string>  $excludeIds
     * @return array<string, Collection<int, array<string, mixed>>>
     */
    private function recommendationsFor(array $preferences, array $context, array $excludeIds): array
    {
        $excluded = array_flip(array_map('intval', $excludeIds));
        $recommendations = [];

        foreach (['beach' => 'beaches', 'activity' => 'activities', 'restaurant' => 'restaurants', 'club' => 'clubs', 'hotel' => 'hotels'] as $type => $key) {
            $pool = $context['pools'][$type] ?? collect();

            $recommendations[$key] = $pool
                ->reject(static fn (array $entry): bool => isset($excluded[(int) $entry['item']->id]))
                ->take($type === 'hotel' ? 3 : 4)
                ->map(fn (array $entry): array => $this->presentStop($entry, $context))
                ->values();
        }

        return $recommendations;
    }

    /**
     * @param  array<int, array<string, mixed>>  $days
     * @return array{days: int, stops: int, restaurants: int, beaches: int, activities: int, clubs: int}
     */
    private function summarise(array $days): array
    {
        $stops = collect($days)->flatMap(static fn (array $day): array => collect($day['slots'])->flatten(1)->all());
        $countByType = static fn (string $type): int => $stops->where('type', $type)->count();

        return [
            'days' => count($days),
            'stops' => $stops->count(),
            'restaurants' => $countByType('restaurant'),
            'beaches' => $countByType('beach'),
            'activities' => $countByType('activity'),
            'clubs' => $countByType('club'),
        ];
    }

    /**
     * Pick the most relevant guides (blog posts) for the trip.
     *
     * @param  array<string, mixed>  $preferences
     * @param  array<string, mixed>  $context
     * @return Collection<int, Article>
     */
    private function guides(array $preferences, array $context): Collection
    {
        $posts = Article::query()
            ->published()
            ->with(['featuredImage', 'terms', 'meta', 'author'])
            ->orderByDesc('published_at')
            ->get();

        if ($posts->isEmpty()) {
            return collect();
        }

        $interestKeywords = [
            'beaches' => ['beach', 'beaches', 'island', 'snorkel', 'hidden gems', 'sunset', 'phi phi'],
            'food' => ['food', 'restaurant', 'eat', 'seafood', 'thai', 'street food', 'vegan', 'vegetarian', 'fine dining'],
            'nightlife' => ['nightlife', 'bar', 'club', 'bangla', 'rooftop', 'party'],
            'culture' => ['culture', 'temple', 'old town', 'muay thai', 'market', 'festival', 'songkran'],
            'adventure' => ['activity', 'activities', 'adventure', 'diving', 'snorkel', 'island', 'tour', 'phi phi', 'muay thai'],
            'family' => ['family', 'kids', 'children', 'with kids'],
            'wellness' => ['spa', 'wellness', 'yoga', 'relax', 'massage'],
            'nature' => ['beach', 'nature', 'waterfall', 'viewpoint', 'island', 'snorkel', 'phi phi', 'weather'],
            'shopping' => ['market', 'shopping', 'night market', 'mall'],
        ];

        $partyKeywords = match ($preferences['party']) {
            'family' => ['family', 'kids', 'children'],
            'couple' => ['couple', 'romantic', 'honeymoon', 'date'],
            'friends' => ['nightlife', 'party', 'adults', 'group'],
            default => ['solo', 'budget', 'backpack'],
        };

        $budgetKeywords = match ($preferences['budget']) {
            'budget' => ['budget', 'cheap', 'money', 'expensive', 'save'],
            'luxury' => ['luxury', 'fine dining', 'resort', 'honeymoon'],
            default => ['stay', 'hotel', 'where to stay'],
        };

        $month = $preferences['start_date'] ? Carbon::parse($preferences['start_date'])->month : (int) now()->month;
        $monthName = strtolower(Carbon::create()->month($month)->format('F'));
        $seasonKeywords = match (true) {
            in_array($month, [5, 6, 7, 8, 9, 10], true) => ['rainy', 'rain', 'low season', 'monsoon', 'weather'],
            $month === 4 => ['songkran', 'water festival', 'april'],
            default => ['high season', 'best time', 'weather', 'christmas', 'new year'],
        };

        $baseCity = $context['base_city'];

        return $posts->map(function (Article $post) use ($preferences, $interestKeywords, $partyKeywords, $budgetKeywords, $seasonKeywords, $baseCity, $monthName): array {
            $haystack = mb_strtolower(implode(' ', array_filter([
                $post->title,
                $post->excerpt,
                implode(' ', $post->categoryList()->pluck('name')->all()),
                implode(' ', $post->tagList()->pluck('name')->all()),
            ])));

            $score = 0.0;

            // Monthly weather guides should only surface for the matching month.
            if (str_contains($haystack, 'weather guide') && ! str_contains($haystack, $monthName)) {
                $score -= 3.0;
            }

            foreach ($preferences['interests'] as $interest) {
                if (isset($interestKeywords[$interest]) && $this->keywordMatches($haystack, $interestKeywords[$interest]) > 0) {
                    $score += 2.4;
                }
            }

            if ($this->keywordMatches($haystack, $partyKeywords) > 0) {
                $score += 1.6;
            }

            if ($this->keywordMatches($haystack, $budgetKeywords) > 0) {
                $score += 1.2;
            }

            if ($this->keywordMatches($haystack, $seasonKeywords) > 0) {
                $score += 1.4;
            }

            if ($baseCity) {
                $cityIds = array_map('intval', $post->metaIds('city'));

                if (in_array((int) $baseCity->id, $cityIds, true) && count($cityIds) <= 6) {
                    $score += 2.0;
                }
            }

            return ['post' => $post, 'score' => round($score, 3), 'title' => (string) $post->title];
        })
            ->sortBy([['score', 'desc'], ['title', 'asc']])
            ->take(4)
            ->pluck('post')
            ->values();
    }

    /**
     * Practical, contextual tips shown beside the trip plan.
     *
     * @param  array<string, mixed>  $preferences
     * @param  array<string, mixed>  $context
     * @return array<int, array{icon: string, title: string, text: string, url: string, link: string}>
     */
    private function tips(array $preferences, array $context): array
    {
        $tips = [];
        $month = $preferences['start_date'] ? Carbon::parse($preferences['start_date'])->month : (int) now()->month;
        $monthGuide = MonthlyGuide::forMonth($month);

        if ($monthGuide) {
            $tips[] = [
                'icon' => 'fa-cloud-sun',
                'title' => 'Visiting in '.$monthGuide['name'],
                'text' => Str::limit((string) $monthGuide['summary'], 165),
                'url' => $monthGuide['weather_guide']?->urlPath() ?? '/weather-guide/',
                'link' => 'Weather by month',
            ];
        }

        $tips[] = [
            'icon' => 'fa-taxi',
            'title' => 'Getting around',
            'text' => 'Grab and Bolt are usually cheaper than street taxis around the island. Use the app for airport runs and late nights, or agree a fare before you get in.',
            'url' => '/grab-vs-bolt-vs-taxi-phuket/',
            'link' => 'Compare ride-hailing',
        ];

        if ($preferences['budget'] === 'budget') {
            $tips[] = [
                'icon' => 'fa-wallet',
                'title' => 'Keep costs down',
                'text' => 'Eat at night markets and local shophouses, use the local bus or shared songthaews and book day tours from the street rather than hotel desks.',
                'url' => '/phuket-on-a-budget/',
                'link' => 'Phuket on a budget',
            ];
        } elseif ($preferences['budget'] === 'luxury') {
            $tips[] = [
                'icon' => 'fa-champagne-glasses',
                'title' => 'Book the special spots early',
                'text' => 'Fine dining tables, beach clubs and sunset cruises sell out fast in high season. Reserve a few days ahead for the best seats and cabanas.',
                'url' => '/fine-dining-phuket/',
                'link' => 'Fine dining guide',
            ];
        }

        if ($preferences['party'] === 'family') {
            $tips[] = [
                'icon' => 'fa-children',
                'title' => 'Family-friendly Phuket',
                'text' => 'Morning beach time and early dinners work best with kids. Our family guide covers calm beaches, kid-friendly attractions and practical transport.',
                'url' => '/phuket-with-kids-family-travel-guide/',
                'link' => 'Family travel guide',
            ];
        } elseif (in_array('nightlife', $preferences['interests'], true) || $preferences['party'] === 'friends') {
            $tips[] = [
                'icon' => 'fa-martini-glass-citrus',
                'title' => 'Nights out in Phuket',
                'text' => 'Most of the island’s nightlife is concentrated around Patong’s Bangla Road, with rooftop bars and beach clubs along the west coast. Book sunset tables in advance.',
                'url' => '/bangla-road-patong-beach/',
                'link' => 'Bangla Road guide',
            ];
        }

        if (in_array('food', $preferences['interests'], true)) {
            $tips[] = [
                'icon' => 'fa-utensils',
                'title' => 'Eat like a local',
                'text' => 'Try night markets for cheap, freshly cooked street food and ask for “not spicy” (mai pet) if you are unsure. Our Thai food guide lists the dishes worth ordering.',
                'url' => '/thai-food-in-phuket/',
                'link' => 'Thai food guide',
            ];
        }

        return array_slice($tips, 0, 4);
    }
}
