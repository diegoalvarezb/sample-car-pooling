<?php

namespace App\Domain;

/**
 * Group Domain Model
 *
 * Represents a group of people requesting a journey.
 */
final readonly class Group
{
    /**
     * Constructor.
     */
    public function __construct(
        public int $id,
        public int $people,
    ) {
        if ($people < 1 || $people > 6) {
            throw new \InvalidArgumentException('Group size must be between 1 and 6');
        }
    }

    /**
     * Create a group from an array representation.
     *
     * @param array{id: int, people: int} $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data['id'], $data['people']);
    }

    /**
     * Convert the group to an array representation.
     *
     * @return array{id: int, people: int}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'people' => $this->people,
        ];
    }
}
