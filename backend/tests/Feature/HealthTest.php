<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_endpoint_is_preserved(): void
    {
        $this->getJson('/api/health')->assertOk()->assertExactJson([
            'status' => 'ok',
            'message' => 'CSC backend is running',
        ]);
    }

    public function test_unknown_api_route_returns_generic_json_404(): void
    {
        $this->getJson('/api/does-not-exist')->assertNotFound()->assertExactJson(['message' => 'Resource not found.']);
    }
}
