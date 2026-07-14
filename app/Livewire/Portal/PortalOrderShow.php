<?php

namespace App\Livewire\Portal;

use App\Enums\ApprovalStatus;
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

#[Layout('layouts.portal')]
#[Title('Order')]
class PortalOrderShow extends Component
{
    use AuthorizesRequests;

    public SalesOrder $order;

    public string $flash = '';

    public function mount(SalesOrder $order): void
    {
        abort_unless(\App\Support\Navigation::isPortalUser(auth()->user()), 403);
        $this->authorize('view', $order);
        $this->order = $order->load([
            'customer',
            'lines.product',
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
                'customer', 'lines.product', 'approvalRequests.requestedBy', 'approvalRequests.l1By', 'approvalRequests.l2By',
            ]);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['status' => $e->getMessage()]);
        }

        $this->flash = 'Order cancelled.';
    }

    public function render(OrderService $orders)
    {
        $this->authorize('view', $this->order);

        $pending = $this->order->approvalRequests
            ->whereIn('status', [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2]);

        $why = null;
        if ($this->order->status === SalesOrderStatus::PENDING_APPROVAL && $pending->isNotEmpty()) {
            $why = 'Awaiting '.$pending->pluck('type')->map(fn ($t) => strtolower(str_replace('_', ' ', $t->value)))->unique()->join(' & ').' approval';
        }

        return view('livewire.portal.order-show', [
            'tax' => $orders->taxSplit($this->order),
            'why' => $why,
            'canCancel' => in_array($this->order->status, [SalesOrderStatus::DRAFT, SalesOrderStatus::PENDING_APPROVAL], true)
                && auth()->user()->can('update', $this->order),
        ])->layoutData(['title' => $this->order->so_number]);
    }
}
