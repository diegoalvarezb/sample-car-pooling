<?php

namespace Tests\Feature;

use App\Repositories\Contracts\JourneyRepositoryInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PostLocateTest extends TestCase
{
    /**
     * The journey repository instance.
     */
    private JourneyRepositoryInterface $journeys;

    /**
     * Set up the test environment.
     */

    protected function setUp(): void
    {
        parent::setUp();

        $this->journeys = app(JourneyRepositoryInterface::class);
    }

    /**
     * Test the post locate endpoint returns a successful response.
     */
    public function test_post_locate_endpoint_returns_a_successful_response(): void
    {
        $car = ['id' => 90000001, 'seats' => 4];
        $group = ['id' => 90000005, 'people' => 2];

        $this->generateCars(0, [$car]);
        $this->generateGroups(0, [$group]);

        $journey = new \App\Domain\Journey($group['id'], $car['id']);
        $this->journeys->save($journey);

        $response = $this->post('/locate', ['ID' => $group['id']], $this->formHeaders());

        $response->assertStatus(200)->assertJson($car, true);
    }

    /**
     * Test the post locate endpoint returns 204 when group is waiting.
     */
    public function test_post_locate_endpoint_returns_204_when_group_is_waiting(): void
    {
        $group = ['id' => 90000005, 'people' => 2];

        $this->generateCars(0);
        $this->generateGroups(0, [$group]);

        $response = $this->post('/locate', ['ID' => $group['id']], $this->formHeaders());

        $response->assertNoContent();
    }

    /**
     * Test the post locate endpoint returns 404 when group is not found.
     */
    public function test_post_locate_endpoint_returns_404_when_group_is_not_found(): void
    {
        $this->generateCars(5);
        $this->generateGroups(5);

        $response = $this->post('/locate', ['ID' => 999], $this->formHeaders());

        $response->assertStatus(404);
    }

    /**
     * Test the post locate endpoint returns 400 when request is malformed.
     */
    public function test_post_locate_endpoint_returns_400_when_request_is_malformed(): void
    {
        $response = $this->post('/locate', ['IDD' => 1], $this->formHeaders());

        $response->assertStatus(400);
    }

    /**
     * Test the post locate endpoint only allows form urlencoded content type.
     */
    #[DataProvider('contentTypesProvider')]
    public function test_post_locate_endpoint_only_allows_form_urlencoded_content_type(string $contentType): void
    {
        $response = $this->post('/locate', ['ID' => 1], [
            'Accept' => 'application/json',
            'Content-Type' => $contentType,
        ]);

        $expectedStatus = $contentType === 'application/x-www-form-urlencoded' ? 404 : 400;
        $response->assertStatus($expectedStatus);
    }

    /**
     * Test the post locate endpoint only allows json accept header.
     */
    #[DataProvider('contentTypesProvider')]
    public function test_post_locate_endpoint_only_allows_json_accept_header(string $accept): void
    {
        $car = ['id' => 1, 'seats' => 4];
        $group = ['id' => 1, 'people' => 2];

        $this->generateCars(0, [$car]);
        $this->generateGroups(0, [$group]);
        
        $journey = new \App\Domain\Journey($group['id'], $car['id']);
        $this->journeys->save($journey);

        $response = $this->post('/locate', ['ID' => $group['id']], [
            'Accept' => $accept,
            'Content-Type' => 'application/x-www-form-urlencoded',
        ]);

        $expectedStatus = $accept === 'application/json' ? 200 : 400;
        $response->assertStatus($expectedStatus);
    }
}
