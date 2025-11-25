<?php

namespace App\Services;

use App\Core\Support\MapHelper;
use App\Repositories\Contracts\CarRepositoryInterface;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\JourneyRepositoryInterface;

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
        $this->carRepository->flush();
        $this->groupRepository->flush();
        $this->journeyRepository->flush();

        $this->carRepository->replace($cars);
    }

    /**
     * Locate the best fitting car for the requested seats.
     */
    public function findCar(int $seats): ?int
    {
        $availability = $this->carRepository->getAvailabilityMap();

        if ((reset($availability) ?? 0) < $seats) {
            return null;
        }

        return MapHelper::binarySearchOrNext($availability, $seats);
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
