<?php

namespace App\Repositories\Contracts;

interface JourneyRepositoryInterface
{
    /**
     * Get the car associated to a group.
     */
    public function getCar(int $groupId): ?int;

    /**
     * Save the car associated to a group.
     */
    public function save(int $groupId, int $carId): void;

    /**
     * Remove the car associated to a group.
     */
    public function remove(int $groupId): void;

    /**
     * Flush the application state related to journeys.
     */
    public function flush(): void;
}
