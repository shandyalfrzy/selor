<?php

namespace App\Console\Commands;

use App\Services\Orders\OrderExpiryService;
use Illuminate\Console\Command;

class ExpirePendingOrders extends Command
{
    protected $signature = 'orders:expire';

    protected $description = 'Expire pending_payment orders past their 24-hour deadline and release reserved stock';

    public function handle(OrderExpiryService $expiryService): int
    {
        $count = $expiryService->expireOverdueOrders();

        $this->info("Expired {$count} overdue order(s).");

        return self::SUCCESS;
    }
}
