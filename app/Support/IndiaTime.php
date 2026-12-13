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
}
