<?php

namespace Tests\Feature;

use App\Http\Middleware\NormalizeTrailingSlash;
use App\Models\Content;
use App\Models\Trip;
use App\Models\TripItem;
use App\Models\User;
use App\Services\Planner\TripPlanner;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Saving, editing and sharing trip-planner plans.
 */
class TripManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(NormalizeTrailingSlash::class);
    }

    private function member(string $email = 'trip-member@example.com'): User
    {
        return User::factory()->create(['email' => $email]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function plannerPayload(array $overrides = []): array
    {
        return array_merge([
            'days' => 3,
            'party' => 'couple',
            'pace' => 'balanced',
            'budget' => 'mid',
            'interests' => ['food', 'beaches'],
            'base_city' => 'patong',
            'title' => 'Couple Trip Test',
        ], $overrides);
    }

    public function test_guests_cannot_save_a_trip(): void
    {
        $this->post(route('planner.save'), $this->plannerPayload(['title' => 'Guest Trip Should Not Save']))
            ->assertRedirect(route('account.login'));

        $this->assertDatabaseMissing('trips', ['title' => 'Guest Trip Should Not Save']);
    }

    public function test_members_can_save_a_planner_plan_and_edit_it(): void
    {
        $member = $this->member();

        $this->actingAs($member)
            ->post(route('planner.save'), $this->plannerPayload())
            ->assertRedirect();

        $trip = Trip::query()->where('title', 'Couple Trip Test')->firstOrFail();

        $this->assertSame($member->id, $trip->user_id);
        $this->assertSame(3, $trip->days);
        $this->assertSame('patong', $trip->base_city_slug);
        $this->assertEqualsCanonicalizing(['food', 'beaches'], $trip->interests);
        $this->assertNotEmpty($trip->share_token);
        $this->assertSame(9, $trip->items()->count());
        $this->assertSame(3, $trip->items()->where('slot', 'evening')->where('type', 'restaurant')->count());
        $this->assertSame(0, $trip->items()->whereNull('content_id')->count());

        $this->actingAs($member)
            ->get(route('account.trips.show', $trip->id))
            ->assertOk()
            ->assertSee('Couple Trip Test')
            ->assertSee('Day 1')
            ->assertSee('Day 3')
            ->assertSee('Add more places')
            ->assertSee($trip->shareUrl());
    }

    public function test_saving_without_a_title_generates_a_default_title(): void
    {
        $member = $this->member();

        $this->actingAs($member)
            ->post(route('planner.save'), $this->plannerPayload(['title' => '']))
            ->assertRedirect();

        $trip = Trip::query()->where('user_id', $member->id)->firstOrFail();

        $this->assertStringContainsString('3 days in Phuket', $trip->title);
        $this->assertStringContainsString('Patong', $trip->title);
    }

    public function test_saving_a_plan_with_a_hotel_keeps_it_as_the_stay(): void
    {
        $member = $this->member('trip-hotel-member@example.com');
        Content::query()->create([
            'type' => 'hotel',
            'title' => 'Saving Stay Hotel Test',
            'slug' => 'saving-stay-hotel-test',
            'status' => 'publish',
        ]);

        $this->actingAs($member)
            ->post(route('planner.save'), $this->plannerPayload(['hotel' => 'saving-stay-hotel-test']))
            ->assertRedirect();

        $trip = Trip::query()->where('user_id', $member->id)->firstOrFail();

        $this->assertSame('saving-stay-hotel-test', $trip->hotel_slug);
        $this->assertTrue($trip->hasHotel());

        foreach (app(TripPlanner::class)->planDaysForTrip($trip) as $day) {
            $this->assertNull($day['hotel']);
        }
    }

    public function test_saved_trips_without_a_hotel_show_a_stay_idea_on_every_day(): void
    {
        $member = $this->member('trip-stay-suggestion@example.com');
        $trip = Trip::factory()->create(['user_id' => $member->id, 'days' => 2]);

        $this->actingAs($member)->get(route('account.trips.show', $trip->id))
            ->assertOk()
            ->assertSee('Stay idea for day 1')
            ->assertSee('Stay idea for day 2');

        $hotel = Content::query()->create([
            'type' => 'hotel',
            'title' => 'Trip Stop Hotel Test',
            'slug' => 'trip-stop-hotel-test',
            'status' => 'publish',
        ]);
        TripItem::factory()->forContent($hotel)->create([
            'trip_id' => $trip->id,
            'day_number' => 1,
            'slot' => 'evening',
        ]);

        $this->actingAs($member)->get(route('account.trips.show', $trip->id))
            ->assertOk()
            ->assertSee('Trip Stop Hotel Test')
            ->assertDontSee('Stay idea for day 1')
            ->assertDontSee('Stay idea for day 2');
    }

    public function test_members_cannot_view_or_change_another_members_trip(): void
    {
        $owner = $this->member('trip-owner@example.com');
        $other = $this->member('trip-other@example.com');
        $trip = Trip::factory()->create(['user_id' => $owner->id, 'days' => 3]);
        $item = TripItem::factory()->create(['trip_id' => $trip->id, 'day_number' => 1, 'slot' => 'evening']);
        $place = Content::query()->create(['type' => 'restaurant', 'title' => 'Protected Bistro', 'slug' => 'protected-bistro', 'status' => 'publish']);

        $this->actingAs($other)->get(route('account.trips.show', $trip->id))->assertForbidden();
        $this->actingAs($other)->put(route('account.trips.update', $trip->id), ['title' => 'Hijacked'])->assertForbidden();
        $this->actingAs($other)->delete(route('account.trips.destroy', $trip->id))->assertForbidden();
        $this->actingAs($other)->post(route('account.trips.items.store', $trip->id), ['content_id' => $place->id, 'day_number' => 1, 'slot' => 'morning'])->assertForbidden();
        $this->actingAs($other)->delete(route('account.trips.items.destroy', [$trip->id, $item->id]))->assertForbidden();

        $this->assertDatabaseHas('trips', ['id' => $trip->id, 'title' => $trip->title]);
        $this->assertDatabaseHas('trip_items', ['id' => $item->id]);

        $this->actingAs($other)->get(route('account.trips.index'))
            ->assertOk()
            ->assertDontSee($trip->title);
    }

    public function test_members_can_rename_and_delete_their_trip(): void
    {
        $member = $this->member();
        $trip = Trip::factory()->create(['user_id' => $member->id, 'title' => 'Old Trip Name']);

        $this->actingAs($member)
            ->put(route('account.trips.update', $trip->id), ['title' => 'New Trip Name'])
            ->assertRedirect(route('account.trips.show', $trip->id));

        $this->assertSame('New Trip Name', $trip->fresh()->title);

        $this->actingAs($member)
            ->delete(route('account.trips.destroy', $trip->id))
            ->assertRedirect(route('account.trips.index'));

        $this->assertDatabaseMissing('trips', ['id' => $trip->id]);
    }

    public function test_members_can_add_and_remove_stops_on_a_saved_trip(): void
    {
        $member = $this->member();
        $trip = Trip::factory()->create(['user_id' => $member->id, 'days' => 3]);
        $place = Content::query()->create([
            'type' => 'restaurant',
            'title' => 'Add Stop Bistro',
            'slug' => 'add-stop-bistro',
            'status' => 'publish',
        ]);
        $page = Content::query()->create([
            'type' => 'page',
            'title' => 'Not A Place Page',
            'slug' => 'not-a-place-page',
            'status' => 'publish',
        ]);

        $this->actingAs($member)
            ->post(route('account.trips.items.store', $trip->id), [
                'content_id' => $place->id,
                'day_number' => 2,
                'slot' => 'afternoon',
            ])
            ->assertRedirect(route('account.trips.show', $trip->id));

        $item = $trip->items()->firstOrFail();
        $this->assertSame($place->id, $item->content_id);
        $this->assertSame(2, $item->day_number);
        $this->assertSame('afternoon', $item->slot);
        $this->assertSame('Add Stop Bistro', $item->title);
        $this->assertSame('Added by you', $item->reason);

        // The same place cannot be added twice.
        $this->actingAs($member)
            ->post(route('account.trips.items.store', $trip->id), [
                'content_id' => $place->id,
                'day_number' => 1,
                'slot' => 'morning',
            ])
            ->assertSessionHas('error');
        $this->assertSame(1, $trip->items()->where('content_id', $place->id)->count());

        // Day numbers outside the trip are rejected.
        $this->actingAs($member)
            ->post(route('account.trips.items.store', $trip->id), [
                'content_id' => $place->id,
                'day_number' => 9,
                'slot' => 'morning',
            ])
            ->assertSessionHasErrors('day_number');

        // Pages (non-place content) cannot be added as stops.
        $this->actingAs($member)
            ->post(route('account.trips.items.store', $trip->id), [
                'content_id' => $page->id,
                'day_number' => 1,
                'slot' => 'morning',
            ])
            ->assertNotFound();

        $this->actingAs($member)
            ->delete(route('account.trips.items.destroy', [$trip->id, $item->id]))
            ->assertRedirect();

        $this->assertDatabaseMissing('trip_items', ['id' => $item->id]);
    }

    public function test_shared_trip_page_is_public_read_only_and_noindex(): void
    {
        $member = User::factory()->create(['email' => 'sharing-member@example.com', 'name' => 'Sharing Member']);
        $trip = Trip::factory()->create([
            'user_id' => $member->id,
            'title' => 'Shared Phuket Adventure',
            'days' => 2,
            'base_city_slug' => 'patong',
        ]);
        $place = Content::query()->create([
            'type' => 'restaurant',
            'title' => 'Shared Stop Bistro',
            'slug' => 'shared-stop-bistro',
            'status' => 'publish',
        ]);
        TripItem::factory()->forContent($place)->create([
            'trip_id' => $trip->id,
            'day_number' => 1,
            'slot' => 'evening',
            'reason' => 'Great for food & dining',
        ]);

        $this->get(route('planner.share', $trip->share_token))
            ->assertOk()
            ->assertSee('Shared Phuket trip plan')
            ->assertSee('Shared Phuket Adventure')
            ->assertSee('Shared Stop Bistro')
            ->assertSee('Great for food &amp; dining', false)
            ->assertSee('Stay idea for day 1')
            ->assertSee('Build your own plan')
            ->assertSee('noindex, follow', false);

        $this->get('/trips/does-not-exist-token')->assertNotFound();
    }

    public function test_account_overview_and_navigation_include_saved_trips(): void
    {
        $member = $this->member();
        $trip = Trip::factory()->create(['user_id' => $member->id, 'title' => 'Overview Visible Trip']);

        $this->actingAs($member)->get(route('account.index'))
            ->assertOk()
            ->assertSee('My trips')
            ->assertSee('Trips planned')
            ->assertSee('Overview Visible Trip');

        $this->actingAs($member)->get(route('account.trips.index'))
            ->assertOk()
            ->assertSee('Overview Visible Trip')
            ->assertSee('Plan a new trip');
    }

    public function test_login_redirects_to_a_local_planner_url_and_ignores_external_urls(): void
    {
        $member = $this->member('redirect-member@example.com');

        $this->post(route('account.login.store'), [
            'email' => $member->email,
            'password' => 'password',
            'redirect' => '/trip-planner?plan=1&days=5',
        ])->assertRedirect('/trip-planner?plan=1&days=5');

        $this->post(route('account.logout'));

        $this->post(route('account.login.store'), [
            'email' => $member->email,
            'password' => 'password',
            'redirect' => 'https://evil.example/phish',
        ])->assertRedirect(route('account.index'));
    }
}
