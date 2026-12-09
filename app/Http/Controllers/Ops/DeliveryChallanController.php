<?php

namespace App\Http\Controllers\Ops;

use App\Models\Dispatch;
use App\Services\InvoiceService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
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

        return view('ops.delivery-challan', [
            'dispatch' => $dispatch,
            'order' => $dispatch->salesOrder,
            'customer' => $dispatch->salesOrder?->customer,
            'company' => $invoices->companyProfile(),
        ]);
    }
}
