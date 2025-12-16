<?php

namespace App\Core\Domain;

/**
 * Car Domain Model
 *
 * Represents a car in the car pooling system with its capacity and availability.
 */
final readonly class Car
{
    public function __construct(
        public int $id,
        public int $seats,
        public int $availableSeats,
    ) {
        if ($seats < 1 || $seats > 6) {
            throw new \InvalidArgumentException('Car seats must be between 1 and 6');
        }

        if ($availableSeats < 0 || $availableSeats > $seats) {
            throw new \InvalidArgumentException('Available seats must be between 0 and total seats');
        }
    }

    /**
     * Create a new car with all seats available.
     */
    public static function create(int $id, int $seats): self
    {
        return new self($id, $seats, $seats);
    }

    /**
     * Create a car from an array representation.
     *
     * @param array{id: int, seats: int, available_seats?: int} $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['id'],
            $data['seats'],
            $data['available_seats'] ?? $data['seats']
        );
    }

    /**
     * Convert the car to an array representation.
     *
     * @return array{id: int, seats: int}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'seats' => $this->seats,
        ];
    }

    /**
     * Convert the car to a storage array representation.
     *
     * @return array{id: int, seats: int, available_seats: int}
     */
    public function toStorageArray(): array
    {
        return [
            'id' => $this->id,
            'seats' => $this->seats,
            'available_seats' => $this->availableSeats,
        ];
    }

    /**
     * Check if the car can accommodate a group with the given number of people.
     */
    public function canAccommodate(int $people): bool
    {
        return $this->availableSeats >= $people;
    }

    /**
     * Create a new car instance with updated available seats.
     */
    public function withAvailableSeats(int $availableSeats): self
    {
        return new self($this->id, $this->seats, $availableSeats);
    }

    /**
     * Create a new car instance with seats occupied by a group.
     */
    public function occupySeats(int $people): self
    {
        return $this->withAvailableSeats($this->availableSeats - $people);
    }

    /**
     * Create a new car instance with seats freed by a group.
     */
    public function freeSeats(int $people): self
    {
        return $this->withAvailableSeats($this->availableSeats + $people);
    }
}
