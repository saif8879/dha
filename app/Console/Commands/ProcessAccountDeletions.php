<?php

namespace App\Console\Commands;

use App\Services\Privacy\AccountErasureService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ProcessAccountDeletions extends Command
{
    protected $signature = 'privacy:process-deletions
        {--dry-run : Only list what would be erased; change nothing}
        {--retry-failed : Also run requests again that failed earlier}
        {--limit=50 : Most requests handled in one run}';

    protected $description = 'Erase accounts whose 30-day deletion grace period is over (personal data removed, owned businesses deleted, tax records kept without personal details)';

    public function handle(AccountErasureService $erasure): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $retryFailed = (bool) $this->option('retry-failed');
        $requests = $erasure->dueRequests($retryFailed, max(1, (int) $this->option('limit')));

        if ($dryRun) {
            foreach ($requests as $request) {
                $preview = $erasure->preview($request);
                // Internal ids only: this output may end up in a log file.
                $this->line("Request {$request->public_id} [{$request->status}] user #{$preview['user_id']}: "
                    .($preview['user_already_erased'] ? 'user already erased' : 'user would be erased')
                    .", businesses to delete: {$preview['businesses']}");
                foreach ($preview['tables'] as $row) {
                    $this->line("  {$row['action']} {$row['table']}: {$row['rows']}");
                }
            }
            $this->info("Dry-run only: {$requests->count()} request(s) due. Nothing was changed.");

            return self::SUCCESS;
        }

        // One run at a time, also when it is started by hand next to the scheduler.
        $lock = Cache::lock('privacy:process-deletions', 6 * 3600);
        if (! $lock->get()) {
            $this->line('Account deletions are already being processed.');

            return self::SUCCESS;
        }

        $completed = 0;
        $failed = 0;
        try {
            foreach ($requests as $request) {
                try {
                    $summary = $erasure->process($request, $retryFailed);
                    if ($summary === null) {
                        $this->line("Request {$request->public_id}: skipped (cancelled or not due).");

                        continue;
                    }
                    $completed++;
                    $this->line("Request {$request->public_id}: completed ({$summary['businesses_erased']} business(es), "
                        ."{$summary['rows_deleted']} rows deleted, {$summary['rows_anonymized']} rows anonymized).");
                } catch (\Throwable $e) {
                    // One broken request must not stop the others. The full error goes to the
                    // error log; the request keeps only a short note without personal data.
                    $failed++;
                    $erasure->markFailed($request, $e);
                    report($e);
                    $this->error("Request {$request->public_id}: failed (".class_basename($e).').');
                }
            }

            // Late rows: something that was still running while an account was erased may have
            // written a row afterwards. Checked right away and again on the following days.
            foreach ($erasure->sweepCandidates() as $request) {
                try {
                    $removed = $erasure->sweep($request);
                    if ($removed > 0) {
                        $this->line("Request {$request->public_id}: removed {$removed} late row(s).");
                    }
                } catch (\Throwable $e) {
                    $failed++;
                    report($e);
                    $this->error("Request {$request->public_id}: late-row check failed (".class_basename($e).').');
                }
            }
            $erasure->forgetOldSweepReferences();
        } finally {
            $lock->release();
        }

        $this->info("Account deletions: {$completed} completed, {$failed} failed.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
