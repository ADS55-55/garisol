<?php

namespace App\Http\Controllers\Ops;

use App\Models\Dispatch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Response;
use Illuminate\View\View;

class GatePassController
{
    use AuthorizesRequests;

    public function __invoke(Dispatch $dispatch): View
    {
        $this->authorize('view', $dispatch);
        $dispatch->load(['salesOrder.customer', 'lines.salesOrderLine.product', 'lines.batch', 'assignee']);

        return view('ops.gate-pass', ['dispatch' => $dispatch]);
    }

    public function pdf(Dispatch $dispatch): Response
    {
        $this->authorize('view', $dispatch);
        $dispatch->load(['salesOrder.customer', 'lines.salesOrderLine.product', 'lines.batch', 'assignee']);

        $html = view('ops.gate-pass', ['dispatch' => $dispatch, 'forPdf' => true])->render();
        $name = str_replace(['/', '\\'], '-', $dispatch->dispatch_number);

        return Pdf::loadHTML($html)->setPaper('a4')->download($name.'-gate-pass.pdf');
    }
}
