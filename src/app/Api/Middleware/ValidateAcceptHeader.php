<?php

namespace App\Api\Middleware;

use App\Core\Exceptions\InvalidAcceptHeaderException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateAcceptHeader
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
        // Check if the request accepts JSON
        if (! $request->acceptsJson()) {
            throw new InvalidAcceptHeaderException();
        }

        // Force Accept header to application/json
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
