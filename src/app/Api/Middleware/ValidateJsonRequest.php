<?php

namespace App\Api\Middleware;

use App\Core\Exceptions\InvalidContentTypeException;
use App\Core\Exceptions\InvalidJsonException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateJsonRequest
{
    /**
     * Handle an incoming request.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->header('Content-Type') !== 'application/json') {
            throw new InvalidContentTypeException();
        }

        // This way of checking a JSON is much more optimal than the simplest one (json_decode).
        // The reason is that is uses much more memory when dealing with large datasets.
        if (empty($request->json()->all()) && $request->getContent() !== '[]') {
            throw new InvalidJsonException();
        }

        return $next($request);
    }
}
