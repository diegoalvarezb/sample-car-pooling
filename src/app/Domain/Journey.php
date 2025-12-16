<?php

namespace App\Domain;

/**
 * Journey Domain Model
 *
 * Represents the assignment of a group to a car.
 */
final readonly class Journey
{
    /**
     * Constructor.
     */
    public function __construct(
        public int $groupId,
        public int $carId,
    ) {
        //
    }

    /**
     * Create a journey from an array representation.
     *
     * @param array{group_id: int, car_id: int} $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data['group_id'], $data['car_id']);
    }

    /**
     * Convert the journey to a storage array representation.
     *
     * @return array{group_id: int, car_id: int}
     */
    public function toArray(): array
    {
        return [
            'group_id' => $this->groupId,
            'car_id' => $this->carId,
        ];
    }
}
