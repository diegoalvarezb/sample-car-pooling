<?php

namespace Tests;

use App\Repositories\Contracts\CarRepositoryInterface;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\JourneyRepositoryInterface;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Set up the test environment.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->flushRepositories();
    }

    /**
     * Reset in-memory repositories between tests to avoid state leaks.
     */
    protected function flushRepositories(): void
    {
        app(CarRepositoryInterface::class)->flush();
        app(GroupRepositoryInterface::class)->flush();
        app(JourneyRepositoryInterface::class)->flush();
    }

    /**
     * Default headers for JSON requests.
     */
    protected function jsonHeaders(array $headers = []): array
    {
        return array_merge([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ], $headers);
    }

    /**
     * Default headers for form requests.
     */
    protected function formHeaders(array $headers = []): array
    {
        return array_merge([
            'Accept' => 'application/json',
            'Content-Type' => 'application/x-www-form-urlencoded',
        ], $headers);
    }

    /**
     * Generate random cars for testing purposes.
     *
     * @param  array<int, array{id:int, seats:int}>  $additionalCars
     */
    protected function generateCars(int $count = 10, array $additionalCars = []): void
    {
        $carsData = $additionalCars;

        for ($i = 1; $i <= $count; $i++) {
            $carsData[] = [
                'id' => $i,
                'seats' => fake()->numberBetween(1, 6),
            ];
        }

        // Convert to domain models
        $cars = array_map(
            fn($carData) => \App\Domain\Car::create($carData['id'], $carData['seats']),
            $carsData
        );

        app(CarRepositoryInterface::class)->replace($cars);
    }

    /**
     * Generate random groups for testing purposes.
     *
     * @param  array<int, array{id:int, people:int}>  $additionalGroups
     */
    protected function generateGroups(int $count = 10, array $additionalGroups = [], bool $enqueue = true): void
    {
        $groupRepository = app(GroupRepositoryInterface::class);

        foreach ($additionalGroups as $groupData) {
            $group = new \App\Domain\Group($groupData['id'], $groupData['people']);
            $groupRepository->save($group);

            if ($enqueue) {
                $groupRepository->addToWaitingQueue($group);
            }
        }

        for ($i = 1; $i <= $count; $i++) {
            $people = fake()->numberBetween(1, 6);
            $group = new \App\Domain\Group($i, $people);

            $groupRepository->save($group);

            if ($enqueue) {
                $groupRepository->addToWaitingQueue($group);
            }
        }
    }

    /**
     * List of content types to test.
     */
    public static function contentTypesProvider(): array
    {
        return [
            'application/json' => ['application/json'],
            'application/x-www-form-urlencoded' => ['application/x-www-form-urlencoded'],
            'text/csv' => ['text/csv'],
            'text/html' => ['text/html'],
            'text/plain' => ['text/plain'],
            'application/xml' => ['application/xml'],
        ];
    }

    /**
     * List of invalid cars structure.
     */
    public static function wrongCarsStructureProvider(): array
    {
        return [
            'missing property'  => [[['id' => 1, 'seats' => 4], ['id' => 2]]],
            'invalid property'  => [[['id' => 1, 'seats' => 4], ['id' => 2, 'seats' => 4, 'length' => 5]]],
            'empty'             => [[['id' => 1, 'seats' => 4], []]],
            'id non numeric'    => [[['id' => '1', 'seats' => 4], ['id' => 2, 'seats' => 5]]],
            'seats non numeric' => [[['id' => 1, 'seats' => '4'], ['id' => 2, 'seats' => 5]]],
            'negative seats'    => [[['id' => 1, 'seats' => 4], ['id' => 2, 'seats' => -1]]],
            'too many seats'    => [[['id' => 1, 'seats' => 4], ['id' => 2, 'seats' => 7]]],
            'without keys'      => [[[1, 4], ['id', 'seats']]],
        ];
    }

    /**
     * List of invalid group structure.
     */
    public static function wrongGroupStructureProvider(): array
    {
        return [
            'missing property'   => [['id' => 2]],
            'invalid property'   => [['id' => 2, 'people' => 4, 'length' => 5]],
            'empty'              => [[]],
            'id non numeric'     => [['id' => '1', 'people' => 4]],
            'people non numeric' => [['id' => 1, 'people' => '4']],
            'negative people'    => [['id' => 1, 'people' => 7]],
            'too many people'    => [['id' => 1, 'people' => -1]],
            'without keys'       => [[1, 4]],
        ];
    }
}
