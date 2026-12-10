<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AssignRequestId
{
    public function handle(Request $request, Closure $next): Response
    {
        $provided = $request->header('X-Request-Id');
        $id = is_string($provided) && preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/i', $provided) ? strtoupper($provided) : (string) Str::ulid();
        $request->attributes->set('request_id', $id);
        $response = $next($request);
        $response->headers->set('X-Request-Id', $id);

        return $response;
    }
}
