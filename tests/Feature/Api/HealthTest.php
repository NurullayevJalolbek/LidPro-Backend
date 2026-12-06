<?php

namespace Tests\Feature\Api;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_probe_is_public_empty_and_not_cacheable(): void
    {
        $response = $this->getJson('/api/v1/health')->assertNoContent();

        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function test_health_probe_does_not_accept_writes(): void
    {
        $this->postJson('/api/v1/health')->assertMethodNotAllowed();
    }
}
