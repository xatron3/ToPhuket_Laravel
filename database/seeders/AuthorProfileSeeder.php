<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Fills in the public writer profiles for the existing ToPhuket authors.
 * Only blank fields are filled, so edits made in the admin area are kept.
 */
class AuthorProfileSeeder extends Seeder
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private const PROFILES = [
        'kevin-helgsten' => [
            'job_title' => 'Founder & Editor',
            'location' => 'Phuket, Thailand',
            'expertise' => ['Phuket travel', 'Island hopping', 'Thai food', 'Nightlife'],
            'languages' => ['English'],
        ],
        'linda' => [
            'job_title' => 'Travel Writer & Southeast Asia Specialist',
            'location' => 'Phuket, Thailand',
            'years_experience' => 12,
            'expertise' => ['Phuket travel', 'Southeast Asia', 'Thai culture', 'Beaches'],
            'languages' => ['English'],
        ],
    ];

    public function run(): void
    {
        foreach (self::PROFILES as $slug => $profile) {
            $user = User::query()->where('slug', $slug)->first();

            if (! $user) {
                continue;
            }

            $user->forceFill(['is_author' => true]);

            foreach ($profile as $field => $value) {
                if (blank($user->{$field})) {
                    $user->{$field} = $value;
                }
            }

            $user->save();

            $this->command?->info("Author profile ready: {$user->name}");
        }
    }
}
