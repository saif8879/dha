<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

/**
 * Creates and checks one-time codes (OTP) stored in otp_requests.
 * Moved unchanged out of the API AuthController so other features
 * (for example account deletion) use the same rate limits and checks.
 * The user is null when the person has no account, for example a demo request on the website.
 */
class OtpCodeService
{
    public function __construct(private readonly OtpDeliveryService $otpDelivery) {}

    public function issue(?User $u, string $channel, string $destination, string $purpose): void
    {
        $key = 'otp:'.$purpose.':'.$destination;
        $maxRequests = config('auth_otp.max_requests');
        $resendAfter = config('auth_otp.resend_after_seconds');

        abort_if(RateLimiter::tooManyAttempts($key, $maxRequests), 429, 'Too many OTP requests. Please try again later.');
        abort_if(
            DB::table('otp_requests')->where('user_id', $u?->id)->where('destination', $destination)
                ->where('purpose', $purpose)->where('created_at', '>', now()->subSeconds($resendAfter))->exists(),
            429,
            'Please wait before requesting another OTP.'
        );

        $temporaryCode = config('auth_otp.temporary_enabled') && app()->environment(['local', 'testing'])
            ? config('auth_otp.temporary_code')
            : null;
        $otp = is_string($temporaryCode) && preg_match('/^\d{6}$/', $temporaryCode)
            ? $temporaryCode
            : (string) random_int(100000, 999999);

        $requestId = DB::table('otp_requests')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'user_id' => $u?->id,
            'channel' => $channel,
            'destination' => $destination,
            'purpose' => $purpose,
            'otp_hash' => Hash::make($otp),
            'attempts' => 0,
            'max_attempts' => 5,
            'expires_at' => now()->addMinutes(config('auth_otp.expires_minutes')),
            'request_ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $this->otpDelivery->send($channel, $destination, $otp, $purpose);
            RateLimiter::hit($key, 3600);
        } catch (Throwable $exception) {
            DB::table('otp_requests')->where('id', $requestId)->delete();
            if ($exception instanceof TooManyRequestsHttpException) {
                throw $exception;
            }
            if ($exception instanceof ConnectionException) {
                // The SMS gateway URL in a transport error can contain the API key, number and OTP.
                logger()->error('OTP provider connection failed', ['channel' => $channel, 'purpose' => $purpose]);
            } else {
                report($exception);
            }
            abort(503, 'Unable to deliver OTP right now. Please try again.');
        }

        logger()->info('OTP dispatched', [
            'channel' => $channel,
            'destination' => $this->mask($destination),
            'purpose' => $purpose,
        ]);
    }

    public function consume(?User $u, string $destination, string $purpose, string $otp): void
    {
        // SECURITY: the old code increased 'attempts' and then aborted inside the same
        // transaction, so the rollback undid the count and OTPs could be guessed without limit.
        // The result is now decided inside the transaction and the error is thrown after commit.
        $result = DB::transaction(function () use ($u, $destination, $purpose, $otp) {
            $row = DB::table('otp_requests')
                ->where('user_id', $u?->id)
                ->where('destination', $destination)
                ->where('purpose', $purpose)
                ->whereNull('verified_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $row) {
                return 'missing';
            }
            if (Carbon::parse($row->expires_at)->isPast()) {
                return 'expired';
            }
            if ($row->attempts >= $row->max_attempts) {
                return 'locked';
            }
            if (! Hash::check($otp, $row->otp_hash)) {
                DB::table('otp_requests')->where('id', $row->id)->increment('attempts');

                return 'invalid';
            }

            DB::table('otp_requests')->where('id', $row->id)->update([
                'verified_at' => now(),
                'updated_at' => now(),
            ]);

            return 'ok';
        });

        abort_if($result === 'missing', 422, 'OTP unavailable. Request a new code.');
        abort_if($result === 'expired', 422, 'OTP expired. Request a new code.');
        abort_if($result === 'locked', 429, 'OTP attempts exceeded. Request a new code.');
        abort_if($result === 'invalid', 422, 'Invalid OTP.');
    }

    private function mask(?string $v): ?string
    {
        if (! $v) {
            return null;
        }
        $at = strpos($v, '@');

        return $at !== false ? substr($v, 0, 1).'***'.substr($v, $at) : str_repeat('*', max(0, strlen($v) - 4)).substr($v, -4);
    }
}
