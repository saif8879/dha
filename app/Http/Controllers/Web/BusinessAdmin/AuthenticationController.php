<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\WebAuthenticationService;
use App\Services\Notifications\MemberNotifier;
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

            return redirect()->route('admin.authentication.otp-verification')->with('status', self::OTP_SENT);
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

        return redirect()->route('admin.authentication.otp-verification')->with('status', self::OTP_SENT)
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
            return redirect()->route('admin.authentication.login-email-or-mobile');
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
            return redirect()->route('admin.authentication.login-email-or-mobile')->withErrors(['login' => 'Login session expired.']);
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
    //         return redirect()->route('admin.authentication.login-email-or-mobile')->withErrors(['login' => 'Login session expired.']);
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
            ->route('admin.authentication.login-email-or-mobile')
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

    // Login user
    Auth::login($user);

    $request->session()->regenerate();

    $this->auth->recordWebSession($user, $request);

    $request->session()->forget([
        'login_user_id',
        'login_channel',
        'login_otp_request_id'
    ]);

    $profile = DB::table('registration_profiles')
        ->where('user_id', $user->id)
        ->first();

    if (! $user->onboarding_completed_at && $profile) {
        return redirect(
            $this->resumeRoute((int) $profile->onboarding_step)
        );
    }

    return redirect()->intended(
        route('admin.dashboard.owner-dashboard')
    );
}

    public function logout(Request $request): RedirectResponse
    {
        if ($token = $request->session()->get('web_session_token')) {
            DB::table('user_sessions')->where('user_id', Auth::id())->where('token_id', $token)->update(['revoked_at' => now(), 'updated_at' => now()]);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.authentication.login-email-or-mobile');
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

    public function showProfile(): View
    {
        return view('admin.authentication.profile-security', ['user' => auth()->user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'regex:/^[\pL\pM .\'-]+$/u'], 'email' => ['nullable', 'email', 'max:190', 'unique:users,email,'.auth()->id()], 'mobile' => ['nullable', 'regex:/^[0-9]{10}$/', 'unique:users,mobile,'.auth()->id()], 'two_factor_code' => ['nullable', 'string', 'max:20']], self::CONTACT_MESSAGES);
        $user = $request->user();
        $emailChanged = array_key_exists('email', $data) && Str::lower((string) $data['email']) !== Str::lower((string) $user->email);
        $mobileChanged = array_key_exists('mobile', $data) && (string) $data['mobile'] !== (string) $user->mobile;
        // SECURITY: email/mobile are the login keys. With two-factor on, changing them needs the
        // authenticator code, and a changed contact is marked unverified again.
        if (($emailChanged || $mobileChanged) && $user->two_factor_confirmed_at
            && ! $this->auth->verifySecondFactor($user, (string) ($data['two_factor_code'] ?? ''))) {
            return back()->withInput()->withErrors(['two_factor_code' => 'Enter your authenticator code to change email or mobile.']);
        }
        unset($data['two_factor_code']);
        if ($emailChanged) {
            $data['email_verified_at'] = null;
        }
        if ($mobileChanged) {
            $data['mobile_verified_at'] = null;
        }
        $user->forceFill($data)->save();

        return back()->with('success', 'Profile updated successfully.');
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

    private function resumeRoute(int $step): string
    {
        return match (true) {
            $step < 4 => route('admin.registration-onboarding.organization-setup'),
            $step < 5 => route('admin.registration-onboarding.customer-source-selection'),
            $step < 6 => route('admin.registration-onboarding.active-dhanode-tools'),
            $step < 8 => route('admin.registration-onboarding.discovery-source-company-role'),
            default => route('admin.registration-onboarding.registration-complete'),
        };
    }
}
