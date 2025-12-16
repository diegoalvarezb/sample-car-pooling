<?php

namespace App\Repositories\Contracts;

use App\Domain\Journey;

interface JourneyRepositoryInterface
{
    /**
     * Get a journey by group ID.
     */
    public function get(int $groupId): ?Journey;

    /**
     * Save a journey.
     */
    public function save(Journey $journey): void;

    /**
     * Remove a journey by group ID.
     */
    public function remove(int $groupId): void;

    /**
     * Flush the application state related to journeys.
     */
    public function flush(): void;
}
