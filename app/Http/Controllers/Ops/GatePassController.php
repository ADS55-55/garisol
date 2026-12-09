<?php

namespace App\Http\Controllers\Ops;

use App\Models\Dispatch;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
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
}
