<?php

namespace App\Api\Middleware;

use App\Core\Exceptions\InvalidContentTypeException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateFormRequest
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
        if ($request->header('Content-Type') !== 'application/x-www-form-urlencoded') {
            throw new InvalidContentTypeException();
        }

        return $next($request);
    }
}
