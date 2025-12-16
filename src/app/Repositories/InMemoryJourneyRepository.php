<?php

namespace App\Repositories;

use App\Domain\Journey;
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
     * Get a journey by group ID.
     */
    public function get(int $groupId): ?Journey
    {
        $table = $this->getJourneysTable();
        $journeyData = $table->get($groupId);

        if ($journeyData === null) {
            return null;
        }

        return Journey::fromArray($journeyData);
    }

    /**
     * Save a journey.
     */
    public function save(Journey $journey): void
    {
        $table = $this->getJourneysTable();
        $table->set($journey->groupId, $journey->toArray());
    }

    /**
     * Remove a journey by group ID.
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
