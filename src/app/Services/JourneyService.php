<?php

namespace App\Services;

use App\Repositories\Contracts\JourneyRepositoryInterface;
use Illuminate\Support\Facades\Log;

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
        $startTime = microtime(true);

        if ($this->getCar($groupId)) {
            Log::warning('Journey request for group already assigned', [
                'group_id' => $groupId,
                'people' => $people,
            ]);

            return;
        }

        $carId = $this->carService->findCar($people);

        if ($carId) {
            $this->journeyRepository->save($groupId, $carId);
            $this->groupService->removeFromWaitingList($groupId);
            $this->carService->updateAvailableSeats($carId, $people * -1);

            $duration = round((microtime(true) - $startTime) * 1000, 2);

            Log::info('Journey assigned successfully', [
                'group_id' => $groupId,
                'people' => $people,
                'car_id' => $carId,
                'duration_ms' => $duration,
            ]);

            return;
        }

        $this->groupService->addToWaitingList($groupId, $people);

        $duration = round((microtime(true) - $startTime) * 1000, 2);

        Log::info('Journey queued - no available car', [
            'group_id' => $groupId,
            'people' => $people,
            'duration_ms' => $duration,
        ]);
    }

    /**
     * Reassign free seats of a car to waiting groups.
     */
    public function updateCarAllocation(int $carId, int $newFreeSeats): void
    {
        $startTime = microtime(true);
        $totalFreeSeats = $newFreeSeats + $this->carService->getAvailableSeats($carId);
        $newAssignedSeats = 0;

        $groups = $this->groupService->selectGroupsToAllocate($totalFreeSeats);
        $assignedGroups = [];

        foreach ($groups as $groupId => $people) {
            $this->journeyRepository->save($groupId, $carId);
            $this->groupService->removeFromWaitingList($groupId);

            $newAssignedSeats += $people;
            $assignedGroups[] = ['group_id' => $groupId, 'people' => $people];
        }

        $this->carService->updateAvailableSeats($carId, $newFreeSeats - $newAssignedSeats);

        $duration = round((microtime(true) - $startTime) * 1000, 2);

        Log::info('Car allocation updated after dropoff', [
            'car_id' => $carId,
            'new_free_seats' => $newFreeSeats,
            'total_free_seats' => $totalFreeSeats,
            'assigned_groups' => $assignedGroups,
            'groups_count' => count($assignedGroups),
            'total_people_assigned' => $newAssignedSeats,
            'remaining_seats' => $totalFreeSeats - $newAssignedSeats,
            'duration_ms' => $duration,
        ]);
    }
}
