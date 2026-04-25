<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PostFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => ucfirst(fake()->unique()->words(fake()->numberBetween(4, 8), true)),
            'body' => collect(fake()->paragraphs(fake()->numberBetween(3, 6)))
                ->implode("\n\n"),
            'status' => fake()->randomElement(Post::STATUSES),
            'author_id' => User::factory(),
        ];
    }
}

