<?php

namespace Tests\Feature;

use App\Repositories\Contracts\CarRepositoryInterface;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\JourneyRepositoryInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PostJourneyTest extends TestCase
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
     * Test the post journey endpoint returns a successful response.
     */
    public function test_post_journey_endpoint_returns_a_successful_response(): void
    {
        $group = ['id' => 1, 'people' => 4];

        $response = $this->withHeaders($this->jsonHeaders())->postJson('/journey', $group);

        $response->assertOk();
        
        $savedGroup = $this->groups->get($group['id']);
        $this->assertNotNull($savedGroup);
        $this->assertSame($group['people'], $savedGroup->people);
        
        $waitingQueue = $this->groups->getWaitingQueue();
        $groupInQueue = array_filter($waitingQueue, fn($g) => $g->id === $group['id']);
        $this->assertNotEmpty($groupInQueue);
    }

    /**
     * Test the post journey endpoint generates data correctly.
     */
    public function test_post_journey_endpoint_generates_data_correctly(): void
    {
        $this->generateGroups(0, [
            ['id' => 1, 'people' => 4],
            ['id' => 2, 'people' => 4],
            ['id' => 3, 'people' => 4],
            ['id' => 4, 'people' => 2],
        ]);

        $group = ['id' => 5, 'people' => 5];

        $response = $this->withHeaders($this->jsonHeaders())->postJson('/journey', $group);

        $response->assertOk();

        $queue = $this->groups->getWaitingQueue();

        $this->assertCount(5, $queue);

        $peopleCounts = array_map(fn($g) => $g->people, $queue);
        $counter = array_count_values($peopleCounts);

        $this->assertSame(1, $counter[5] ?? 0);
        $this->assertSame(3, $counter[4] ?? 0);
        $this->assertSame(1, $counter[2] ?? 0);
    }

    /**
     * Test the post journey endpoint assigns exact match when available.
     */
    public function test_post_journey_endpoint_assigns_exact_match_when_available(): void
    {
        $this->generateCars(0, [
            ['id' => 1, 'seats' => 2],
            ['id' => 2, 'seats' => 3],
            ['id' => 3, 'seats' => 4],
            ['id' => 4, 'seats' => 5],
        ]);

        $group = ['id' => 1, 'people' => 4];

        $response = $this->withHeaders($this->jsonHeaders())->postJson('/journey', $group);

        $response->assertOk();
        
        $journey = $this->journeys->get($group['id']);
        $this->assertNotNull($journey);
        $this->assertSame(3, $journey->carId);
        $this->assertSame(0, $this->cars->getAvailableSeats(3));
    }

    /**
     * Test the post journey endpoint assigns next largest car.
     */
    public function test_post_journey_endpoint_assigns_next_largest_car(): void
    {
        $this->generateCars(0, [
            ['id' => 1, 'seats' => 2],
            ['id' => 2, 'seats' => 3],
            ['id' => 3, 'seats' => 5],
        ]);

        $group = ['id' => 1, 'people' => 4];

        $response = $this->withHeaders($this->jsonHeaders())->postJson('/journey', $group);

        $response->assertOk();
        
        $journey = $this->journeys->get($group['id']);
        $this->assertNotNull($journey);
        $this->assertSame(3, $journey->carId);
    }

    /**
     * Test the post journey endpoint adds to waiting list when no car available.
     */
    public function test_post_journey_endpoint_adds_to_waiting_list_when_no_car_available(): void
    {
        $this->generateCars(0, [
            ['id' => 1, 'seats' => 2],
            ['id' => 2, 'seats' => 3],
        ]);

        $group = ['id' => 1, 'people' => 5];

        $response = $this->withHeaders($this->jsonHeaders())->postJson('/journey', $group);

        $response->assertOk();
        $this->assertNull($this->journeys->get($group['id']));
        
        $waitingQueue = $this->groups->getWaitingQueue();
        $groupInQueue = array_filter($waitingQueue, fn($g) => $g->id === $group['id']);
        $this->assertNotEmpty($groupInQueue);
        $this->assertSame($group['people'], reset($groupInQueue)->people);
    }

    /**
     * Test the post journey endpoint returns 400 when request is malformed.
     */
    public function test_post_journey_endpoint_returns_400_when_request_is_malformed(): void
    {
        $response = $this->withHeaders($this->jsonHeaders())->postJson('/journey', ['foo' => 'bar']);

        $response->assertStatus(400);
    }

    /**
     * Test the post journey endpoint returns 400 when payload structure is invalid.
     */
    #[DataProvider('wrongGroupStructureProvider')]
    public function test_post_journey_endpoint_returns_400_when_payload_structure_is_invalid(array $group): void
    {
        $response = $this->withHeaders($this->jsonHeaders())->postJson('/journey', $group);

        $response->assertStatus(400);
    }

    /**
     * Test the post journey endpoint only allows json content type.
     */
    #[DataProvider('contentTypesProvider')]
    public function test_post_journey_endpoint_only_allows_json_content_type(string $contentType): void
    {
        $group = ['id' => 1, 'people' => 4];

        if ($contentType === 'application/json') {
            $response = $this->withHeaders(['Accept' => 'application/json'])->postJson('/journey', $group);
        } else {
            $response = $this->post('/journey', $group, [
                'Accept' => 'application/json',
                'Content-Type' => $contentType,
            ]);
        }

        $expectedStatus = $contentType === 'application/json' ? 200 : 400;
        $response->assertStatus($expectedStatus);
    }
}
