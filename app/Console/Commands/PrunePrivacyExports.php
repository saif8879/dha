<?php

namespace App\Console\Commands;

use App\Services\Privacy\DataExportService;
use Illuminate\Console\Command;

class PrunePrivacyExports extends Command
{
    protected $signature = 'privacy:prune-exports';

    protected $description = 'Delete data export files whose 7-day download period is over and clear exports that got stuck';

    public function handle(DataExportService $exports): int
    {
        $result = $exports->prune();
        $this->info("Data exports: {$result['expired']} expired, {$result['stuck']} stuck marked failed, {$result['orphans']} leftover file(s) removed.");
        if ($result['problems'] > 0) {
            $this->error("{$result['problems']} file(s) could not be deleted; they are tried again on the next run.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
