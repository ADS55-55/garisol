<?php

namespace App\Http\Controllers\Ops;

use App\Models\Dispatch;
use App\Services\InvoiceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DeliveryChallanController
{
    use AuthorizesRequests;

    public function __invoke(Dispatch $dispatch, InvoiceService $invoices): View
    {
        $this->authorize('view', $dispatch);

        $dispatch->load([
            'salesOrder.customer',
            'salesOrder.owner',
            'lines.batch.location.warehouse',
            'lines.salesOrderLine.product',
            'lines.invoice',
            'invoices',
        ]);

        return view('ops.delivery-challan', $this->viewData($dispatch, $invoices));
    }

    public function pdf(Dispatch $dispatch, InvoiceService $invoices): Response
    {
        $this->authorize('view', $dispatch);
        $dispatch->load([
            'salesOrder.customer',
            'salesOrder.owner',
            'lines.batch.location.warehouse',
            'lines.salesOrderLine.product',
            'lines.invoice',
            'invoices',
        ]);

        $html = view('ops.delivery-challan', $this->viewData($dispatch, $invoices) + ['forPdf' => true])->render();
        $name = str_replace(['/', '\\'], '-', $dispatch->dispatch_number);

        return Pdf::loadHTML($html)->setPaper('a4')->download($name.'-challan.pdf');
    }

    private function viewData(Dispatch $dispatch, InvoiceService $invoices): array
    {
        return [
            'dispatch' => $dispatch,
            'order' => $dispatch->salesOrder,
            'customer' => $dispatch->salesOrder?->customer,
            'company' => $invoices->companyProfile(),
        ];
    }
}
