<?php

namespace App\Services\Privacy;

use App\Models\AccountDeletionRequest;
use App\Models\User;
use App\Services\Auth\OtpCodeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Self-service account deletion (owner decisions, 10 Dec 2026):
 * - the user confirms with an OTP and the phrase "DELETE MY ACCOUNT";
 * - deletion runs after a 30-day grace period and can be cancelled until then;
 * - if the user owns a business, that business is deleted with the account.
 * The actual erasing is done later by the scheduled deletion processor.
 */
class AccountDeletionService
{
    public const OTP_PURPOSE = 'account_deletion';

    public const CONFIRMATION_PHRASE = 'DELETE MY ACCOUNT';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_CANCELLED = 'cancelled';

    public function __construct(private readonly OtpCodeService $otpCodes) {}

    public function graceDays(): int
    {
        return max(1, (int) config('privacy.deletion_grace_days', 30));
    }

    public function activeRequest(User $user): ?AccountDeletionRequest
    {
        return AccountDeletionRequest::query()
            ->where('user_id', $user->id)
            ->where('status', self::STATUS_SCHEDULED)
            ->latest('id')
            ->first();
    }

    /** Businesses this user owns that are not already deleted. */
    public function ownedBusinessIds(User $user): array
    {
        return DB::table('businesses')
            ->where('owner_user_id', $user->id)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function sendOtp(User $user, string $channel): string
    {
        $this->assertAllowed($user);
        $destination = $this->destination($user, $channel);
        $this->otpCodes->issue($user, $channel, $destination, self::OTP_PURPOSE);

        return $destination;
    }

    public function schedule(User $user, string $channel, string $otp, string $confirmation, ?string $reason = null): AccountDeletionRequest
    {
        $this->assertAllowed($user);
        abort_unless(
            Str::upper(trim($confirmation)) === self::CONFIRMATION_PHRASE,
            422,
            'Please type '.self::CONFIRMATION_PHRASE.' to confirm.'
        );

        if ($existing = $this->activeRequest($user)) {
            return $existing;
        }

        $this->otpCodes->consume($user, $this->destination($user, $channel), self::OTP_PURPOSE, $otp);

        return DB::transaction(function () use ($user, $reason) {
            // Lock the user row so two quick requests cannot create two schedules.
            DB::table('users')->where('id', $user->id)->lockForUpdate()->first();
            if ($existing = $this->activeRequest($user)) {
                return $existing;
            }

            $owned = $this->ownedBusinessIds($user);
            $now = now();
            $request = AccountDeletionRequest::create([
                'public_id' => (string) Str::ulid(),
                'user_id' => $user->id,
                'business_id' => $owned[0] ?? null,
                'scope' => $owned ? 'account_and_businesses' : 'account',
                'reason' => $reason !== null ? Str::limit(trim($reason), 500, '') : null,
                'status' => self::STATUS_SCHEDULED,
                'requested_at' => $now,
                'scheduled_deletion_at' => $now->copy()->addDays($this->graceDays()),
            ]);

            $this->audit($user, 'account_deletion.scheduled', $request, $owned);

            return $request;
        });
    }

    public function cancel(User $user, string $publicId): AccountDeletionRequest
    {
        return DB::transaction(function () use ($user, $publicId) {
            $request = AccountDeletionRequest::query()
                ->where('public_id', $publicId)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();
            abort_unless($request, 404, 'Deletion request not found.');
            abort_unless($request->status === self::STATUS_SCHEDULED, 409, 'This deletion request can no longer be cancelled.');

            $request->update(['status' => self::STATUS_CANCELLED, 'cancelled_at' => now()]);
            $this->audit($user, 'account_deletion.cancelled', $request);

            return $request;
        });
    }

    /** Safe shape for API and web responses (no internal ids). */
    public function present(?AccountDeletionRequest $request): ?array
    {
        if (! $request) {
            return null;
        }

        return [
            'id' => $request->public_id,
            'status' => $request->status,
            'scope' => $request->scope,
            'requested_at' => $request->requested_at?->toIso8601String(),
            'scheduled_deletion_at' => $request->scheduled_deletion_at?->toIso8601String(),
            'cancellation_deadline' => $request->status === self::STATUS_SCHEDULED ? $request->scheduled_deletion_at?->toIso8601String() : null,
            'cancelled_at' => $request->cancelled_at?->toIso8601String(),
            'completed_at' => $request->completed_at?->toIso8601String(),
        ];
    }

    private function assertAllowed(User $user): void
    {
        // A platform super admin must not be able to remove themselves by accident:
        // platform access is closed by another super admin instead.
        abort_if($user->platform_role === 'super_admin', 403, 'Super admin accounts cannot be self-deleted.');
        abort_unless($user->status === 'active', 403, 'This account cannot be deleted right now.');
    }

    private function destination(User $user, string $channel): string
    {
        if ($channel === 'email') {
            abort_if(blank($user->email), 422, 'Email OTP is not available for this account.');

            return (string) $user->email;
        }
        abort_if(blank($user->mobile), 422, 'Mobile OTP is not available for this account.');

        return $user->mobile_country_code.$user->mobile;
    }

    private function audit(User $user, string $event, AccountDeletionRequest $request, array $businessIds = []): void
    {
        DB::table('audit_logs')->insert([
            'business_id' => $request->business_id,
            'user_id' => $user->id,
            'event' => $event,
            'auditable_type' => 'account_deletion_request',
            'auditable_id' => $request->public_id,
            'new_values' => json_encode(['status' => $request->status, 'scope' => $request->scope, 'business_ids' => $businessIds]),
            'url' => request()->path(),
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 500, ''),
            'request_id' => request()->header('X-Request-Id'),
            'created_at' => now(),
        ]);
    }
}
