<?php

use App\Jobs\ExecuteScheduledAiGeneration;
use App\Jobs\LaunchMsgKingBulkCampaign;
use App\Jobs\SendLeadFollowupAutoReply;
use App\Models\MsgKingBulkCampaign;
use App\Services\Billing\ExchangeRate;
use App\Services\Platform\SchedulerHeartbeat;
use App\Services\Social\SocialVideoUpload;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schedule;

// Super Admin uses this to see that the server really runs the schedule.
Schedule::call(fn () => SchedulerHeartbeat::beat())->name('scheduler-heartbeat')->everyMinute();

Schedule::command('leads:send-followup-reminders')->everyMinute()->withoutOverlapping();
Schedule::command('google:sync')->everyFifteenMinutes()->withoutOverlapping(60)->runInBackground();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function (): void {
    DB::table('scheduled_jobs')->whereIn('job_type', ['ai_image_generation', 'ai_video_generation'])
        ->where('status', 'pending')->where('scheduled_at', '<=', now())->orderBy('id')->limit(20)->get()
        ->each(function ($job): void {
            $claimed = DB::table('scheduled_jobs')->where('id', $job->id)->where('status', 'pending')
                ->update(['status' => 'queued', 'updated_at' => now()]);
            if ($claimed) {
                ExecuteScheduledAiGeneration::dispatch($job->id);
            }
        });
})->name('dispatch-scheduled-ai-generations')->everyMinute()->withoutOverlapping();

// A worker listening only to "default" cannot pick up submissions or delayed video polls.
// Consume the existing messages, never redispatch a paid generation from scheduled_jobs.
Schedule::command('queue:work --queue=ai-generation --sleep=1 --stop-when-empty-for=22 --max-time=55 --timeout=900 --memory=512')
    ->name('work-ai-generation-queue')
    ->everyMinute()
    ->when(function (): bool {
        $driver = config('queue.connections.'.config('queue.default').'.driver');

        // Include delayed polls and reservations left behind by a crashed worker.
        return in_array($driver, ['database', 'redis'], true) && Queue::size('ai-generation') > 0;
    })
    ->withoutOverlapping(20)
    ->runInBackground();

Schedule::call(function (): void {
    DB::table('lead_followups')
        ->where('auto_reply_enabled', true)
        ->where('auto_reply_status', 'scheduled')
        ->whereNull('auto_reply_sent_at')
        ->whereIn('status', ['pending', 'scheduled'])
        ->where('scheduled_at', '<=', now())
        ->orderBy('id')
        ->limit(50)
        ->pluck('id')
        ->each(fn ($id) => SendLeadFollowupAutoReply::dispatch((int) $id));
})->name('dispatch-lead-followup-auto-replies')->everyMinute()->withoutOverlapping();

Schedule::call(function (): void {
    MsgKingBulkCampaign::query()
        ->whereIn('status', ['scheduled', 'queued'])
        ->where(fn ($query) => $query->whereNull('scheduled_at')->orWhere('scheduled_at', '<=', now()))
        ->orderBy('id')
        ->limit(25)
        ->pluck('id')
        ->each(fn ($id) => LaunchMsgKingBulkCampaign::dispatch((int) $id));
})->name('dispatch-msgking-bulk-campaigns')->everyMinute()->withoutOverlapping();

// AI Calling: scheduled sends go out on time and not-answered calls are tried again, as each campaign allows.
Schedule::command('voice:dispatch')->everyMinute()->withoutOverlapping(10);
Schedule::command('platform:retention --execute')->dailyAt('02:30')->when(fn (): bool => (bool) config('launch.retention_enabled'))->withoutOverlapping();
Schedule::command('billing:expire-orders')->hourly()->withoutOverlapping();
Artisan::command('billing:refresh-exchange-rate', function (ExchangeRate $rate): int {
    if (! $rate->refresh()) {
        $this->error('Could not refresh the ECB reference rate.');

        return 1;
    }

    return 0;
})->purpose('Refresh the INR to USD billing reference rate');
Schedule::command('billing:refresh-exchange-rate')->hourlyAt(25)->withoutOverlapping();
Schedule::call(fn () => app(SocialVideoUpload::class)->prune())->name('prune-social-video-uploads')->hourly()->withoutOverlapping();
// Monthly Bundle: renew or end package cycles, and list accounts above their business or record limit for review.
Schedule::command('billing:roll-cycles')->hourly()->withoutOverlapping();
Schedule::command('billing:review-limits')->dailyAt('04:15')->withoutOverlapping(60);
Schedule::command('media:archive-whatsapp --limit=30')->everyTenMinutes()->withoutOverlapping(120);
// Erases accounts whose 30-day deletion grace period is over; also retries requests that failed earlier.
Schedule::command('privacy:process-deletions --retry-failed')->dailyAt('03:15')->when(fn (): bool => (bool) config('privacy.deletion_processing_enabled', true))->withoutOverlapping(360);
// Deletes data export files once their 7-day download period is over. Always on: it does not depend on RETENTION_ENABLED.
Schedule::command('privacy:prune-exports')->dailyAt('03:45')->withoutOverlapping(60);

