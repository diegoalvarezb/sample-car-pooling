<?php

namespace Tests\Feature;

use App\Repositories\Contracts\CarRepositoryInterface;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\JourneyRepositoryInterface;
use App\Services\JourneyService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PostDropoffTest extends TestCase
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
     * Test the post dropoff endpoint removes group from waiting list when not travelled.
     */
    public function test_post_dropoff_endpoint_removes_group_from_waiting_list_when_not_travelled(): void
    {
        $group = ['id' => 90000005, 'people' => 2];

        $this->generateGroups(10, [$group]);

        $response = $this->post('/dropoff', ['ID' => $group['id']], $this->formHeaders());

        $response->assertOk();
        $this->assertNull($this->groups->get($group['id']));
        
        $waitingQueue = $this->groups->getWaitingQueue();
        $groupIds = array_map(fn($g) => $g->id, $waitingQueue);
        $this->assertNotContains($group['id'], $groupIds);
    }

    /**
     * Test the post dropoff endpoint updates car availability when travelled.
     */
    public function test_post_dropoff_endpoint_updates_car_availability_when_travelled(): void
    {
        $car = ['id' => 90000001, 'seats' => 4];
        $group = ['id' => 90000005, 'people' => 2];

        $this->generateCars(0, [$car]);
        $this->generateGroups(0, [$group], false);

        $groupModel = new \App\Domain\Group($group['id'], $group['people']);
        app(JourneyService::class)->request($groupModel);

        $this->assertSame(2, $this->cars->getAvailableSeats($car['id']));

        $response = $this->post('/dropoff', ['ID' => $group['id']], $this->formHeaders());

        $response->assertOk();
        $this->assertNull($this->journeys->get($group['id']));
        $this->assertSame(4, $this->cars->getAvailableSeats($car['id']));
    }

    /**
     * Test the post dropoff endpoint process queue when new seats are available.
     */
    public function test_post_dropoff_endpoint_process_queue_when_new_seats_are_available(): void
    {
        $this->generateCars(0, [
            ['id' => 1, 'seats' => 3],
            ['id' => 2, 'seats' => 2],
            ['id' => 3, 'seats' => 5],
        ]);

        $this->generateGroups(0, [
            ['id' => 1, 'people' => 5],
            ['id' => 2, 'people' => 2],
            ['id' => 3, 'people' => 3],
            ['id' => 4, 'people' => 5],
            ['id' => 5, 'people' => 1],
            ['id' => 6, 'people' => 1],
            ['id' => 7, 'people' => 1],
            ['id' => 8, 'people' => 3],
        ]);

        $journeyService = app(JourneyService::class);
        $journeyService->request(new \App\Domain\Group(1, 5));
        $journeyService->request(new \App\Domain\Group(2, 2));
        $journeyService->request(new \App\Domain\Group(3, 3));

        $response = $this->post('/dropoff', ['ID' => 3], $this->formHeaders());

        $response->assertOk();

        $this->assertNull($this->journeys->get(3));
        $this->assertNotNull($this->journeys->get(5));
        $this->assertNotNull($this->journeys->get(6));
        $this->assertNotNull($this->journeys->get(7));
    }

    /**
     * Test the post dropoff endpoint returns 404 when group is not found.
     */
    public function test_post_dropoff_endpoint_returns_404_when_group_is_not_found(): void
    {
        $this->generateCars(5);
        $this->generateGroups(5);

        $response = $this->post('/dropoff', ['ID' => 999], $this->formHeaders());

        $response->assertStatus(404);
    }

    /**
     * Test the post dropoff endpoint returns 400 when request is malformed.
     */
    public function test_post_dropoff_endpoint_returns_400_when_request_is_malformed(): void
    {
        $response = $this->post('/dropoff', ['IDD' => 1], $this->formHeaders());

        $response->assertStatus(400);
    }

    /**
     * Test the post dropoff endpoint only allows form urlencoded content type.
     */
    #[DataProvider('contentTypesProvider')]
    public function test_post_dropoff_endpoint_only_allows_form_urlencoded_content_type(string $contentType): void
    {
        $response = $this->post('/dropoff', ['ID' => 1], [
            'Accept' => 'application/json',
            'Content-Type' => $contentType,
        ]);

        $expectedStatus = $contentType === 'application/x-www-form-urlencoded' ? 404 : 400;
        $response->assertStatus($expectedStatus);
    }
}
