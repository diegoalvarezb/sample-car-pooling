<?php

namespace App\Api\Controllers;

use App\Core\Exceptions\ExistingGroupException;
use App\Core\Exceptions\InvalidPayloadException;
use App\Services\CarService;
use App\Services\GroupService;
use App\Services\JourneyService;
use Illuminate\Http\Request;

class GroupsController extends ApiController
{
    /**
     * Service constructor.
     */
    public function __construct(
        protected CarService $carService,
        protected GroupService $groupService,
        protected JourneyService $journeyService,
    ) {
    }

    /**
     * A group of people requests to perform a journey.
     */
    public function requestJourney(Request $request)
    {
        $payload = $this->validateJourneyPayload($request);
        $groupId = $payload['id'];
        $people = $payload['people'];

        // Check if group already exists
        if ($this->groupService->getPeople($groupId)) {
            throw new ExistingGroupException();
        }

        // Register group and request journey
        $this->groupService->add($groupId, $people);
        $this->journeyService->request($groupId, $people);

        return $this->success();
    }

    /**
     * A group of people requests to be dropped off. Whether they traveled or not.
     */
    public function requestDropoff(Request $request)
    {
        $request->validate([
            '*' => 'array:ID',
            'ID' => ['required', 'integer'],
        ]);

        $groupId = $request->input('ID');

        // Check if group exists
        if (! $people = $this->groupService->getPeople($groupId)) {
            return $this->notFound();
        }

        // Check if group has travelled
        if ($carId = $this->journeyService->getCar($groupId)) {
            $this->journeyService->remove($groupId);
            $this->journeyService->updateCarAllocation($carId, $people);
        }

        // Remove group
        $this->groupService->remove($groupId);

        return $this->success();
    }

    /**
     * Return the car the group is traveling with, or no car if they are still waiting to be served.
     */
    public function locate(Request $request)
    {
        $request->validate([
            '*' => 'array:ID',
            'ID' => ['required', 'integer'],
        ]);

        $groupId = $request->input('ID');

        // Check if group exists
        if (! $this->groupService->getPeople($groupId)) {
            return $this->notFound();
        }

        // Check if group is still waiting
        if (! $carId = $this->journeyService->getCar($groupId)) {
            return $this->noContent();
        }

        // Get the car the group is travelling in
        $car = $this->carService->get($carId);

        return $this->success($car);
    }

    /**
     * Validate the request payload for POST /journey.
     */
    private function validateJourneyPayload(Request $request): array
    {
        $payload = $request->json()->all();

        if (! is_array($payload) || array_is_list($payload)) {
            throw new InvalidPayloadException();
        }

        if (array_diff(array_keys($payload), ['id', 'people'])) {
            throw new InvalidPayloadException();
        }

        $id = $payload['id'] ?? null;
        $people = $payload['people'] ?? null;

        if (! is_int($id) || ! is_int($people) || $people < 1 || $people > 6) {
            throw new InvalidPayloadException();
        }

        return ['id' => $id, 'people' => $people];
    }
}
