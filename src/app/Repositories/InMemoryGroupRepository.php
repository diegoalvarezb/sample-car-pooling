<?php

namespace App\Repositories;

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
     * Get the number of people of a group.
     */
    public function getPeople(int $groupId): ?int
    {
        $table = $this->getGroupsTable();
        $group = $table->get($groupId);

        return $group['people'] ?? null;
    }

    /**
     * Save the number of people of a group.
     */
    public function save(int $groupId, int $people): void
    {
        $table = $this->getGroupsTable();

        $table->set($groupId, [
            'id' => $groupId,
            'people' => $people,
        ]);
    }

    /**
     * Replace the list of groups.
     *
     * @param array<int, array{id:int, people:int}> $groups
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
            $id = $group['id'];
            $people = $group['people'];

            $table->set($id, [
                'id' => $id,
                'people' => $people,
            ]);
        }
    }

    /**
     * Remove a group.
     */
    public function remove(int $groupId): void
    {
        $groupsTable = $this->getGroupsTable();
        $queueTable = $this->getWaitingQueueTable();

        $group = $groupsTable->get($groupId);
        $people = $group['people'] ?? null;

        $groupsTable->del($groupId);
        $queueTable->del($groupId);

        if ($people !== null) {
            $this->decrementPeopleCounter($people);
        }
    }

    /**
     * Get the queue of groups.
     */
    public function getQueue(): array
    {
        $table = $this->getWaitingQueueTable();
        $queue = [];

        foreach ($table as $key => $value) {
            $queue[$value['group_id']] = $value['people'];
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
     * Replace the queue of groups.
     *
     * @param array<int, array{id:int, people:int}> $groups
     */
    public function replaceQueue(array $groups): void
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
            $groupId = $group['id'];
            $people = $group['people'];

            $queueTable->set($groupId, [
                'group_id' => $groupId,
                'people' => $people,
            ]);

            // Update counter
            $counter = $counterTable->get($people);
            $count = $counter['count'] ?? 0;

            $counterTable->set($people, [
                'people' => $people,
                'count' => $count + 1,
            ]);
        }
    }

    /**
     * Enqueue a group.
     */
    public function enqueue(int $groupId, int $people): void
    {
        $queueTable = $this->getWaitingQueueTable();
        $counterTable = $this->getPeopleCounterTable();

        $queueTable->set($groupId, [
            'group_id' => $groupId,
            'people' => $people,
        ]);

        // Update counter
        $counter = $counterTable->get($people);
        $count = $counter['count'] ?? 0;

        $counterTable->set($people, [
            'people' => $people,
            'count' => $count + 1,
        ]);
    }

    /**
     * Dequeue a group.
     */
    public function dequeue(int $groupId): void
    {
        $queueTable = $this->getWaitingQueueTable();
        $group = $queueTable->get($groupId);
        $people = $group['people'] ?? null;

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
