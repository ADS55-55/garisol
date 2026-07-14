<?php

namespace App\Http\Controllers\Ops;

use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\View\View;

class TaxInvoicePrintController
{
    use AuthorizesRequests;

    public function __invoke(Invoice $invoice, InvoiceService $invoices): View
    {
        $this->authorize('view', $invoice);

        $invoice->load([
            'customer',
            'salesOrder',
            'dispatch',
            'lines.product',
        ]);

        return view('ops.tax-invoice-print', [
            'invoice' => $invoice,
            'customer' => $invoice->customer,
            'company' => $invoices->companyProfile(),
            'paid' => $invoice->paidAmount(),
            'balance' => $invoice->balance,
        ]);
    }
}
