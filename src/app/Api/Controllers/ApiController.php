<?php

namespace App\Api\Controllers;

use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

abstract class ApiController extends Controller
{
    use ValidatesRequests;

    /**
     * Returns a JSON response.
     */
    protected function jsonResponse(mixed $data, int $status = Response::HTTP_OK): JsonResponse
    {
        return response()->json($data, $status);
    }

    /**
     * Returns a no content response.
     */
    protected function noContent(int $status = Response::HTTP_NO_CONTENT): Response
    {
        return response()->noContent($status);
    }

    /**
     * Returns a success response.
     */
    protected function success(mixed $data = null, int $status = Response::HTTP_OK): Response|JsonResponse
    {
        return is_null($data)
            ? $this->noContent($status)
            : $this->jsonResponse($data, $status);
    }

    /**
     * Returns a not found response.
     */
    protected function notFound(mixed $data = null): Response|JsonResponse
    {
        $status = Response::HTTP_NOT_FOUND;

        return is_null($data)
            ? $this->noContent($status)
            : $this->jsonResponse($data, $status);
    }

    /**
     * Returns an error response.
     */
    protected function error(string $message, int $status = Response::HTTP_BAD_REQUEST): Response|JsonResponse
    {
        return $this->jsonResponse(['message' => $message], $status);
    }
}
