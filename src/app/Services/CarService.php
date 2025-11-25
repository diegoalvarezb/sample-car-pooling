<?php

namespace App\Services;

use App\Core\Support\MapHelper;
use App\Repositories\Contracts\CarRepositoryInterface;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\JourneyRepositoryInterface;
use Illuminate\Support\Facades\Log;

class CarService
{
    /**
     * Service constructor.
     */
    public function __construct(
        private readonly CarRepositoryInterface $carRepository,
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly JourneyRepositoryInterface $journeyRepository,
    ) {
        //
    }

    /**
     * Retrieve a car by its identifier.
     */
    public function get(int $carId): ?array
    {
        return $this->carRepository->get($carId);
    }

    /**
     * Reset the application state and load the incoming list of cars.
     *
     * @param array<int, array{id:int, seats:int}> $cars
     */
    public function load(array $cars): void
    {
        $startTime = microtime(true);
        $carCount = count($cars);

        $this->carRepository->flush();
        $this->groupRepository->flush();
        $this->journeyRepository->flush();

        $this->carRepository->replace($cars);

        $duration = round((microtime(true) - $startTime) * 1000, 2);

        Log::info('Cars loaded - application state reset', [
            'cars_count' => $carCount,
            'duration_ms' => $duration,
        ]);
    }

    /**
     * Locate the best fitting car for the requested seats.
     */
    public function findCar(int $seats): ?int
    {
        $startTime = microtime(true);
        $availability = $this->carRepository->getAvailabilityMap();
        $availableCarsCount = count($availability);

        if ((reset($availability) ?? 0) < $seats) {
            $duration = round((microtime(true) - $startTime) * 1000, 2);

            Log::debug('No car found for requested seats', [
                'requested_seats' => $seats,
                'max_available_seats' => reset($availability) ?? 0,
                'available_cars_count' => $availableCarsCount,
                'duration_ms' => $duration,
            ]);

            return null;
        }

        $carId = MapHelper::binarySearchOrNext($availability, $seats);
        $duration = round((microtime(true) - $startTime) * 1000, 2);

        Log::debug('Car found for journey', [
            'requested_seats' => $seats,
            'car_id' => $carId,
            'available_seats' => $availability[$carId] ?? null,
            'available_cars_count' => $availableCarsCount,
            'duration_ms' => $duration,
        ]);

        return $carId;
    }

    /**
     * Get the number of free seats for a car.
     */
    public function getAvailableSeats(int $carId): int
    {
        $availability = $this->carRepository->getAvailabilityMap();

        return $availability[$carId] ?? 0;
    }

    /**
     * Update the free seats counter for a car and keep the map ordered.
     */
    public function updateAvailableSeats(int $carId, int $increment): void
    {
        $availability = $this->carRepository->getAvailabilityMap();

        if (! array_key_exists($carId, $availability)) {
            return;
        }

        $availability[$carId] += $increment;
        $availability = MapHelper::reorderMapElement($availability, $carId);

        $this->carRepository->updateAvailabilityMap($availability);
    }
}
