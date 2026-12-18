<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\WebAuthenticationService;
use App\Services\Billing\MonthlyBundle;
use App\Services\Billing\PlanCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WebRegistrationController extends Controller
{
    public function __construct(private readonly WebAuthenticationService $auth) {}

    public function show(Request $request): View|RedirectResponse
    {
        // "Start Grow" (or another package) on the pricing page sends ?plan=grow: open Billing with that package picked.
        $plan = strtolower((string) $request->query('plan'));
        $planPage = $plan === PlanCatalogService::TRIAL || MonthlyBundle::has($plan)
            ? route('admin.billing-credits.plan-comparison', ['plan' => $plan]) : null;
        if ($home = $this->auth->signedInHome($request->user())) {
            return redirect($planPage ?? $home);
        }
        if ($planPage) {
            // A new customer signs in after registering; the first sign-in then opens Billing with the package.
            $request->session()->put('url.intended', $planPage);
        }

        return view('admin.registration-onboarding.registration-start', ['pendingUser' => $this->pendingUser($request)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'regex:/^[\pL\pM .\'-]+$/u'],
            'email' => ['nullable', 'email', 'max:190'],
            'mobile_country_code' => ['nullable', 'regex:/^\+[1-9][0-9]{0,3}$/'],
            'mobile' => ['nullable', 'regex:/^[0-9]{10}$/'],
            // Terms of Service section 2: 18 or older, and the policies accepted.
            'accept_terms' => ['accepted'],
        ], AuthenticationController::CONTACT_MESSAGES + ['accept_terms.accepted' => 'Please confirm that you are 18 or older and accept the Terms of Service and Privacy Policy.']);
        $request->session()->forget(['registration_user_id', 'registration_taken']);
        if (blank($data['email'] ?? null) && blank($data['mobile'] ?? null)) {
            return back()->withInput()->withErrors(['contact' => 'Enter an email address or mobile number.']);
        }

        $email = isset($data['email']) ? Str::lower(trim($data['email'])) : null;
        $mobile = isset($data['mobile']) ? preg_replace('/\D+/', '', $data['mobile']) : null;
        $existing = User::query()->when($email, fn ($q) => $q->where('email', $email))
            ->when($mobile, fn ($q) => $email ? $q->orWhere(fn ($qq) => $qq->where('mobile_country_code', $data['mobile_country_code'] ?? '+91')->where('mobile', $mobile)) : $q->where('mobile_country_code', $data['mobile_country_code'] ?? '+91')->where('mobile', $mobile))->first();
        if ($existing && $existing->status !== 'pending') {
            return $this->startForTakenContact($existing, $mobile ? 'mobile' : 'email', (string) ($mobile ?: $email), $request);
        }
        $countryCode = $data['mobile_country_code'] ?? '+91';
        if ($existing) {
            // SECURITY: a pending registration that already has a verified email or mobile cannot be
            // restarted with different details by someone else (pending-account takeover).
            $emailChanged = (string) $existing->email !== (string) $email;
            $mobileChanged = (filled($existing->mobile) ? $existing->mobile_country_code.$existing->mobile : '')
                !== (filled($mobile) ? $countryCode.$mobile : '');
            if (($existing->email_verified_at || $existing->mobile_verified_at) && ($emailChanged || $mobileChanged)) {
                return back()->withInput()->withErrors(['contact' => 'A registration with these details is already in progress. Use the same email and mobile.']);
            }
        }
        $user = $existing ?: User::create(['public_id' => (string) Str::ulid(), 'name' => $data['name'], 'email' => $email, 'mobile_country_code' => $countryCode, 'mobile' => $mobile, 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'pending']);
        $user->update(['name' => $data['name'], 'email' => $email, 'mobile_country_code' => $countryCode, 'mobile' => $mobile,
            'terms_accepted_at' => now(), 'terms_version' => (string) config('legal.version'), 'terms_accepted_via' => 'web_registration']);
        DB::table('registration_profiles')->updateOrInsert(['user_id' => $user->id], ['onboarding_step' => 1, 'completed_steps' => json_encode([]), 'created_at' => now(), 'updated_at' => now()]);
        $request->session()->put('registration_user_id', $user->id);
        $debug = [];
        $staticOtp = $this->staticOtp();
        $channel = $mobile ? 'mobile' : 'email';
        $destination = $mobile ?: $email;
        try {
            $debug[$channel] = $this->auth->requestOtp($user, $channel, $destination, 'registration', $request)['debug_otp'] ?? $staticOtp;
        } catch (\RuntimeException $e) {
            if ($staticOtp) {
                $debug[$channel] = $staticOtp;
            } else {
                return back()->withInput()->withErrors(['contact' => $e->getMessage()]);
            }
        }

        return redirect()->away(route('admin.registration-onboarding.verify-email-and-mobile', absolute: false))
            ->with('status', $mobile ? 'Verification code sent to your mobile number.' : 'Verification code sent to your email address.')
            ->with('debug_registration_otps', array_filter($debug));
    }

    /**
     * SECURITY: these details already have an account. Only a person who controls the contact learns that,
     * after entering the code. registration_user_id is never set here, so the onboarding steps stay closed.
     */
    private function startForTakenContact(User $existing, string $channel, string $destination, Request $request): RedirectResponse
    {
        $debug = null;
        try {
            $debug = $this->auth->requestOtp($existing, $channel, $destination, 'registration', $request)['debug_otp'];
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['contact' => $e->getMessage()]);
        }
        $request->session()->put('registration_taken', ['user_id' => $existing->id, 'channel' => $channel, 'destination' => $destination]);

        return redirect()->away(route('admin.registration-onboarding.verify-email-and-mobile', absolute: false))
            ->with('status', $channel === 'mobile' ? 'Verification code sent to your mobile number.' : 'Verification code sent to your email address.')
            ->with('debug_registration_otps', array_filter([$channel => $debug]));
    }

    /** The person being verified. For a taken contact this is only a stand-in that shows the typed contact. */
    private function pendingUser(Request $request): ?User
    {
        if ($taken = $request->session()->get('registration_taken')) {
            $user = new User([$taken['channel'] => $taken['destination']]);
            $user->id = $taken['user_id'];

            return $user;
        }

        return User::find($request->session()->get('registration_user_id'));
    }

    public function verifyForm(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->away(route('admin.registration-onboarding.registration-start', absolute: false));
        }

        $otpRequest = DB::table('otp_requests')->where('user_id', $user->id)->where('purpose', 'registration')
            ->whereNull('verified_at')->latest('id')->first();
        $otpExpiresIn = $otpRequest?->expires_at ? max(0, now()->diffInSeconds(Carbon::parse($otpRequest->expires_at), false)) : 0;
        $resendAvailableIn = $otpRequest?->created_at ? max(0, now()->diffInSeconds(
            Carbon::parse($otpRequest->created_at)->addSeconds((int) config('auth_otp.resend_after_seconds', 60)),
            false
        )) : 0;

        return view('admin.registration-onboarding.verify-email-and-mobile', compact('user', 'otpExpiresIn', 'resendAvailableIn'));
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->away(route('admin.registration-onboarding.registration-start', absolute: false))
                ->withErrors(['contact' => 'Registration session expired.']);
        }

        $data = $request->validate(['channel' => ['required', 'in:email,mobile']]);
        $destination = $data['channel'] === 'email' ? $user->email : $user->mobile;
        if (! $destination) {
            return back()->withErrors(['channel' => 'Selected verification channel is unavailable.']);
        }

        try {
            $this->auth->requestOtp(User::findOrFail($user->id), $data['channel'], (string) $destination, 'registration', $request);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['otp' => $e->getMessage()]);
        }

        return back()->with('status', 'A new verification code was sent.');
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->away(route('admin.registration-onboarding.registration-start', absolute: false))
                ->withErrors(['contact' => 'Registration session expired.']);
        }
        $data = $request->validate(['channel' => ['required', 'in:email,mobile'], 'otp' => ['required', 'digits:6']]);
        if (($data['channel'] === 'email' && ! $user->email) || ($data['channel'] === 'mobile' && ! $user->mobile)) {
            return back()->withErrors(['channel' => 'Selected verification channel is unavailable.']);
        }
        $verified = $this->auth->verifyOtp($user, 'registration', $data['otp'], $data['channel']);

        if (! $verified) {
            return back()->withErrors(['otp' => 'Invalid or expired OTP code.']);
        }
        if ($request->session()->pull('registration_taken')) {
            return redirect()->away(route('login', absolute: false))
                ->with('status', 'You already have a Dhanode account with these details. Please sign in.');
        }
        $user->forceFill([$data['channel'].'_verified_at' => now()])->save();
        DB::table('registration_profiles')->where('user_id', $user->id)->update(['onboarding_step' => 3, 'completed_steps' => json_encode(['contact_verification']), 'updated_at' => now()]);

        return redirect()->away(route('admin.registration-onboarding.organization-setup', absolute: false));
    }

    private function staticOtp(): ?string
    {
        // SECURITY: only with TEMPORARY_LOGIN_OTP_ENABLED=true on a local/testing server.
        if ($this->auth->testOtpAllowed()) {
            $code = config('auth_otp.temporary_code');

            return is_string($code) && preg_match('/^\d{6}$/', $code) ? $code : null;
        }

        return null;
    }
}
