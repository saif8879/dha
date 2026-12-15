<?php

namespace App\Console\Commands;

use App\Models\GoogleSyncSource;
use App\Services\Google\GoogleFailure;
use App\Services\Google\GoogleSync;
use Illuminate\Console\Command;

final class GoogleSyncCommand extends Command
{
    protected $signature = 'google:sync';

    protected $description = 'Import enabled Sheets and Google Ads sources and refresh campaign results';

    public function handle(GoogleSync $sync): int
    {
        $failed = 0;
        foreach (GoogleSyncSource::where('enabled', true)->lazyById(50) as $source) {
            try {
                $sync->run($source, true);
            } catch (GoogleFailure $e) {
                $failed++;
                $this->warn($source->public_id.' '.$e->getMessage());
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
