<?php

namespace App\Repositories;

use App\Domain\Group;
use App\Core\Storage\TableFactory;
use App\Core\Storage\TableInterface;
use App\Repositories\Contracts\GroupRepositoryInterface;

class InMemoryGroupRepository implements GroupRepositoryInterface
{
    /**
     * Get the table for groups.
     */
    private function getGroupsTable(): TableInterface
    {
        return TableFactory::make('groups');
    }

    /**
     * Get the table for waiting queue.
     */
    private function getWaitingQueueTable(): TableInterface
    {
        return TableFactory::make('waiting_queue');
    }

    /**
     * Get the table for people counter.
     */
    private function getPeopleCounterTable(): TableInterface
    {
        return TableFactory::make('people_counter');
    }

    /**
     * Get a group by its ID.
     */
    public function get(int $groupId): ?Group
    {
        $table = $this->getGroupsTable();
        $groupData = $table->get($groupId);

        if ($groupData === null) {
            return null;
        }

        return Group::fromArray($groupData);
    }

    /**
     * Save a group.
     */
    public function save(Group $group): void
    {
        $table = $this->getGroupsTable();
        $table->set($group->id, $group->toArray());
    }

    /**
     * Replace the list of groups.
     *
     * @param Group[] $groups
     */
    public function replace(array $groups): void
    {
        $table = $this->getGroupsTable();

        // Clear existing data
        foreach ($table as $key => $value) {
            $table->del($key);
        }

        // Insert new groups
        foreach ($groups as $group) {
            $table->set($group->id, $group->toArray());
        }
    }

    /**
     * Remove a group.
     */
    public function remove(int $groupId): void
    {
        $groupsTable = $this->getGroupsTable();

        $group = $this->get($groupId);

        if ($group) {
            $groupsTable->del($groupId);
            $this->removeFromWaitingQueue($groupId);
        }
    }

    /**
     * Get the queue of waiting groups.
     *
     * @return Group[]
     */
    public function getWaitingQueue(): array
    {
        $table = $this->getWaitingQueueTable();
        $queue = [];

        foreach ($table as $key => $value) {
            $queue[] = Group::fromArray([
                'id' => $value['group_id'],
                'people' => $value['people'],
            ]);
        }

        return $queue;
    }

    /**
     * Check if there are groups for allocation.
     */
    public function areThereGroupsForAllocation(int $seats): bool
    {
        $table = $this->getPeopleCounterTable();

        for ($people = $seats; $people > 0; $people--) {
            $counter = $table->get($people);

            if ($counter['count'] ?? 0 > 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Replace the waiting queue of groups.
     *
     * @param Group[] $groups
     */
    public function replaceWaitingQueue(array $groups): void
    {
        $queueTable = $this->getWaitingQueueTable();
        $counterTable = $this->getPeopleCounterTable();

        // Clear existing data
        foreach ($queueTable as $key => $value) {
            $queueTable->del($key);
        }
        foreach ($counterTable as $key => $value) {
            $counterTable->del($key);
        }

        // Insert new data
        foreach ($groups as $group) {
            $queueTable->set($group->id, [
                'group_id' => $group->id,
                'people' => $group->people,
            ]);

            // Update counter
            $counter = $counterTable->get($group->people);
            $count = $counter['count'] ?? 0;

            $counterTable->set($group->people, [
                'people' => $group->people,
                'count' => $count + 1,
            ]);
        }
    }

    /**
     * Add a group to the waiting queue.
     */
    public function addToWaitingQueue(Group $group): void
    {
        $queueTable = $this->getWaitingQueueTable();
        $counterTable = $this->getPeopleCounterTable();

        $queueTable->set($group->id, [
            'group_id' => $group->id,
            'people' => $group->people,
        ]);

        // Update counter
        $counter = $counterTable->get($group->people);
        $count = $counter['count'] ?? 0;

        $counterTable->set($group->people, [
            'people' => $group->people,
            'count' => $count + 1,
        ]);
    }

    /**
     * Remove a group from the waiting queue.
     */
    public function removeFromWaitingQueue(int $groupId): void
    {
        $queueTable = $this->getWaitingQueueTable();
        $groupData = $queueTable->get($groupId);
        $people = $groupData['people'] ?? null;

        $queueTable->del($groupId);

        if ($people !== null) {
            $this->decrementPeopleCounter($people);
        }
    }

    /**
     * Flush the application state related to groups.
     */
    public function flush(): void
    {
        $groupsTable = $this->getGroupsTable();
        $queueTable = $this->getWaitingQueueTable();
        $counterTable = $this->getPeopleCounterTable();

        foreach ($groupsTable as $key => $value) {
            $groupsTable->del($key);
        }
        foreach ($queueTable as $key => $value) {
            $queueTable->del($key);
        }
        foreach ($counterTable as $key => $value) {
            $counterTable->del($key);
        }
    }

    /**
     * Decrement the people counter.
     */
    private function decrementPeopleCounter(int $people): void
    {
        $table = $this->getPeopleCounterTable();
        $counter = $table->get($people);

        if ($counter['count'] ?? 0 === 0) {
            return;
        }

        $count = max(0, $counter['count'] - 1);

        if ($count === 0) {
            $table->del($people);
        } else {
            $table->set($people, [
                'people' => $people,
                'count' => $count,
            ]);
        }
    }
}
