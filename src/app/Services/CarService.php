<?php

namespace App\Services;

use App\Repositories\Contracts\CarRepositoryInterface;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\JourneyRepositoryInterface;
use Illuminate\Support\Facades\Log;

/**
 * Car Service
 *
 * Handles car-related business logic and state management.
 * Responsible for loading cars and resetting application state.
 */
class CarService
{
    public function __construct(
        private readonly CarRepositoryInterface $carRepository,
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly JourneyRepositoryInterface $journeyRepository,
    ) {
    }

    /**
     * Reset the application state and load the incoming list of cars.
     *
     * @param Car[] $cars
     */
    public function loadCars(array $cars): void
    {
        $startTime = microtime(true);
        $carCount = count($cars);

        // Flush all state
        $this->carRepository->flush();
        $this->groupRepository->flush();
        $this->journeyRepository->flush();

        // Replace the cars in the repository
        $this->carRepository->replace($cars);

        $duration = round((microtime(true) - $startTime) * 1000, 2);

        Log::info('Cars loaded - application state reset', [
            'cars_count' => $carCount,
            'duration_ms' => $duration,
        ]);
    }
}
