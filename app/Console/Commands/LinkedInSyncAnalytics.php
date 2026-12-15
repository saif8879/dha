<?php

namespace App\Console\Commands;

use App\Jobs\SyncLinkedInAnalytics;
use App\Models\LinkedInPost;
use Illuminate\Console\Command;

final class LinkedInSyncAnalytics extends Command
{
    protected $signature = 'linkedin:sync-analytics';

    protected $description = 'Queue LinkedIn analytics updates for businesses with recent published posts';

    public function handle(): int
    {
        if (! config('linkedin.analytics_enabled')) {
            $this->line('LinkedIn analytics is switched off (LINKEDIN_ANALYTICS_ENABLED=false).');

            return self::SUCCESS;
        }
        $ids = LinkedInPost::where('status', 'published')->where('published_at', '>=', now()->subDays(90))->distinct()->pluck('business_id');
        $ids->each(fn ($id) => SyncLinkedInAnalytics::dispatch((int) $id));
        $this->line('queued='.$ids->count());

        return self::SUCCESS;
    }
}
