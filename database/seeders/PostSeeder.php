<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    public function run(): void
    {
        $authors = User::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['admin', 'editor']))
            ->get();

        $statuses = [
            Post::STATUS_PUBLISHED,
            Post::STATUS_PUBLISHED,
            Post::STATUS_PUBLISHED,
            Post::STATUS_DRAFT,
            Post::STATUS_ARCHIVED,
        ];

        $authors->each(function (User $author) use ($statuses) {
            Post::factory()
                ->count(8)
                ->state(fn () => [
                    'author_id' => $author->id,
                    'status' => fake()->randomElement($statuses),
                ])
                ->create();
        });
    }
}

