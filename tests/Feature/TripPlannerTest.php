<?php

namespace Tests\Feature;

use App\Http\Middleware\NormalizeTrailingSlash;
use App\Models\City;
use App\Models\Content;
use App\Models\Favorite;
use App\Models\Review;
use App\Models\User;
use App\Services\Planner\TripPlanner;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Public Phuket trip planner: page, engine output, personalisation and promos.
 */
class TripPlannerTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(NormalizeTrailingSlash::class);
    }

    private function planner(): TripPlanner
    {
        return app(TripPlanner::class);
    }

    /**
     * @param  array<string, mixed>  $plan
     * @return array<int, array<string, mixed>>
     */
    private function stops(array $plan): array
    {
        return collect($plan['days'])
            ->flatMap(static fn (array $day): array => collect($day['slots'])->flatten(1)->all())
            ->values()
            ->all();
    }

    public function test_planner_page_renders_with_questionnaire_and_faq(): void
    {
        $this->get(route('planner.index'))
            ->assertOk()
            ->assertSee('Build your perfect Phuket trip plan in minutes')
            ->assertSee('Build my trip plan')
            ->assertSee('How it works')
            ->assertSee('Already booked a hotel?')
            ->assertSee('Not yet — suggest a hotel for every day')
            ->assertSee('Trip planner FAQ')
            ->assertSee('How does the Phuket trip planner work?')
            ->assertSee('application/ld+json', false)
            ->assertSee('WebApplication', false);
    }

    public function test_planner_shows_a_personalised_trip_plan_without_login(): void
    {
        $response = $this->get(route('planner.index', [
            'plan' => 1,
            'days' => 3,
            'party' => 'couple',
            'pace' => 'balanced',
            'budget' => 'mid',
            'interests' => ['food', 'beaches'],
            'base_city' => 'patong',
        ]));

        $response->assertOk()
            ->assertSee('Your 3-day Phuket plan')
            ->assertSee('Day 1')
            ->assertSee('Day 3')
            ->assertSee('Where to base yourself')
            ->assertSee('Patong')
            ->assertSee('Stay idea for day 1')
            ->assertSee('Stay idea for day 3')
            ->assertSee('No booking yet? We\'ve added a hotel idea to every day of your plan below.', false)
            ->assertSee('Guides for your trip')
            ->assertSee('More places you\'ll love', false)
            ->assertSee('Love this plan? Save it for free.')
            ->assertSee('Create a free account');
    }

    public function test_each_day_gets_a_hotel_suggestion_when_no_hotel_is_booked(): void
    {
        $plan = $this->planner()->plan([
            'days' => 3,
            'party' => 'couple',
            'pace' => 'balanced',
            'budget' => 'mid',
            'interests' => ['food', 'beaches'],
            'base_city' => 'patong',
        ]);

        $this->assertTrue($plan['stay_suggestions']);
        $this->assertNull($plan['hotel']);

        $hotelIds = [];

        foreach ($plan['days'] as $day) {
            $hotel = $day['hotel'];

            $this->assertNotNull($hotel);
            $this->assertSame('hotel', $hotel['type']);
            $this->assertStringContainsString('/'.config('site.url_bases.hotel').'/', $hotel['url']);
            $this->assertNotEmpty($hotel['reason']);

            $hotelIds[] = $hotel['content_id'];
        }

        $this->assertCount(3, array_unique($hotelIds), 'Each day should offer a different hotel idea.');

        $this->assertSame(
            3,
            Content::query()->whereIn('id', $hotelIds)->where('type', 'hotel')->published()->count()
        );
    }

    public function test_chosen_hotel_skips_daily_suggestions_and_sets_the_base_area(): void
    {
        $patong = City::query()->published()->where('slug', 'patong')->firstOrFail();

        $hotel = Content::query()->create([
            'type' => 'hotel',
            'title' => 'Planner Chosen Hotel Test',
            'slug' => 'planner-chosen-hotel-test',
            'status' => 'publish',
            'excerpt' => 'A clifftop stay above the bay.',
        ]);
        $hotel->meta()->create(['name' => 'city', 'value' => (string) $patong->id]);
        $hotel->meta()->create(['name' => 'hotel_price_band', 'value' => 'mid']);
        $hotel->meta()->create(['name' => 'hotel_star_rating', 'value' => '4']);

        $plan = $this->planner()->plan([
            'days' => 2,
            'party' => 'couple',
            'pace' => 'relaxed',
            'budget' => 'mid',
            'interests' => ['beaches'],
            'base_city' => '',
            'hotel' => 'planner-chosen-hotel-test',
        ]);

        $this->assertSame('planner-chosen-hotel-test', $plan['preferences']['hotel']);
        $this->assertFalse($plan['stay_suggestions']);
        $this->assertSame('Planner Chosen Hotel Test', $plan['hotel']['title'] ?? null);
        $this->assertSame(4, $plan['hotel']['stars'] ?? null);
        $this->assertSame('patong', $plan['base_city']?->slug);
        $this->assertSame('Your hotel area', $plan['base_city_reason']);

        foreach ($plan['days'] as $day) {
            $this->assertNull($day['hotel']);
        }

        $this->assertFalse($plan['recommendations']['hotels']->contains('content_id', $hotel->id));
    }

    public function test_unknown_hotel_is_ignored_and_daily_suggestions_still_appear(): void
    {
        $plan = $this->planner()->plan([
            'days' => 2,
            'party' => 'couple',
            'pace' => 'relaxed',
            'budget' => 'mid',
            'interests' => ['beaches'],
            'base_city' => 'patong',
            'hotel' => 'not-a-real-hotel',
        ]);

        $this->assertNull($plan['preferences']['hotel']);
        $this->assertTrue($plan['stay_suggestions']);
        $this->assertNotNull($plan['days'][0]['hotel']);
        $this->assertNotNull($plan['days'][1]['hotel']);
    }

    public function test_planner_page_shows_the_chosen_hotel_instead_of_daily_suggestions(): void
    {
        $hotel = Content::query()->where('type', 'hotel')->published()->orderBy('title')->firstOrFail();

        $this->get(route('planner.index', [
            'plan' => 1,
            'days' => 2,
            'party' => 'couple',
            'pace' => 'balanced',
            'budget' => 'mid',
            'interests' => ['beaches'],
            'base_city' => 'patong',
            'hotel' => $hotel->slug,
        ]))
            ->assertOk()
            ->assertSee('Your hotel for this trip')
            ->assertSee($hotel->title)
            ->assertDontSee('Stay idea for day 1')
            ->assertDontSee('Stay idea for day 2');
    }

    public function test_engine_builds_full_days_with_evening_dinners_and_unique_stops(): void
    {
        $plan = $this->planner()->plan([
            'days' => 3,
            'party' => 'couple',
            'pace' => 'balanced',
            'budget' => 'mid',
            'interests' => ['food', 'beaches'],
            'base_city' => 'patong',
        ]);

        $this->assertSame(3, $plan['summary']['days']);
        $this->assertSame(9, $plan['summary']['stops']);
        $this->assertSame(3, $plan['summary']['restaurants']);
        $this->assertSame('Patong', $plan['base_city']?->title);

        $stops = $this->stops($plan);
        $ids = array_column($stops, 'content_id');
        $this->assertCount(count($ids), array_unique($ids), 'The trip plan must not repeat a place in one trip.');

        foreach ($plan['days'] as $day) {
            $this->assertArrayHasKey('evening', $day['slots']);
            $this->assertSame('restaurant', $day['slots']['evening'][0]['type']);
            $this->assertContains($day['slots']['morning'][0]['type'], ['beach', 'activity']);
            $this->assertNotEmpty($day['slots']['morning'][0]['reason']);
        }

        $this->assertNotEmpty($plan['guides']);
        $this->assertNotEmpty($plan['tips']);
        $this->assertNotEmpty($plan['recommendations']['restaurants']);
        $this->assertNotEmpty($plan['recommendations']['hotels']);
    }

    public function test_family_plans_skip_nightlife_and_avoid_adults_only_activities(): void
    {
        $plan = $this->planner()->plan([
            'days' => 3,
            'party' => 'family',
            'pace' => 'packed',
            'budget' => 'budget',
            'interests' => ['family', 'beaches'],
        ]);

        foreach ($plan['days'] as $day) {
            $this->assertArrayNotHasKey('night', $day['slots']);
        }

        $stops = $this->stops($plan);
        $this->assertEmpty(collect($stops)->where('type', 'club')->all());

        $activityIds = collect($stops)->where('type', 'activity')->pluck('content_id')->all();
        $this->assertNotEmpty($activityIds);

        foreach (Content::query()->whereIn('id', $activityIds)->with('meta')->get() as $activity) {
            $this->assertNotSame('0', $activity->metaString('activity_family_friendly'), $activity->title.' is not family-friendly.');
        }
    }

    public function test_friends_on_a_packed_trip_get_nightlife_every_day(): void
    {
        $plan = $this->planner()->plan([
            'days' => 3,
            'party' => 'friends',
            'pace' => 'packed',
            'budget' => 'mid',
            'interests' => ['nightlife', 'food'],
        ]);

        foreach ($plan['days'] as $day) {
            $this->assertArrayHasKey('night', $day['slots']);
            $this->assertSame('club', $day['slots']['night'][0]['type']);
        }
    }

    public function test_budget_style_changes_restaurant_and_hotel_picks(): void
    {
        $base = [
            'days' => 2,
            'party' => 'couple',
            'pace' => 'relaxed',
            'interests' => ['food'],
            'base_city' => 'patong',
        ];

        $budgetPlan = $this->planner()->plan($base + ['budget' => 'budget']);
        $luxuryPlan = $this->planner()->plan($base + ['budget' => 'luxury']);

        $budgetRestaurants = collect($this->stops($budgetPlan))
            ->where('type', 'restaurant')
            ->map(fn (array $stop): int => (int) Content::query()->find($stop['content_id'])?->budgetLevel());
        $luxuryRestaurants = collect($this->stops($luxuryPlan))
            ->where('type', 'restaurant')
            ->map(fn (array $stop): int => (int) Content::query()->find($stop['content_id'])?->budgetLevel());

        $this->assertLessThan($luxuryRestaurants->avg(), $budgetRestaurants->avg());

        $budgetHotel = Content::query()->find($budgetPlan['recommendations']['hotels']->first()['content_id']);
        $luxuryHotel = Content::query()->find($luxuryPlan['recommendations']['hotels']->first()['content_id']);

        $this->assertContains($budgetHotel?->metaString('hotel_price_band'), ['budget', 'mid']);
        $this->assertContains($luxuryHotel?->metaString('hotel_price_band'), ['upper', 'luxury']);
    }

    public function test_member_favorites_are_prioritised_in_the_trip_plan(): void
    {
        $member = User::factory()->create(['email' => 'planner-favorite@example.com']);
        $patong = City::query()->published()->where('slug', 'patong')->firstOrFail();

        $favorite = Content::query()->create([
            'type' => 'restaurant',
            'title' => 'My Favourite Test Kitchen',
            'slug' => 'my-favourite-test-kitchen',
            'status' => 'publish',
            'excerpt' => 'The place I saved before my trip.',
        ]);
        $favorite->meta()->create(['name' => 'city', 'value' => (string) $patong->id]);
        $favorite->meta()->create(['name' => 'budget', 'value' => '3']);

        Favorite::factory()->create(['user_id' => $member->id, 'content_id' => $favorite->id]);

        $plan = $this->actingAs($member)->planner()->plan([
            'days' => 2,
            'party' => 'couple',
            'pace' => 'relaxed',
            'budget' => 'mid',
            'interests' => ['food'],
            'base_city' => 'patong',
        ]);

        $firstEvening = $plan['days'][0]['slots']['evening'][0];
        $this->assertSame('My Favourite Test Kitchen', $firstEvening['title']);
        $this->assertStringContainsString('Saved in your favorites', (string) $firstEvening['reason']);
    }

    public function test_trip_dates_set_the_length_and_calendar_and_surface_seasonal_guides(): void
    {
        $plan = $this->planner()->plan([
            'start_date' => '2026-04-13',
            'end_date' => '2026-04-16',
            'party' => 'solo',
            'pace' => 'relaxed',
            'budget' => 'mid',
            'interests' => ['culture', 'food'],
        ]);

        $this->assertSame(4, $plan['preferences']['days']);
        $this->assertSame('2026-04-13', $plan['preferences']['start_date']);
        $this->assertCount(4, $plan['days']);
        $this->assertSame('2026-04-13', $plan['days'][0]['date']?->toDateString());
        $this->assertSame('2026-04-16', $plan['days'][3]['date']?->toDateString());

        $this->assertTrue($plan['guides']->contains('slug', 'songkran-phuket-water-festival-guide'));
    }

    public function test_approved_reviews_boost_a_place_in_the_ranking(): void
    {
        $place = Content::query()->create([
            'type' => 'restaurant',
            'title' => 'Aaa Top Rated Test Place',
            'slug' => 'aaa-top-rated-test-place',
            'status' => 'publish',
            'excerpt' => 'Fresh seafood with a sea view.',
        ]);
        $place->meta()->create(['name' => 'city', 'value' => '913']);
        $place->meta()->create(['name' => 'budget', 'value' => '2']);

        Review::factory()->forContent($place)->count(3)->sequence(
            fn ($sequence): array => [
                'user_id' => null,
                'source' => Review::SOURCE_GOOGLE,
                'external_id' => 'places/test-top-rated-'.$sequence->index,
                'rating' => 5,
            ]
        )->create();

        $plan = $this->planner()->plan([
            'days' => 2,
            'party' => 'couple',
            'pace' => 'relaxed',
            'budget' => 'budget',
            'interests' => ['food'],
            'base_city' => 'patong',
        ]);

        $firstEvening = $plan['days'][0]['slots']['evening'][0];
        $this->assertSame('Aaa Top Rated Test Place', $firstEvening['title']);
        $this->assertStringContainsString('Top rated by visitors', (string) $firstEvening['reason']);
    }

    public function test_homepage_promotes_the_trip_planner_with_a_quick_start_form(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('id="trip-planner"', false)
            ->assertSee('Plan your whole Phuket trip in minutes')
            ->assertSee('Plan my Phuket trip')
            ->assertSee(route('planner.index'), false)
            ->assertSee('Plan a trip');
    }

    public function test_city_and_guide_pages_include_natural_planner_calls_to_action(): void
    {
        $this->get('/patong/')
            ->assertOk()
            ->assertSee('Plan a trip to Patong')
            ->assertSee('/trip-planner?plan=1&amp;base_city=patong', false);

        $this->get('/thai-food-in-phuket/')
            ->assertOk()
            ->assertSee('Turn this guide into a real trip plan');
    }
}
