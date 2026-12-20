<?php

namespace Database\Factories;

use App\Models\Content;
use App\Models\Favorite;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Favorite>
 */
class FavoriteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
        ];
    }

    public function forContent(Content $content): static
    {
        return $this->state(fn (): array => ['content_id' => $content->id]);
    }
}
