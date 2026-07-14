<?php

namespace App\Console\Commands;

use App\Services\StockService;
use Illuminate\Console\Command;

class SweepExpiredBatchesCommand extends Command
{
    protected $signature = 'garrisol:sweep-expired';

    protected $description = 'Mark stock batches past expiry as EXPIRED (excluded from allocation)';

    public function handle(StockService $stock): int
    {
        $count = $stock->sweepExpired();
        $this->info("Marked {$count} batch(es) as EXPIRED.");

        return self::SUCCESS;
    }
}
