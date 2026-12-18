<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Website sign-ins: ends a revoked or expired sign-in, and keeps an active one going.
 * Also runs on the website's own API calls (they share the browser session); the mobile app's token calls have no session and are skipped.
 */
class EnsureWebSessionActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession() || ! Auth::check()) {
            return $next($request);
        }
        // SECURITY (second pass): a suspended or deactivated account is signed out at its next click.
        if (Auth::user()->status !== 'active') {
            return $this->signOut($request, 'This account is not active. Please contact support.');
        }
        $token = $request->session()->get('web_session_token');
        if (! $token) {
            return $next($request);
        }
        $session = DB::table('user_sessions')->where('user_id', Auth::id())->where('token_id', $token)->first();
        if (! $session || $session->revoked_at || ($session->expires_at && now()->greaterThanOrEqualTo($session->expires_at))) {
            return $this->signOut($request, 'This session was revoked or expired. Please sign in again.');
        }
        $now = now();
        $checkpoint = $now->copy()->subMinute();
        if (! $session->last_activity_at || $checkpoint->greaterThan($session->last_activity_at)) {
            // Activity keeps the sign-in going: it ends after the session lifetime without activity, like the browser session itself.
            // (It used to end a fixed time after sign-in, which signed people out mid-work, e.g. on return from connecting Instagram.)
            DB::table('user_sessions')->where('id', $session->id)->whereNull('revoked_at')
                ->where(fn ($query) => $query->whereNull('last_activity_at')->orWhere('last_activity_at', '<', $checkpoint))
                ->update(['last_activity_at' => $now, 'expires_at' => $now->copy()->addMinutes((int) config('session.lifetime', 120)), 'updated_at' => $now]);
        }

        return $next($request);
    }

    private function signOut(Request $request, string $message): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->is('api/*')
            ? response()->json(['success' => false, 'message' => $message, 'error' => ['code' => 'SESSION_ENDED']], 401)
            : redirect('/login')->withErrors(['login' => $message]);
    }
}
