<?php

namespace App\Console\Commands;

use App\Services\Billing\BillingService;
use Illuminate\Console\Command;

class BillingRun extends Command
{
    protected $signature = 'fable:billing-run';

    protected $description = 'Issue renewal invoices, suspend overdue services, terminate long-suspended ones';

    public function handle(BillingService $billing): int
    {
        $stats = $billing->run();

        $this->info(sprintf(
            'Billing run complete: %d renewal invoice(s), %d suspended, %d terminated.',
            $stats['renewals'],
            $stats['suspended'],
            $stats['terminated'],
        ));

        return self::SUCCESS;
    }
}
