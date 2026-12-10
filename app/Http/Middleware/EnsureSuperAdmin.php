<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->check()) {
            return redirect()->route('platform-admin.login');
        }
        abort_unless(auth()->user()->platform_role === 'super_admin' && auth()->user()->status === 'active', 403);
        // SECURITY (second pass): a super admin must have an authenticator app turned on before using the
        // control center (switch: SUPER_ADMIN_REQUIRE_2FA). Until then only the setup page and logout open.
        if (config('launch.super_admin_require_2fa')
            && ! auth()->user()->two_factor_confirmed_at
            && ! $request->routeIs('platform-admin.security.*', 'platform-admin.logout')) {
            return redirect()->route('platform-admin.security.two-factor')
                ->with('error', 'Turn on two-factor (authenticator app) to continue.');
        }

        return $next($request);
    }
}
