<?php

namespace App\Console\Commands;

use App\Services\Billing\AccountLimits;
use Illuminate\Console\Command;

class ReviewAccountLimits extends Command
{
    protected $signature = 'billing:review-limits';

    protected $description = 'List accounts above their business or customer-record limit for review (Monthly Bundle)';

    public function handle(AccountLimits $limits): int
    {
        $this->info($limits->reviewAll().' account limit(s) above the package, sent to review.');

        return self::SUCCESS;
    }
}
