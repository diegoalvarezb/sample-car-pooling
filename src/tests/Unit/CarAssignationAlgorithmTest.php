<?php

namespace Tests\Unit;

use App\Services\CarService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CarAssignationAlgorithmTest extends TestCase
{
    /**
     * The car service instance.
     */
    private CarService $carService;

    /**
     * Set up the test environment.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->carService = app(CarService::class);
    }

    #[DataProvider('carTestCasesProvider')]
    public function test_car_assignation_algorithm_works_as_expected(array $cars, int $seats, ?int $expected): void
    {
        $this->carService->load($cars);

        $car = $this->carService->findCar($seats);

        $this->assertSame($expected, $car);
    }

    #[DataProvider('carAvailabilityTestCasesProvider')]
    public function test_car_assignation_algorithm_takes_into_account_current_availability(
        array $cars,
        array $journeys,
        int $seats,
        ?int $expected,
    ): void {
        $this->carService->load($cars);

        foreach ($journeys as $journey) {
            $this->carService->updateAvailableSeats($journey['car'], $journey['seats'] * -1);
        }

        $car = $this->carService->findCar($seats);

        $this->assertSame($expected, $car);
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
