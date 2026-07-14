<?php

namespace App\Livewire\Ops;

use App\Enums\SalesOrderStatus;
use App\Http\Requests\Ops\CancelSalesOrderRequest;
use App\Models\SalesOrder;
use App\Services\OrderService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Order Detail')]
class OrderDetailPage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'OPS';

    public SalesOrder $order;

    public string $flash = '';

    public function mount(SalesOrder $order): void
    {
        $this->authorize('view', $order);
        $this->order = $order->load([
            'customer',
            'owner',
            'lines.product',
            'dispatches',
            'invoices',
            'approvalRequests.requestedBy',
            'approvalRequests.l1By',
            'approvalRequests.l2By',
        ]);
    }

    public function cancel(OrderService $orders): void
    {
        $this->authorize('update', $this->order);
        Validator::make([], (new CancelSalesOrderRequest)->rules())->validate();

        try {
            $this->order = $orders->cancel($this->order, auth()->user())->load([
                'customer',
                'owner',
                'lines.product',
                'dispatches',
                'invoices',
                'approvalRequests.requestedBy',
                'approvalRequests.l1By',
                'approvalRequests.l2By',
            ]);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['status' => $e->getMessage()]);
        }

        $this->flash = 'Order cancelled. Open approval requests were closed.';
    }

    public function render(OrderService $orders)
    {
        $tax = $orders->taxSplit($this->order);
        $canCancel = in_array($this->order->status, [
            SalesOrderStatus::DRAFT,
            SalesOrderStatus::PENDING_APPROVAL,
        ], true);

        return view('livewire.ops.order-detail-page', [
            'tax' => $tax,
            'canCancel' => $canCancel,
            'approvals' => $this->order->approvalRequests->sortBy('created_at'),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => $this->order->so_number,
        ]);
    }
}
