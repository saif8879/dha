<?php

namespace App\Services\AI;

use App\Services\Billing\CreditReservationService;
use Illuminate\Support\Facades\DB;

/**
 * Refund and Cancellation Policy, section 4: a scheduled image or video cancelled before it runs gives its
 * credits back to the wallet at once. Used by the website and the mobile app.
 */
final class ScheduledGenerationCancellation
{
    public const TYPES = ['ai_image_generation', 'ai_video_generation'];

    /** Whether this person may cancel the job: the one who scheduled it, or the business owner. */
    public function allowed(object $job, int $userId): bool
    {
        if ($job->status !== 'pending' || ! in_array($job->job_type, self::TYPES, true)) {
            return false;
        }
        $requestedBy = (int) data_get(json_decode((string) $job->payload, true), 'requested_by');

        return $requestedBy === $userId || (int) DB::table('businesses')->where('id', $job->business_id)->value('owner_user_id') === $userId;
    }

    /** Cancels a pending job and releases its credits. Returns false when it has already started. */
    public function cancel(object $job): bool
    {
        $payload = json_decode((string) $job->payload, true) ?: [];

        return DB::transaction(function () use ($job, $payload): bool {
            $cancelled = DB::table('scheduled_jobs')->where('id', $job->id)->where('status', 'pending')
                ->update(['status' => 'cancelled', 'completed_at' => now(), 'updated_at' => now()]);
            if ($cancelled) {
                app(CreditReservationService::class)->release(isset($payload['credit_reservation_id']) ? (int) $payload['credit_reservation_id'] : null);
            }

            return (bool) $cancelled;
        });
    }
}
