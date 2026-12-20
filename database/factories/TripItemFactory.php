<?php

namespace Database\Factories;

use App\Models\Content;
use App\Models\Trip;
use App\Models\TripItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TripItem>
 */
class TripItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'trip_id' => Trip::factory(),
            'day_number' => 1,
            'slot' => 'evening',
            'position' => 0,
            'title' => fake()->sentence(3),
            'type' => 'restaurant',
            'url_path' => '/sample-stop/',
            'reason' => 'A popular pick',
        ];
    }

    public function forContent(Content $content): static
    {
        return $this->state(fn (): array => [
            'content_id' => $content->id,
            'title' => $content->title,
            'type' => $content->type,
            'url_path' => $content->urlPath(),
        ]);
    }
}
