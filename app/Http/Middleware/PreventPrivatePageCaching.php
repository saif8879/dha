<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pages shown to a signed-in person are never kept by the browser. After logout, the Back button then asks
 * the server again and lands on the login page instead of showing the last private page from the cache.
 * File downloads, exports and JSON answers keep their own headers.
 */
class PreventPrivatePageCaching
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if ($request->user() === null || $response instanceof BinaryFileResponse || $response instanceof StreamedResponse) {
            return $response;
        }
        $type = strtolower((string) $response->headers->get('Content-Type'));
        $download = str_contains(strtolower((string) $response->headers->get('Content-Disposition')), 'attachment');
        if ($download || ! str_contains($type, 'text/html')) {
            return $response;
        }
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }
}
