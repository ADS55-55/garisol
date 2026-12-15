<?php

namespace App\Livewire\Ops;

use App\Enums\ApprovalStatus;
use App\Enums\SalesOrderStatus;
use App\Http\Requests\Ops\CancelSalesOrderRequest;
use App\Models\SalesOrder;
use App\Services\ApprovalService;
use App\Services\CreditService;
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
            'customer.paymentTerm',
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
                'customer.paymentTerm',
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

    public function approveFirst(ApprovalService $approvals): void
    {
        $this->authorize('view', $this->order);

        $requests = $this->order->approvalRequests()
            ->where('status', ApprovalStatus::PENDING_L1)
            ->get();

        foreach ($requests as $request) {
            $this->authorize('approve', $request);
            $approvals->approveL1($request, auth()->user());
        }

        $this->order->refresh()->load([
            'customer.paymentTerm',
            'owner',
            'lines.product',
            'dispatches',
            'invoices',
            'approvalRequests.requestedBy',
            'approvalRequests.l1By',
            'approvalRequests.l2By',
        ]);

        $this->flash = $requests->isEmpty()
            ? 'This order is already with the admin.'
            : 'Approved. Sent to the admin.';
    }

    public function render(OrderService $orders, CreditService $credit)
    {
        $tax = $orders->taxSplit($this->order);
        $canCancel = in_array($this->order->status, [
            SalesOrderStatus::DRAFT,
            SalesOrderStatus::PENDING_APPROVAL,
        ], true);

        $customer = $this->order->customer;
        $creditInfo = $customer
            ? $credit->outstanding($customer)
            : [
                'outstanding' => 0.0,
                'credit_limit' => 0.0,
                'available_credit' => 0.0,
                'overdue_days' => 0,
            ];

        $orderTotal = (float) $this->order->grand_total;
        // Credit snapshot for review: outstanding already may include this order if booked;
        // show order total separately so approver sees the ask clearly.
        $limit = (float) ($creditInfo['credit_limit'] ?? 0);
        $outstanding = (float) ($creditInfo['outstanding'] ?? 0);
        $usagePct = $limit > 0 ? round(($outstanding / $limit) * 100, 1) : ($outstanding > 0 ? 999 : 0);
        $creditTone = $usagePct >= 100 ? 'danger' : ($usagePct >= 90 ? 'warn' : 'ok');

        $openApprovals = $this->order->approvalRequests
            ->filter(fn ($r) => in_array($r->status->value, ['PENDING_L1', 'PENDING_L2'], true))
            ->values();

        return view('livewire.ops.order-detail-page', [
            'tax' => $tax,
            'canCancel' => $canCancel,
            'approvals' => $this->order->approvalRequests->sortBy('created_at'),
            'openApprovals' => $openApprovals,
            'creditInfo' => $creditInfo,
            'orderTotal' => $orderTotal,
            'usagePct' => $usagePct,
            'creditTone' => $creditTone,
            'needsDecision' => $this->order->status === SalesOrderStatus::PENDING_APPROVAL,
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => $this->order->so_number,
        ]);
    }
}
