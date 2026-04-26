<?php

namespace Tests\Feature\Health;

use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    public function test_health_endpoint_returns_success_payload(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'ok')
            ->assertJsonPath('message', 'API health check passed.')
            ->assertJsonStructure([
                'success',
                'data' => ['status', 'service', 'timestamp'],
                'message',
                'errors',
            ]);
    }
}
