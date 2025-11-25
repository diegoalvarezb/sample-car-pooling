<?php

namespace Tests\Feature;

use App\Repositories\Contracts\CarRepositoryInterface;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\JourneyRepositoryInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PutCarsTest extends TestCase
{
    /**
     * The car repository instance.
     */
    private CarRepositoryInterface $cars;

    /**
     * The group repository instance.
     */
    private GroupRepositoryInterface $groups;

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

        $this->cars = app(CarRepositoryInterface::class);
        $this->groups = app(GroupRepositoryInterface::class);
        $this->journeys = app(JourneyRepositoryInterface::class);
    }

    /**
     * Test the put cars endpoint returns a successful response.
     */
    public function test_put_cars_endpoint_returns_a_successful_response(): void
    {
        $cars = [
            ['id' => 1, 'seats' => 4],
            ['id' => 2, 'seats' => 6],
            ['id' => 3, 'seats' => 2],
        ];

        $response = $this->withHeaders($this->jsonHeaders())->putJson('/cars', $cars);

        $response->assertOk();

        $availability = $this->cars->getAvailabilityMap();
        $this->assertCount(count($cars), $availability);
        $this->assertSame([2, 1, 3], array_keys($availability));
        $this->assertSame([6, 4, 2], array_values($availability));
    }

    /**
     * Test the put cars endpoint resets application state.
     */
    public function test_put_cars_endpoint_resets_application_state(): void
    {
        $car = ['id' => 90000001, 'seats' => 4];
        $group = ['id' => 90000005, 'people' => 2];

        $this->generateCars(0, [$car]);
        $this->generateGroups(0, [$group]);

        $this->journeys->save($group['id'], $car['id']);

        $response = $this->withHeaders($this->jsonHeaders())->putJson('/cars', [
            ['id' => 1, 'seats' => 3],
        ]);

        $response->assertOk();

        $this->assertSame([], $this->groups->getQueue());
        $this->assertNull($this->groups->getPeople($group['id']));
        $this->assertNull($this->journeys->getCar($group['id']));
    }

    /**
     * Test the put cars endpoint generates a sorted availability map.
     */
    public function test_put_cars_endpoint_generates_a_sorted_availability_map(): void
    {
        $cars = [
            ['id' => 1, 'seats' => 4],
            ['id' => 2, 'seats' => 5],
            ['id' => 3, 'seats' => 1],
            ['id' => 4, 'seats' => 3],
        ];

        $response = $this->withHeaders($this->jsonHeaders())->putJson('/cars', $cars);

        $response->assertOk();

        $availability = array_values($this->cars->getAvailabilityMap());
        $sorted = $availability;
        rsort($sorted);

        $this->assertSame($sorted, $availability);
    }

    /**
     * Test the put cars endpoint returns 400 when request is malformed.
     */
    public function test_put_cars_endpoint_returns_400_when_request_is_malformed(): void
    {
        $response = $this->withHeaders($this->jsonHeaders())->putJson('/cars', ['foo', 'bar']);

        $response->assertStatus(400);
    }

    /**
     * Test the put cars endpoint returns 400 when list has invalid structure.
     */
    #[DataProvider('wrongCarsStructureProvider')]
    public function test_put_cars_endpoint_returns_400_when_list_has_invalid_structure(array $cars): void
    {
        $response = $this->withHeaders($this->jsonHeaders())->putJson('/cars', $cars);

        $response->assertStatus(400);
    }

    /**
     * Test the put cars endpoint only allows JSON content type.
     */
    #[DataProvider('contentTypesProvider')]
    public function test_put_cars_endpoint_only_allows_json_content_type(string $contentType): void
    {
        $cars = [
            ['id' => 1, 'seats' => 4],
        ];

        if ($contentType === 'application/json') {
            $response = $this->withHeaders(['Accept' => 'application/json'])->putJson('/cars', $cars);
        } else {
            $response = $this->put('/cars', $cars, [
                'Accept' => 'application/json',
                'Content-Type' => $contentType,
            ]);
        }

        $expectedStatus = $contentType === 'application/json' ? 200 : 400;

        $response->assertStatus($expectedStatus);
    }
}
