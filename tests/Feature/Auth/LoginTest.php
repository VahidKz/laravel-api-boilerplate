<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsApiUsers;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use BuildsApiUsers;
    use RefreshDatabase;

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = $this->createUserWithRole('viewer', [
            'email' => 'login@example.com',
            'password' => 'SecurePass123!',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'SecurePass123!',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'user',
                    'authorization' => ['token_type', 'access_token', 'expires_in', 'refresh_ttl'],
                ],
                'message',
                'errors',
            ]);
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        $user = $this->createUserWithRole('viewer', ['email' => 'invalid@example.com']);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'WrongPass123!',
        ]);

        $response
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    }

    public function test_login_requires_email_and_password(): void
    {
        $response = $this->postJson('/api/v1/auth/login', []);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_login_returns_user_roles(): void
    {
        $user = $this->createUserWithRole('editor', [
            'email' => 'editor-login@example.com',
            'password' => 'SecurePass123!',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'SecurePass123!',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.user.roles.0', 'editor');
    }
}

