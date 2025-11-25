<?php

namespace App\Services;

use App\Repositories\Contracts\JourneyRepositoryInterface;

class JourneyService
{
    /**
     * Service constructor.
     */
    public function __construct(
        private readonly CarService $carService,
        private readonly GroupService $groupService,
        private readonly JourneyRepositoryInterface $journeyRepository,
    ) {
        //
    }

    /**
     * Retrieve the car assigned to a group.
     */
    public function getCar(int $groupId): ?int
    {
        return $this->journeyRepository->getCar($groupId);
    }

    /**
     * Remove the journey of a group.
     */
    public function remove(int $groupId): void
    {
        $this->journeyRepository->remove($groupId);
    }

    /**
     * Request a journey for a group allocating a car or queueing it.
     */
    public function request(int $groupId, int $people): void
    {
        if ($this->getCar($groupId)) {
            return;
        }

        $carId = $this->carService->findCar($people);

        if ($carId) {
            $this->journeyRepository->save($groupId, $carId);
            $this->groupService->removeFromWaitingList($groupId);
            $this->carService->updateAvailableSeats($carId, $people * -1);

            return;
        }

        $this->groupService->addToWaitingList($groupId, $people);
    }

    /**
     * Reassign free seats of a car to waiting groups.
     */
    public function updateCarAllocation(int $carId, int $newFreeSeats): void
    {
        $totalFreeSeats = $newFreeSeats + $this->carService->getAvailableSeats($carId);
        $newAssignedSeats = 0;

        $groups = $this->groupService->selectGroupsToAllocate($totalFreeSeats);

        foreach ($groups as $groupId => $people) {
            $this->journeyRepository->save($groupId, $carId);
            $this->groupService->removeFromWaitingList($groupId);

            $newAssignedSeats += $people;
        }

        $this->carService->updateAvailableSeats($carId, $newFreeSeats - $newAssignedSeats);
    }
}
