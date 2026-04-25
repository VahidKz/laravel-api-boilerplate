<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        Role::query()->upsert([
            ['name' => 'admin', 'description' => 'Full platform access, including destructive actions and user administration.'],
            ['name' => 'editor', 'description' => 'Can create and manage owned content, with access to editorial workflows.'],
            ['name' => 'viewer', 'description' => 'Read-only access to published content and authenticated endpoints.'],
        ], ['name'], ['description']);
    }
}

