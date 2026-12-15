<?php

namespace App\Services\LinkedIn;

use App\Jobs\PublishLinkedInPost;
use App\Models\LinkedInPost;
use App\Models\LinkedInSchedule;
use App\Services\Platform\SchedulerHeartbeat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Runs every minute from the Laravel scheduler (routes/console.php).
 * Dates are saved in the app time zone (see LinkedInTime); recurring slots are worked out in the schedule's own time zone.
 */
class LinkedInScheduler
{
    /** A post more than this late (e.g. while automation was paused) is not sent without a person looking again. */
    public const MISSED_WINDOW_HOURS = 24;

    public const HEARTBEAT_KEY = 'linkedin:scheduler:last-run';

    /** When the dispatcher last ran. The cache holds a plain time string; anything else counts as "never". */
    public static function lastRun(): ?Carbon
    {
        $value = Cache::get(self::HEARTBEAT_KEY);
        if (! is_string($value) || $value === '') {
            return null;
        }
        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    /** Healthy when the every-minute dispatcher ran in the last five minutes. */
    public static function healthy(): bool
    {
        return ($last = self::lastRun()) !== null && $last->diffInMinutes(now(), true) < 5;
    }

    /** Set by linkedin:dispatch when its last run failed; removed by the next run that works. */
    public const ERROR_KEY = 'linkedin:scheduler:last-error';

    /**
     * Why publishing on time does or does not work, from the two heartbeats:
     *  - running:          the LinkedIn step ran in the last 5 minutes and did not fail;
     *  - failing:          it runs, but its last run stopped with an error (details in linkedin:check);
     *  - linkedin_stopped: the server's scheduler runs, but the LinkedIn step does not;
     *  - not_running:      the server's scheduler does not run at all (no working cron for schedule:run).
     *
     * @return array{state: string, healthy: bool, last_run_at: ?string, platform_last_run_at: ?string, error_at: ?string}
     */
    public static function status(): array
    {
        $healthy = self::healthy();
        $error = Cache::get(self::ERROR_KEY);
        $failed = is_array($error) && is_string($error['at'] ?? null);

        return [
            'state' => match (true) {
                $healthy && ! $failed => 'running',
                $healthy => 'failing',
                SchedulerHeartbeat::running() => 'linkedin_stopped',
                default => 'not_running',
            },
            'healthy' => $healthy,
            'last_run_at' => self::lastRun()?->toIso8601String(),
            'platform_last_run_at' => SchedulerHeartbeat::lastRun()?->toIso8601String(),
            'error_at' => $failed ? $error['at'] : null,
        ];
    }

    /** The failure of the last run, for linkedin:check only (it may name tables or classes). */
    public static function lastError(): ?array
    {
        $error = Cache::get(self::ERROR_KEY);

        return is_array($error) && is_string($error['at'] ?? null) ? $error : null;
    }

    /** @return array{posts: int, slots: int, recovered: int, missed: int} */
    public function run(): array
    {
        Cache::put(self::HEARTBEAT_KEY, now()->toIso8601String(), now()->addDay());
        $paused = DB::table('linkedin_settings')->where('automation_paused', true)->pluck('business_id')->all();

        return ['missed' => $this->expireMissed($paused), 'posts' => $this->dispatchScheduled($paused), 'slots' => $this->runSlots($paused), 'recovered' => $this->recoverStale()];
    }

    /** One-off scheduled posts whose time has come. The conditional update is the reservation. */
    private function dispatchScheduled(array $paused): int
    {
        $count = 0;
        LinkedInPost::where('status', 'scheduled')->where('scheduled_at', '<=', now())->whereNotIn('business_id', $paused ?: [0])
            ->orderBy('scheduled_at')->limit(50)->pluck('id')->each(function ($id) use (&$count) {
                if (LinkedInPost::whereKey($id)->where('status', 'scheduled')->update(['status' => 'queued', 'updated_at' => now()])) {
                    PublishLinkedInPost::dispatch((int) $id);
                    $count++;
                }
            });

        return $count;
    }

    /** Each due slot takes the oldest approved post waiting in its queue. An empty queue publishes nothing. */
    private function runSlots(array $paused): int
    {
        $count = 0;
        LinkedInSchedule::where('status', 'active')->where('next_run_at', '<=', now())->orderBy('next_run_at')->limit(50)->get()
            ->each(function (LinkedInSchedule $schedule) use ($paused, &$count) {
                $due = $schedule->next_run_at;
                $next = self::nextRun($schedule, now());
                if (! LinkedInSchedule::whereKey($schedule->id)->where('next_run_at', $due)->update(['next_run_at' => $next, 'last_run_at' => now(), 'updated_at' => now()])) {
                    return; // another scheduler run took this slot
                }
                // Slots missed while paused are skipped, not published in a burst afterwards.
                if (in_array((int) $schedule->business_id, array_map('intval', $paused), true) || $due->lt(now()->subHours(self::MISSED_WINDOW_HOURS))) {
                    return;
                }
                $post = LinkedInPost::where('schedule_id', $schedule->id)->where('status', 'in_queue')->orderBy('approved_at')->orderBy('id')->first();
                if (! $post) {
                    if (! $schedule->empty_warned_at || $schedule->empty_warned_at->lt(now()->subDay())) {
                        $schedule->update(['empty_warned_at' => now()]);
                        LinkedInNotifier::business($schedule->business_id, 'linkedin_automation', 'LinkedIn queue is empty',
                            'The schedule "'.$schedule->name.'" had a slot but no approved post. Add approved posts to its queue.');
                    }

                    return;
                }
                if (LinkedInPost::whereKey($post->id)->where('status', 'in_queue')->update(['status' => 'queued', 'scheduled_at' => $due, 'updated_at' => now()])) {
                    PublishLinkedInPost::dispatch($post->id);
                    $count++;
                }
            });

        return $count;
    }

    private function expireMissed(array $paused): int
    {
        return LinkedInPost::where('status', 'scheduled')->where('scheduled_at', '<', now()->subHours(self::MISSED_WINDOW_HOURS))
            ->update(['status' => 'failed', 'error_code' => 'LINKEDIN_MISSED_WINDOW', 'last_error' => 'The scheduled time passed more than 24 hours ago (automation was paused or the scheduler was not running). Reschedule it.', 'updated_at' => now()]);
    }

    /**
     * A worker that died leaves a post in "queued" or "publishing". If the create request was already sent the
     * outcome is unknown, so a person must check; otherwise it is safe to queue it again.
     */
    private function recoverStale(): int
    {
        $count = 0;
        LinkedInPost::whereIn('status', ['queued', 'publishing'])->where('updated_at', '<', now()->subMinutes(45))->limit(50)->get()
            ->each(function (LinkedInPost $post) use (&$count) {
                if ($post->post_request_sent_at) {
                    $post->update(['status' => 'verification_required', 'error_code' => 'LINKEDIN_VERIFY', 'last_error' => 'Publishing stopped after the post was sent. Check LinkedIn before publishing again.']);
                    LinkedInNotifier::post($post, 'linkedin_post_result', 'Check this LinkedIn post', 'Publishing stopped after the post was sent. Check LinkedIn.');
                } elseif (LinkedInPost::whereKey($post->id)->whereIn('status', ['queued', 'publishing'])->whereNull('post_request_sent_at')->update(['status' => 'queued', 'updated_at' => now()])) {
                    PublishLinkedInPost::dispatch($post->id);
                }
                $count++;
            });

        return $count;
    }

    /** Reminder before a scheduled post goes out (once per post). */
    public function remind(): int
    {
        $count = 0;
        $windows = DB::table('linkedin_settings')->pluck('reminder_minutes', 'business_id');
        LinkedInPost::where('status', 'scheduled')->whereBetween('scheduled_at', [now(), now()->addHours(24)])->limit(200)->get()
            ->each(function (LinkedInPost $post) use ($windows, &$count) {
                $minutes = (int) ($windows[$post->business_id] ?? 60);
                if ($minutes < 1 || ($post->metadata['reminded'] ?? false) || $post->scheduled_at->gt(now()->addMinutes($minutes))) {
                    return;
                }
                $post->update(['metadata' => array_merge($post->metadata ?? [], ['reminded' => true])]);
                LinkedInNotifier::post($post, 'linkedin_post_upcoming', 'LinkedIn post coming up',
                    'Goes to '.($post->destination?->name ?? 'LinkedIn').' at '.$post->scheduled_at->copy()->setTimezone($post->timezone)->format('d M Y, h:i A').' ('.$post->timezone.').');
                $count++;
            });

        return $count;
    }

    /** Next slot after $after, as an app-time-zone date ready to save. */
    public static function nextRun(LinkedInSchedule $schedule, Carbon $after): Carbon
    {
        $zone = $schedule->timezone ?: 'Asia/Kolkata';
        [$hour, $minute] = array_map('intval', explode(':', $schedule->time_of_day) + [1 => 0]);
        $local = $after->copy()->setTimezone($zone);
        $candidate = $local->copy()->setTime($hour, $minute);
        for ($i = 0; $i < 400; $i++) {
            if ($candidate->gt($local) && self::matches($schedule, $candidate)) {
                return LinkedInTime::db($candidate);
            }
            $candidate = $candidate->addDay()->setTime($hour, $minute);
        }

        return LinkedInTime::db($local->addDay());
    }

    private static function matches(LinkedInSchedule $schedule, Carbon $day): bool
    {
        return match ($schedule->frequency) {
            'daily' => true,
            'weekly' => in_array($day->dayOfWeekIso, array_map('intval', $schedule->weekdays ?: [1]), true),
            'monthly' => $day->day === min((int) ($schedule->day_of_month ?: 1), $day->daysInMonth),
            'custom' => (int) floor($day->copy()->startOfDay()->diffInDays(($schedule->created_at ?? now())->copy()->setTimezone($day->getTimezone())->startOfDay(), true)) % max(1, (int) $schedule->interval_days) === 0,
            default => false,
        };
    }
}
