<?php

namespace App\Api\Controllers;

use App\Core\Exceptions\InvalidPayloadException;
use App\Domain\Car;
use App\Services\CarService;
use Illuminate\Http\Request;

class CarsController extends ApiController
{
    /**
     * Controller constructor.
     */
    public function __construct(
        protected CarService $carService,
    ) {
        //
    }

    /**
     * Load the list of available cars in the service and remove all previous data.
     */
    public function updateCars(Request $request)
    {
        $cars = $this->validateAndConvertToCars($request);

        $this->carService->loadCars($cars);

        return $this->success();
    }

    /**
     * Validate the request payload and convert to domain models in a single pass.
     *
     * @param  Request $request
     * @return Car[]
     * @throws InvalidPayloadException
     */
    protected function validateAndConvertToCars(Request $request): array
    {
        $carsData = $request->json()->all();
        $cars = [];

        foreach ($carsData as $carData) {
            $id = $carData['id'] ?? null;
            $seats = $carData['seats'] ?? null;

            if (
                is_null($id)
                || is_null($seats)
                || ! is_int($id)
                || ! is_int($seats)
                || ! is_array($carData)
                || (count($carData) !== 2)
                || $seats > 6
                || $seats < 1
            ) {
                throw new InvalidPayloadException();
            }

            $cars[] = Car::create($id, $seats);
        }

        return $cars;
    }
}
