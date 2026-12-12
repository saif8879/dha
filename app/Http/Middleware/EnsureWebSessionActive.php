<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureWebSessionActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }
        // SECURITY (second pass): a suspended or deactivated account is signed out at its next click.
        if (Auth::user()->status !== 'active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->withErrors(['login' => 'This account is not active. Please contact support.']);
        }
        $token = $request->session()->get('web_session_token');
        if (! $token) {
            return $next($request);
        }
        $session = DB::table('user_sessions')->where('user_id', Auth::id())->where('token_id', $token)->first();
        if (! $session || $session->revoked_at || ($session->expires_at && now()->greaterThanOrEqualTo($session->expires_at))) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->withErrors(['login' => 'This session was revoked or expired. Please sign in again.']);
        }
        $now = now();
        $checkpoint = $now->copy()->subMinute();
        if (! $session->last_activity_at || $checkpoint->greaterThan($session->last_activity_at)) {
            DB::table('user_sessions')->where('id', $session->id)->whereNull('revoked_at')
                ->where(fn ($query) => $query->whereNull('last_activity_at')->orWhere('last_activity_at', '<', $checkpoint))
                ->update(['last_activity_at' => $now, 'updated_at' => $now]);
        }

        return $next($request);
    }
}
