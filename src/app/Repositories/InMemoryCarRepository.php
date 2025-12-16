<?php

namespace App\Repositories;

use App\Core\Concurrency\Lock;
use App\Core\Storage\TableFactory;
use App\Core\Storage\TableInterface;
use App\Domain\Car;
use App\Repositories\Contracts\CarRepositoryInterface;
use Illuminate\Support\Facades\Log;

class InMemoryCarRepository implements CarRepositoryInterface
{
    /**
     * Get the table for cars.
     */
    private function getCarsTable(): TableInterface
    {
        return TableFactory::make('cars');
    }

    /**
     * Get the table for the availability index.
     * This table stores cars indexed by available seats for O(1) lookups.
     */
    private function getAvailabilityIndexTable(): TableInterface
    {
        return TableFactory::make('car_availability_index');
    }

    /**
     * Get a car by its ID.
     */
    public function get(int $id): ?Car
    {
        $table = $this->getCarsTable();
        $carData = $table->get($id);

        if ($carData === null) {
            return null;
        }

        return Car::fromArray($carData);
    }

    /**
     * Replace the list of cars.
     *
     * @param Car[] $cars
     */
    public function replace(array $cars): void
    {
        $this->flush();

        $carsTable = $this->getCarsTable();

        foreach ($cars as $car) {
            $carsTable->set($car->id, $car->toArray());
            $this->addToAvailabilityIndex($car);
        }
    }

    /**
     * Flush the application state related to cars.
     */
    public function flush(): void
    {
        $table = $this->getCarsTable();
        $indexTable = $this->getAvailabilityIndexTable();

        foreach ($table as $key => $value) {
            $table->del($key);
        }

        foreach ($indexTable as $key => $value) {
            $indexTable->del($key);
        }
    }

    /**
     * Find an available car that can accommodate the requested number of seats.
     *
     * Strategy:
     * - Index stores ONE car ID per capacity level (0-6 available seats)
     * - Key: available_seats (0-6), Value: first available car_id with that capacity
     * - Lookup: O(1) - direct key access for each capacity level
     * - Update: O(n) only when assigning/freeing cars - acceptable tradeoff
     */
    public function findAvailableCar(int $seats): ?Car
    {
        $startTime = microtime(true);
        $indexTable = $this->getAvailabilityIndexTable();

        for ($availableSeats = $seats; $availableSeats <= 6; $availableSeats++) {
            $indexEntry = $indexTable->get($availableSeats);

            if ($indexEntry) {
                $carId = $indexEntry['car_id'];
                $car = $this->get($carId);

                if ($car && $car->canAccommodate($seats)) {
                    $duration = round((microtime(true) - $startTime) * 1000, 2);

                    Log::debug('Car found for journey', [
                        'requested_seats' => $seats,
                        'car_id' => $car->id,
                        'available_seats' => $car->availableSeats,
                        'duration_ms' => $duration,
                    ]);

                    return $car;
                }
            }
        }

        $duration = round((microtime(true) - $startTime) * 1000, 2);

        Log::debug('No car found for requested seats', [
            'requested_seats' => $seats,
            'duration_ms' => $duration,
        ]);

        return null;
    }

    /**
     * Update a car's available seats.
     *
     * This operation is O(n) in worst case because we may need to find
     * the next available car for the index.
     */
    public function updateAvailableSeats(int $carId, int $availableSeats): void
    {
        // Lock this specific car to prevent concurrent modifications
        Lock::execute("car:{$carId}", function () use ($carId, $availableSeats) {
            $car = $this->get($carId);

            if ($car === null) {
                return;
            }

            $oldAvailableSeats = $car->availableSeats;

            // Update car
            $updatedCar = $car->withAvailableSeats($availableSeats);
            $table = $this->getCarsTable();
            $table->set($carId, $updatedCar->toArray());

            // Update indices (also needs to be atomic)
            $this->updateAvailabilityIndex($car, $updatedCar, $oldAvailableSeats);
        });
    }

    /**
     * Get a car's available seats count.
     */
    public function getAvailableSeats(int $carId): int
    {
        $car = $this->get($carId);

        return $car?->availableSeats ?? 0;
    }

    /**
     * Initialize/update the availability index for initial car load.
     * Stores only ONE car ID per capacity level (0-6).
     */
    private function addToAvailabilityIndex(Car $car): void
    {
        $indexTable = $this->getAvailabilityIndexTable();
        $availableSeats = $car->availableSeats;

        // Check if we already have a car for this capacity level
        $existing = $indexTable->get($availableSeats);

        // Only update if no car exists for this capacity
        if (!$existing) {
            $indexTable->set($availableSeats, [
                'car_id' => $car->id,
                'available_seats' => $availableSeats,
            ]);
        }
    }

    /**
     * Update the availability index when a car's capacity changes.
     */
    private function updateAvailabilityIndex(Car $oldCar, Car $newCar, int $oldAvailableSeats): void
    {
        $indexTable = $this->getAvailabilityIndexTable();

        // Handle old capacity level
        $oldIndexEntry = $indexTable->get($oldAvailableSeats);

        if ($oldIndexEntry && $oldIndexEntry['car_id'] === $oldCar->id) {
            $replacement = $this->findFirstCarWithCapacity($oldAvailableSeats, $oldCar->id);

            if ($replacement) {
                $indexTable->set($oldAvailableSeats, [
                    'car_id' => $replacement->id,
                    'available_seats' => $oldAvailableSeats,
                ]);
            } else {
                // No replacement found, delete the index entry
                $indexTable->del($oldAvailableSeats);
            }
        }

        // Handle new capacity level
        $newIndexEntry = $indexTable->get($newCar->availableSeats);

        if (!$newIndexEntry) {
            $indexTable->set($newCar->availableSeats, [
                'car_id' => $newCar->id,
                'available_seats' => $newCar->availableSeats,
            ]);
        }
    }

    /**
     * Find the first car with specific available seats (excluding a specific car).
     * Used to find replacement when indexed car changes capacity.
     */
    private function findFirstCarWithCapacity(int $availableSeats, int $excludeCarId): ?Car
    {
        $table = $this->getCarsTable();

        foreach ($table as $carData) {
            if ($carData['id'] !== $excludeCarId && $carData['available_seats'] === $availableSeats) {
                return Car::fromArray($carData);
            }
        }

        return null;
    }
}
