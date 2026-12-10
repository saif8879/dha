<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TrainingDemoBookingService
{
    public const TIMEZONE = 'Asia/Kolkata';

    public function slots(?string $from = null, ?string $to = null): array
    {
        $start = Carbon::parse($from ?? now(self::TIMEZONE)->toDateString(), self::TIMEZONE)->startOfDay();
        $end = Carbon::parse($to ?? $start->copy()->addDays(6)->toDateString(), self::TIMEZONE)->startOfDay();
        if ($end->lt($start) || $start->diffInDays($end) > 30) {
            throw ValidationException::withMessages(['date_to' => 'Select a date range of at most 31 days.']);
        }
        $slots = [];
        foreach (DB::table('training_demo_timings')->orderBy('time')->get() as $timing) {
            for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
                $at = $day->copy()->setTimeFromTimeString($timing->time);
                if ($at->isPast()) {
                    continue;
                }
                $slots[] = ['slot_id' => $at->format('YmdHi'), 'starts_at' => $at->toIso8601String(), 'ends_at' => $at->copy()->addMinutes(45)->toIso8601String(), 'timezone' => self::TIMEZONE, 'available' => true];
            }
        }
        usort($slots, fn ($a, $b) => strcmp($a['slot_id'], $b['slot_id']));

        return $slots;
    }

    public function book(User $user, int $businessId, string $slotId, array $details = []): string
    {
        if (! preg_match('/^\d{12}$/', $slotId)) {
            throw ValidationException::withMessages(['slot_id' => 'Please select an available training slot.']);
        }
        try {
            $at = Carbon::createFromFormat('!YmdHi', $slotId, self::TIMEZONE);
        } catch (\Throwable) {
            $at = null;
        }
        if (! $at || $at->format('YmdHi') !== $slotId) {
            throw ValidationException::withMessages(['slot_id' => 'Invalid training date.']);
        }

        return DB::transaction(function () use ($user, $businessId, $slotId, $at, $details) {
            // Serialize settings changes and bookings without limiting group attendance.
            $timings = DB::table('training_demo_timings')->orderBy('id')->lockForUpdate()->get();
            $existing = DB::table('training_requests')->where('user_id', $user->id)->where('business_id', $businessId)->where('slot_id', $slotId)->first();
            if ($existing) {
                return $existing->public_id;
            }
            if ($at->isPast() || ! $timings->contains('time', $at->format('H:i'))) {
                throw ValidationException::withMessages(['slot_id' => 'This slot is no longer available. Please choose another time.']);
            }
            $id = (string) Str::ulid();
            $scheduledAt = $at->copy()->timezone(config('app.timezone'));
            $job = DB::table('scheduled_jobs')->insertGetId(['business_id' => $businessId, 'job_type' => 'product_training', 'reference_type' => 'product_training_booking', 'reference_id' => $id, 'scheduled_at' => $scheduledAt, 'status' => 'booked', 'attempts' => 0, 'payload' => json_encode($details + ['slot_id' => $slotId, 'booked_by' => $user->public_id, 'timezone' => self::TIMEZONE]), 'created_at' => now(), 'updated_at' => now()]);
            DB::table('training_requests')->insert(['public_id' => $id, 'scheduled_job_id' => $job, 'business_id' => $businessId, 'user_id' => $user->id, 'slot_id' => $slotId, 'scheduled_at' => $scheduledAt, 'timezone' => self::TIMEZONE, 'name' => $user->name, 'email' => $user->email, 'mobile' => $user->mobile, 'status' => 'booked', 'created_at' => now(), 'updated_at' => now()]);

            return $id;
        });
    }
}
