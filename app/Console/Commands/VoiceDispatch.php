<?php

namespace App\Console\Commands;

use App\Services\Voice\ObdScheduler;
use Illuminate\Console\Command;

final class VoiceDispatch extends Command
{
    protected $signature = 'voice:dispatch';

    protected $description = 'Release scheduled AI Calling sends and queue retries for calls that were not answered';

    public function handle(ObdScheduler $scheduler): int
    {
        $result = $scheduler->run();
        $this->line(collect($result)->map(fn ($v, $k) => "$k=$v")->implode(' '));

        return self::SUCCESS;
    }
}
