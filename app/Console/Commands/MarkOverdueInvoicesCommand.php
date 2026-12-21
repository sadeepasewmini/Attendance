<?php

namespace App\Console\Commands;

use App\Services\Finance\InvoiceService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class MarkOverdueInvoicesCommand extends Command
{
    protected $signature = 'invoices:mark-overdue {--date= : Override reference date (YYYY-MM-DD)}';

    protected $description = 'Mark issued/sent/viewed/partially paid invoices past their due date as overdue.';

    public function handle(InvoiceService $invoiceService): int
    {
        $asOf = $this->option('date') ? Carbon::parse($this->option('date')) : null;
        $updated = $invoiceService->markOverdueInvoices($asOf);

        $this->info("Marked {$updated} invoice(s) as overdue.");

        return self::SUCCESS;
    }
}
