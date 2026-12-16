<?php

namespace App\Console\Commands;

use App\Services\Billing\BillingCycles;
use Illuminate\Console\Command;

class RollBillingCycles extends Command
{
    protected $signature = 'billing:roll-cycles';

    protected $description = 'Start paid next cycles and end packages whose month is over (Monthly Bundle)';

    public function handle(BillingCycles $cycles): int
    {
        $this->info($cycles->closeEndedCycles().' package cycle(s) renewed or ended.');

        return self::SUCCESS;
    }
}
