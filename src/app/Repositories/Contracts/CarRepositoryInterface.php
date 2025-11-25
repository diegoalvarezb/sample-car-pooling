<?php

namespace App\Repositories\Contracts;

interface CarRepositoryInterface
{
    /**
     * Get the car info.
     */
    public function get(int $id): ?array;

    /**
     * Replace the list of cars.
     */
    public function replace(array $cars): void;

    /**
     * Flush the application state related to cars.
     */
    public function flush(): void;

    /**
     * Get the availability map.
     */
    public function getAvailabilityMap(): array;

    /**
     * Update the availability map.
     */
    public function updateAvailabilityMap(array $map): void;
}
