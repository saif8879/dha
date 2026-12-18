<?php

namespace App\Console\Commands;

use App\Models\SocialConnection;
use App\Services\Social\SocialAnalyticsService;
use App\Services\Social\SocialApiException;
use App\Services\Social\ThreadsEngagementService;
use Illuminate\Console\Command;

/** Pulls Threads replies and mentions, and (with --analytics) Instagram and Threads metrics. */
class SocialSync extends Command
{
    protected $signature = 'social:sync {--analytics : Also read reach, views and other metrics} {--followers : Only read today\'s follower counts (and Instagram follows and unfollows)}';

    protected $description = 'Sync Threads replies and mentions, and optionally Instagram and Threads analytics';

    public function handle(ThreadsEngagementService $threads, SocialAnalyticsService $analytics): int
    {
        $connections = SocialConnection::where('status', 'connected')->whereIn('provider', SocialConnection::PROVIDERS)->orderBy('id')->get();
        foreach ($connections as $c) {
            try {
                if ($this->option('followers')) {
                    $counted = $analytics->recordFollowers($c);
                    $this->line(ucfirst($c->provider).' @'.$c->username.': followers '.($counted['followers'] ?? 'not available').($counted['days'] ? ', '.$counted['days'].' day(s) of follows' : ''));

                    continue;
                }
                if ($c->provider === 'threads') {
                    $counts = $threads->sync($c);
                    $this->line('Threads @'.$c->username.': '.$counts['replies'].' replies, '.$counts['mentions'].' mentions');
                }
                if ($this->option('analytics')) {
                    $result = $analytics->sync($c->fresh());
                    $this->line(ucfirst($c->provider).' @'.$c->username.': analytics '.($result['account'] ? 'synced' : 'not available').', '.$result['media'].' post(s)');
                }
            } catch (SocialApiException $e) {
                $c->forceFill(['last_error' => $e->getMessage()])->save();
                $this->warn(ucfirst($c->provider).' @'.$c->username.': '.$e->getMessage());
            }
        }

        return self::SUCCESS;
    }
}
