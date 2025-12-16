<?php

namespace App\Api\Controllers;

use App\Core\Exceptions\GroupNotFoundException;
use App\Core\Exceptions\InvalidPayloadException;
use App\Domain\Group;
use App\Services\JourneyService;
use Illuminate\Http\Request;

/**
 * Journeys Controller
 *
 * Handles HTTP requests related to journeys.
 */
class JourneysController extends ApiController
{
    /**
     * Controller constructor.
     */
    public function __construct(
        private readonly JourneyService $journeyService,
    ) {
        //
    }

    /**
     * A group of people requests to perform a journey.
     */
    public function requestJourney(Request $request)
    {
        $group = $this->validateAndConvertToGroup($request);

        $this->journeyService->requestJourneyForNewGroup($group);

        return $this->success();
    }

    /**
     * A group of people requests to be dropped off.
     */
    public function requestDropoff(Request $request)
    {
        $request->validate([
            '*' => 'array:ID',
            'ID' => ['required', 'integer'],
        ]);

        $groupId = $request->input('ID');
        $found = $this->journeyService->dropoffGroup($groupId);

        return $found ? $this->success() : $this->notFound();
    }

    /**
     * Return the car the group is traveling with, or no car if waiting.
     */
    public function locate(Request $request)
    {
        $request->validate([
            '*' => 'array:ID',
            'ID' => ['required', 'integer'],
        ]);

        $groupId = $request->input('ID');

        try {
            $car = $this->journeyService->locateGroup($groupId);

            if ($car === null) {
                return $this->noContent(); // Group is waiting
            }

            $carResponse = $car->toArray();
            unset($carResponse['available_seats']);

            return $this->success($carResponse); // Group is traveling
        } catch (GroupNotFoundException) {
            return $this->notFound();
        }
    }

    /**
     * Validate the request payload and convert it to a Group domain model.
     */
    private function validateAndConvertToGroup(Request $request): Group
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

        return new Group($id, $people);
    }
}
