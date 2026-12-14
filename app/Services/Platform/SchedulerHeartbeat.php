<?php

namespace App\Services\Platform;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/** The scheduler writes the time every minute. Without a fresh time, the server does not run the schedule. */
final class SchedulerHeartbeat
{
    private const KEY = 'platform:scheduler-last-run';

    public static function beat(): void
    {
        Cache::put(self::KEY, now()->getTimestamp(), now()->addDays(7));
    }

    public static function lastRun(): ?Carbon
    {
        $time = Cache::get(self::KEY);

        return $time ? Carbon::createFromTimestamp((int) $time) : null;
    }

    public static function running(): bool
    {
        return (bool) self::lastRun()?->gt(now()->subMinutes(5));
    }
}
