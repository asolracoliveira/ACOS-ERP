<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    public function test_up_endpoint_returns_ok_without_authentication(): void
    {
        $this->get('/up')->assertOk();
    }
}
