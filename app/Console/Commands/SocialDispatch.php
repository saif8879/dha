<?php

namespace App\Console\Commands;

use App\Services\Social\SocialPostService;
use Illuminate\Console\Command;

/** Every minute: queues Instagram and Threads posts that are due and picks up destinations whose job was lost. */
class SocialDispatch extends Command
{
    protected $signature = 'social:dispatch';

    protected $description = 'Queue due Instagram and Threads posts and recover stalled ones';

    public function handle(SocialPostService $posts): int
    {
        $count = $posts->dispatchDue();
        if ($count > 0) {
            $this->info("Queued {$count} publishing job(s).");
        }

        return self::SUCCESS;
    }
}
