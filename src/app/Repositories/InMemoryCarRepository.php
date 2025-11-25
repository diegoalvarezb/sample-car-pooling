<?php

namespace App\Repositories;

use App\Core\Storage\TableFactory;
use App\Core\Storage\TableInterface;
use App\Repositories\Contracts\CarRepositoryInterface;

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
     * Get the car info.
     */
    public function get(int $id): ?array
    {
        $table = $this->getCarsTable();
        $car = $table->get($id);

        if ($car === null) {
            return null;
        }

        return array_intersect_key($car, array_flip(['id', 'seats']));
    }

    /**
     * Replace the list of cars.
     *
     * @param array<int, array{id:int, seats:int}> $cars
     */
    public function replace(array $cars): void
    {
        $table = $this->getCarsTable();

        // Clear existing data
        $this->flush();

        // Insert new cars
        foreach ($cars as $car) {
            $id = $car['id'];
            $seats = $car['seats'];

            $table->set($id, [
                'id' => $id,
                'seats' => $seats,
                'available_seats' => $seats,
            ]);
        }
    }

    /**
     * Flush the application state related to cars.
     */
    public function flush(): void
    {
        $table = $this->getCarsTable();

        foreach ($table as $key => $value) {
            $table->del($key);
        }
    }

    /**
     * Get the availability map.
     */
    public function getAvailabilityMap(): array
    {
        $table = $this->getCarsTable();
        $map = [];

        foreach ($table as $key => $value) {
            $map[$value['id']] = $value['available_seats'];
        }

        // Sort descending by available seats
        arsort($map);

        return $map;
    }

    /**
     * Update the availability map.
     */
    public function updateAvailabilityMap(array $map): void
    {
        $table = $this->getCarsTable();

        foreach ($map as $carId => $availableSeats) {
            $car = $table->get($carId);

            if ($car === null) {
                continue;
            }

            $table->set($carId, [
                'id' => $carId,
                'seats' => $car['seats'],
                'available_seats' => $availableSeats,
            ]);
        }
    }
}