// LinkedIn: due posts and recurring slots every minute; expiry warnings daily; LinkedIn numbers every 6 hours (only when approved).
Schedule::command('linkedin:dispatch')->everyMinute()->withoutOverlapping(10);
Schedule::command('linkedin:check-tokens')->dailyAt('09:00')->withoutOverlapping(60);
Schedule::command('linkedin:sync-analytics')->everySixHours()->when(fn (): bool => (bool) config('linkedin.analytics_enabled'))->withoutOverlapping(60);
// LinkedIn jobs use their own "linkedin" queue (video uploads, media processing waits, scheduled posts).
// Without a dedicated worker, the scheduler starts a short worker while that queue has work, as for AI generation.
Schedule::command('queue:work --queue=linkedin --sleep=1 --stop-when-empty-for=22 --max-time=55 --timeout=900 --memory=512')
    ->name('work-linkedin-queue')
    ->everyMinute()
    ->when(function (): bool {
        $driver = config('queue.connections.'.config('queue.default').'.driver');

        return in_array($driver, ['database', 'redis'], true) && Queue::size('linkedin') > 0;
    })
    ->withoutOverlapping(20)
    ->runInBackground();

// YouTube uploads use their own "youtube" queue. Without a dedicated worker, the scheduler starts a short
// worker while that queue has work, as for AI generation and LinkedIn. Uploads that still wait (also ones
// queued on "default" before this queue existed) are sent again every five minutes.
Schedule::command('queue:work --queue=youtube --sleep=1 --stop-when-empty-for=22 --max-time=55 --timeout=900 --memory=512')
    ->name('work-youtube-queue')
    ->everyMinute()
    ->when(function (): bool {
        $driver = config('queue.connections.'.config('queue.default').'.driver');

        return in_array($driver, ['database', 'redis'], true) && Queue::size('youtube') > 0;
    })
    ->withoutOverlapping(20)
    ->runInBackground();
Schedule::command('youtube:recover-uploads')->everyFiveMinutes()->withoutOverlapping(10);

// Instagram and Threads: due posts every minute, token refresh hourly, Threads replies every 15 minutes, metrics every 6 hours.
// Their jobs (publishing, webhook items, automatic replies) use the "social" queue; without a dedicated worker
// the scheduler starts a short worker while that queue has work, as for LinkedIn and YouTube.
Schedule::command('social:dispatch')->everyMinute()->withoutOverlapping(10)
    ->when(fn (): bool => (bool) config('instagram.enabled') || (bool) config('threads.enabled'));
Schedule::command('social:maintain')->hourly()->withoutOverlapping(30)
    ->when(fn (): bool => (bool) config('instagram.enabled') || (bool) config('threads.enabled'));
Schedule::command('social:sync')->everyFifteenMinutes()->withoutOverlapping(15)->when(fn (): bool => (bool) config('threads.enabled'));
// Follower counts once a day for every connected account (Instagram reads them from the profile, without insights).
Schedule::command('social:sync --followers')->dailyAt('05:30')->withoutOverlapping(60)
    ->when(fn (): bool => (bool) config('instagram.enabled') || (bool) config('threads.enabled'));
Schedule::command('social:sync --analytics')->everySixHours()->withoutOverlapping(60)
    ->when(fn (): bool => (bool) config('instagram.insights_enabled') || (bool) config('threads.insights_enabled'));
Schedule::command('queue:work --queue=social --sleep=1 --stop-when-empty-for=22 --max-time=55 --timeout=600 --memory=512')
    ->name('work-social-queue')
    ->everyMinute()
    ->when(function (): bool {
        $driver = config('queue.connections.'.config('queue.default').'.driver');

        return in_array($driver, ['database', 'redis'], true) && Queue::size('social') > 0;
    })
    ->withoutOverlapping(20)
    ->runInBackground();
