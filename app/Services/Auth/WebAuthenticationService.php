<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Services\Audit\AccountActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use RuntimeException;

class WebAuthenticationService
{
    public function __construct(private readonly OtpDeliveryService $delivery) {}

    public function requestOtp(User $user, string $channel, string $destination, string $purpose, Request $request): array
    {
        $destination = $channel === 'email' ? trim($destination) : preg_replace('/\D+/', '', $destination);
        $key = 'web-otp:'.hash('sha256', Str::lower($destination).'|'.$purpose.'|'.$request->ip());
        $max = (int) config('auth_otp.max_requests', 5);
        if (RateLimiter::tooManyAttempts($key, $max)) {
            throw new RuntimeException('Too many OTP requests. Please try again later.');
        }

        $last = DB::table('otp_requests')->where('user_id', $user->id)->where('destination', $destination)
            ->where('purpose', $purpose)->latest('id')->first();
        $resendAfter = max(1, (int) config('auth_otp.resend_after_seconds', 60));
        if ($last && Carbon::parse($last->created_at)->addSeconds($resendAfter)->isFuture()) {
            throw new RuntimeException('Please wait before requesting another OTP.');
        }

        RateLimiter::hit($key, 900);
        // SECURITY: a fixed test OTP is used only when BOTH the environment is local/testing AND
        // TEMPORARY_LOGIN_OTP_ENABLED=true. A server left on APP_ENV=local no longer gets '123456'.
        $staticOtp = $this->testOtpAllowed() ? $this->testCode($user, $purpose) : null;
        $otp = ($staticOtp && preg_match('/^\d{6}$/', $staticOtp))
            ? $staticOtp
            : (string) random_int(100000, 999999);
        $id = DB::table('otp_requests')->insertGetId([
            'public_id' => (string) Str::ulid(), 'user_id' => $user->id, 'channel' => $channel,
            'destination' => $destination, 'purpose' => $purpose, 'otp_hash' => Hash::make($otp),
            'attempts' => 0, 'max_attempts' => 5, 'expires_at' => now()->addSeconds(max(1, (int) config('auth_otp.expires_seconds', 300))),
            'request_ip' => $request->ip(), 'user_agent' => Str::limit((string) $request->userAgent(), 1000, ''),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        try {
            $this->delivery->send($channel, $destination, $otp, $purpose);
            logger()->info('Web OTP delivery succeeded', ['request_id' => $id, 'channel' => $channel, 'purpose' => $purpose, 'destination' => $this->mask($destination)]);
        } catch (\Throwable $e) {
            if ($this->testOtpAllowed()) {
                logger()->info('Web OTP delivery simulated for local/testing environment', ['request_id' => $id, 'channel' => $channel, 'purpose' => $purpose, 'destination' => $this->mask($destination), 'error' => $e->getMessage()]);
            } else {
                DB::table('otp_requests')->where('id', $id)->delete();
                logger()->warning('Web OTP delivery failed', ['request_id' => $id, 'channel' => $channel, 'purpose' => $purpose, 'destination' => $this->mask($destination), 'provider_error' => class_basename($e)]);
                throw new RuntimeException('OTP could not be delivered right now. Please try again.');
            }
        }

        return ['id' => $id, 'debug_otp' => $this->testOtpAllowed() ? $otp : null];
    }

    /**
     * Login for a contact without an active account. It takes the same limits and gives the same messages as a
     * real request, so nobody can find out which contacts have an account.
     */
    public function pretendOtp(string $login, Request $request): void
    {
        $login = Str::lower(trim($login));
        $hash = hash('sha256', $login.'|login|'.$request->ip());
        if (RateLimiter::tooManyAttempts('web-otp:'.$hash, (int) config('auth_otp.max_requests', 5))) {
            throw new RuntimeException('Too many OTP requests. Please try again later.');
        }
        if (RateLimiter::tooManyAttempts('web-otp-wait:'.$hash, 1)) {
            throw new RuntimeException('Please wait before requesting another OTP.');
        }
        RateLimiter::hit('web-otp:'.$hash, 900);
        RateLimiter::hit('web-otp-wait:'.$hash, max(1, (int) config('auth_otp.resend_after_seconds', 60)));
        Hash::make((string) random_int(100000, 999999));
    }

    private function testCode(User $user, string $purpose): ?string
    {
        $code = config('auth_otp.business_login_code');
        if ($purpose === 'login' && $user->platform_role === 'user'
            && config('auth_otp.delivery_mode') === 'log'
            && is_string($code) && preg_match('/^[0-9]{6}$/D', $code)
            && $user->memberships()->where('employment_status', 'active')
                ->whereHas('role', fn ($role) => $role->where('is_active', true)
                    ->whereIn('code', ['business_admin', 'business_owner']))->exists()) {
            return $code;
        }

        return config('auth_otp.temporary_code');
    }

    public function testOtpAllowed(): bool
    {
        return (bool) config('auth_otp.temporary_enabled')
            && app()->environment(['local', 'testing'])
            && ! app()->isProduction();
    }

    public function verifyOtp(User $user, string $purpose, string $code, ?string $channel = null, ?int $requestId = null): bool
    {
        return DB::transaction(function () use ($user, $purpose, $code, $channel, $requestId) {
            // Check the newest request before checking its state. Consuming it must never revive an older code.
            $query = DB::table('otp_requests')->where('user_id', $user->id)->where('purpose', $purpose)
                ->latest('id')->lockForUpdate();
            if ($channel) {
                $query->where('channel', $channel);
            }
            $otp = $query->first();

            if (! $otp || $otp->verified_at || $otp->blocked_until || ! $otp->expires_at
                || Carbon::parse($otp->expires_at)->lessThanOrEqualTo(now())) {
                return false;
            }
            if ($requestId !== null) {
                $destination = $channel === 'email' ? trim((string) $user->email) : preg_replace('/\D+/', '', (string) $user->mobile);
                if ((int) $otp->id !== $requestId || $otp->destination !== $destination) {
                    return false;
                }
            }
            if ((int) $otp->attempts >= (int) $otp->max_attempts) {
                return false;
            }
            if (! Hash::check($code, $otp->otp_hash)) {
                DB::table('otp_requests')->where('id', $otp->id)->increment('attempts');

                return false;
            }
            DB::table('otp_requests')->where('id', $otp->id)->update(['verified_at' => now(), 'updated_at' => now()]);

            return true;
        });
    }

    /**
     * A correct code sent to the user's current email or mobile proves they own it. Before this, only the
     * sign-up code marked a contact verified, so someone who signed up by mobile and signs in by email code
     * kept an "unverified" email (and Google sign-in turned them away).
     */
    public function markContactVerified(User $user, string $channel, string $destination): void
    {
        if (! in_array($channel, ['email', 'mobile'], true) || $user->{$channel.'_verified_at'}) {
            return;
        }
        $normalise = fn (string $value): string => $channel === 'email' ? Str::lower(trim($value)) : (string) preg_replace('/\D+/', '', $value);
        $current = $normalise((string) ($channel === 'email' ? $user->email : $user->mobile));
        if ($current !== '' && hash_equals($current, $normalise($destination))) {
            $user->forceFill([$channel.'_verified_at' => now()])->save();
        }
    }

    public function verifySecondFactor(User $user, string $code): bool
    {
        if (! $user->two_factor_confirmed_at || ! $user->two_factor_secret) {
            return true;
        }
        if ((new Google2FA)->verifyKey($user->two_factor_secret, $code, 1)) {
            return true;
        }
        $codes = $user->two_factor_recovery_codes ?? [];
        foreach ($codes as $index => $hash) {
            if (Hash::check(Str::upper(trim($code)), $hash)) {
                unset($codes[$index]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }

    public function beginTwoFactor(User $user): array
    {
        $google = new Google2FA;
        $secret = $user->two_factor_secret ?: $google->generateSecretKey();
        $plainCodes = [];

        if (! $user->two_factor_secret) {
            $plainCodes = array_map(fn () => Str::upper(Str::random(10)), range(1, 8));
            $user->forceFill([
                'two_factor_secret' => $secret,
                'two_factor_recovery_codes' => array_map(fn ($code) => Hash::make($code), $plainCodes),
                'two_factor_confirmed_at' => null,
            ])->save();
        }

        return ['secret' => $secret, 'otpauth_url' => $google->getQRCodeUrl(config('app.name'), $user->email ?: $user->public_id, $secret), 'recovery_codes' => $plainCodes];
    }

    public function confirmTwoFactor(User $user, string $code): bool
    {
        if (! $user->two_factor_secret || ! (new Google2FA)->verifyKey($user->two_factor_secret, $code, 1)) {
            return false;
        }
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        return true;
    }

    public function disableTwoFactor(User $user, string $code): bool
    {
        if (! $this->verifySecondFactor($user, $code)) {
            return false;
        }
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();

        return true;
    }

    /**
     * Where a person who is already signed in goes instead of the sign-in page.
     * A super admin with no working business goes to the platform control center.
     * Null when they have no working business to open, so they can still sign in with another account.
     */
    public function signedInHome(?User $user): ?string
    {
        if (! $user || $user->status !== 'active') {
            return null;
        }
        if ($this->hasWorkingBusiness($user)) {
            return route('admin.dashboard.owner-dashboard');
        }

        return $user->platform_role === 'super_admin' ? route('platform-admin.dashboard') : null;
    }

    /** Shared by OTP and Google after the required identity checks have passed. */
    public function completeLogin(User $user, Request $request): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();
        $this->recordWebSession($user, $request);
        app(AccountActivityLog::class)->signedIn($user, $request, 'website');
        $request->session()->forget(['login_user_id', 'login_channel', 'login_otp_request_id', 'login_unknown']);

        // A super admin who belongs to no business has no business dashboard: before this they landed on
        // "Active business membership required." Open the platform control center instead.
        if ($user->platform_role === 'super_admin' && ! $this->hasWorkingBusiness($user)) {
            $request->session()->forget('url.intended');

            return redirect()->route('platform-admin.dashboard');
        }

        if (! $user->onboarding_completed_at) {
            $profile = DB::table('registration_profiles')->where('user_id', $user->id)->first();
            if ($profile) {
                $step = (int) $profile->onboarding_step;

                return redirect()->route('admin.registration-onboarding.'.match (true) {
                    $step < 4 => 'organization-setup',
                    $step < 5 => 'customer-source-selection',
                    $step < 6 => 'active-dhanode-tools',
                    $step < 8 => 'discovery-source-company-role',
                    default => 'registration-complete',
                });
            }
        }

        return redirect()->intended(route('admin.dashboard.owner-dashboard'));
    }

    /** An active membership in a business that is neither suspended nor deleted. */
    private function hasWorkingBusiness(User $user): bool
    {
        return DB::table('business_user')->join('businesses', 'businesses.id', '=', 'business_user.business_id')
            ->where('business_user.user_id', $user->id)->where('business_user.employment_status', 'active')
            ->where('businesses.status', '!=', 'suspended')->whereNull('businesses.deleted_at')->exists();
    }

    public function recordWebSession(User $user, Request $request): string
    {
        $token = hash('sha256', $request->session()->getId());
        DB::table('user_sessions')->updateOrInsert(['token_id' => $token], [
            'user_id' => $user->id, 'device_name' => $this->browserName((string) $request->userAgent()),
            'device_type' => 'desktop', 'platform' => 'web', 'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 2000, ''), 'last_activity_at' => now(),
            'expires_at' => now()->addMinutes((int) config('session.lifetime', 120)), 'revoked_at' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $request->session()->put('web_session_token', $token);
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();

        return $token;
    }

    public function revoke(User $user, int $sessionId): bool
    {
        $session = DB::table('user_sessions')->where('id', $sessionId)->where('user_id', $user->id)->whereNull('revoked_at')->first();
        if (! $session || DB::table('user_sessions')->where('id', $session->id)->whereNull('revoked_at')
            ->update(['revoked_at' => now(), 'updated_at' => now()]) !== 1) {
            return false;
        }
        // A mobile app session is a sign-in token: it is deleted too, so the app is really signed out.
        if (ctype_digit((string) $session->token_id)) {
            DB::table('personal_access_tokens')->where('id', (int) $session->token_id)
                ->where('tokenable_type', User::class)->where('tokenable_id', $user->id)->delete();
        }

        return true;
    }

    /**
     * "Sign out all other devices": every other website session and every mobile app sign-in of this person ends.
     * Only the website session in use now ($currentToken) stays. Returns how many devices were signed out.
     */
    public function revokeOthers(User $user, ?string $currentToken): int
    {
        return DB::transaction(function () use ($user, $currentToken): int {
            $others = DB::table('user_sessions')->where('user_id', $user->id)->whereNull('revoked_at')
                ->when(filled($currentToken), fn ($q) => $q->where('token_id', '!=', (string) $currentToken))
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->count();
            DB::table('user_sessions')->where('user_id', $user->id)->whereNull('revoked_at')
                ->when(filled($currentToken), fn ($q) => $q->where('token_id', '!=', (string) $currentToken))
                ->update(['revoked_at' => now(), 'updated_at' => now()]);
            // The website never signs in with these, so all of them go: app tokens and the codes that renew them.
            $tokens = DB::table('personal_access_tokens')->where('tokenable_type', User::class)->where('tokenable_id', $user->id)->delete();
            DB::table('api_refresh_tokens')->where('user_id', $user->id)->whereNull('revoked_at')->update(['revoked_at' => now(), 'updated_at' => now()]);

            return max($others, $tokens);
        });
    }

    private function browserName(string $ua): string
    {
        foreach (['Edg' => 'Microsoft Edge', 'Chrome' => 'Google Chrome', 'Firefox' => 'Mozilla Firefox', 'Safari' => 'Safari'] as $needle => $name) {
            if (str_contains($ua, $needle)) {
                return $name.' on Web';
            }
        }

        return 'Web Browser';
    }

    private function mask(string $value): string
    {
        return str_contains($value, '@') ? substr($value, 0, 1).'***'.strstr($value, '@') : str_repeat('*', max(0, strlen($value) - 4)).substr($value, -4);
    }
}
