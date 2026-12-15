<?php

namespace App\Services\LinkedIn;

use Illuminate\Support\Carbon;

/**
 * Dhanode saves every date column in the application time zone (APP_TIMEZONE, Asia/Kolkata in
 * production), and Laravel writes a date exactly as its clock reads. A time worked out in a
 * business's own zone must be moved to that zone before it is saved or compared in a query,
 * or it would be off by the difference between the zones.
 */
final class LinkedInTime
{
    public static function db(\DateTimeInterface $at): Carbon
    {
        return Carbon::instance($at)->setTimezone(config('app.timezone'));
    }

    /** Start of a local day (or the exact local time when one is given), ready for a query. */
    public static function from(string $value, string $timezone): Carbon
    {
        $at = Carbon::parse($value, $timezone);

        return self::db(strlen(trim($value)) === 10 ? $at->startOfDay() : $at);
    }

    /** End of a local day (or the exact local time when one is given), ready for a query. */
    public static function to(string $value, string $timezone): Carbon
    {
        $at = Carbon::parse($value, $timezone);

        return self::db(strlen(trim($value)) === 10 ? $at->endOfDay() : $at);
    }
}
