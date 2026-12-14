<?php

namespace App\Console\Commands;

use App\Services\Billing\BillingReconciliationService;
use Illuminate\Console\Command;

class ReconcileBilling extends Command
{
    protected $signature = 'billing:reconcile {--execute : Make the changes. Without this option the command only reports}';

    protected $description = 'Close overdue orders and add missing invoices and subscriptions of settled orders';

    public function handle(BillingReconciliationService $billing): int
    {
        $execute = (bool) $this->option('execute');
        $result = $execute ? $billing->run() : $billing->summary();
        $this->table(['Check', $execute ? 'Fixed' : 'Found'], [
            ['Unpaid orders past their time limit', $result['overdue']],
            ['Settled payments without an invoice', $result['invoices']],
            ['Businesses with a settled plan order but no subscription', $result['subscriptions']],
        ]);
        if ($result['unreconciled'] > 0) {
            $this->warn($result['unreconciled'].' order(s) are marked paid without a settled payment. This command does not change them: check each one and record its payment in Super Admin > Orders.');
        }
        if (! $execute) {
            $this->info('Nothing was changed. Run again with --execute to fix the first three.');
        }

        return self::SUCCESS;
    }
}
