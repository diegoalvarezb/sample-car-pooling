<?php

namespace App\Repositories\Contracts;

use App\Domain\Car;

interface CarRepositoryInterface
{
    /**
     * Get a car by its ID.
     */
    public function get(int $id): ?Car;

    /**
     * Replace the list of cars.
     *
     * @param Car[] $cars
     */
    public function replace(array $cars): void;

    /**
     * Flush the application state related to cars.
     */
    public function flush(): void;

    /**
     * Find an available car that can accommodate the requested number of seats.
     * Returns the car with the smallest capacity that fits the group.
     */
    public function findAvailableCar(int $seats): ?Car;

    /**
     * Update a car's available seats.
     * This method should handle concurrency and maintain data integrity.
     */
    public function updateAvailableSeats(int $carId, int $seats): void;

    /**
     * Get a car's available seats count.
     */
    public function getAvailableSeats(int $carId): int;
}
