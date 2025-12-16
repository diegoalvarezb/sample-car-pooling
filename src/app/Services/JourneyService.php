<?php

namespace App\Services;

use App\Core\Concurrency\Lock;
use App\Core\Exceptions\ExistingGroupException;
use App\Core\Exceptions\GroupNotFoundException;
use App\Domain\Car;
use App\Domain\Group;
use App\Domain\Journey;
use App\Repositories\Contracts\CarRepositoryInterface;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\JourneyRepositoryInterface;
use Illuminate\Support\Facades\Log;

/**
 * Journey Service
 *
 * Orchestrates journey operations (request, dropoff, locate).
 */
class JourneyService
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
     * Get a journey by group ID.
     */
    public function get(int $groupId): ?Journey
    {
        return $this->journeyRepository->get($groupId);
    }

    /**
     * Remove a journey.
     */
    public function remove(int $groupId): void
    {
        $this->journeyRepository->remove($groupId);
    }

    /**
     * Request a journey for a NEW group.
     *
     * @throws ExistingGroupException
     */
    public function requestJourneyForNewGroup(Group $group): void
    {
        if ($this->groupRepository->get($group->id)) {
            throw new ExistingGroupException();
        }

        $this->groupRepository->save($group);
        $this->request($group);
    }

    /**
     * Drop off a group (whether they traveled or not).
     *
     * @return bool
     */
    public function dropoffGroup(int $groupId): bool
    {
        // Check if group exists
        $group = $this->groupRepository->get($groupId);

        if (!$group) {
            return false;
        }

        // Check if group has travelled and update car allocation
        $journey = $this->get($groupId);

        if ($journey) {
            $this->remove($groupId);
            $this->updateCarAllocation($journey->carId, $group->people);
        }

        // Remove group from system
        $this->groupRepository->remove($groupId);

        return true;
    }

    /**
     * Locate a group's car.
     *
     * @return Car|null
     * @throws GroupNotFoundException
     */
    public function locateGroup(int $groupId): ?Car
    {
        // Check if group exists
        $group = $this->groupRepository->get($groupId);

        if (!$group) {
            throw new GroupNotFoundException("Group {$groupId} not found");
        }

        // Check if group is traveling
        $journey = $this->get($groupId);

        if (!$journey) {
            // Group is waiting
            return null;
        }

        // Return the car
        return $this->carRepository->get($journey->carId);
    }

    /**
     * Request a journey for a group, allocating a car or queueing it.
     */
    public function request(Group $group): void
    {
        $startTime = microtime(true);

        // Check if already assigned
        if ($this->get($group->id)) {
            Log::warning('Journey request for group already assigned', [
                'group_id' => $group->id,
                'people' => $group->people,
            ]);

            return;
        }

        // Lock the journey assignment process to prevent race conditions
        Lock::execute('journey:assignment', function () use ($group, $startTime) {
            // Try to find an available car
            $car = $this->carRepository->findAvailableCar($group->people);

            if ($car) {
                // Assign car to group
                $journey = new Journey($group->id, $car->id);
                $this->journeyRepository->save($journey);
                $this->groupRepository->removeFromWaitingQueue($group->id);

                // Update car availability
                $newAvailableSeats = $car->availableSeats - $group->people;
                $this->carRepository->updateAvailableSeats($car->id, $newAvailableSeats);

                $duration = round((microtime(true) - $startTime) * 1000, 2);

                Log::info('Journey assigned successfully', [
                    'group_id' => $group->id,
                    'people' => $group->people,
                    'car_id' => $car->id,
                    'duration_ms' => $duration,
                ]);

                return;
            }

            // No car available, add to waiting queue
            $this->groupRepository->addToWaitingQueue($group);

            $duration = round((microtime(true) - $startTime) * 1000, 2);

            Log::info('Journey queued - no available car', [
                'group_id' => $group->id,
                'people' => $group->people,
                'duration_ms' => $duration,
            ]);
        });
    }

    /**
     * Select the optimal set of groups that fits into the provided seats.
     *
     * @return Group[]
     */
    private function selectGroupsToAllocate(int $seats): array
    {
        $startTime = microtime(true);
        $result = [];
        $groups = $this->groupRepository->getWaitingQueue();
        $queueSize = count($groups);

        $pendingSeats = $seats;

        foreach ($groups as $group) {
            if ($pendingSeats <= 0) {
                break;
            }

            if (! $this->groupRepository->areThereGroupsForAllocation($pendingSeats)) {
                break;
            }

            if ($group->people <= $pendingSeats) {
                $result[] = $group;
                $pendingSeats -= $group->people;
            }
        }

        $duration = round((microtime(true) - $startTime) * 1000, 2);

        if (count($result) > 0) {
            $totalPeople = array_sum(array_map(fn($g) => $g->people, $result));

            Log::debug('Groups selected for allocation', [
                'available_seats' => $seats,
                'selected_groups_count' => count($result),
                'queue_size' => $queueSize,
                'total_people_allocated' => $totalPeople,
                'remaining_seats' => $pendingSeats,
                'duration_ms' => $duration,
            ]);
        }

        return $result;
    }

    /**
     * Reassign free seats of a car to waiting groups.
     */
    private function updateCarAllocation(int $carId, int $freedSeats): void
    {
        // Lock the entire reallocation process for this specific car
        Lock::execute("car:reallocation:{$carId}", function () use ($carId, $freedSeats) {
            $startTime = microtime(true);
            $currentAvailableSeats = $this->carRepository->getAvailableSeats($carId);
            $totalFreeSeats = $freedSeats + $currentAvailableSeats;
            $newAssignedSeats = 0;

            // Select groups that can fit
            $groups = $this->selectGroupsToAllocate($totalFreeSeats);
            $assignedGroups = [];

            foreach ($groups as $group) {
                $journey = new Journey($group->id, $carId);
                $this->journeyRepository->save($journey);
                $this->groupRepository->removeFromWaitingQueue($group->id);

                $newAssignedSeats += $group->people;
                $assignedGroups[] = ['group_id' => $group->id, 'people' => $group->people];
            }

            // Update car availability (this method also has internal locking)
            $finalAvailableSeats = $totalFreeSeats - $newAssignedSeats;
            $this->carRepository->updateAvailableSeats($carId, $finalAvailableSeats);

            $duration = round((microtime(true) - $startTime) * 1000, 2);

            Log::info('Car allocation updated after dropoff', [
                'car_id' => $carId,
                'freed_seats' => $freedSeats,
                'total_free_seats' => $totalFreeSeats,
                'assigned_groups' => $assignedGroups,
                'groups_count' => count($assignedGroups),
                'total_people_assigned' => $newAssignedSeats,
                'remaining_seats' => $finalAvailableSeats,
                'duration_ms' => $duration,
            ]);
        });
    }
}
