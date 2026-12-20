<?php

namespace Database\Factories;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SocialAccount>
 */
class SocialAccountFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'provider' => SocialAccount::PROVIDER_GOOGLE,
            'provider_id' => fake()->unique()->numerify('##########'),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'avatar_url' => fake()->imageUrl(),
        ];
    }
}
