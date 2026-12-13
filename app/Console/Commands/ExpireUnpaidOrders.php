<?php

namespace App\Console\Commands;

use App\Services\Billing\OrderSettlementService;
use Illuminate\Console\Command;

class ExpireUnpaidOrders extends Command
{
    protected $signature = 'billing:expire-orders';

    protected $description = 'Close orders that were not paid in time';

    public function handle(OrderSettlementService $orders): int
    {
        $this->info($orders->expireUnpaid().' unpaid order(s) closed.');

        return self::SUCCESS;
    }
}
