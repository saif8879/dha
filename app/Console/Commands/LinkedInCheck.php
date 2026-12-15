<?php

namespace App\Console\Commands;

use App\Services\LinkedIn\LinkedInOAuthService;
use App\Services\LinkedIn\LinkedInScheduler;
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
            'Scheduler ran in the last 5 minutes' => LinkedInScheduler::healthy(),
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

        return in_array(false, array_slice($checks, 0, 6, true), true) ? self::FAILURE : self::SUCCESS;
    }
}
