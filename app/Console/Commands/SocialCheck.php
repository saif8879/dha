<?php

namespace App\Console\Commands;

use App\Models\SocialConnection;
use App\Models\SocialPostDestination;
use App\Services\Platform\SchedulerHeartbeat;
use App\Services\Social\SocialOAuthService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

/** Shows whether this server can run Instagram and Threads. Never calls Meta and never prints tokens or secrets. */
final class SocialCheck extends Command
{
    protected $signature = 'social:check';

    protected $description = 'Check the Instagram and Threads setup of this server, without calling Meta';

    public function handle(): int
    {
        $driver = (string) config('queue.connections.'.config('queue.default').'.driver');
        $checks = [];
        foreach (SocialConnection::PROVIDERS as $provider) {
            $label = $provider === 'instagram' ? 'Instagram' : 'Threads';
            $checks[$label.' switched on ('.strtoupper($provider).'_ENABLED)'] = (bool) config($provider.'.enabled');
            $checks[$label.' app ID, app secret and redirect URL are set'] = SocialOAuthService::configured($provider);
            $checks[$label.' webhook verify token is set'] = filled(config($provider.'.webhook_verify_token'));
        }
        $checks['APP_URL uses https ('.config('app.url').')'] = str_starts_with((string) config('app.url'), 'https://');
        if (config('facebook.enabled')) {
            $checks['Facebook Page publishing app ID, app secret and redirect URL are set'] = SocialOAuthService::configured('facebook');
        }
        $checks['Queue driver is database or redis ('.$driver.')'] = in_array($driver, ['database', 'redis'], true);
        $checks['Laravel scheduler (cron) ran in the last 5 minutes'] = SchedulerHeartbeat::running();
        foreach ($checks as $label => $ok) {
            $this->line(($ok ? 'OK   ' : 'FAIL ').$label);
        }

        $this->newLine();
        foreach (SocialConnection::PROVIDERS as $provider) {
            $this->line(ucfirst($provider).' redirect URL   '.config($provider.'.redirect_uri'));
            $this->line(ucfirst($provider).' webhook URL    '.config($provider.'.webhook_url'));
        }
        $this->line('Instagram features      messages '.$this->onOff('instagram.messaging_enabled').', comments '.$this->onOff('instagram.comments_enabled')
            .', insights '.$this->onOff('instagram.insights_enabled'));
        $this->line('Facebook Page publishing '.$this->onOff('facebook.enabled'));
        $this->line('Facebook redirect URL   '.config('facebook.redirect_uri'));
        $this->line('Threads features        replies '.$this->onOff('threads.replies_enabled').', mentions '.$this->onOff('threads.mentions_enabled')
            .', insights '.$this->onOff('threads.insights_enabled'));

        $this->newLine();
        $size = rescue(fn () => Queue::size('social'), null, false);
        $this->line('Queue "social"          '.($size === null ? 'unknown' : $size.' job(s)').' waiting');
        $failed = rescue(fn () => DB::table((string) config('queue.failed.table', 'failed_jobs'))->where('queue', 'social')->count(), null, false);
        $this->line('Failed social jobs      '.($failed ?? 'unknown').' (see: php artisan queue:failed)');
        $this->line('Accounts connected      '.SocialConnection::where('status', 'connected')->count()
            .' (reconnect needed: '.SocialConnection::whereIn('status', ['reconnect_required', 'expired'])->count()
            .', access ends within 7 days: '.SocialConnection::where('status', 'connected')->whereBetween('expires_at', [now(), now()->addDays(7)])->count().')');
        $this->line('Posts waiting           '.SocialPostDestination::whereIn('status', ['scheduled', 'queued', 'processing'])->count()
            .' (overdue by 10+ min: '.SocialPostDestination::where('status', 'queued')->where('next_attempt_at', '<', now()->subMinutes(10))->count().')');
        $this->line('Posts to check by hand  '.SocialPostDestination::where('status', 'verification_required')->count());
        $this->line('Webhook events failed   '.DB::table('social_webhook_events')->where('status', 'failed')->where('received_at', '>=', now()->subDays(7))->count().' in the last 7 days');
        $this->line('Scheduler last ran      '.(SchedulerHeartbeat::lastRun()?->diffForHumans() ?? 'never'));

        if (! SchedulerHeartbeat::running()) {
            $this->line('Scheduled posts, token renewal and the social worker need the scheduler. Add this line to the crontab of the user that runs the website:');
            $this->line('  * * * * * cd '.base_path().' && '.PHP_BINARY.' artisan schedule:run >> /dev/null 2>&1');
        }
        $this->line('A dedicated worker publishes at once instead of within a minute: php artisan queue:work --queue=social --timeout=600');

        return in_array(false, $checks, true) ? self::FAILURE : self::SUCCESS;
    }

    private function onOff(string $key): string
    {
        return config($key) ? 'on' : 'off';
    }
}
