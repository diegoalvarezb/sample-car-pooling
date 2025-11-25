<?php

namespace Tests\Feature;

use Tests\TestCase;

class GetStatusTest extends TestCase
{
    /**
     * Set up the test environment.
     */
    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * Test the get status endpoint returns a successful response.
     */
    public function test_get_status_endpoint_returns_a_successful_response(): void
    {
        $response = $this->get('/status', $this->jsonHeaders());

        $response->assertOk();
    }

    /**
     * Test the get status endpoint returns 503 when application is down.
     */
    public function test_get_status_endpoint_returns_503_when_application_is_down(): void
    {
        $this->artisan('down');

        try {
            $response = $this->get('/status', $this->jsonHeaders());
            $response->assertStatus(503);
        } finally {
            $this->artisan('up');
        }
    }
}
