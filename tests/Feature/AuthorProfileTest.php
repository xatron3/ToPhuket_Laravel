<?php

namespace Tests\Feature;

use App\Http\Middleware\NormalizeTrailingSlash;
use App\Models\Article;
use App\Models\Media;
use App\Models\User;
use App\Support\Navigation;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Public author profiles, author structured data and admin author management.
 * Tests run inside a transaction so the seeded content database is untouched.
 */
class AuthorProfileTest extends TestCase
{
    use DatabaseTransactions;

    protected function getPage(string $uri): TestResponse
    {
        return $this->withoutMiddleware(NormalizeTrailingSlash::class)->get($uri);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function author(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Test Writer',
            'slug' => 'test-writer',
            'bio' => 'A Phuket-based writer with first-hand knowledge of the island.',
            'job_title' => 'Travel Writer',
            'location' => 'Phuket, Thailand',
            'years_experience' => 8,
            'expertise' => ['Phuket beaches', 'Thai food'],
            'languages' => ['English', 'Thai'],
            'social_links' => [
                'website' => 'https://example.com/writer',
                'instagram' => 'https://instagram.com/testwriter',
            ],
            'is_author' => true,
        ], $attributes))->fresh();
    }

    protected function admin(): User
    {
        $user = User::factory()->create(['email' => 'author-profile-admin@example.com']);
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    protected function createPost(User $author, string $title, string $slug): Article
    {
        return Article::query()->create([
            'title' => $title,
            'slug' => $slug,
            'status' => 'publish',
            'excerpt' => 'Excerpt for '.$title,
            'content' => '<p>Guide body for '.$title.'.</p>',
            'author_id' => $author->id,
            'published_at' => now()->subDay(),
            'modified_at' => now(),
        ]);
    }

    public function test_authors_directory_lists_public_writers_only(): void
    {
        $author = $this->author();
        User::factory()->create(['name' => 'Hidden Account', 'slug' => 'hidden-account', 'is_author' => false]);

        $response = $this->getPage('/authors/');

        $response->assertOk();
        $response->assertSee('The people behind ToPhuket');
        $response->assertSee($author->name);
        $response->assertSee('/author/test-writer/', false);
        $response->assertSee('Editorial standards');
        $response->assertDontSee('Hidden Account');
        $response->assertSee('"@type":"CollectionPage"', false);
    }

    public function test_author_profile_renders_biography_content_and_profile_page_schema(): void
    {
        $author = $this->author();
        $other = $this->author(['name' => 'Other Writer', 'slug' => 'other-writer']);
        $this->createPost($author, 'First Phuket Guide', 'first-phuket-guide');
        $this->createPost($other, 'Someone Else Guide', 'someone-else-guide');
        $base = rtrim((string) config('app.url'), '/');

        $response = $this->getPage('/author/test-writer/');

        $response->assertOk();
        $response->assertSee('Test Writer');
        $response->assertSee('Travel Writer');
        $response->assertSee('A Phuket-based writer with first-hand knowledge of the island.');
        $response->assertSee('Phuket beaches');
        $response->assertSee('First Phuket Guide');
        $response->assertDontSee('Someone Else Guide');
        $response->assertSee('"@type":"ProfilePage"', false);
        $response->assertSee('"mainEntity":', false);
        $response->assertSee('"@type":"Person"', false);
        $response->assertSee('"url":"'.$base.'/author/test-writer/"', false);
        $response->assertSee('"sameAs":["https://example.com/writer","https://instagram.com/testwriter"]', false);
        $response->assertSee('"jobTitle":"Travel Writer"', false);
        $response->assertSee('"knowsAbout":["Phuket beaches","Thai food"]', false);
    }

    public function test_article_byline_links_to_author_profile_and_article_schema_identifies_author(): void
    {
        $author = $this->author();
        $this->createPost($author, 'Byline Test Guide', 'byline-test-guide');
        $base = rtrim((string) config('app.url'), '/');

        $response = $this->getPage('/byline-test-guide/');

        $response->assertOk();
        $response->assertSee('/author/test-writer/', false);
        $response->assertSee('By Test Writer');
        $response->assertSee('About the author');
        $response->assertSee('"@type":"Article"', false);
        $response->assertSee('"author":{"@type":"Person","name":"Test Writer"', false);
        $response->assertSee('"@id":"'.$base.'/author/test-writer/#person","url":"'.$base.'/author/test-writer/"', false);
    }

    public function test_post_cards_and_primary_navigation_link_to_author_profiles(): void
    {
        $author = $this->author();
        $this->createPost($author, 'Card Byline Guide', 'card-byline-guide');

        $this->getPage('/blog/')
            ->assertOk()
            ->assertSee('Card Byline Guide')
            ->assertSee('href="/author/test-writer/"', false)
            ->assertSee('Test Writer');

        $this->assertContains('/authors/', array_column(Navigation::topbar(), 'url'));
    }

    public function test_non_author_and_unknown_profiles_return_not_found(): void
    {
        User::factory()->create(['name' => 'Hidden Account', 'slug' => 'hidden-account', 'is_author' => false]);

        $this->getPage('/author/hidden-account/')->assertNotFound();
        $this->getPage('/author/does-not-exist/')->assertNotFound();
    }

    public function test_authors_sitemap_and_index_include_author_profiles(): void
    {
        $this->author();

        $this->get('/sitemap_index.xml')
            ->assertOk()
            ->assertSee('authors-sitemap.xml', false);

        $this->get('/authors-sitemap.xml')
            ->assertOk()
            ->assertSee('/authors/', false)
            ->assertSee('/author/test-writer/', false);
    }

    public function test_admin_can_create_an_author_profile_that_is_publicly_visible(): void
    {
        $admin = $this->admin();
        $avatar = Media::query()->create([
            'title' => 'Author Avatar',
            'file_path' => '2026/12/author-avatar.jpg',
            'width' => 400,
            'height' => 400,
        ]);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'New Writer',
            'email' => 'new-writer@example.com',
            'password' => 'secret-pass-1',
            'password_confirmation' => 'secret-pass-1',
            'is_admin' => '0',
            'is_author' => '1',
            'slug' => '',
            'job_title' => 'Food Writer',
            'bio' => 'Writes about Phuket food.',
            'about' => "First paragraph.\n\nSecond paragraph.",
            'location' => 'Phuket Town',
            'years_experience' => '5',
            'expertise' => 'Street food, Night markets',
            'languages' => 'English, Thai',
            'avatar_media_id' => (string) $avatar->id,
            'social_website' => 'https://example.com/new-writer',
            'social_instagram' => 'https://instagram.com/newwriter',
            'social_x' => '',
            'social_facebook' => '',
            'social_linkedin' => '',
            'social_youtube' => '',
        ])->assertRedirect(route('admin.users.index'));

        $user = User::query()->where('email', 'new-writer@example.com')->firstOrFail();

        $this->assertFalse($user->isAdmin());
        $this->assertTrue($user->is_author);
        $this->assertSame('new-writer', $user->slug);
        $this->assertSame('Food Writer', $user->job_title);
        $this->assertSame(['Street food', 'Night markets'], $user->expertise);
        $this->assertSame(['English', 'Thai'], $user->languages);
        $this->assertSame([
            'website' => 'https://example.com/new-writer',
            'instagram' => 'https://instagram.com/newwriter',
        ], $user->social_links);
        $this->assertSame($avatar->id, $user->avatar_media_id);

        $this->getPage('/author/new-writer/')
            ->assertOk()
            ->assertSee('New Writer')
            ->assertSee('Food Writer')
            ->assertSee('Street food')
            ->assertSee('Second paragraph.');
    }

    public function test_admin_can_edit_an_author_profile_and_update_its_slug(): void
    {
        $admin = $this->admin();
        $author = $this->author();

        $this->actingAs($admin)->get(route('admin.users.edit', $author->id))
            ->assertOk()
            ->assertSee('Public author profile');

        $this->put(route('admin.users.update', $author->id), [
            'name' => 'Renamed Writer',
            'email' => $author->email,
            'is_admin' => '0',
            'is_author' => '1',
            'slug' => 'renamed-writer',
            'job_title' => 'Senior Writer',
            'bio' => 'Updated bio.',
            'about' => '',
            'location' => 'Kata, Phuket',
            'years_experience' => '10',
            'expertise' => 'Beaches',
            'languages' => 'English',
            'avatar_media_id' => '',
            'social_linkedin' => 'https://linkedin.com/in/renamed',
        ])->assertRedirect(route('admin.users.edit', $author->id));

        $author->refresh();
        $this->assertSame('Renamed Writer', $author->name);
        $this->assertSame('renamed-writer', $author->slug);
        $this->assertSame('Senior Writer', $author->job_title);
        $this->assertNull($author->about);
        $this->assertSame(['linkedin' => 'https://linkedin.com/in/renamed'], $author->social_links);

        $this->getPage('/author/renamed-writer/')->assertOk()->assertSee('Senior Writer');
        $this->getPage('/author/test-writer/')->assertNotFound();
    }

    public function test_author_slug_must_be_unique_and_social_links_must_be_valid_urls(): void
    {
        $admin = $this->admin();
        $this->author();

        $this->actingAs($admin)
            ->from(route('admin.users.create'))
            ->post(route('admin.users.store'), [
                'name' => 'Duplicate Slug',
                'email' => 'dup@example.com',
                'password' => 'secret-pass-1',
                'password_confirmation' => 'secret-pass-1',
                'is_author' => '1',
                'slug' => 'test-writer',
                'social_website' => 'not-a-url',
            ])
            ->assertRedirect(route('admin.users.create'))
            ->assertSessionHasErrors(['slug', 'social_website']);

        $this->assertDatabaseMissing('users', ['email' => 'dup@example.com']);
    }

    public function test_admin_can_publish_their_own_author_profile(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.profile.update'), [
            'name' => 'Admin Writer',
            'email' => $admin->email,
            'is_author' => '1',
            'slug' => 'admin-writer',
            'job_title' => 'Editor',
            'bio' => 'Edits the site.',
            'about' => 'More about the editor.',
            'location' => 'Phuket',
            'years_experience' => '3',
            'expertise' => 'Editing, Phuket',
            'languages' => 'English',
            'avatar_media_id' => '',
            'social_x' => 'https://x.com/adminwriter',
        ])->assertRedirect(route('admin.profile.edit'));

        $admin->refresh();
        $this->assertTrue($admin->is_author);
        $this->assertSame('admin-writer', $admin->slug);
        $this->assertSame('Editor', $admin->job_title);
        $this->assertSame(['x' => 'https://x.com/adminwriter'], $admin->social_links);

        $this->getPage('/author/admin-writer/')
            ->assertOk()
            ->assertSee('Admin Writer')
            ->assertSee('Editor');
    }
}
