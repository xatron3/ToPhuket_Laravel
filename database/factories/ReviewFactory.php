<?php

namespace Database\Factories;

use App\Models\Content;
use App\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'source' => Review::SOURCE_SITE,
            'rating' => fake()->numberBetween(3, 5),
            'title' => fake()->sentence(4),
            'body' => fake()->paragraph(),
            'status' => Review::STATUS_APPROVED,
            'reviewed_at' => now(),
        ];
    }

    public function forContent(Content $content): static
    {
        return $this->state(fn (): array => ['content_id' => $content->id]);
    }

    public function pending(): static
    {
        return $this->state(fn (): array => ['status' => Review::STATUS_PENDING]);
    }
}
