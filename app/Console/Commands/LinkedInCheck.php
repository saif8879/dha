<?php

namespace App\Console\Commands;

use App\Services\LinkedIn\LinkedInOAuthService;
use App\Services\LinkedIn\LinkedInScheduler;
use App\Services\Platform\SchedulerHeartbeat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;

/** Shows whether LinkedIn is ready on this server. Never prints the client secret. */
final class LinkedInCheck extends Command
{
    protected $signature = 'linkedin:check';

    protected $description = 'Check the LinkedIn setup without calling LinkedIn or revealing credentials';

    public function handle(LinkedInOAuthService $oauth): int
    {
        $redirect = (string) config('linkedin.redirect_uri');
        $version = (string) config('linkedin.api_version');
        $checks = [
            'LINKEDIN_ENABLED' => (bool) config('linkedin.enabled'),
            'LINKEDIN_CLIENT_ID' => filled(config('linkedin.client_id')),
            'LINKEDIN_CLIENT_SECRET' => filled(config('linkedin.client_secret')),
            'Redirect URL is https' => parse_url($redirect, PHP_URL_SCHEME) === 'https',
            'Callback route registered' => Route::has('api.linkedin.callback'),
            'LINKEDIN_API_VERSION is YYYYMM ('.$version.')' => (bool) preg_match('/^20\d{2}(0[1-9]|1[0-2])$/', $version),
            'Laravel scheduler (cron) ran in the last 5 minutes' => SchedulerHeartbeat::running(),
            'LinkedIn step of the scheduler ran in the last 5 minutes' => LinkedInScheduler::healthy(),
            'LinkedIn step did not fail last time' => LinkedInScheduler::lastError() === null,
        ];
        foreach ($checks as $label => $ok) {
            $this->line(($ok ? 'OK   ' : 'FAIL ').$label);
        }
        $this->line('Redirect URL   '.$redirect);
        $this->line('Scopes asked   '.implode(' ', $oauth->requestedScopes()));
        $this->line('Company pages  '.(config('linkedin.organization_enabled') ? 'on' : 'off').' · Analytics '.(config('linkedin.analytics_enabled') ? 'on' : 'off'));
        $waiting = rescue(fn () => \Illuminate\Support\Facades\Queue::size(\App\Jobs\PublishLinkedInPost::QUEUE), null, false);
        $stuck = \App\Models\LinkedInPost::whereIn('status', ['queued', 'publishing'])->where('updated_at', '<', now()->subMinutes(5))->count();
        $this->line('Queue "linkedin" '.($waiting === null ? 'size unknown' : $waiting.' job(s) waiting').' · posts waiting over 5 min: '.$stuck);

        // Scheduler details. The website reads these times from the same cache, so this command must see the same settings.
        $when = fn ($time) => $time ? $time->toIso8601String().' ('.$time->diffForHumans().')' : 'never';
        $this->line('Scheduler last ran       '.$when(SchedulerHeartbeat::lastRun()));
        $this->line('LinkedIn step last ran   '.$when(LinkedInScheduler::lastRun()));
        if ($error = LinkedInScheduler::lastError()) {
            $this->line('LinkedIn step failed at  '.$error['at'].': '.($error['message'] ?? 'unknown error'));
        }
        $this->line('Cache store              '.config('cache.default').' (the website and the cron must use the same store)');
        if (! SchedulerHeartbeat::running()) {
            $this->line('Add this line to the crontab of the user that runs the website, then wait one minute:');
            $this->line('  * * * * * cd '.base_path().' && '.PHP_BINARY.' artisan schedule:run >> /dev/null 2>&1');
            $this->line('Check it with: php artisan schedule:list   and   php artisan schedule:run');
        }

        return in_array(false, array_slice($checks, 0, 6, true), true) ? self::FAILURE : self::SUCCESS;
    }
}
