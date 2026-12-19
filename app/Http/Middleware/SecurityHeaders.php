<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        if (! $response->headers->has('Referrer-Policy')) {
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
        $response->headers->set('Permissions-Policy', 'camera=(), geolocation=(), payment=(), usb=()');
        // A stricter policy set by a controller (for example on served media files) is kept.
        if (! $response->headers->has('Content-Security-Policy')) {
            $policy = (string) config('launch.security_headers.csp');
            if ($request->routeIs('admin.whatsapp.whatsapp-inbox', 'admin.dashboard.owner-dashboard') && ! $request->isSecure()
                && in_array($request->getHost(), ['localhost', '127.0.0.1'], true)
                && config('broadcasting.default') === 'reverb') {
                $port = (int) config('broadcasting.connections.reverb.options.port');
                $policy = str_replace('connect-src ', "connect-src ws://127.0.0.1:{$port} ", $policy);
            }
            // Public website pages (Cookie Policy): the Meta Pixel, only after the visitor allows it (public/assets/website/consent.js),
            // and Cloudflare Web Analytics, which counts visits without cookies when it is turned on in Cloudflare.
            if ($request->routeIs('home', 'website.*')) {
                $policy = str_replace('script-src ', 'script-src https://connect.facebook.net https://static.cloudflareinsights.com ', $policy);
            }
            // Add WhatsApp Number: the Facebook JS SDK runs Embedded Signup for the official WhatsApp Business API.
            if ($request->routeIs('admin.whatsapp.connect-whatsapp-account')) {
                $policy = str_replace('script-src ', 'script-src https://connect.facebook.net ', $policy);
            }
            $response->headers->set('Content-Security-Policy', $policy);
        }
        if ($request->isSecure() && config('launch.security_headers.hsts')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
