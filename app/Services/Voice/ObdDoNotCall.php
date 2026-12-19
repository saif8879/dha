<?php

namespace App\Services\Voice;

use Illuminate\Support\Facades\DB;

/**
 * The business's do-not-call list. A person who presses the "do not call again" key is added at once;
 * the team can add or remove numbers by hand. Campaign sends and retries skip every number on it.
 */
class ObdDoNotCall
{
    public function add(int $businessId, string $phone, string $source, ?string $note = null, ?int $userId = null): bool
    {
        $number = ObdReports::phone($phone);
        if (! $number) {
            return false;
        }
        DB::table('obd_do_not_call')->updateOrInsert(['business_id' => $businessId, 'phone' => $number],
            ['source' => $source, 'note' => $note ? mb_substr($note, 0, 250) : null, 'created_by' => $userId, 'updated_at' => now(), 'created_at' => now()]);

        return true;
    }

    public function remove(int $businessId, string $phone): void
    {
        DB::table('obd_do_not_call')->where('business_id', $businessId)->where('phone', ObdReports::phone($phone) ?? $phone)->delete();
    }

    public function isBlocked(int $businessId, string $phone): bool
    {
        $number = ObdReports::phone($phone);

        return $number !== null && DB::table('obd_do_not_call')->where('business_id', $businessId)->where('phone', $number)->exists();
    }

    /** @return array<string, true> the given 10-digit numbers that must not be called */
    public function blocked(int $businessId, array $phones): array
    {
        $blocked = [];
        foreach (array_chunk(array_values(array_unique($phones)), 500) as $chunk) {
            foreach (DB::table('obd_do_not_call')->where('business_id', $businessId)->whereIn('phone', $chunk)->pluck('phone') as $phone) {
                $blocked[$phone] = true;
            }
        }

        return $blocked;
    }
}
