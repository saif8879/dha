<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * SECURITY (second pass): works out the visitor's real IP address when the site is behind Cloudflare.
 *
 * Why: every rate limit (login, OTP, sign-up) and every "last login IP" / audit log uses the visitor IP.
 * Behind Cloudflare the server only sees Cloudflare's own IPs, so all visitors look like the same few
 * addresses: limits get shared between innocent users and an attacker, and the logs are useless after
 * an incident.
 *
 * How: the "CF-Connecting-IP" header is trusted ONLY when the TCP connection itself comes from one of
 * Cloudflare's published ranges. A visitor who reaches the server directly cannot fake it.
 * If the site is not behind Cloudflare this middleware changes nothing.
 * Switch off with TRUST_CLOUDFLARE_PROXY=false.
 */
class ResolveClientIp
{
    /** Cloudflare proxy ranges from https://www.cloudflare.com/ips/ (list dated 28 Sep 2023, checked 9 Dec 2026). */
    private const CLOUDFLARE_RANGES = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
        '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
        '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
        '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (config('launch.trust_cloudflare_proxy', true)) {
            $peer = (string) $request->server->get('REMOTE_ADDR', '');
            $visitor = trim((string) $request->headers->get('CF-Connecting-IP', ''));
            if ($peer !== '' && $visitor !== '' && filter_var($visitor, FILTER_VALIDATE_IP) && IpUtils::checkIp($peer, self::CLOUDFLARE_RANGES)) {
                $request->server->set('REMOTE_ADDR', $visitor);
                $request->attributes->set('trusted_ip_country', $request->headers->get('CF-IPCountry'));
                // Cloudflare also tells us whether the visitor used HTTPS (needed for secure cookies and HSTS
                // when Cloudflare talks to the server over plain HTTP).
                if (strtolower((string) $request->headers->get('X-Forwarded-Proto', '')) === 'https') {
                    $request->server->set('HTTPS', 'on');
                }
            }
        }

        return $next($request);
    }
}
