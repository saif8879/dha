<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\WebAuthenticationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function create()
    {
        if (Auth::user()?->platform_role === 'super_admin' && Auth::user()->status === 'active') {
            return redirect()->route('platform-admin.dashboard');
        }

        return view('admin-panel.auth.login');
    }

    public function store(Request $request, WebAuthenticationService $auth)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:1024'],
            'two_factor_code' => ['nullable', 'string', 'max:20'],
        ]);
        // SECURITY: per-account lock (5 wrong tries = 15 minutes) on top of the per-IP route throttle.
        $lockKey = 'platform-admin-login:'.sha1(Str::lower($credentials['email']));
        if (RateLimiter::tooManyAttempts($lockKey, 5)) {
            return back()->withErrors(['email' => 'Too many attempts. Please try again in 15 minutes.'])->onlyInput('email');
        }
        $attempt = ['email' => $credentials['email'], 'password' => $credentials['password'], 'platform_role' => 'super_admin', 'status' => 'active'];
        if (! Auth::validate($attempt)) {
            RateLimiter::hit($lockKey, 900);

            return back()->withErrors(['email' => 'Invalid super-admin credentials.'])->onlyInput('email');
        }
        $user = User::where('email', $credentials['email'])->where('platform_role', 'super_admin')->where('status', 'active')->firstOrFail();
        // SECURITY: a super admin who has turned on an authenticator must also enter its code.
        if ($user->two_factor_confirmed_at && ! $auth->verifySecondFactor($user, (string) ($credentials['two_factor_code'] ?? ''))) {
            RateLimiter::hit($lockKey, 900);

            return back()->withErrors(['two_factor_code' => 'Enter a valid authenticator or recovery code.'])->onlyInput('email');
        }
        RateLimiter::clear($lockKey);
        // No "remember me" cookie for the platform control center.
        Auth::login($user, false);
        $request->session()->regenerate();
        $auth->recordWebSession($user, $request);

        return redirect()->intended(route('platform-admin.dashboard'));
    }

    public function destroy(Request $request)
    {
        if ($token = $request->session()->get('web_session_token')) {
            DB::table('user_sessions')->where('user_id', Auth::id())->where('token_id', $token)
                ->update(['revoked_at' => now(), 'updated_at' => now()]);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('platform-admin.login');
    }
}
