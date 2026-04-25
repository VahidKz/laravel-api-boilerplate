<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsApiUsers;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use BuildsApiUsers;
    use RefreshDatabase;

    public function test_user_can_register_and_receives_viewer_role(): void
    {
        $this->seedCoreRoles();

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Vahid Keshavarz',
            'email' => 'vahid@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'vahid@example.com')
            ->assertJsonPath('data.user.roles.0', 'viewer');

        $this->assertDatabaseHas('users', ['email' => 'vahid@example.com']);
    }

    public function test_register_requires_required_fields(): void
    {
        $response = $this->postJson('/api/v1/auth/register', []);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_register_rejects_duplicate_email_addresses(): void
    {
        $this->seedCoreRoles();
        $this->createUserWithRole('viewer', ['email' => 'existing@example.com']);

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Duplicate User',
            'email' => 'existing@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_register_requires_a_confirmed_complex_password(): void
    {
        $this->seedCoreRoles();

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Weak Password User',
            'email' => 'weak@example.com',
            'password' => 'password',
            'password_confirmation' => 'different-password',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }
}

