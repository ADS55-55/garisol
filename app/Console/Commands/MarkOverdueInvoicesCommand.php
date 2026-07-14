<?php

namespace App\Console\Commands;

use App\Services\InvoiceService;
use Illuminate\Console\Command;

class MarkOverdueInvoicesCommand extends Command
{
    protected $signature = 'garrisol:mark-overdue-invoices';

    protected $description = 'Persist OVERDUE status on invoices past due_date with open balance';

    public function handle(InvoiceService $invoices): int
    {
        $count = $invoices->persistOverdueStatuses();
        $this->info("Marked {$count} invoice(s) as OVERDUE.");

        return self::SUCCESS;
    }
}
