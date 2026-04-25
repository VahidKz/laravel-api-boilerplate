<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::query()->where('name', 'admin')->firstOrFail();
        $editorRole = Role::query()->where('name', 'editor')->firstOrFail();
        $viewerRole = Role::query()->where('name', 'viewer')->firstOrFail();

        $admin = User::factory()->create([
            'name' => 'Olivia Grant',
            'email' => 'admin@example.com',
            'password' => 'SecurePass123!',
        ]);
        $admin->roles()->sync([$adminRole->id]);

        $leadEditor = User::factory()->create([
            'name' => 'Marcus Hale',
            'email' => 'editor@example.com',
            'password' => 'SecurePass123!',
        ]);
        $leadEditor->roles()->sync([$editorRole->id]);

        $viewer = User::factory()->create([
            'name' => 'Ava Chen',
            'email' => 'viewer@example.com',
            'password' => 'SecurePass123!',
        ]);
        $viewer->roles()->sync([$viewerRole->id]);

        User::factory()->count(4)->create()->each(
            fn (User $user) => $user->roles()->sync([$editorRole->id])
        );

        User::factory()->count(8)->create()->each(
            fn (User $user) => $user->roles()->sync([$viewerRole->id])
        );
    }
}

