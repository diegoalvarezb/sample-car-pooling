<?php

namespace Tests\Unit;

use App\Domain\Car;
use App\Repositories\Contracts\CarRepositoryInterface;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\JourneyRepositoryInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CarAssignationAlgorithmTest extends TestCase
{
    private CarRepositoryInterface $carRepository;
    private GroupRepositoryInterface $groupRepository;
    private JourneyRepositoryInterface $journeyRepository;

    /**
     * Set up the test environment.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->carRepository = app(CarRepositoryInterface::class);
        $this->groupRepository = app(GroupRepositoryInterface::class);
        $this->journeyRepository = app(JourneyRepositoryInterface::class);
    }

    #[DataProvider('carTestCasesProvider')]
    public function test_car_assignation_algorithm_works_as_expected(array $cars, int $seats, ?int $expected): void
    {
        $this->loadCars($cars);

        $car = $this->carRepository->findAvailableCar($seats);

        $this->assertSame($expected, $car?->id);
    }

    #[DataProvider('carAvailabilityTestCasesProvider')]
    public function test_car_assignation_algorithm_takes_into_account_current_availability(
        array $cars,
        array $journeys,
        int $seats,
        ?int $expected,
    ): void {
        $this->loadCars($cars);

        foreach ($journeys as $journey) {
            $currentAvailable = $this->carRepository->getAvailableSeats($journey['car']);
            $newAvailable = $currentAvailable - $journey['seats'];
            $this->carRepository->updateAvailableSeats($journey['car'], $newAvailable);
        }

        $car = $this->carRepository->findAvailableCar($seats);

        $this->assertSame($expected, $car?->id);
    }

    /**
     * Load cars into the repository.
     */
    private function loadCars(array $cars): void
    {
        $this->carRepository->flush();
        $this->groupRepository->flush();
        $this->journeyRepository->flush();

        $carModels = array_map(
            fn(array $carData) => Car::create($carData['id'], $carData['seats']),
            $cars
        );

        $this->carRepository->replace($carModels);
    }

    /**
     * Provider for the car test cases.
     */
    public static function carTestCasesProvider(): array
    {
        return [
            [
                [
                    ['id' => 1, 'seats' => 1],
                    ['id' => 2, 'seats' => 2],
                    ['id' => 3, 'seats' => 4],
                ],
                4,
                3,
            ],
            [
                [
                    ['id' => 1, 'seats' => 1],
                    ['id' => 2, 'seats' => 2],
                    ['id' => 3, 'seats' => 4],
                    ['id' => 4, 'seats' => 3],
                    ['id' => 5, 'seats' => 3],
                ],
                4,
                3,
            ],
            [
                [
                    ['id' => 1, 'seats' => 1],
                    ['id' => 2, 'seats' => 2],
                    ['id' => 3, 'seats' => 4],
                ],
                2,
                2,
            ],
            [
                [
                    ['id' => 1, 'seats' => 1],
                    ['id' => 2, 'seats' => 2],
                    ['id' => 3, 'seats' => 4],
                ],
                3,
                3,
            ],
            [
                [
                    ['id' => 1, 'seats' => 1],
                    ['id' => 2, 'seats' => 2],
                    ['id' => 3, 'seats' => 4],
                ],
                5,
                null,
            ],
            [
                [],
                1,
                null,
            ],
            [
                [
                    ['id' => 1, 'seats' => 1],
                    ['id' => 2, 'seats' => 1],
                    ['id' => 3, 'seats' => 1],
                    ['id' => 4, 'seats' => 1],
                    ['id' => 5, 'seats' => 1],
                    ['id' => 6, 'seats' => 1],
                    ['id' => 7, 'seats' => 1],
                    ['id' => 8, 'seats' => 2],
                ],
                2,
                8,
            ],
        ];
    }

    /**
     * Provider for the car availability test cases.
     */
    public static function carAvailabilityTestCasesProvider(): array
    {
        return [
            [
                [
                    ['id' => 1, 'seats' => 1],
                    ['id' => 2, 'seats' => 2],
                    ['id' => 3, 'seats' => 4],
                ],
                [
                    ['car' => 1, 'seats' => 1],
                    ['car' => 2, 'seats' => 1],
                    ['car' => 3, 'seats' => 2],
                ],
                2,
                3,
            ],
            [
                [
                    ['id' => 1, 'seats' => 1],
                    ['id' => 2, 'seats' => 2],
                    ['id' => 3, 'seats' => 4],
                ],
                [
                    ['car' => 1, 'seats' => 1],
                    ['car' => 2, 'seats' => 1],
                    ['car' => 3, 'seats' => 2],
                ],
                1,
                2,
            ],
            [
                [
                    ['id' => 1, 'seats' => 1],
                    ['id' => 2, 'seats' => 2],
                    ['id' => 3, 'seats' => 4],
                ],
                [
                    ['car' => 1, 'seats' => 1],
                    ['car' => 2, 'seats' => 2],
                    ['car' => 3, 'seats' => 4],
                ],
                1,
                null,
            ],
            [
                [
                    ['id' => 1, 'seats' => 1],
                    ['id' => 2, 'seats' => 2],
                    ['id' => 3, 'seats' => 4],
                ],
                [
                    ['car' => 1, 'seats' => 1],
                    ['car' => 2, 'seats' => 1],
                    ['car' => 3, 'seats' => 4],
                ],
                1,
                2,
            ],
            [
                [
                    ['id' => 1, 'seats' => 2],
                    ['id' => 2, 'seats' => 3],
                    ['id' => 3, 'seats' => 4],
                    ['id' => 4, 'seats' => 6],
                ],
                [
                    ['car' => 1, 'seats' => 0],
                    ['car' => 2, 'seats' => 0],
                    ['car' => 3, 'seats' => 4],
                    ['car' => 4, 'seats' => 2],
                ],
                4,
                4,
            ],
        ];
    }
}
