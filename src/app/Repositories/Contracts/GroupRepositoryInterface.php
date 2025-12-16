<?php

namespace App\Repositories\Contracts;

use App\Domain\Group;

interface GroupRepositoryInterface
{
    /**
     * Get a group by its ID.
     */
    public function get(int $groupId): ?Group;

    /**
     * Save a group.
     */
    public function save(Group $group): void;

    /**
     * Replace the list of groups.
     *
     * @param Group[] $groups
     */
    public function replace(array $groups): void;

    /**
     * Remove a group.
     */
    public function remove(int $groupId): void;

    /**
     * Get the queue of waiting groups.
     *
     * @return Group[]
     */
    public function getWaitingQueue(): array;

    /**
     * Check if there are groups in the waiting queue that can fit in the given seats.
     */
    public function areThereGroupsForAllocation(int $seats): bool;

    /**
     * Replace the waiting queue of groups.
     *
     * @param Group[] $groups
     */
    public function replaceWaitingQueue(array $groups): void;

    /**
     * Add a group to the waiting queue.
     */
    public function addToWaitingQueue(Group $group): void;

    /**
     * Remove a group from the waiting queue.
     */
    public function removeFromWaitingQueue(int $groupId): void;

    /**
     * Flush the application state related to groups.
     */
    public function flush(): void;
}
