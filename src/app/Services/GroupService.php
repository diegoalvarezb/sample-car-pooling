<?php

namespace App\Services;

use App\Repositories\Contracts\GroupRepositoryInterface;

class GroupService
{
    /**
     * Service constructor.
     */
    public function __construct(
        private readonly GroupRepositoryInterface $groupRepository,
    ) {
        //
    }

    /**
     * Retrieve the number of people in a group.
     */
    public function getPeople(int $groupId): ?int
    {
        return $this->groupRepository->getPeople($groupId);
    }

    /**
     * Register a new group.
     */
    public function add(int $groupId, int $people): void
    {
        $this->groupRepository->save($groupId, $people);
    }

    /**
     * Replace the list of groups in storage.
     *
     * @param array<int, array{id:int, people:int}> $groups
     */
    public function load(array $groups): void
    {
        $this->groupRepository->replace($groups);
    }

    /**
     * Remove a group.
     */
    public function remove(int $groupId): void
    {
        $this->groupRepository->remove($groupId);
    }

    /**
     * Select the optimal set of groups that fits into the provided seats.
     *
     * @return array<int,int> associative array groupId => people
     */
    public function selectGroupsToAllocate(int $seats): array
    {
        $result = [];
        $groups = $this->groupRepository->getQueue();

        reset($groups);
        $pendingSeats = $seats;

        while (
            $pendingSeats > 0
            && key($groups) !== null
            && $this->groupRepository->areThereGroupsForAllocation($pendingSeats)
        ) {
            $people = current($groups);

            if ($people <= $pendingSeats) {
                $result[key($groups)] = $people;
                $pendingSeats -= $people;
            }

            next($groups);
        }

        return $result;
    }

    /**
     * Replace the waiting queue with a new snapshot.
     *
     * @param array<int, array{id:int, people:int}> $groups
     */
    public function loadWaitingList(array $groups): void
    {
        $this->groupRepository->replaceQueue($groups);
    }

    /**
     * Add a group to the waiting queue.
     */
    public function addToWaitingList(int $groupId, int $people): void
    {
        $this->groupRepository->enqueue($groupId, $people);
    }

    /**
     * Remove a group from the waiting queue.
     */
    public function removeFromWaitingList(int $groupId): void
    {
        $this->groupRepository->dequeue($groupId);
    }
}
