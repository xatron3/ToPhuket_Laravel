<?php

namespace Tests\Feature;

use App\Models\AdBanner;
use App\Models\AdOrder;
use App\Models\Content;
use App\Models\FormSubmission;
use App\Models\Hotel;
use App\Models\Media;
use App\Models\Redirect;
use App\Models\Term;
use App\Models\User;
use App\Support\MonthlyGuide;
use App\Support\Settings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Admin area behaviour. Tests run inside a database transaction so the
 * seeded content database is left untouched for the read-only smoke tests.
 */
class AdminTest extends TestCase
{
    use DatabaseTransactions;

    protected function admin(): User
    {
        $user = User::factory()->create(['email' => 'admin-test@example.com']);
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    public function test_guests_are_redirected_to_the_admin_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/login')->assertOk()->assertSee('Sign in');
    }

    public function test_non_admin_users_cannot_sign_in(): void
    {
        $user = User::factory()->create(['email' => 'author-test@example.com']);

        $this->post(route('admin.login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_users_can_sign_in_view_the_dashboard_and_sign_out(): void
    {
        $admin = $this->admin();

        $this->post(route('admin.login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);

        $this->get('/admin')->assertOk()->assertSee('Dashboard')->assertSee('Welcome back');
        $this->get('/admin/profile')->assertOk();

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_admin_content_index_and_create_pages_render_for_every_type(): void
    {
        $this->actingAs($this->admin());

        foreach (array_keys(Content::TYPE_MODELS) as $type) {
            $this->get(route('admin.contents.index', $type))->assertOk();
            $this->get(route('admin.contents.create', $type))->assertOk();
        }
    }

    public function test_admin_can_create_update_and_delete_content_with_meta_faqs_and_terms(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $term = Term::query()->create([
            'taxonomy' => 'location-type',
            'name' => 'Test dining',
            'slug' => 'test-dining',
        ]);

        $this->post(route('admin.contents.store', 'restaurant'), [
            'title' => 'Test Kitchen',
            'slug' => '',
            'status' => 'publish',
            'excerpt' => 'A test restaurant.',
            'content' => '<p>Body copy.</p>',
            'author_id' => $admin->id,
            'menu_order' => 3,
            'published_at' => '2026-12-19T10:00',
            'meta' => [
                'address' => '1 Test Road, Phuket',
                'budget' => '2',
                'base_fields_location_type' => 'restaurant',
                'vegetarian' => '1',
                'halal' => '0',
                'city' => ['913'],
                'latitude' => '7.89157',
                'longitude' => '98.29488',
                'cuisine' => 'thai, seafood',
                'dietary' => '',
            ],
            'faqs' => [
                ['question' => 'Is it open?', 'answer' => '<p>Yes.</p>'],
            ],
            'terms' => [$term->id],
        ])->assertRedirect();

        $content = Content::query()->where('type', 'restaurant')->where('title', 'Test Kitchen')->firstOrFail();

        $this->assertSame('test-kitchen', $content->slug);
        $this->assertSame('publish', $content->status);
        $this->assertSame('1 Test Road, Phuket', $content->metaString('address'));
        $this->assertSame('2', $content->metaString('budget'));
        $this->assertSame('1', $content->metaString('vegetarian'));
        $this->assertSame('0', $content->metaString('halal'));
        $this->assertSame([913], $content->metaIds('city'));
        $this->assertSame(['thai', 'seafood'], $content->metaList('cuisine'));
        $this->assertNull($content->metaValue('dietary'));
        $this->assertSame(1, $content->faqs()->count());
        $this->assertDatabaseHas('faqs', ['content_id' => $content->id, 'position' => 1, 'question' => 'Is it open?']);
        $this->assertTrue($content->terms()->whereKey($term->id)->exists());

        $this->get(route('admin.contents.edit', ['restaurant', $content->id]))->assertOk()->assertSee('Test Kitchen');

        $this->put(route('admin.contents.update', ['restaurant', $content->id]), [
            'title' => 'Test Kitchen Updated',
            'slug' => 'test-kitchen',
            'status' => 'draft',
            'excerpt' => 'Updated excerpt.',
            'content' => '<p>Updated.</p>',
            'meta' => [
                'address' => '',
                'budget' => '3',
                'vegetarian' => '0',
                'halal' => '0',
                'city' => [],
                'cuisine' => 'thai',
            ],
            'faqs' => [
                ['question' => 'Updated question?', 'answer' => '<p>Updated answer.</p>'],
            ],
            'terms' => [],
        ])->assertRedirect(route('admin.contents.edit', ['restaurant', $content->id]));

        $content->refresh();
        $this->assertSame('Test Kitchen Updated', $content->title);
        $this->assertSame('draft', $content->status);
        $this->assertNull($content->metaValue('address'));
        $this->assertSame('3', $content->metaString('budget'));
        $this->assertSame([], $content->metaIds('city'));
        $this->assertSame(['thai'], $content->metaList('cuisine'));
        $this->assertSame('Updated question?', $content->faqs()->first()->question);
        $this->assertFalse($content->terms()->whereKey($term->id)->exists());

        $this->delete(route('admin.contents.destroy', ['restaurant', $content->id]))
            ->assertRedirect(route('admin.contents.index', 'restaurant'));

        $this->assertDatabaseMissing('contents', ['id' => $content->id]);
        $this->assertDatabaseMissing('content_meta', ['content_id' => $content->id]);
        $this->assertDatabaseMissing('faqs', ['content_id' => $content->id]);
    }

    public function test_admin_can_save_a_multi_image_hotel_gallery_and_legacy_fields_are_read(): void
    {
        $this->actingAs($this->admin());

        $media = collect([
            Media::query()->create(['title' => 'Gallery One', 'file_path' => '2026/12/one.jpg']),
            Media::query()->create(['title' => 'Gallery Two', 'file_path' => '2026/12/two.jpg']),
            Media::query()->create(['title' => 'Gallery Three', 'file_path' => '2026/12/three.jpg']),
        ]);

        $hotel = Hotel::query()->create([
            'title' => 'Gallery Hotel',
            'slug' => 'gallery-hotel',
            'status' => 'publish',
        ]);

        $hotel->meta()->create(['name' => 'hotel_gallery_1', 'value' => (string) $media[1]->id]);
        $hotel->meta()->create(['name' => 'hotel_gallery_2', 'value' => (string) $media[2]->id]);

        $legacy = $hotel->fresh();
        $this->assertSame([$media[1]->id, $media[2]->id], $legacy->galleryIds());
        $this->assertSame(['Gallery Two', 'Gallery Three'], array_map(fn (Media $item) => $item->title, $legacy->gallery()));

        $this->get(route('admin.contents.edit', ['hotel', $hotel->id]))
            ->assertOk()
            ->assertSee('Content builder')
            ->assertSee('HTML source')
            ->assertSee('Add images')
            ->assertSee('Gallery Two');

        $this->put(route('admin.contents.update', ['hotel', $hotel->id]), [
            'title' => 'Gallery Hotel',
            'slug' => 'gallery-hotel',
            'status' => 'publish',
            'meta' => [
                'hotel_gallery' => [(string) $media[2]->id, (string) $media[0]->id, (string) $media[0]->id, '999999'],
            ],
        ])->assertRedirect(route('admin.contents.edit', ['hotel', $hotel->id]));

        $hotel->refresh();
        $this->assertSame([$media[2]->id, $media[0]->id], $hotel->galleryIds());
        $this->assertSame(['Gallery Three', 'Gallery One'], array_map(fn (Media $item) => $item->title, $hotel->gallery()));
        $this->assertDatabaseMissing('content_meta', ['content_id' => $hotel->id, 'name' => 'hotel_gallery_1']);
        $this->assertDatabaseMissing('content_meta', ['content_id' => $hotel->id, 'name' => 'hotel_gallery_2']);

        $this->put(route('admin.contents.update', ['hotel', $hotel->id]), [
            'title' => 'Gallery Hotel',
            'slug' => 'gallery-hotel',
            'status' => 'publish',
            'meta' => ['hotel_gallery' => []],
        ])->assertRedirect(route('admin.contents.edit', ['hotel', $hotel->id]));

        $this->assertSame([], $hotel->fresh()->galleryIds());
        $this->assertDatabaseMissing('content_meta', ['content_id' => $hotel->id, 'name' => 'hotel_gallery']);
    }

    public function test_admin_can_upload_media_and_browse_the_picker(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $path = tempnam(sys_get_temp_dir(), 'tph').'.png';
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl2nH0AAAAASUVORK5CYII='));
        $file = new UploadedFile($path, 'pixel.png', 'image/png', null, true);

        $this->post(route('admin.media.store'), [
            'file' => $file,
            'title' => 'Test Pixel',
            'alt' => 'A single pixel',
        ])->assertRedirect(route('admin.media.index'));

        $media = Media::query()->where('title', 'Test Pixel')->firstOrFail();

        $this->assertSame(1, $media->width);
        $this->assertSame(1, $media->height);
        Storage::disk('public')->assertExists('uploads/'.$media->file_path);

        $this->getJson(route('admin.media.picker', ['q' => 'Test Pixel']))
            ->assertOk()
            ->assertJsonPath('items.0.title', 'Test Pixel');

        $this->get(route('admin.media.index'))->assertOk()->assertSee('Test Pixel');
        $this->get(route('admin.media.edit', $media->id))->assertOk()->assertSee('Test Pixel');

        $this->put(route('admin.media.update', $media->id), [
            'title' => 'Test Pixel Updated',
            'alt' => 'Updated alt',
        ])->assertRedirect(route('admin.media.edit', $media->id));

        $this->assertSame('Test Pixel Updated', $media->fresh()->title);

        $this->delete(route('admin.media.destroy', $media->id))->assertRedirect(route('admin.media.index'));
        Storage::disk('public')->assertMissing('uploads/'.$media->file_path);
        $this->assertDatabaseMissing('media', ['id' => $media->id]);

        @unlink($path);
    }

    public function test_admin_can_manage_terms_redirects_menus_and_settings(): void
    {
        $this->actingAs($this->admin());

        /* Terms */
        $this->post(route('admin.terms.store'), ['taxonomy' => 'category', 'name' => 'Admin Test Cat'])->assertRedirect();
        $term = Term::query()->where('name', 'Admin Test Cat')->firstOrFail();
        $this->assertSame('admin-test-cat', $term->slug);

        $this->put(route('admin.terms.update', $term->id), ['taxonomy' => 'category', 'name' => 'Admin Test Cat Updated'])
            ->assertRedirect(route('admin.terms.edit', $term->id));
        $this->assertSame('Admin Test Cat Updated', $term->fresh()->name);
        $this->get(route('admin.terms.index'))->assertOk()->assertSee('Admin Test Cat Updated');
        $this->delete(route('admin.terms.destroy', $term->id))->assertRedirect();
        $this->assertDatabaseMissing('terms', ['id' => $term->id]);

        /* Redirects */
        $this->post(route('admin.redirects.store'), [
            'from_path' => '/old-admin-test',
            'to_path' => '/new-admin-test',
            'status_code' => 301,
        ])->assertRedirect(route('admin.redirects.index'));

        $redirect = Redirect::query()->where('from_path', '/old-admin-test/')->firstOrFail();
        $this->assertSame('/new-admin-test/', $redirect->to_path);

        $this->put(route('admin.redirects.update', $redirect->id), [
            'from_path' => '/old-admin-test/',
            'to_path' => '/another-destination/',
            'status_code' => 302,
        ])->assertRedirect(route('admin.redirects.edit', $redirect->id));

        $this->assertSame('/another-destination/', $redirect->fresh()->to_path);
        $this->get(route('admin.redirects.index', ['q' => 'old-admin-test']))->assertOk()->assertSee('/old-admin-test/');
        $this->delete(route('admin.redirects.destroy', $redirect->id))->assertRedirect(route('admin.redirects.index'));
        $this->assertDatabaseMissing('redirects', ['id' => $redirect->id]);

        /* Settings */
        $this->get(route('admin.settings.edit'))->assertOk();

        $this->put(route('admin.settings.update'), [
            'name' => 'ToPhuket Test',
            'tagline' => 'Test tagline',
            'footer_about' => 'About test',
            'social' => [['name' => 'Test Social', 'icon' => 'globe', 'url' => 'https://example.com']],
            'guides' => [['label' => 'Test Guide', 'url' => '/test-guide/']],
            'quick_links' => [['label' => 'Test Link', 'url' => '/test-link/']],
        ])->assertRedirect(route('admin.settings.edit'));

        $this->assertDatabaseHas('site_settings', ['key' => 'site.name', 'value' => 'ToPhuket Test']);
        $this->assertDatabaseHas('site_settings', ['key' => 'site.tagline', 'value' => 'Test tagline']);
        $this->assertDatabaseHas('site_settings', ['key' => 'site.footer.guides']);

        Settings::apply();
        $this->assertSame('ToPhuket Test', config('site.name'));
        $this->assertSame('Test tagline', config('site.tagline'));
    }

    public function test_admin_can_manage_homepage_monthly_guide_highlights(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.monthly-guide.edit'))
            ->assertOk()
            ->assertSee('Monthly guide')
            ->assertSee('Highlights by month')
            ->assertSee('Christmas and New Year in Phuket');

        $slug = 'cannabis-in-phuket';

        $this->put(route('admin.monthly-guide.update'), [
            'highlights' => [
                ['month' => '12', 'slug' => $slug, 'hint' => 'Festive test pick', 'icon' => 'fa-gift'],
                ['month' => '', 'slug' => '', 'hint' => '', 'icon' => 'fa-star'],
                ['month' => '5', 'slug' => 'not-a-real-post', 'hint' => 'Ignored', 'icon' => 'fa-star'],
            ],
        ])->assertRedirect(route('admin.monthly-guide.edit'));

        $december = MonthlyGuide::forMonth(12);
        $highlight = collect($december['highlights'])->first(
            fn (array $item): bool => $item['article']->slug === $slug
        );

        $this->assertNotNull($highlight);
        $this->assertSame('Festive test pick', $highlight['hint']);
        $this->assertSame('fa-gift', $highlight['icon']);
        $this->assertDatabaseHas('site_settings', ['key' => 'monthly_guide.highlights']);

        $this->get(route('admin.monthly-guide.edit'))->assertOk()->assertSee('Festive test pick');

        $this->put(route('admin.monthly-guide.update'), ['highlights' => []])
            ->assertRedirect(route('admin.monthly-guide.edit'));

        $this->assertDatabaseMissing('site_settings', ['key' => 'monthly_guide.highlights']);
        $this->assertNull(collect(MonthlyGuide::forMonth(12)['highlights'])->first(
            fn (array $item): bool => $item['article']->slug === $slug
        ));
    }

    public function test_menus_are_not_managed_from_the_admin_area(): void
    {
        $this->actingAs($this->admin());

        $this->assertFalse(Route::has('admin.menus.index'));
        $this->assertFalse(Route::has('admin.menus.items.store'));

        $this->get('/admin')->assertOk()->assertDontSee('/admin/menus');
        $this->get('/admin/menus')->assertNotFound();
    }

    public function test_admin_can_manage_admin_accounts_and_cannot_delete_self(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->post(route('admin.users.store'), [
            'name' => 'Second Admin',
            'email' => 'second-admin@example.com',
            'password' => 'super-secret-1',
            'password_confirmation' => 'super-secret-1',
        ])->assertRedirect(route('admin.users.index'));

        $second = User::query()->where('email', 'second-admin@example.com')->firstOrFail();
        $this->assertTrue($second->isAdmin());
        $this->assertTrue(Hash::check('super-secret-1', $second->password));

        $this->get(route('admin.users.index'))->assertOk()->assertSee('Second Admin');

        $this->delete(route('admin.users.destroy', $admin->id))->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        $this->delete(route('admin.users.destroy', $second->id))->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseMissing('users', ['id' => $second->id]);
    }

    public function test_admin_can_change_their_own_password(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->put(route('admin.profile.update'), [
            'name' => 'Renamed Admin',
            'email' => $admin->email,
            'current_password' => 'password',
            'password' => 'new-secret-123',
            'password_confirmation' => 'new-secret-123',
        ])->assertRedirect(route('admin.profile.edit'));

        $admin->refresh();
        $this->assertSame('Renamed Admin', $admin->name);
        $this->assertTrue(Hash::check('new-secret-123', $admin->password));
    }

    public function test_admin_create_command_creates_an_admin_account(): void
    {
        $this->artisan('admin:create', [
            'email' => 'cmd-admin@example.com',
            '--name' => 'Command Admin',
            '--password' => 'command-secret',
        ])->assertSuccessful();

        $user = User::query()->where('email', 'cmd-admin@example.com')->firstOrFail();
        $this->assertTrue($user->isAdmin());
        $this->assertSame('Command Admin', $user->name);
        $this->assertTrue(Hash::check('command-secret', $user->password));
    }

    public function test_admin_edit_form_shows_a_live_missing_content_checklist_and_sticky_actions(): void
    {
        $this->actingAs($this->admin());

        $draft = Content::query()->create([
            'type' => 'page',
            'title' => 'Checklist Draft Page',
            'slug' => 'checklist-draft-page',
            'status' => 'draft',
        ]);

        $this->get(route('admin.contents.edit', ['page', $draft->id]))
            ->assertOk()
            ->assertSee('Page checklist')
            ->assertSee('data-content-checklist', false)
            ->assertSee('data-check-missing', false)
            ->assertSee('Add a meta description for search results.')
            ->assertSee('data-save-bar', false)
            ->assertSee('Preview draft')
            ->assertSee('data-media-upload-input', false)
            ->assertSee('data-upload-url', false);

        $media = Media::query()->create(['title' => 'Checklist Featured', 'file_path' => '2026/12/checklist-featured.jpg']);

        $complete = Content::query()->create([
            'type' => 'page',
            'title' => 'Checklist Complete Page',
            'slug' => 'checklist-complete-page',
            'status' => 'publish',
            'excerpt' => 'Complete excerpt.',
            'content' => '<p>Complete body.</p>',
            'featured_image_id' => $media->id,
            'seo_title' => 'Complete SEO title',
            'seo_description' => 'Complete meta description.',
        ]);
        $complete->faqs()->create(['position' => 1, 'question' => 'Is it complete?', 'answer' => '<p>Yes.</p>']);

        $this->get(route('admin.contents.edit', ['page', $complete->id]))
            ->assertOk()
            ->assertSee('9 of 9 complete')
            ->assertSee('All complete')
            ->assertSee('View on site');
    }

    public function test_admin_can_preview_draft_content_and_guests_cannot(): void
    {
        $this->actingAs($this->admin());

        $draft = Content::query()->create([
            'type' => 'page',
            'title' => 'Draft Preview Page',
            'slug' => 'draft-preview-page',
            'status' => 'draft',
            'content' => '<p>Draft preview body copy.</p>',
        ]);

        $this->get(route('admin.contents.preview', ['page', $draft->id]))
            ->assertOk()
            ->assertSee('Draft Preview Page')
            ->assertSee('Draft preview body copy.');

        $this->post(route('admin.logout'));

        $this->get(route('admin.contents.preview', ['page', $draft->id]))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_upload_images_inline_from_the_media_picker(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $path = tempnam(sys_get_temp_dir(), 'tph').'.png';
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl2nH0AAAAASUVORK5CYII='));
        $file = new UploadedFile($path, 'picker-pixel.png', 'image/png', null, true);

        $this->post(route('admin.media.store'), ['file' => $file], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('item.title', 'Picker Pixel')
            ->assertJsonStructure(['item' => ['id', 'url', 'thumb', 'title', 'alt', 'width', 'height']]);

        $media = Media::query()->where('title', 'Picker Pixel')->firstOrFail();

        $this->assertSame(1, $media->width);
        Storage::disk('public')->assertExists('uploads/'.$media->file_path);

        $invalid = UploadedFile::fake()->create('notes.txt', 1, 'text/plain');

        $this->post(route('admin.media.store'), ['file' => $invalid], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');

        @unlink($path);
    }

    public function test_every_admin_page_renders(): void
    {
        $this->actingAs($this->admin());

        $submission = FormSubmission::query()->create([
            'name' => 'Smoke Sender',
            'email' => 'smoke@example.com',
            'message' => 'Hello from the admin smoke test.',
            'source' => 'contact-form',
        ]);

        $term = Term::query()->firstOrFail();
        $redirect = Redirect::query()->firstOrFail();
        $user = User::query()->firstOrFail();
        $media = Media::query()->firstOrFail();
        $content = Content::query()->firstOrFail();

        $urls = [
            route('admin.dashboard'),
            route('admin.contents.index', $content->type),
            route('admin.contents.create', $content->type),
            route('admin.contents.edit', [$content->type, $content->id]),
            route('admin.media.index'),
            route('admin.media.edit', $media->id),
            route('admin.terms.index'),
            route('admin.terms.create'),
            route('admin.terms.edit', $term->id),
            route('admin.redirects.index'),
            route('admin.redirects.create'),
            route('admin.redirects.edit', $redirect->id),
            route('admin.not-found.index'),
            route('admin.submissions.index'),
            route('admin.submissions.show', $submission->id),
            route('admin.reviews.index'),
            route('admin.reviews.google.index'),
            route('admin.users.index'),
            route('admin.users.create'),
            route('admin.users.edit', $user->id),
            route('admin.profile.edit'),
            route('admin.settings.edit'),
            route('admin.monthly-guide.edit'),
            route('admin.hotels.import'),
            route('admin.push.index'),
            route('admin.advertise.orders.index'),
            route('admin.advertise.banners.index'),
            route('admin.advertise.products.index'),
            route('admin.affiliate.index'),
        ];

        $order = AdOrder::query()->first();
        $banner = AdBanner::query()->first();

        if ($order) {
            $urls[] = route('admin.advertise.orders.show', $order->id);
        }

        if ($banner) {
            $urls[] = route('admin.advertise.banners.edit', $banner->id);
        }

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }

        // Repeater, nav and form hooks the admin JavaScript depends on.
        $this->get(route('admin.contents.edit', [$content->type, $content->id]))
            ->assertOk()
            ->assertSee('data-repeater', false)
            ->assertSee('data-repeater-add', false)
            ->assertSee('data-dirty-guard', false);

        $this->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('data-repeater', false)
            ->assertSee('data-repeater-rows', false)
            ->assertSee('data-save-bar', false);
    }

    public function test_reply_email_link_quotes_the_original_message(): void
    {
        $this->actingAs($this->admin());

        $submission = FormSubmission::query()->create([
            'name' => 'Reply Sender',
            'email' => 'reply@example.com',
            'message' => "First line of the question.\n\nSecond line of the question.",
            'source' => 'contact-form',
        ]);

        $response = $this->get(route('admin.submissions.show', $submission->id))->assertOk();

        $response->assertSee('mailto:reply@example.com?subject='.rawurlencode('Re: your message to '.config('site.name')), false);
        $response->assertSee(rawurlencode('---------- Original message ----------'), false);
        $response->assertSee(rawurlencode('From: Reply Sender <reply@example.com>'), false);
        $response->assertSee(rawurlencode("> First line of the question.\r\n>\r\n> Second line of the question."), false);
        $response->assertSee(rawurlencode('Sent: '.$submission->created_at->format('F j, Y \a\t H:i')), false);

        $this->assertNull(FormSubmission::query()->create([
            'name' => 'No Email',
            'email' => null,
            'message' => 'Cannot reply.',
        ])->replyMailtoUrl());
    }
}
