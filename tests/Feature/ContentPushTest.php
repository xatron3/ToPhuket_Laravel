<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Media;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\Push\ContentFingerprint;
use App\Services\Push\PushPayload;
use App\Support\ContentPush;
use App\Support\Settings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Content push: the token-protected /api/push/* endpoints on the live site and
 * the Admin -> Push to live tool on the dev site.
 */
class ContentPushTest extends TestCase
{
    use DatabaseTransactions;

    private const TOKEN = 'test-push-token';

    /** 1x1 transparent PNG. */
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();

        $this->clearPushSettings();
        config(['push.token' => self::TOKEN, 'push.target_url' => null]);
    }

    protected function tearDown(): void
    {
        $this->clearPushSettings();

        parent::tearDown();
    }

    protected function clearPushSettings(): void
    {
        Settings::set('push.token', null);
        Settings::set('push.target_url', null);
    }

    protected function admin(): User
    {
        $user = User::factory()->create(['email' => 'push-admin@example.com']);
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    public function test_push_endpoints_require_the_configured_token(): void
    {
        $this->getJson('/api/push/ping')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid push token.');

        $this->withToken('wrong-token')
            ->getJson('/api/push/ping')
            ->assertUnauthorized();

        $this->postJson('/api/push/status', [
            'items' => [['type' => 'restaurant', 'slug' => 'patong', 'hash' => 'abc']],
        ])->assertUnauthorized();

        config(['push.token' => null]);

        $this->getJson('/api/push/ping')
            ->assertStatus(503)
            ->assertJsonPath('message', 'The content push endpoint is not configured.');
    }

    public function test_ping_reports_site_details_and_counts(): void
    {
        $this->withToken(self::TOKEN)
            ->getJson('/api/push/ping')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('site', 'ToPhuket')
            ->assertJsonStructure(['ok', 'site', 'url', 'contents', 'media']);
    }

    public function test_status_reports_missing_outdated_and_current_content(): void
    {
        $content = Restaurant::query()->create([
            'title' => 'Push Status Kitchen',
            'slug' => 'push-status-kitchen',
            'status' => 'publish',
            'content' => '<p>Body copy.</p>',
            'published_at' => now(),
        ]);
        $city = (new Content)->newQuery()->create([
            'type' => 'city',
            'status' => 'publish',
            'title' => 'Push Status Area',
            'slug' => 'push-status-area',
        ]);
        $content->meta()->create(['name' => 'city', 'value' => (string) $city->id]);
        $content->meta()->create(['name' => 'cuisine', 'value' => json_encode(['thai', 'seafood'])]);
        $content->faqs()->create(['position' => 1, 'question' => 'Is it open?', 'answer' => '<p>Yes.</p>']);

        $payload = app(PushPayload::class)->content($content->fresh())['payload'];
        $hash = app(ContentFingerprint::class)->hash($payload);

        $this->withToken(self::TOKEN)->postJson('/api/push/content', $payload)->assertOk();

        $this->withToken(self::TOKEN)->postJson('/api/push/status', [
            'items' => [
                ['type' => 'restaurant', 'slug' => 'push-status-kitchen', 'hash' => $hash],
                ['type' => 'restaurant', 'slug' => 'push-status-missing', 'hash' => $hash],
            ],
        ])->assertOk()
            ->assertJsonPath('items.0.status', 'current')
            ->assertJsonPath('items.1.status', 'missing');

        $content->refresh()->update(['title' => 'Push Status Kitchen Changed']);

        $this->withToken(self::TOKEN)->postJson('/api/push/status', [
            'items' => [
                ['type' => 'restaurant', 'slug' => 'push-status-kitchen', 'hash' => $hash],
            ],
        ])->assertOk()
            ->assertJsonPath('items.0.status', 'outdated');

        $freshHash = app(ContentFingerprint::class)->forContent($content->fresh());

        $this->withToken(self::TOKEN)->postJson('/api/push/status', [
            'items' => [
                ['type' => 'restaurant', 'slug' => 'push-status-kitchen', 'hash' => $freshHash],
            ],
        ])->assertOk()
            ->assertJsonPath('items.0.status', 'current');
    }

    public function test_media_push_creates_files_and_skips_existing_media(): void
    {
        Storage::fake('public');

        $payload = [
            'file_path' => '2026/12/push-test.png',
            'title' => 'Push Test',
            'alt' => 'Alt text',
            'width' => 1,
            'height' => 1,
            'sizes' => ['thumbnail' => ['file' => 'push-test-150x150.png', 'width' => 150, 'height' => 150]],
            'files' => [
                'push-test.png' => self::PNG_BASE64,
                'push-test-150x150.png' => self::PNG_BASE64,
            ],
        ];

        $this->withToken(self::TOKEN)->postJson('/api/push/media', $payload)
            ->assertOk()
            ->assertJsonPath('status', 'created')
            ->assertJsonPath('file_path', '2026/12/push-test.png')
            ->assertJsonPath('files_written', 2);

        $media = Media::query()->where('file_path', '2026/12/push-test.png')->firstOrFail();

        Storage::disk('public')->assertExists('uploads/2026/12/push-test.png');
        Storage::disk('public')->assertExists('uploads/2026/12/push-test-150x150.png');
        $this->assertSame('Push Test', $media->title);

        $this->withToken(self::TOKEN)
            ->getJson('/api/push/media/exists?path='.urlencode('2026/12/push-test.png'))
            ->assertOk()
            ->assertJsonPath('exists', true)
            ->assertJsonPath('id', $media->id);

        $this->withToken(self::TOKEN)->postJson('/api/push/media', [
            'file_path' => '2026/12/push-test.png',
            'title' => 'Push Test Renamed',
            'alt' => 'New alt',
        ])->assertOk()
            ->assertJsonPath('status', 'updated')
            ->assertJsonPath('files_written', 0);

        $this->assertSame('Push Test Renamed', $media->fresh()->title);
        $this->assertSame('New alt', $media->fresh()->alt);
    }

    public function test_content_push_creates_and_updates_content_with_meta_faqs_terms_and_media(): void
    {
        $media = Media::query()->create(['title' => 'Push Hero', 'file_path' => '2026/12/push-hero.png']);
        $city = (new Content)->newQuery()->create([
            'type' => 'city',
            'status' => 'publish',
            'title' => 'Push Test Area',
            'slug' => 'push-test-area',
        ]);

        $payload = [
            'type' => 'restaurant',
            'slug' => 'push-test-kitchen',
            'title' => 'Push Test Kitchen',
            'status' => 'publish',
            'excerpt' => 'Pushed from dev.',
            'content' => '<p>Body copy from the dev site.</p>',
            'menu_order' => 2,
            'published_at' => '2026-12-19T10:00:00+00:00',
            'seo_title' => 'Push Test Kitchen %%sep%% %%sitename%%',
            'seo_description' => 'Pushed description.',
            'featured_image' => '2026/12/push-hero.png',
            'meta' => [
                'address' => '1 Push Road, Phuket',
                'budget' => '2',
                'base_fields_location_type' => 'restaurant',
                'vegetarian' => '1',
                'halal' => '0',
                'city' => ['push-test-area'],
                'latitude' => '7.89157',
                'longitude' => '98.29488',
                'cuisine' => ['thai', 'seafood'],
                'website_url' => 'https://example.com',
                'opening_hours' => null,
            ],
            'faqs' => [
                ['question' => 'Is it open?', 'answer' => '<p>Yes.</p>'],
            ],
            'terms' => [
                ['taxonomy' => 'location-type', 'name' => 'Restaurant', 'slug' => 'restaurant'],
            ],
        ];

        $this->withToken(self::TOKEN)->postJson('/api/push/content', $payload)
            ->assertOk()
            ->assertJsonPath('status', 'created')
            ->assertJsonPath('type', 'restaurant')
            ->assertJsonPath('slug', 'push-test-kitchen')
            ->assertJsonPath('faqs', 1)
            ->assertJsonPath('terms', 1)
            ->assertJsonPath('warnings', []);

        $content = Content::query()->where('type', 'restaurant')->where('slug', 'push-test-kitchen')->firstOrFail();

        $this->assertSame('Push Test Kitchen', $content->title);
        $this->assertSame('Pushed from dev.', $content->excerpt);
        $this->assertSame('publish', $content->status);
        $this->assertSame($media->id, (int) $content->featured_image_id);
        $this->assertSame('1 Push Road, Phuket', $content->metaString('address'));
        $this->assertSame('2', $content->metaString('budget'));
        $this->assertSame('1', $content->metaString('vegetarian'));
        $this->assertSame('0', $content->metaString('halal'));
        $this->assertSame([$city->id], $content->metaIds('city'));
        $this->assertSame(['thai', 'seafood'], $content->metaList('cuisine'));
        $this->assertNull($content->metaValue('opening_hours'));
        $this->assertSame('Is it open?', $content->faqs()->first()->question);
        $this->assertTrue($content->terms()->where('taxonomy', 'location-type')->where('slug', 'restaurant')->exists());
        $payload['title'] = 'Push Test Kitchen Updated';
        $payload['meta']['address'] = '';
        $payload['meta']['city'] = ['unknown-area'];
        $payload['faqs'] = [['question' => 'Updated question?', 'answer' => '<p>Updated.</p>']];

        $this->withToken(self::TOKEN)->postJson('/api/push/content', $payload)
            ->assertOk()
            ->assertJsonPath('status', 'updated')
            ->assertJsonPath('warnings.0', 'Unknown city reference on the live site: unknown-area');

        $content->refresh();
        $this->assertSame('Push Test Kitchen Updated', $content->title);
        $this->assertSame(1, Content::query()->where('type', 'restaurant')->where('slug', 'push-test-kitchen')->count());
        $this->assertNull($content->metaValue('address'));
        $this->assertSame([], $content->metaIds('city'));
        $this->assertSame('Updated question?', $content->faqs()->first()->question);
    }

    public function test_admin_can_configure_the_push_connection_and_test_it(): void
    {
        $this->actingAs($this->admin());

        Http::fake([
            'https://live.example.com/api/push/ping' => Http::response([
                'ok' => true,
                'site' => 'ToPhuket Live',
                'contents' => 277,
                'media' => 434,
            ]),
            'https://live.example.com/api/push/status' => Http::response(['items' => []]),
        ]);

        $this->get(route('admin.push.index'))
            ->assertOk()
            ->assertSee('Push to live')
            ->assertSee('Not configured');

        $this->put(route('admin.push.settings.update'), [
            'target_url' => 'https://live.example.com/',
            'token' => 'live-push-token',
        ])->assertRedirect(route('admin.push.index'));

        $this->assertSame('https://live.example.com', ContentPush::targetUrl());
        $this->assertSame('live-push-token', ContentPush::token());

        $this->post(route('admin.push.test'))
            ->assertRedirect(route('admin.push.index'))
            ->assertSessionHas('status', 'Connection OK - ToPhuket Live (277 content items, 434 media files).');

        $this->get(route('admin.push.index'))
            ->assertOk()
            ->assertSee('Connected to https://live.example.com');
    }

    public function test_push_requires_connection_settings_and_a_selection(): void
    {
        Http::fake();

        $this->actingAs($this->admin());

        $content = Restaurant::query()->firstOrFail();

        $this->get(route('admin.push.index'))->assertOk()->assertSee('Not configured');

        $this->post(route('admin.push.test'))
            ->assertRedirect(route('admin.push.index'))
            ->assertSessionHas('error', 'Add the live site URL and the push token first.');

        $this->post(route('admin.push.store'), ['single' => 'restaurant:'.$content->id])
            ->assertRedirect(route('admin.push.index'))
            ->assertSessionHas('error', 'Add the live site URL and the push token before pushing content.');

        Settings::set('push.target_url', 'https://live.example.com');
        Settings::set('push.token', 'live-push-token');

        $this->post(route('admin.push.store'), [])->assertSessionHasErrors('items');

        $this->post(route('admin.push.store'), ['single' => 'nonsense'])->assertSessionHasErrors('single');

        Http::assertNothingSent();
    }

    public function test_admin_can_push_content_with_its_media_to_the_live_site(): void
    {
        $this->actingAs($this->admin());

        Settings::set('push.target_url', 'https://live.example.com');
        Settings::set('push.token', 'live-push-token');

        $media = Media::query()->create(['title' => 'Push Hero', 'file_path' => '2026/12/push-supertest.jpg']);
        $content = Restaurant::query()->create([
            'title' => 'Push Super Test',
            'slug' => 'push-supertest',
            'status' => 'publish',
            'content' => '<p>Hello live.</p>',
            'featured_image_id' => $media->id,
        ]);
        $content->meta()->create(['name' => 'address', 'value' => '9 Test Road']);
        $content->faqs()->create(['position' => 1, 'question' => 'Q?', 'answer' => '<p>A.</p>']);

        Http::fake([
            'https://live.example.com/api/push/status' => Http::response(['items' => [
                ['type' => 'restaurant', 'slug' => 'push-supertest', 'status' => 'outdated', 'hash' => 'x'],
            ]]),
            'https://live.example.com/api/push/media/exists*' => Http::response(['exists' => false, 'id' => null]),
            'https://live.example.com/api/push/media' => Http::response(['status' => 'created', 'id' => 501]),
            'https://live.example.com/api/push/content' => Http::response([
                'status' => 'created',
                'id' => 900,
                'url' => 'https://live.example.com/push-supertest/',
                'warnings' => [],
            ]),
        ]);

        $this->get(route('admin.push.index'))->assertOk()->assertSee('Push Super Test')->assertSee('Changed');

        $this->get(route('admin.contents.index', 'restaurant'))
            ->assertOk()
            ->assertSee('Push to live');

        $this->get(route('admin.contents.edit', ['restaurant', $content->id]))
            ->assertOk()
            ->assertSee('push-content-form', false);

        $this->post(route('admin.push.store'), ['single' => 'restaurant:'.$content->id])
            ->assertRedirect(route('admin.push.index'))
            ->assertSessionHas('status', 'Pushed 1 of 1 item to the live site.');

        $this->assertTrue(session('push_results')[0]['ok']);
        $this->assertSame('Created on the live site - 1 of 1 media file uploaded.', session('push_results')[0]['message']);

        Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
            && str_contains($request->url(), '/api/push/media/exists')
            && str_contains($request->url(), 'push-supertest.jpg'));

        Http::assertSent(function (Request $request): bool {
            if ($request->url() !== 'https://live.example.com/api/push/content' || $request->method() !== 'POST') {
                return false;
            }

            return $request->hasHeader('Authorization', 'Bearer live-push-token')
                && ($request['type'] ?? null) === 'restaurant'
                && ($request['slug'] ?? null) === 'push-supertest'
                && ($request['featured_image'] ?? null) === '2026/12/push-supertest.jpg'
                && ($request['meta']['address'] ?? null) === '9 Test Road'
                && count($request['faqs'] ?? []) === 1;
        });
    }

    public function test_admin_push_skips_content_that_is_already_up_to_date(): void
    {
        $this->actingAs($this->admin());

        Settings::set('push.target_url', 'https://live.example.com');
        Settings::set('push.token', 'live-push-token');

        $content = Restaurant::query()->create([
            'title' => 'Push Current Test',
            'slug' => 'push-current-test',
            'status' => 'publish',
            'published_at' => now(),
        ]);
        $second = Restaurant::query()->create([
            'title' => 'Push Current Test Two',
            'slug' => 'push-current-test-2',
            'status' => 'publish',
            'published_at' => now(),
        ]);

        Http::fake([
            'https://live.example.com/api/push/status' => Http::response(['items' => [
                ['type' => 'restaurant', 'slug' => 'push-current-test', 'status' => 'current', 'hash' => 'x'],
                ['type' => 'restaurant', 'slug' => 'push-current-test-2', 'status' => 'current', 'hash' => 'x'],
            ]]),
        ]);

        $this->get(route('admin.push.index'))
            ->assertOk()
            ->assertSee('Push Current Test')
            ->assertSee('Up to date');

        $this->post(route('admin.push.store'), ['single' => 'restaurant:'.$content->id])
            ->assertRedirect(route('admin.push.index'))
            ->assertSessionHas('status', '"Push Current Test" is already up to date on the live site.');

        $this->post(route('admin.push.store'), ['items' => ['restaurant:'.$content->id, 'restaurant:'.$second->id]])
            ->assertRedirect(route('admin.push.index'))
            ->assertSessionHas('status', 'Nothing to push - the selected content is already up to date on the live site.');

        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/api/push/content')
            || str_starts_with($request->url(), 'https://live.example.com/api/push/media'));
    }
}
