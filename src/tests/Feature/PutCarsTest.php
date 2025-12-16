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

        // Verify cars are stored correctly
        $this->assertNotNull($this->cars->get(1));
        $this->assertNotNull($this->cars->get(2));
        $this->assertNotNull($this->cars->get(3));
        $this->assertSame(4, $this->cars->get(1)->seats);
        $this->assertSame(6, $this->cars->get(2)->seats);
        $this->assertSame(2, $this->cars->get(3)->seats);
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

        $journey = new \App\Domain\Journey($group['id'], $car['id']);
        $this->journeys->save($journey);

        $response = $this->withHeaders($this->jsonHeaders())->putJson('/cars', [
            ['id' => 1, 'seats' => 3],
        ]);

        $response->assertOk();

        $this->assertSame([], $this->groups->getWaitingQueue());
        $this->assertNull($this->groups->get($group['id']));
        $this->assertNull($this->journeys->get($group['id']));
    }

    /**
     * Test the put cars endpoint stores cars correctly and makes them searchable.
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

        // Verify cars are searchable by checking we can find appropriate cars
        $this->assertNotNull($this->cars->findAvailableCar(1));
        $this->assertNotNull($this->cars->findAvailableCar(3));
        $this->assertNotNull($this->cars->findAvailableCar(4));
        $this->assertNotNull($this->cars->findAvailableCar(5));
        $this->assertNull($this->cars->findAvailableCar(6));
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
