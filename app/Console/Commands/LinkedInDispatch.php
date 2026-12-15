<?php

namespace App\Console\Commands;

use App\Services\LinkedIn\LinkedInScheduler;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

final class LinkedInDispatch extends Command
{
    protected $signature = 'linkedin:dispatch';

    protected $description = 'Queue due LinkedIn posts and recurring slots, recover stuck posts and send reminders';

    public function handle(LinkedInScheduler $scheduler): int
    {
        try {
            $result = $scheduler->run();
            $result['reminders'] = $scheduler->remind();
        } catch (Throwable $e) {
            // The scheduler sends this command's output nowhere: keep the reason for the dashboard and linkedin:check.
            Cache::put(LinkedInScheduler::ERROR_KEY, ['at' => now()->toIso8601String(), 'message' => Str::limit(class_basename($e).': '.$e->getMessage(), 300)], now()->addDays(2));

            throw $e;
        }
        Cache::forget(LinkedInScheduler::ERROR_KEY);
        $this->line(collect($result)->map(fn ($v, $k) => "$k=$v")->implode(' '));

        return self::SUCCESS;
    }
}
