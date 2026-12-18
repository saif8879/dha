<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\GoogleSignIn;
use App\Services\Auth\WebAuthenticationService;
use App\Services\Notifications\MemberNotifier;
use App\Support\TwoFactorReminder;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthenticationController extends Controller
{
    /** Simple wording for the name and contact fields. Shared with the registration form. */
    public const CONTACT_MESSAGES = [
        'name.regex' => 'Use only letters, spaces, dots, hyphens and apostrophes in the name.',
        'name.max' => 'The name can have up to 100 characters.',
        'email.email' => 'Enter a valid email address, for example name@company.com.',
        'mobile.regex' => 'Enter a 10-digit mobile number without the country code.',
        'mobile_country_code.regex' => 'Choose a valid country code, for example +91.',
    ];

    private const OTP_SENT = 'If these details belong to an active account, a login code was sent. No code? Check the details, or create an account.';

    public function __construct(private readonly WebAuthenticationService $auth) {}

    public function showLoginForm(): View|RedirectResponse
    {
        if ($home = $this->auth->signedInHome(Auth::user())) {
            return redirect($home);
        }

        return view('admin.authentication.login-email-or-mobile');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['login' => ['required', 'string', 'max:190', function (string $field, mixed $value, \Closure $fail): void {
            $value = trim((string) $value);
            if (! filter_var($value, FILTER_VALIDATE_EMAIL) && ! preg_match('/^\+?[0-9][0-9 ()-]{6,18}[0-9]$/', $value)) {
                $fail('Enter a valid email address or mobile number.');
            }
        }]]);
        $login = trim($data['login']);
        // A fresh sign-in drops any earlier "link this Google account" offer.
        $request->session()->forget('google_link');
        // SECURITY: match by email OR by mobile, never both. The old OR query also matched any user
        // whose mobile was an empty string when an email was typed.
        $digits = preg_replace('/\D+/', '', $login);
        $user = filter_var($login, FILTER_VALIDATE_EMAIL)
            ? User::whereRaw('LOWER(email) = ?', [Str::lower($login)])->first()
            : (strlen($digits) >= 8 ? User::where('mobile', $digits)->first() : null);
        if (! $user || $user->status !== 'active') {
            // SECURITY: the answer is the same as for a real account, so the form does not reveal who has one.
            try {
                $this->auth->pretendOtp($login, $request);
            } catch (\RuntimeException $e) {
                return back()->withInput()->withErrors(['login' => $e->getMessage()]);
            }
            $request->session()->forget(['login_user_id', 'login_channel', 'login_otp_request_id']);
            $request->session()->put('login_unknown', ['login' => $login, 'at' => now()->getTimestamp()]);

            return redirect()->away(route('admin.authentication.otp-verification', absolute: false))->with('status', self::OTP_SENT);
        }
        $request->session()->forget('login_unknown');
        $channel = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'mobile';
        $destination = $channel === 'email' ? $user->email : $user->mobile;
        try {
            $result = $this->auth->requestOtp($user, $channel, (string) $destination, 'login', $request);
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['login' => $e->getMessage()]);
        }
        $request->session()->put([
            'login_user_id' => $user->id,
            'login_channel' => $channel,
            'login_otp_request_id' => $result['id'],
        ]);

        return redirect()->away(route('admin.authentication.otp-verification', absolute: false))->with('status', self::OTP_SENT)
            ->with('debug_otp', $result['debug_otp']);
    }

    public function showOtpForm(Request $request): View|RedirectResponse
    {
        if ($unknown = $request->session()->get('login_unknown')) {
            $age = max(0, now()->getTimestamp() - (int) $unknown['at']);

            return view('admin.authentication.otp-verification', [
                'twoFactorRequired' => false,
                'otpExpiresIn' => max(0, (int) config('auth_otp.expires_seconds', 300) - $age),
                'resendAvailableIn' => max(0, (int) config('auth_otp.resend_after_seconds', 60) - $age),
            ]);
        }
        if (! $request->session()->has(['login_user_id', 'login_channel', 'login_otp_request_id'])) {
            return redirect()->away(route('login', absolute: false));
        }

        $userId = (int) $request->session()->get('login_user_id');
        $otpRequest = DB::table('otp_requests')->where('user_id', $userId)->where('purpose', 'login')
            ->where('channel', $request->session()->get('login_channel'))
            ->where('id', $request->session()->get('login_otp_request_id'))->first();
        $otpExpiresIn = $otpRequest?->expires_at ? max(0, now()->diffInSeconds(Carbon::parse($otpRequest->expires_at), false)) : 0;
        $resendAvailableIn = $otpRequest?->created_at ? max(0, now()->diffInSeconds(
            Carbon::parse($otpRequest->created_at)->addSeconds((int) config('auth_otp.resend_after_seconds', 60)),
            false
        )) : 0;

        return view('admin.authentication.otp-verification', [
            'twoFactorRequired' => (bool) User::find($userId)?->two_factor_confirmed_at,
            'otpExpiresIn' => $otpExpiresIn,
            'resendAvailableIn' => $resendAvailableIn,
        ]);
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        if ($unknown = $request->session()->get('login_unknown')) {
            try {
                $this->auth->pretendOtp($unknown['login'], $request);
            } catch (\RuntimeException $e) {
                return back()->withErrors(['otp' => $e->getMessage()]);
            }
            $request->session()->put('login_unknown.at', now()->getTimestamp());

            return back()->with('status', 'A new code was sent. Use the latest code only.');
        }
        $user = User::find($request->session()->get('login_user_id'));
        $channel = (string) $request->session()->get('login_channel');
        if (! $user || $user->status !== 'active' || ! in_array($channel, ['email', 'mobile'], true)) {
            return redirect()->away(route('login', absolute: false))->withErrors(['login' => 'Login session expired.']);
        }

        $destination = $channel === 'email' ? $user->email : $user->mobile;
        if (! $destination) {
            return back()->withErrors(['otp' => 'Verification destination is unavailable.']);
        }

        try {
            $result = $this->auth->requestOtp($user, $channel, (string) $destination, 'login', $request);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['otp' => $e->getMessage()]);
        }

        $request->session()->put('login_otp_request_id', $result['id']);

        return back()->with('status', 'A new code was sent. Use the latest code only.')
            ->with('debug_otp', $result['debug_otp']);
    }

    // public function verifyOtp(Request $request): RedirectResponse
    // {
    //     $user = User::find($request->session()->get('login_user_id'));
    //     $channel = $request->session()->get('login_channel');
    //     $requestId = (int) $request->session()->get('login_otp_request_id');
    //     if (! $user || $user->status !== 'active' || ! $requestId || ! in_array($channel, ['email', 'mobile'], true)) {
    //         return redirect()->route('login')->withErrors(['login' => 'Login session expired.']);
    //     }
    //     $rules = ['otp' => ['required', 'digits:6']];
    //     if ($user->two_factor_confirmed_at) {
    //         $rules['two_factor_code'] = ['required', 'string', 'min:6', 'max:20'];
    //     }
    //     $data = $request->validate($rules);
    //     if (! $this->auth->verifyOtp($user, 'login', $data['otp'], $channel, $requestId)) {
    //         return back()->withErrors(['otp' => 'Invalid or expired OTP code.']);
    //     }
    //     if ($user->two_factor_confirmed_at && ! $this->auth->verifySecondFactor($user, $data['two_factor_code'])) {
    //         return back()->withErrors(['two_factor_code' => 'Valid authenticator or recovery code required.']);
    //     }
    //     Auth::login($user);
    //     $request->session()->regenerate();
    //     $this->auth->recordWebSession($user, $request);
    //     $request->session()->forget(['login_user_id', 'login_channel', 'login_otp_request_id']);
    //     $profile = DB::table('registration_profiles')->where('user_id', $user->id)->first();
    //     if (! $user->onboarding_completed_at && $profile) {
    //         return redirect($this->resumeRoute((int) $profile->onboarding_step));
    //     }

    //     return redirect()->intended(route('admin.dashboard.owner-dashboard'));
    // }

    public function verifyOtp(Request $request): RedirectResponse
{
    if ($request->session()->has('login_unknown')) {
        $request->validate(['otp' => ['required', 'digits:6']]);

        return back()->withErrors(['otp' => 'Invalid or expired OTP code.']);
    }

    $user = User::find($request->session()->get('login_user_id'));

    $channel = $request->session()->get('login_channel');

    $requestId = (int) $request->session()->get('login_otp_request_id');

    if (
        ! $user ||
        $user->status !== 'active' ||
        ! $requestId ||
        ! in_array($channel, ['email', 'mobile'], true)
    ) {
        return redirect()
            ->away(route('login', absolute: false))
            ->withErrors([
                'login' => 'Login session expired.'
            ]);
    }

    $rules = [
        'otp' => ['required', 'digits:6'],
    ];

    if ($user->two_factor_confirmed_at) {
        $rules['two_factor_code'] = [
            'required',
            'string',
            'min:6',
            'max:20'
        ];
    }

    $data = $request->validate($rules);

    if (
        ! $this->auth->verifyOtp(
            $user,
            'login',
            $data['otp'],
            $channel,
            $requestId
        )
    ) {
        return back()->withErrors([
            'otp' => 'Invalid or expired OTP code.'
        ]);
    }

    // Verify 2FA if enabled
    if (
        $user->two_factor_confirmed_at &&
        ! $this->auth->verifySecondFactor(
            $user,
            $data['two_factor_code']
        )
    ) {
        return back()->withErrors([
            'two_factor_code' => 'Valid authenticator or recovery code required.'
        ]);
    }

    // The code went to the account's current email or mobile (checked above), so that contact is now verified.
    $this->auth->markContactVerified($user, $channel, (string) ($channel === 'email' ? $user->email : $user->mobile));
    // Arrived from "Continue with Google" with an unverified email: link that Google account now.
    if ($channel === 'email') {
        app(GoogleSignIn::class)->linkAfterEmailCode($user, $request);
    }

    return $this->auth->completeLogin($user, $request);
}

    public function logout(Request $request): RedirectResponse
    {
        if ($token = $request->session()->get('web_session_token')) {
            DB::table('user_sessions')->where('user_id', Auth::id())->where('token_id', $token)->update(['revoked_at' => now(), 'updated_at' => now()]);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // The browser drops its saved copies of the private pages, so Back cannot show them after logout.
        return redirect()->route('login')->withHeaders(['Clear-Site-Data' => '"cache"']);
    }

    public function showForgotForm(): View
    {
        return view('admin.authentication.forgot-recover-access');
    }

    public function sendRecoveryOtp(Request $request): RedirectResponse
    {
        return $this->login($request);
    }

    public function showSessions(Request $request): View
    {
        $token = $request->session()->get('web_session_token');
        $sessions = DB::table('user_sessions')->where('user_id', $request->user()->id)->whereNull('revoked_at')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->orderByDesc('last_activity_at')->get()
            ->map(fn ($s) => tap($s, fn ($row) => $row->is_current = hash_equals((string) $row->token_id, (string) $token)));
        $devices = DB::table('user_devices')->where('user_id', $request->user()->id)->orderByDesc('last_seen_at')->get();

        return view('admin.authentication.session-device-management', compact('sessions', 'devices'));
    }

    public function revokeSession(Request $request, int $id): RedirectResponse
    {
        if (! $this->auth->revoke($request->user(), $id)) {
            return back()->withErrors(['session' => 'Session is already revoked or unavailable.']);
        }
        $current = DB::table('user_sessions')->where('id', $id)->value('token_id');
        if ($current && hash_equals((string) $current, (string) $request->session()->get('web_session_token'))) {
            return $this->logout($request);
        }

        return back()->with('success', 'Session revoked immediately.');
    }

    /** One button: every other browser session and every mobile app sign-in of this person ends. */
    public function revokeOtherSessions(Request $request): RedirectResponse
    {
        $count = $this->auth->revokeOthers($request->user(), $request->session()->get('web_session_token'));

        return redirect()->route('admin.authentication.session-device-management')->with('success', $count > 0
            ? 'Signed out of every other device. Only this device is still signed in.'
            : 'No other device was signed in. Only this device is signed in.');
    }

    /** Session key: a new email or mobile waiting for its code (channel, value, OTP request id). */
    private const CONTACT_CHANGE = 'profile_contact_change';

    public function showProfile(Request $request): View
    {
        $user = $request->user();
        $pending = $request->session()->get(self::CONTACT_CHANGE);

        return view('admin.authentication.profile-security', [
            'user' => $user,
            'pendingContact' => is_array($pending) ? ['channel' => $pending['channel'], 'shown' => $this->maskContact((string) $pending['value'])] : null,
        ]);
    }

    /**
     * The name is saved at once. A new email or mobile (the login keys) is saved only after the code sent to
     * that new email or mobile is entered: the code goes through the same OTP service as the login.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'regex:/^[\pL\pM .\'-]+$/u'], 'email' => ['nullable', 'email', 'max:190', 'unique:users,email,'.auth()->id()], 'mobile' => ['nullable', 'regex:/^[0-9]{10}$/', 'unique:users,mobile,'.auth()->id()], 'two_factor_code' => ['nullable', 'string', 'max:20']], self::CONTACT_MESSAGES);
        $user = $request->user();
        $email = Str::lower(trim((string) ($data['email'] ?? '')));
        $mobile = (string) ($data['mobile'] ?? '');
        $emailChanged = $request->has('email') && $email !== Str::lower((string) $user->email);
        $mobileChanged = $request->has('mobile') && $mobile !== (string) $user->mobile;
        if ($emailChanged && $mobileChanged) {
            return back()->withInput()->withErrors(['email' => 'Change your email or your mobile number, one at a time. Each needs its own code.']);
        }
        // SECURITY: email/mobile are the login keys. With two-factor on, changing them needs the authenticator code.
        if (($emailChanged || $mobileChanged) && $user->two_factor_confirmed_at
            && ! $this->auth->verifySecondFactor($user, (string) ($data['two_factor_code'] ?? ''))) {
            return back()->withInput()->withErrors(['two_factor_code' => 'Enter your authenticator code to change email or mobile.']);
        }
        $user->forceFill(['name' => $data['name']])->save();
        if (! $emailChanged && ! $mobileChanged) {
            return back()->with('success', 'Profile updated successfully.');
        }

        $channel = $emailChanged ? 'email' : 'mobile';
        $value = $emailChanged ? $email : $mobile;
        $label = $channel === 'email' ? 'email' : 'mobile number';
        if ($value === '') {
            // Removing a contact needs no code, but one way to sign in must stay.
            if (blank($channel === 'email' ? $user->mobile : $user->email)) {
                return back()->withInput()->withErrors([$channel => 'Keep at least one of your email or mobile number: you sign in with it.']);
            }
            $user->forceFill([$channel => null, $channel.'_verified_at' => null])->save();

            return back()->with('success', 'Your '.$label.' was removed.');
        }
        try {
            $sent = $this->auth->requestOtp($user, $channel, $value, 'contact_change', $request);
        } catch (\RuntimeException $e) {
            $reason = str_contains($e->getMessage(), 'wait') || str_contains($e->getMessage(), 'Too many')
                ? $e->getMessage()
                : 'We could not send a code to this '.$label.' right now, so it was not changed. Please try again later or contact support.';

            return back()->withInput()->withErrors([$channel => $reason]);
        }
        $request->session()->put(self::CONTACT_CHANGE, ['channel' => $channel, 'value' => $value, 'request_id' => (int) $sent['id']]);

        return back()->with('success', 'We sent a 6-digit code to '.$this->maskContact($value).'. Enter it below to finish changing your '.$label.'.')
            ->with('debug_otp', $sent['debug_otp']);
    }

    /** Step 2: the code from the new email or mobile. Only then is the new contact saved, already verified. */
    public function verifyContactChange(Request $request): RedirectResponse
    {
        $data = $request->validate(['otp' => ['required', 'digits:6']], ['otp.digits' => 'Enter the 6-digit code.', 'otp.required' => 'Enter the 6-digit code.']);
        $user = $request->user();
        $pending = $request->session()->get(self::CONTACT_CHANGE);
        if (! is_array($pending) || ! in_array($pending['channel'] ?? null, ['email', 'mobile'], true)) {
            return back()->withErrors(['otp' => 'Please enter the new email or mobile number again to get a code.']);
        }
        $channel = $pending['channel'];
        $value = (string) $pending['value'];
        // The code must be the latest one sent for this change, to this exact new contact.
        $latest = DB::table('otp_requests')->where('user_id', $user->id)->where('purpose', 'contact_change')->where('channel', $channel)->latest('id')->first(['id', 'destination']);
        if (! $latest || (int) $latest->id !== (int) $pending['request_id'] || $latest->destination !== $value) {
            return back()->withErrors(['otp' => 'This code is no longer valid. Please ask for a new code.']);
        }
        if (! $this->auth->verifyOtp($user, 'contact_change', $data['otp'], $channel)) {
            return back()->withErrors(['otp' => 'Wrong or expired code. Please check it, or ask for a new code.']);
        }
        $taken = User::query()->whereKeyNot($user->id)->when($channel === 'email',
            fn ($q) => $q->whereRaw('LOWER(email) = ?', [$value]), fn ($q) => $q->where('mobile', $value))->exists();
        if ($taken) {
            $request->session()->forget(self::CONTACT_CHANGE);

            return back()->withErrors([$channel => 'This '.($channel === 'email' ? 'email' : 'mobile number').' is already used by another account.']);
        }
        $user->forceFill([$channel => $value, $channel.'_verified_at' => now()])->save();
        $request->session()->forget(self::CONTACT_CHANGE);

        return back()->with('success', $channel === 'email' ? 'Your email was changed and verified.' : 'Your mobile number was changed and verified.');
    }

    public function cancelContactChange(Request $request): RedirectResponse
    {
        $request->session()->forget(self::CONTACT_CHANGE);

        return back()->with('success', 'The change was cancelled. Your email and mobile number stay as they were.');
    }

    /** Hides the "turn on two-factor" reminder for 30 days. */
    public function dismissTwoFactorReminder(Request $request): RedirectResponse
    {
        if (! TwoFactorReminder::dismiss($request->user())) {
            return back()->with('error', 'The reminder setting is temporarily unavailable. Please try again later.');
        }

        return back()->with('success', 'Reminder hidden for '.TwoFactorReminder::HIDE_DAYS.' days. You can turn on two-factor any time on My Profile.');
    }

    private function maskContact(string $value): string
    {
        $at = strpos($value, '@');

        return $at !== false ? substr($value, 0, 1).'***'.substr($value, $at) : str_repeat('*', max(0, strlen($value) - 4)).substr($value, -4);
    }

    public function setupTwoFactor(Request $request): View
    {
        $setup = $this->auth->beginTwoFactor($request->user());
        $renderer = new ImageRenderer(new RendererStyle(240, 2), new SvgImageBackEnd);
        $qrSvg = (new Writer($renderer))->writeString($setup['otpauth_url']);
        $request->session()->put('two_factor_recovery_codes', $setup['recovery_codes']);

        return view('admin.authentication.two-factor-setup', compact('setup', 'qrSvg'));
    }

    public function verifyTwoFactor(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        if (! $this->auth->confirmTwoFactor($request->user(), $data['code'])) {
            return back()->withErrors(['code' => 'Invalid authenticator code.']);
        }

        return redirect()->route('admin.authentication.2fa.recovery-codes')->with('success', 'Two-factor authentication enabled.');
    }

    public function disableTwoFactor(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'min:6', 'max:20']]);
        if (! $this->auth->disableTwoFactor($request->user(), $data['code'])) {
            return back()->withErrors(['code' => 'Valid authenticator or recovery code required.']);
        }

        return back()->with('success', 'Two-factor authentication disabled.');
    }

    public function recoveryCodes(Request $request): View
    {
        $codes = $request->session()->pull('two_factor_recovery_codes', []);

        return view('admin.authentication.two-factor-recovery-codes', compact('codes'));
    }

    public function showNotifications(): View
    {
        $events = collect(MemberNotifier::EVENTS)->map(fn (array $event, string $type) => ['title' => $event[0], 'description' => $event[1],
            'enabled' => MemberNotifier::wants((int) auth()->id(), (int) session('active_business_id'), $type)])->all();

        return view('admin.authentication.notification-preferences', compact('events'));
    }

    public function updateNotifications(Request $request): RedirectResponse
    {
        $request->validate(['events' => ['nullable', 'array'], 'events.*' => ['boolean']]);
        foreach (array_keys(MemberNotifier::EVENTS) as $type) {
            DB::table('notification_preferences')->updateOrInsert(['user_id' => auth()->id(), 'business_id' => session('active_business_id'), 'notification_type' => $type],
                ['in_app_enabled' => $request->boolean('events.'.$type) ? '1' : '0', 'updated_at' => now(), 'created_at' => now()]);
        }

        return back()->with('success', 'Notification preferences saved.');
    }

    public function showDisplayPreferences(): View
    {
        $languages = DB::table('languages')->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $preferences = DB::table('user_ui_preferences')->where('user_id', auth()->id())->first();

        return view('admin.authentication.display-preferences', compact('languages', 'preferences'));
    }

    public function updateDisplayPreferences(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'preferred_language_id' => ['required', 'integer', 'exists:languages,id'],
            'layout_density' => ['required', 'in:comfortable,compact'],
            'sidebar_mode' => ['required', 'in:expanded,collapsed'],
            'theme' => ['required', 'in:light,dark,system'],
        ]);
        abort_unless(DB::table('languages')->where('id', $data['preferred_language_id'])->where('is_active', true)->exists(), 422, 'Selected language is unavailable.');
        $request->user()->update(['preferred_language_id' => $data['preferred_language_id']]);
        DB::table('user_ui_preferences')->updateOrInsert(['user_id' => $request->user()->id], [
            'layout_density' => $data['layout_density'], 'sidebar_mode' => $data['sidebar_mode'], 'theme' => $data['theme'],
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('success', 'Language and layout preferences saved.');
    }
}
