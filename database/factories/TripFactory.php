<?php

namespace Database\Factories;

use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Trip>
 */
class TripFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'share_token' => Str::random(40),
            'title' => fake()->sentence(3),
            'days' => 3,
            'party' => 'couple',
            'pace' => 'balanced',
            'budget' => 'mid',
            'interests' => ['beaches', 'food'],
            'base_city_slug' => 'patong',
        ];
    }
}
