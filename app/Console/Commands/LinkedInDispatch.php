<?php

namespace App\Console\Commands;

use App\Services\LinkedIn\LinkedInScheduler;
use Illuminate\Console\Command;

final class LinkedInDispatch extends Command
{
    protected $signature = 'linkedin:dispatch';

    protected $description = 'Queue due LinkedIn posts and recurring slots, recover stuck posts and send reminders';

    public function handle(LinkedInScheduler $scheduler): int
    {
        $result = $scheduler->run();
        $result['reminders'] = $scheduler->remind();
        $this->line(collect($result)->map(fn ($v, $k) => "$k=$v")->implode(' '));

        return self::SUCCESS;
    }
}
