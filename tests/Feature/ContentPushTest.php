<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Media;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\Push\ContentFingerprint;
use App\Services\Push\ContentPusher;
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
            ->assertJsonPath('sync_version', 3)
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

    public function test_status_reports_changed_fields_when_parts_are_sent(): void
    {
        $content = Restaurant::query()->create([
            'title' => 'Push Parts Kitchen',
            'slug' => 'push-parts-kitchen',
            'status' => 'publish',
            'published_at' => now(),
        ]);
        $content->meta()->create(['name' => 'address', 'value' => '1 Parts Road']);

        $payload = app(PushPayload::class)->content($content->fresh())['payload'];
        $hash = app(ContentFingerprint::class)->hash($payload);
        $parts = app(ContentFingerprint::class)->parts($payload);

        $this->withToken(self::TOKEN)->postJson('/api/push/content', $payload)->assertOk();

        $this->withToken(self::TOKEN)->postJson('/api/push/status', [
            'items' => [
                ['type' => 'restaurant', 'slug' => 'push-parts-kitchen', 'hash' => $hash, 'parts' => $parts],
            ],
        ])->assertOk()
            ->assertJsonPath('items.0.status', 'current')
            ->assertJsonPath('items.0.changes', []);

        $content->refresh();
        $content->update(['title' => 'Push Parts Kitchen Renamed']);
        $content->meta()->where('name', 'address')->update(['value' => '99 New Road']);

        $response = $this->withToken(self::TOKEN)->postJson('/api/push/status', [
            'items' => [
                ['type' => 'restaurant', 'slug' => 'push-parts-kitchen', 'hash' => $hash, 'parts' => $parts],
            ],
        ])->assertOk()
            ->assertJsonPath('items.0.status', 'outdated')
            ->assertJsonPath('items.0.changes', ['title', 'meta.address']);

        $values = $response->json('items.0.values');

        $this->assertSame('Push Parts Kitchen Renamed', $values['title']);
        $this->assertSame('99 New Road', $values['meta.address']);
        $this->assertArrayNotHasKey('content', $values);
    }

    public function test_content_push_syncs_the_author_when_none_is_sent_or_the_user_is_missing(): void
    {
        $author = User::factory()->create(['email' => 'push-author@example.com', 'name' => 'Push Author']);
        $content = Restaurant::query()->create([
            'title' => 'Push Author Kitchen',
            'slug' => 'push-author-kitchen',
            'status' => 'publish',
            'published_at' => now(),
            'author_id' => $author->id,
        ]);

        $payload = app(PushPayload::class)->content($content->fresh())['payload'];
        $payload['author'] = null;

        $this->withToken(self::TOKEN)->postJson('/api/push/content', $payload)
            ->assertOk()
            ->assertJsonPath('warnings', []);

        $this->assertNull($content->fresh()->author_id);

        $payload['author'] = ['email' => 'new-push-author@example.com', 'name' => 'New Push Author'];

        $this->withToken(self::TOKEN)->postJson('/api/push/content', $payload)
            ->assertOk()
            ->assertJsonPath('warnings', ['Author created on the live site: new-push-author@example.com']);

        $created = User::query()->where('email', 'new-push-author@example.com')->firstOrFail();

        $this->assertSame('New Push Author', $created->name);
        $this->assertSame($created->id, $content->fresh()->author_id);
    }

    public function test_pushing_content_keeps_relation_order_so_the_fingerprint_round_trips(): void
    {
        $cities = [];

        foreach (['push-order-one', 'push-order-two', 'push-order-three'] as $index => $slug) {
            $cities[$slug] = (new Content)->newQuery()->create([
                'type' => 'city',
                'status' => 'publish',
                'title' => 'Push Order '.($index + 1),
                'slug' => $slug,
            ]);
        }

        $content = Restaurant::query()->create([
            'title' => 'Push Order Kitchen',
            'slug' => 'push-order-kitchen',
            'status' => 'publish',
            'published_at' => now(),
        ]);
        $content->meta()->create(['name' => 'city', 'value' => json_encode([
            (string) $cities['push-order-three']->id,
            (string) $cities['push-order-one']->id,
        ])]);

        $payload = app(PushPayload::class)->content($content->fresh())['payload'];
        $hash = app(ContentFingerprint::class)->hash($payload);

        $this->assertSame(['push-order-three', 'push-order-one'], $payload['meta']['city']);

        $this->withToken(self::TOKEN)->postJson('/api/push/content', $payload)->assertOk();

        $fresh = $content->fresh();

        $this->assertSame(
            [$cities['push-order-three']->id, $cities['push-order-one']->id],
            $fresh->metaIds('city')
        );
        $this->assertSame($hash, app(ContentFingerprint::class)->forContent($fresh));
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
                'sync_version' => 2,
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
            ->assertSessionHas('status', 'Connection OK - ToPhuket Live (277 content items, 434 media files). Push receiver v2.');

        $this->get(route('admin.push.index'))
            ->assertOk()
            ->assertSee('Connected to https://live.example.com');
    }

    public function test_connection_test_warns_when_the_live_receiver_is_outdated(): void
    {
        $this->actingAs($this->admin());

        Settings::set('push.target_url', 'https://live.example.com');
        Settings::set('push.token', 'live-push-token');

        Http::fake([
            'https://live.example.com/api/push/ping' => Http::response([
                'ok' => true,
                'site' => 'ToPhuket Live',
                'contents' => 290,
                'media' => 488,
            ]),
        ]);

        $this->post(route('admin.push.test'))
            ->assertRedirect(route('admin.push.index'))
            ->assertSessionHas(
                'status',
                'Connection OK - ToPhuket Live (290 content items, 488 media files). The live site is running an older push receiver - deploy the latest app code there to keep entries in sync.'
            );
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
                ['type' => 'restaurant', 'slug' => 'push-supertest', 'status' => 'outdated', 'hash' => 'x', 'changes' => ['title', 'meta.address']],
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

        $this->get(route('admin.push.index'))->assertOk()->assertSee('Push Super Test')->assertSee('Changed')->assertSee('Title, Address');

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
            ->assertDontSee('Push Current Test')
            ->assertDontSee('Push Current Test Two');

        $this->post(route('admin.push.store'), ['single' => 'restaurant:'.$content->id])
            ->assertRedirect(route('admin.push.index'))
            ->assertSessionHas('status', '"Push Current Test" is already up to date on the live site.');

        $this->post(route('admin.push.store'), ['items' => ['restaurant:'.$content->id, 'restaurant:'.$second->id]])
            ->assertRedirect(route('admin.push.index'))
            ->assertSessionHas('status', 'Nothing to push - the selected content is already up to date on the live site.');

        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/api/push/content')
            || str_starts_with($request->url(), 'https://live.example.com/api/push/media'));
    }

    public function test_admin_push_page_lists_only_new_or_changed_content_with_change_details(): void
    {
        $this->actingAs($this->admin());

        Settings::set('push.target_url', 'https://live.example.com');
        Settings::set('push.token', 'live-push-token');

        $changed = Restaurant::query()->create([
            'title' => 'Push Changed Restaurant',
            'slug' => 'push-changed-restaurant',
            'status' => 'publish',
            'published_at' => now(),
        ]);
        $changed->meta()->create(['name' => 'address', 'value' => '1 Changed Road']);

        Restaurant::query()->create([
            'title' => 'Push Fresh Restaurant',
            'slug' => 'push-fresh-restaurant',
            'status' => 'publish',
            'published_at' => now(),
        ]);

        Restaurant::query()->create([
            'title' => 'Push Untouched Restaurant',
            'slug' => 'push-untouched-restaurant',
            'status' => 'publish',
            'published_at' => now(),
        ]);

        Http::fake([
            'https://live.example.com/api/push/status' => Http::response(['items' => [
                ['type' => 'restaurant', 'slug' => 'push-changed-restaurant', 'status' => 'outdated', 'hash' => 'x', 'changes' => ['title', 'meta.address', 'meta.budget']],
                ['type' => 'restaurant', 'slug' => 'push-fresh-restaurant', 'status' => 'missing', 'hash' => null, 'changes' => []],
                ['type' => 'restaurant', 'slug' => 'push-untouched-restaurant', 'status' => 'current', 'hash' => 'y', 'changes' => []],
            ]]),
        ]);

        $this->get(route('admin.push.index', ['q' => 'Push']))
            ->assertOk()
            ->assertSee('Push Changed Restaurant')
            ->assertSee('Changed')
            ->assertSee('Title, Address, Budget level')
            ->assertSee('Push Fresh Restaurant')
            ->assertSee('New')
            ->assertSee('Not on the live site yet.')
            ->assertDontSee('Push Untouched Restaurant');
    }

    public function test_admin_push_warns_when_the_live_copy_still_differs_after_pushing(): void
    {
        $this->actingAs($this->admin());

        Settings::set('push.target_url', 'https://live.example.com');
        Settings::set('push.token', 'live-push-token');

        $content = Restaurant::query()->create([
            'title' => 'Push Still Differs',
            'slug' => 'push-still-differs',
            'status' => 'publish',
            'published_at' => now(),
        ]);

        $statusCalls = 0;

        Http::fake([
            'https://live.example.com/api/push/status' => function () use (&$statusCalls) {
                $statusCalls++;

                return Http::response(['items' => [[
                    'type' => 'restaurant',
                    'slug' => 'push-still-differs',
                    'status' => 'outdated',
                    'hash' => 'x',
                    'changes' => $statusCalls > 1 ? ['title'] : [],
                ]]]);
            },
            'https://live.example.com/api/push/content' => Http::response(['status' => 'updated', 'id' => 5, 'warnings' => []]),
        ]);

        $this->post(route('admin.push.store'), ['single' => 'restaurant:'.$content->id])
            ->assertRedirect(route('admin.push.index'));

        $this->assertSame(
            ['The live copy still differs after pushing: Title.'],
            session('push_results')[0]['warnings']
        );
    }

    public function test_status_report_flags_a_live_site_that_does_not_return_change_details(): void
    {
        Settings::set('push.target_url', 'https://live.example.com');
        Settings::set('push.token', 'live-push-token');

        $content = Restaurant::query()->create([
            'title' => 'Push Legacy Check',
            'slug' => 'push-legacy-check',
            'status' => 'publish',
            'published_at' => now(),
        ]);

        $withChanges = false;

        Http::fake([
            'https://live.example.com/api/push/status' => function () use (&$withChanges) {
                $item = ['type' => 'restaurant', 'slug' => 'push-legacy-check', 'status' => 'outdated', 'hash' => 'old-hash'];

                if ($withChanges) {
                    $item['changes'] = ['title'];
                }

                return Http::response(['items' => [$item]]);
            },
        ]);

        $report = app(ContentPusher::class)->report([$content]);

        $this->assertFalse($report['detailed']);
        $this->assertSame('outdated', $report['items']['restaurant:push-legacy-check']['status']);

        $withChanges = true;

        $this->assertTrue(app(ContentPusher::class)->report([$content])['detailed']);
    }

    public function test_admin_push_page_groups_changed_fields_by_form_section_with_new_values(): void
    {
        $this->actingAs($this->admin());

        Settings::set('push.target_url', 'https://live.example.com');
        Settings::set('push.token', 'live-push-token');

        $city = (new Content)->newQuery()->create([
            'type' => 'city',
            'status' => 'publish',
            'title' => 'Push Section Area',
            'slug' => 'push-section-area',
        ]);

        $content = Restaurant::query()->create([
            'title' => 'Push Section Kitchen',
            'slug' => 'push-section-kitchen',
            'status' => 'publish',
            'excerpt' => 'Fresh excerpt copy.',
            'content' => '<p>Body copy from the dev site.</p>',
            'published_at' => now(),
        ]);

        $content->meta()->create(['name' => 'address', 'value' => '12 Section Road']);
        $content->meta()->create(['name' => 'city', 'value' => (string) $city->id]);
        $content->meta()->create(['name' => 'cuisine', 'value' => json_encode(['thai', 'seafood'])]);
        $content->faqs()->create(['position' => 1, 'question' => 'Is the section open?', 'answer' => '<p>Yes.</p>']);

        Http::fake([
            'https://live.example.com/api/push/status' => Http::response(['items' => [
                [
                    'type' => 'restaurant',
                    'slug' => 'push-section-kitchen',
                    'status' => 'outdated',
                    'hash' => 'x',
                    'changes' => ['title', 'content', 'meta.address', 'meta.city', 'meta.cuisine', 'faqs'],
                ],
            ]]),
        ]);

        $this->get(route('admin.push.index', ['q' => 'Push Section Kitchen']))
            ->assertOk()
            ->assertSee('View what changed')
            ->assertSee('6 sections')
            ->assertSeeInOrder(['General', 'Content', 'Restaurant details', 'Cuisine & features', 'Location', 'FAQs'])
            ->assertSee('Push Section Kitchen')
            ->assertSee('Body copy from the dev site.')
            ->assertSee('12 Section Road')
            ->assertSee('Push Section Area')
            ->assertSee('thai, seafood')
            ->assertSee('1 FAQ - first: "Is the section open?"');
    }

    public function test_admin_push_page_shows_an_exact_diff_of_changed_fields(): void
    {
        $this->actingAs($this->admin());

        Settings::set('push.target_url', 'https://live.example.com');
        Settings::set('push.token', 'live-push-token');

        $content = Restaurant::query()->create([
            'title' => 'Push Diff Kitchen Renamed',
            'slug' => 'push-diff-kitchen',
            'status' => 'publish',
            'content' => '<p>New copy.</p>',
            'published_at' => now(),
        ]);

        $content->meta()->create(['name' => 'address', 'value' => '12 New Road']);

        Http::fake([
            'https://live.example.com/api/push/status' => Http::response(['items' => [[
                'type' => 'restaurant',
                'slug' => 'push-diff-kitchen',
                'status' => 'outdated',
                'hash' => 'x',
                'changes' => ['title', 'content', 'meta.address'],
                'values' => [
                    'title' => 'Push Diff Kitchen',
                    'content' => '<p>Old copy.</p>',
                    'meta.address' => '12 Old Road',
                ],
            ]]]),
        ]);

        $this->get(route('admin.push.index', ['q' => 'Push Diff Kitchen']))
            ->assertOk()
            ->assertSee('from the live copy')
            ->assertSee('on this site')
            ->assertSee('Push Diff Kitchen<ins class="rounded-sm bg-emerald-100 px-0.5 text-emerald-900 no-underline"> Renamed</ins>', false)
            ->assertSee('&lt;p&gt;<del class="rounded-sm bg-rose-100 px-0.5 text-rose-800 decoration-rose-400">Old</del><ins class="rounded-sm bg-emerald-100 px-0.5 text-emerald-900 no-underline">New</ins> copy.&lt;/p&gt;', false)
            ->assertSee('12 <del class="rounded-sm bg-rose-100 px-0.5 text-rose-800 decoration-rose-400">Old</del><ins class="rounded-sm bg-emerald-100 px-0.5 text-emerald-900 no-underline">New</ins> Road', false);
    }

    public function test_admin_push_page_explains_when_the_live_site_cannot_report_changes(): void
    {
        $this->actingAs($this->admin());

        Settings::set('push.target_url', 'https://live.example.com');
        Settings::set('push.token', 'live-push-token');

        Restaurant::query()->create([
            'title' => 'Push Old Receiver Kitchen',
            'slug' => 'push-old-receiver-kitchen',
            'status' => 'publish',
            'published_at' => now(),
        ]);

        Http::fake([
            'https://live.example.com/api/push/status' => Http::response(['items' => [
                ['type' => 'restaurant', 'slug' => 'push-old-receiver-kitchen', 'status' => 'outdated', 'hash' => 'old-hash'],
            ]]),
        ]);

        $this->get(route('admin.push.index', ['q' => 'Push Old Receiver Kitchen']))
            ->assertOk()
            ->assertSee('The live site is running an older version of the push receiver.')
            ->assertSee('Details unavailable')
            ->assertSee('The live site did not report which fields differ.');
    }

    public function test_media_exists_requires_the_image_file_on_disk(): void
    {
        Storage::fake('public');

        $media = Media::query()->create(['title' => 'Push Missing File', 'file_path' => '2026/12/push-missing-file.png']);

        $this->withToken(self::TOKEN)
            ->getJson('/api/push/media/exists?path='.urlencode($media->file_path))
            ->assertOk()
            ->assertJsonPath('exists', false)
            ->assertJsonPath('id', $media->id);

        Storage::disk('public')->put('uploads/2026/12/push-missing-file.png', base64_decode(self::PNG_BASE64));

        $this->withToken(self::TOKEN)
            ->getJson('/api/push/media/exists?path='.urlencode($media->file_path))
            ->assertOk()
            ->assertJsonPath('exists', true);
    }

    public function test_pushed_published_content_keeps_a_missing_publish_date_so_it_matches_locally(): void
    {
        $payload = [
            'type' => 'restaurant',
            'slug' => 'push-undated',
            'title' => 'Push Undated Kitchen',
            'status' => 'publish',
            'published_at' => null,
        ];

        $this->withToken(self::TOKEN)->postJson('/api/push/content', $payload)
            ->assertOk()
            ->assertJsonPath('status', 'created');

        $content = Content::query()->where('type', 'restaurant')->where('slug', 'push-undated')->firstOrFail();

        $this->assertNull($content->published_at);

        $fresh = app(PushPayload::class)->content($content)['payload'];

        $this->withToken(self::TOKEN)->postJson('/api/push/status', [
            'items' => [[
                'type' => 'restaurant',
                'slug' => 'push-undated',
                'hash' => app(ContentFingerprint::class)->hash($fresh),
                'parts' => app(ContentFingerprint::class)->parts($fresh),
            ]],
        ])->assertOk()
            ->assertJsonPath('items.0.status', 'current');
    }
}
