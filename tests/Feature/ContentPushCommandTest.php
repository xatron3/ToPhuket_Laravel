<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Restaurant;
use App\Support\Settings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The `content:push` artisan command: the command-line counterpart of
 * Admin -> Push to live (used by Spacestation's Content Sync plugin).
 */
class ContentPushCommandTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Settings::set('push.token', null);
        Settings::set('push.target_url', null);
        config(['push.token' => 'test-push-token', 'push.target_url' => 'https://live.example.com']);
    }

    protected function tearDown(): void
    {
        Settings::set('push.token', null);
        Settings::set('push.target_url', null);

        parent::tearDown();
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{exit: int, json: array<string, mixed>, output: string}
     */
    private function runContentPush(array $options): array
    {
        $exit = Artisan::call('content:push', $options);
        $output = Artisan::output();
        $json = json_decode(trim($output), true);

        $this->assertIsArray($json, 'Expected JSON output from content:push, got: '.$output);

        return ['exit' => $exit, 'json' => $json, 'output' => $output];
    }

    private function restaurant(string $slug, string $title): Restaurant
    {
        return Restaurant::query()->create([
            'title' => $title,
            'slug' => $slug,
            'status' => 'publish',
            'published_at' => now(),
        ]);
    }

    public function test_command_reports_a_missing_connection_as_json(): void
    {
        config(['push.token' => null, 'push.target_url' => null]);
        Http::fake();

        $run = $this->runContentPush(['--dry-run' => true, '--json' => true]);

        $this->assertSame(1, $run['exit']);
        $this->assertFalse($run['json']['ok']);
        $this->assertStringContainsString('CONTENT_PUSH_URL', $run['json']['error']);

        Http::assertNothingSent();
    }

    /**
     * @param  array<string, string>  $statuses  slug => missing|outdated|current
     * @param  array<string, array<int, string>>  $changes  slug => changed parts
     */
    private function fakeStatuses(array $statuses, array $changes = []): void
    {
        Http::fake(function (Request $request) use ($statuses, $changes) {
            if (! str_contains($request->url(), '/api/push/status')) {
                return Http::response(['message' => 'Not found'], 404);
            }

            $items = [];

            foreach ((array) ($request['items'] ?? []) as $item) {
                $slug = (string) ($item['slug'] ?? '');
                $status = $statuses[$slug] ?? 'current';
                $items[] = [
                    'type' => $item['type'] ?? null,
                    'slug' => $slug,
                    'status' => $status,
                    'hash' => $status === 'current' ? ($item['hash'] ?? 'live') : 'live-hash',
                    'changes' => $changes[$slug] ?? [],
                ];
            }

            return Http::response(['items' => $items]);
        });
    }

    public function test_dry_run_reports_missing_outdated_and_current_content(): void
    {
        $missing = $this->restaurant('push-cmd-missing', 'Command Missing');
        $outdated = $this->restaurant('push-cmd-outdated', 'Command Outdated');
        $current = $this->restaurant('push-cmd-current', 'Command Current');
        $outdated->meta()->create(['name' => 'address', 'value' => '1 New Road']);

        $this->fakeStatuses([
            'push-cmd-missing' => 'missing',
            'push-cmd-outdated' => 'outdated',
            'push-cmd-current' => 'current',
        ], [
            'push-cmd-outdated' => ['title', 'meta.address'],
        ]);

        $run = $this->runContentPush(['--dry-run' => true, '--json' => true]);

        $this->assertSame(0, $run['exit']);
        $this->assertTrue($run['json']['ok']);
        $this->assertTrue($run['json']['dry_run']);
        $this->assertFalse($run['json']['synced']);
        $this->assertSame('https://live.example.com', $run['json']['target']['url']);
        $this->assertSame(1, $run['json']['summary']['created']);
        $this->assertSame(1, $run['json']['summary']['updated']);
        $this->assertGreaterThanOrEqual(1, $run['json']['summary']['unchanged']);

        $slugs = array_column($run['json']['items'], 'slug');
        $this->assertContains($missing->slug, $slugs);
        $this->assertContains($outdated->slug, $slugs);
        $this->assertNotContains($current->slug, $slugs);

        $outdatedItem = collect($run['json']['items'])->firstWhere('slug', 'push-cmd-outdated');
        $this->assertSame('outdated', $outdatedItem['status']);
        $this->assertSame(['title', 'meta.address'], $outdatedItem['changes']);

        $restaurantSection = collect($run['json']['sections'])->firstWhere('id', 'restaurant');
        $this->assertSame('Restaurants', $restaurantSection['label']);
        $this->assertSame(1, $restaurantSection['created']);
        $this->assertSame(1, $restaurantSection['updated']);
        $this->assertSame(2, $restaurantSection['pending']);

        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/api/push/content'));
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/api/push/media'));
    }

    public function test_push_sends_only_out_of_sync_content_and_verifies_the_live_site(): void
    {
        $outdated = $this->restaurant('push-cmd-outdated', 'Command Outdated');
        $current = $this->restaurant('push-cmd-current', 'Command Current');

        $pushed = [];

        Http::fake(function (Request $request) use (&$pushed) {
            if (str_contains($request->url(), '/api/push/status')) {
                $items = [];

                foreach ((array) ($request['items'] ?? []) as $item) {
                    $slug = (string) ($item['slug'] ?? '');

                    // Before the push the outdated entry differs; the follow-up
                    // verification check reports everything current.
                    $status = $slug === 'push-cmd-outdated' && $pushed === [] ? 'outdated' : 'current';

                    $items[] = [
                        'type' => $item['type'] ?? null,
                        'slug' => $slug,
                        'status' => $status,
                        'hash' => $item['hash'] ?? 'live',
                        'changes' => [],
                    ];
                }

                return Http::response(['items' => $items]);
            }

            if (str_contains($request->url(), '/api/push/content')) {
                $pushed[] = (string) ($request['slug'] ?? '');

                return Http::response([
                    'status' => $request['slug'] === 'push-cmd-outdated' ? 'updated' : 'created',
                    'id' => 900,
                    'warnings' => [],
                ]);
            }

            return Http::response(['ok' => true, 'exists' => true]);
        });

        $run = $this->runContentPush(['--json' => true]);

        $this->assertSame(0, $run['exit']);
        $this->assertTrue($run['json']['ok']);
        $this->assertFalse($run['json']['dry_run']);
        $this->assertTrue($run['json']['synced']);
        $this->assertSame(0, $run['json']['summary']['pending']);
        $this->assertSame(0, $run['json']['summary']['failed']);
        $this->assertSame(1, $run['json']['summary']['updated']);
        $this->assertSame([$outdated->slug], $pushed);
        $this->assertNotContains($current->slug, $pushed);

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/api/push/content')
            && $request->hasHeader('Authorization', 'Bearer test-push-token'));
    }

    public function test_push_reports_failures_and_returns_a_failure_exit_code(): void
    {
        $this->restaurant('push-cmd-broken', 'Command Broken');

        Http::fake(function (Request $request) {
            if (str_contains($request->url(), '/api/push/status')) {
                $items = [];

                foreach ((array) ($request['items'] ?? []) as $item) {
                    $slug = (string) ($item['slug'] ?? '');
                    $items[] = [
                        'type' => $item['type'] ?? null,
                        'slug' => $slug,
                        'status' => $slug === 'push-cmd-broken' ? 'outdated' : 'current',
                        'hash' => $item['hash'] ?? 'live',
                        'changes' => [],
                    ];
                }

                return Http::response(['items' => $items]);
            }

            return Http::response(['message' => 'The live site blew up.'], 500);
        });

        $run = $this->runContentPush(['--json' => true]);

        $this->assertSame(1, $run['exit']);
        $this->assertFalse($run['json']['ok']);
        $this->assertFalse($run['json']['synced']);
        $this->assertSame(1, $run['json']['summary']['failed']);
        $this->assertSame(1, $run['json']['summary']['pending']);
        $this->assertSame('failed', $run['json']['items'][0]['status']);
        $this->assertStringContainsString('The live site blew up.', $run['json']['items'][0]['message']);
    }

    public function test_type_option_limits_the_push_to_the_selected_content_types(): void
    {
        (new Content)->newQuery()->create([
            'type' => 'city',
            'status' => 'publish',
            'title' => 'Command Push Area',
            'slug' => 'push-cmd-area',
        ]);

        $requestedTypes = [];

        Http::fake(function (Request $request) use (&$requestedTypes) {
            if (! str_contains($request->url(), '/api/push/status')) {
                return Http::response([], 404);
            }

            $items = [];

            foreach ((array) ($request['items'] ?? []) as $item) {
                $requestedTypes[(string) ($item['type'] ?? '')] = true;
                $items[] = [
                    'type' => $item['type'] ?? null,
                    'slug' => $item['slug'] ?? null,
                    'status' => 'current',
                    'hash' => $item['hash'] ?? 'live',
                    'changes' => [],
                ];
            }

            return Http::response(['items' => $items]);
        });

        $run = $this->runContentPush(['--dry-run' => true, '--json' => true, '--type' => ['restaurant']]);

        $this->assertSame(0, $run['exit']);
        $this->assertSame(['restaurant'], array_keys($requestedTypes));
        $this->assertSame(['restaurant'], array_column($run['json']['sections'], 'id'));
        $this->assertSame('Restaurants', $run['json']['sections'][0]['label']);
    }

    public function test_unknown_type_option_fails_with_a_json_error(): void
    {
        Http::fake();

        $run = $this->runContentPush(['--dry-run' => true, '--json' => true, '--type' => ['nonsense']]);

        $this->assertSame(1, $run['exit']);
        $this->assertFalse($run['json']['ok']);
        $this->assertStringContainsString('Unknown content type', $run['json']['error']);
        Http::assertNothingSent();
    }
}
