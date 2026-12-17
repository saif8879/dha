<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** Shows a saved time in Indian time. Saved times follow the server's time zone, which can be UTC. */
class IndiaTime
{
    public const ZONE = 'Asia/Kolkata';

    public static function show(mixed $value, string $empty = '—', string $format = 'd M Y, h:i A'): string
    {
        return blank($value) ? $empty : Carbon::parse($value)->timezone(self::ZONE)->format($format).' IST';
    }

    /** Short Indian style: "Thu 17 Dec, 6:00 PM". The year is added when it is not this year. */
    public static function short(mixed $value, string $empty = '—'): string
    {
        if (blank($value)) {
            return $empty;
        }
        $time = Carbon::parse($value)->timezone(self::ZONE);

        return $time->format($time->year === now(self::ZONE)->year ? 'D j M, g:i A' : 'D j M Y, g:i A');
    }
}
