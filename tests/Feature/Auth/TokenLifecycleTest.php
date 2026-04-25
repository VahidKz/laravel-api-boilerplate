<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsApiUsers;
use Tests\TestCase;

class TokenLifecycleTest extends TestCase
{
    use BuildsApiUsers;
    use RefreshDatabase;

    public function test_me_returns_authenticated_user_details(): void
    {
        $user = $this->createUserWithRole('viewer');

        $response = $this->withHeaders($this->apiHeadersFor($user))
            ->getJson('/api/v1/auth/me');

        $response
            ->assertOk()
            ->assertJsonPath('data.user.email', $user->email);
    }

    public function test_refresh_returns_a_new_token_payload(): void
    {
        $user = $this->createUserWithRole('editor');

        $response = $this->withHeaders($this->apiHeadersFor($user))
            ->postJson('/api/v1/auth/refresh');

        $response
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'authorization' => ['access_token', 'token_type', 'expires_in', 'refresh_ttl'],
                ],
            ]);
    }

    public function test_logout_invalidates_the_current_token(): void
    {
        $user = $this->createUserWithRole('viewer');
        $headers = $this->apiHeadersFor($user);

        $this->withHeaders($headers)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->withHeaders($headers)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_login_endpoint_is_rate_limited(): void
    {
        $this->createUserWithRole('viewer', [
            'email' => 'throttle@example.com',
            'password' => 'SecurePass123!',
        ]);

        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'throttle@example.com',
                'password' => 'WrongPass123!',
            ]);
        }

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'throttle@example.com',
            'password' => 'WrongPass123!',
        ]);

        $response->assertStatus(429);
    }
}

