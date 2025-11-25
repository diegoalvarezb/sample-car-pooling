<?php

namespace App\Api\Controllers;

use App\Core\Exceptions\InvalidPayloadException;
use App\Services\CarService;
use Illuminate\Http\Request;

class CarsController extends ApiController
{
    /**
     * Service constructor.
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
        $cars = $this->validateRequestAndGetCars($request);

        $this->carService->load($cars);

        return $this->success();
    }

    /**
     * Validate the request payload in a way with much better performance than the one that the framework provides.
     * This is important, having in mind that the number of cars received may be very large.
     *
     * @param  Request $request
     * @return array
     * @throws InvalidPayloadException
     */
    protected function validateRequestAndGetCars(Request $request): array
    {
        $cars = $request->json()->all();

        foreach ($cars as $car) {
            $id = $car['id'] ?? null;
            $seats = $car['seats'] ?? null;

            if (
                is_null($id)
                || is_null($seats)
                || ! is_int($id)
                || ! is_int($seats)
                || ! is_array($car)
                || (count($car) !== 2)
                || $seats > 6
                || $seats < 1
            ) {
                throw new InvalidPayloadException();
            }
        }

        return $cars;
    }
}
