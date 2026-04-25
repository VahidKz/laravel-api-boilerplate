<?php

namespace Tests\Concerns;

use App\Models\Post;
use App\Models\Role;
use App\Models\User;

trait BuildsApiUsers
{
    protected function seedCoreRoles(): void
    {
        Role::query()->firstOrCreate(
            ['name' => 'admin'],
            ['description' => 'Full platform access, including destructive actions and user administration.']
        );

        Role::query()->firstOrCreate(
            ['name' => 'editor'],
            ['description' => 'Can create and manage owned content, with access to editorial workflows.']
        );

        Role::query()->firstOrCreate(
            ['name' => 'viewer'],
            ['description' => 'Read-only access to published content and authenticated endpoints.']
        );
    }

    protected function createUserWithRole(string $roleName, array $attributes = []): User
    {
        $this->seedCoreRoles();

        $user = User::factory()->create(array_merge([
            'password' => 'SecurePass123!',
        ], $attributes));

        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->roles()->sync([$role->id]);

        return $user->load('roles');
    }

    protected function apiHeadersFor(User $user): array
    {
        $token = auth('api')->login($user);

        return [
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ];
    }

    protected function createPost(User $author, string $status = Post::STATUS_DRAFT, array $attributes = []): Post
    {
        return Post::factory()->create(array_merge([
            'author_id' => $author->id,
            'status' => $status,
        ], $attributes));
    }
}

