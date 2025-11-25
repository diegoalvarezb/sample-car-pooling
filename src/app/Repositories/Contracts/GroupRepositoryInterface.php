<?php

namespace App\Repositories\Contracts;

interface GroupRepositoryInterface
{
    /**
     * Get the number of people of a group.
     */
    public function getPeople(int $groupId): ?int;

    /**
     * Save the number of people of a group.
     */
    public function save(int $groupId, int $people): void;

    /**
     * Replace the list of groups.
     */
    public function replace(array $groups): void;

    /**
     * Remove a group.
     */
    public function remove(int $groupId): void;

    /**
     * Get the queue of groups.
     */
    public function getQueue(): array;

    /**
     * Check if there are groups for allocation.
     */
    public function areThereGroupsForAllocation(int $seats): bool;

    /**
     * Replace the queue of groups.
     */
    public function replaceQueue(array $groups): void;

    /**
     * Enqueue a group.
     */
    public function enqueue(int $groupId, int $people): void;

    /**
     * Dequeue a group.
     */
    public function dequeue(int $groupId): void;

    /**
     * Flush the application state related to groups.
     */
    public function flush(): void;
}
