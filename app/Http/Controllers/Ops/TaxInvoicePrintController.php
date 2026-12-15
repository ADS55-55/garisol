<?php

namespace App\Http\Controllers\Ops;

use App\Models\Invoice;
use App\Services\InvoiceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Response;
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

        return view('ops.tax-invoice-print', $this->viewData($invoice, $invoices));
    }

    public function pdf(Invoice $invoice, InvoiceService $invoices): Response
    {
        $this->authorize('view', $invoice);
        $invoice->load([
            'customer',
            'salesOrder',
            'dispatch',
            'lines.product',
        ]);

        $html = view('ops.tax-invoice-print', $this->viewData($invoice, $invoices) + ['forPdf' => true])->render();

        return Pdf::loadHTML($html)->setPaper('a4')->download($invoice->invoice_number.'.pdf');
    }

    private function viewData(Invoice $invoice, InvoiceService $invoices): array
    {
        return [
            'invoice' => $invoice,
            'customer' => $invoice->customer,
            'company' => $invoices->companyProfile(),
            'paid' => $invoice->paidAmount(),
            'balance' => $invoice->balance,
        ];
    }
}
