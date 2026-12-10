<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Services\Auth\WebAuthenticationService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * SECURITY (second pass): lets a super admin turn on an authenticator app from inside the control
 * center. Before this there was no way to do it there, so the most powerful account on the platform
 * was protected by a password only.
 */
class TwoFactorController extends Controller
{
    public function __construct(private readonly WebAuthenticationService $auth) {}

    public function show(Request $request): View
    {
        $user = $request->user();
        $enabled = (bool) $user->two_factor_confirmed_at;
        $qrSvg = null;
        $secret = null;
        if (! $enabled) {
            // A half-finished setup whose one-time recovery codes are no longer in this session starts again.
            if ($user->two_factor_secret && ! $request->session()->has('platform_admin_recovery_codes')) {
                $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null])->save();
            }
            $setup = $this->auth->beginTwoFactor($user);
            if ($setup['recovery_codes'] !== []) {
                $request->session()->put('platform_admin_recovery_codes', $setup['recovery_codes']);
            }
            $secret = $setup['secret'];
            $qrSvg = (new Writer(new ImageRenderer(new RendererStyle(220, 2), new SvgImageBackEnd)))->writeString($setup['otpauth_url']);
        }

        return view('admin-panel.auth.two-factor', [
            'enabled' => $enabled,
            'qrSvg' => $qrSvg,
            'secret' => $secret,
            'required' => (bool) config('launch.super_admin_require_2fa'),
            'recoveryCodes' => (array) $request->session()->get('recovery_codes', []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $key = '2fa:platform-setup:'.$request->user()->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['code' => 'Too many wrong codes. Please wait 5 minutes.']);
        }
        if (! $this->auth->confirmTwoFactor($request->user(), $data['code'])) {
            RateLimiter::hit($key, 300);

            return back()->withErrors(['code' => 'That code is not correct. Check the time on your phone and try again.']);
        }
        RateLimiter::clear($key);
        $codes = (array) $request->session()->pull('platform_admin_recovery_codes', []);

        return redirect()->route('platform-admin.security.two-factor')
            ->with('success', 'Two-factor is now ON for your account.')
            ->with('recovery_codes', $codes);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'min:6', 'max:20']]);
        $key = '2fa:platform-disable:'.$request->user()->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['code' => 'Too many wrong codes. Please wait 5 minutes.']);
        }
        if (! $request->user()->two_factor_confirmed_at || ! $this->auth->disableTwoFactor($request->user(), $data['code'])) {
            RateLimiter::hit($key, 300);

            return back()->withErrors(['code' => 'Enter a valid authenticator or recovery code.']);
        }
        RateLimiter::clear($key);

        return redirect()->route('platform-admin.security.two-factor')->with('success', 'Two-factor was turned off. Set it up again to keep the control center safe.');
    }
}
