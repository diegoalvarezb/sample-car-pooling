<?php

namespace App\Repositories;

use App\Core\Storage\TableFactory;
use App\Core\Storage\TableInterface;
use App\Repositories\Contracts\JourneyRepositoryInterface;

class InMemoryJourneyRepository implements JourneyRepositoryInterface
{
    /**
     * Get the table for journeys.
     */
    private function getJourneysTable(): TableInterface
    {
        return TableFactory::make('journeys');
    }

    /**
     * Get the car associated to a group.
     */
    public function getCar(int $groupId): ?int
    {
        $table = $this->getJourneysTable();
        $journey = $table->get($groupId);

        return $journey['car_id'] ?? null;
    }

    /**
     * Save the car associated to a group.
     */
    public function save(int $groupId, int $carId): void
    {
        $table = $this->getJourneysTable();
        $table->set($groupId, [
            'group_id' => $groupId,
            'car_id' => $carId,
        ]);
    }

    /**
     * Remove the car associated to a group.
     */
    public function remove(int $groupId): void
    {
        $table = $this->getJourneysTable();
        $table->del($groupId);
    }

    /**
     * Flush the application state related to journeys.
     */
    public function flush(): void
    {
        $table = $this->getJourneysTable();

        foreach ($table as $key => $value) {
            $table->del($key);
        }
    }
}
