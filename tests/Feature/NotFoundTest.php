<?php

namespace Tests\Feature;

use App\Http\Middleware\NormalizeTrailingSlash;
use App\Models\City;
use App\Models\Content;
use App\Models\NotFoundLog;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * 404 handling: every missing page is logged for the admin report and the
 * page itself links visitors onward. Runs inside a database transaction so
 * the seeded content database is left untouched.
 */
class NotFoundTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (Content::query()->count() === 0) {
            $this->markTestSkipped('Content has not been seeded yet.');
        }

        // Start each test with an empty 404 log; the transaction rolls it back.
        NotFoundLog::query()->delete();
    }

    protected function admin(): User
    {
        $user = User::factory()->create(['email' => 'not-found-admin@example.com']);
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    /**
     * Laravel's test client strips trailing slashes from relative URLs, so the
     * canonical trailing-slash middleware is disabled for page rendering tests.
     *
     * @param  array<string, string>  $headers
     */
    protected function getPage(string $uri, array $headers = []): TestResponse
    {
        return $this->withoutMiddleware(NormalizeTrailingSlash::class)->get($uri, $headers);
    }

    public function test_missing_page_renders_a_helpful_404_page_linking_onward(): void
    {
        $city = City::query()->published()->ordered()->firstOrFail();

        $response = $this->getPage('/this-page-does-not-exist-at-all/');

        $response->assertNotFound();
        $response->assertSee('Page not found', false);
        $response->assertSee('id="not-found-search"', false);
        $response->assertSee('id="not-found-hubs"', false);
        $response->assertSee('Where would you like to go?', false);
        $response->assertSee('id="not-found-guides"', false);
        $response->assertSee('Popular Phuket guides', false);
        $response->assertSee('id="not-found-areas"', false);
        $response->assertSee('Explore Phuket by area', false);
        $response->assertSee($city->urlPath(), false);
        $response->assertSee('/trip-planner/', false);
        $response->assertSee('/blog/', false);
        $response->assertSee('Still can&rsquo;t find what you need?', false);
    }

    public function test_missing_pages_are_logged_with_hits_and_referrer(): void
    {
        $this->assertDatabaseMissing('not_found_logs', ['path' => '/logged-missing-page/']);

        $this->getPage('/logged-missing-page/', ['Referer' => 'https://tophuket.com/beaches/'])->assertNotFound();
        $this->getPage('/logged-missing-page/')->assertNotFound();

        $log = NotFoundLog::query()->where('path', '/logged-missing-page/')->firstOrFail();

        $this->assertSame(2, $log->hits);
        // The last known referrer is kept when a later hit arrives without one.
        $this->assertSame('https://tophuket.com/beaches/', $log->referrer);
        $this->assertNotNull($log->first_seen_at);
        $this->assertNotNull($log->last_seen_at);
    }

    public function test_asset_probes_and_bot_paths_are_not_logged(): void
    {
        foreach (['/favicon.ico', '/.env', '/wp-login.php', '/wp-admin/install/', '/feed/', '/admin/nope/'] as $path) {
            $this->getPage($path)->assertNotFound();
        }

        $this->assertSame(0, NotFoundLog::query()->count());
    }

    public function test_json_requests_receive_a_json_404_and_are_not_logged(): void
    {
        $this->withoutMiddleware(NormalizeTrailingSlash::class)
            ->getJson('/missing-json-page/')
            ->assertNotFound()
            ->assertJsonStructure(['message']);

        $this->assertSame(0, NotFoundLog::query()->count());
    }

    public function test_guests_cannot_view_the_404_log(): void
    {
        $this->get(route('admin.not-found.index'))->assertRedirect(route('admin.login'));
        $this->delete(route('admin.not-found.clear'))->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_search_and_remove_logged_missing_pages(): void
    {
        $this->actingAs($this->admin());

        $first = NotFoundLog::query()->create(['path' => '/old-widget-guide/', 'hits' => 12, 'first_seen_at' => now(), 'last_seen_at' => now()]);
        NotFoundLog::query()->create(['path' => '/another-missing-page/', 'hits' => 3, 'first_seen_at' => now(), 'last_seen_at' => now()]);

        $this->get(route('admin.not-found.index'))
            ->assertOk()
            ->assertSee('404 log')
            ->assertSee('/old-widget-guide/', false)
            ->assertSee('/another-missing-page/', false)
            ->assertSee('Add redirect', false);

        $this->get(route('admin.not-found.index', ['q' => 'widget']))
            ->assertOk()
            ->assertSee('/old-widget-guide/', false)
            ->assertDontSee('/another-missing-page/', false);

        $this->delete(route('admin.not-found.destroy', $first->id))
            ->assertRedirect(route('admin.not-found.index'));
        $this->assertDatabaseMissing('not_found_logs', ['id' => $first->id]);

        $this->delete(route('admin.not-found.clear'))
            ->assertRedirect(route('admin.not-found.index'));
        $this->assertSame(0, NotFoundLog::query()->count());
    }

    public function test_creating_a_redirect_from_the_404_log_prefills_the_form_and_resolves_the_entry(): void
    {
        $this->actingAs($this->admin());

        $log = NotFoundLog::query()->create(['path' => '/legacy-boat-trip/', 'hits' => 5, 'first_seen_at' => now(), 'last_seen_at' => now()]);

        $this->get(route('admin.redirects.create', ['from_path' => $log->path]))
            ->assertOk()
            ->assertSee('value="/legacy-boat-trip/"', false);

        $this->post(route('admin.redirects.store'), [
            'from_path' => $log->path,
            'to_path' => '/best-island-hopping-tours-phuket/',
            'status_code' => 301,
        ])->assertRedirect(route('admin.redirects.index'));

        $this->assertDatabaseHas('redirects', [
            'from_path' => '/legacy-boat-trip/',
            'to_path' => '/best-island-hopping-tours-phuket/',
        ]);
        $this->assertDatabaseMissing('not_found_logs', ['path' => '/legacy-boat-trip/']);

        $response = $this->get('/legacy-boat-trip/');
        $response->assertStatus(301);
        $this->assertStringEndsWith(
            '/best-island-hopping-tours-phuket/',
            (string) $response->headers->get('Location')
        );
    }
}
