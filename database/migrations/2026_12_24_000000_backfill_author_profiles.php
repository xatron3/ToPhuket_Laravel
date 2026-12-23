<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fills in the public writer profiles for the ToPhuket authors.
 *
 * The author profile columns were added after the content import the live site
 * was set up from, so the writer details only exist where AuthorProfileSeeder
 * has run (the dev site). The same profile copy is applied here as a migration
 * so a deployment updates the database through `php artisan migrate --force`.
 *
 * Only blank fields are filled and the public author flag is switched on, so
 * edits made in the admin area are kept. The profiles belong to the accounts
 * by slug, or by email when the account has no profile slug yet.
 */
return new class extends Migration
{
    /**
     * Mirrors AuthorProfileSeeder::PROFILES.
     *
     * @var array<int, array{slug: string, email: string, profile: array<string, mixed>}>
     */
    private array $authors = [
        [
            'slug' => 'kevin-helgsten',
            'email' => 'xatron3@gmail.com',
            'profile' => [
                'job_title' => 'Founder & Editor',
                'location' => 'Phuket, Thailand',
                'expertise' => ['Phuket travel', 'Island hopping', 'Thai food', 'Nightlife'],
                'languages' => ['English'],
            ],
        ],
        [
            'slug' => 'linda',
            'email' => 'Linda@noreply.com',
            'profile' => [
                'job_title' => 'Travel Writer & Southeast Asia Specialist',
                'location' => 'Phuket, Thailand',
                'years_experience' => 12,
                'expertise' => ['Phuket travel', 'Southeast Asia', 'Thai culture', 'Beaches'],
                'languages' => ['English'],
            ],
        ],
    ];

    public function up(): void
    {
        foreach ($this->authors as $author) {
            $user = DB::table('users')
                ->where(function ($query) use ($author): void {
                    $query->where('slug', $author['slug'])->orWhere('email', $author['email']);
                })
                ->first();

            if (! $user) {
                continue;
            }

            $changes = [];

            if (! (bool) $user->is_author) {
                $changes['is_author'] = true;
            }

            if (trim((string) $user->slug) === '' && $this->slugIsFree($author['slug'], (int) $user->id)) {
                $changes['slug'] = $author['slug'];
            }

            foreach ($author['profile'] as $field => $value) {
                if (! $this->isBlank($user->{$field} ?? null)) {
                    continue;
                }

                $changes[$field] = is_array($value) ? json_encode($value) : $value;
            }

            if ($changes === []) {
                continue;
            }

            $changes['updated_at'] = now();

            DB::table('users')->where('id', $user->id)->update($changes);
        }
    }

    /**
     * The profile copy is the same data a fresh install seeds, so a rollback
     * leaves it in place instead of wiping the authors' profiles.
     */
    public function down(): void
    {
        //
    }

    private function slugIsFree(string $slug, int $ignoreId): bool
    {
        return ! DB::table('users')
            ->where('slug', $slug)
            ->where('id', '!=', $ignoreId)
            ->exists();
    }

    private function isBlank(mixed $value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }
};
