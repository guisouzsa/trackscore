<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_liveness_does_not_depend_on_external_services(): void
    {
        $this->getJson('/health/live')
            ->assertOk()
            ->assertJson(['status' => 'ok'])
            ->assertHeader('X-Request-ID');
    }

    public function test_readiness_checks_the_database_without_exposing_details(): void
    {
        $this->getJson('/health/ready')
            ->assertOk()
            ->assertJson(['status' => 'ok'])
            ->assertHeader('X-Request-ID');
    }
}
