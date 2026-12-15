<?php

namespace App\Livewire\Ops;

use App\Enums\ApprovalStatus;
use App\Enums\SalesOrderStatus;
use App\Livewire\Concerns\WithDataTable;
use App\Models\SalesOrder;
use App\Services\ApprovalService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
#[Title('Sales Orders')]
class OrdersIndexPage extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public string $workspace = 'OPS';

    #[Url(as: 'status', except: 'PENDING_APPROVAL', history: true, keep: false)]
    public string $status = 'PENDING_APPROVAL';

    public string $flash = '';

    public function mount(): void
    {
        $this->authorize('viewAny', SalesOrder::class);
        $this->sortField = 'order_date';
        $this->sortDirection = 'desc';
        $this->normalizeStatus();
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
        $this->normalizeStatus();
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->normalizeStatus();
        $this->resetPage();
    }

    public function approveFirst(int $orderId, ApprovalService $approvals): void
    {
        $order = SalesOrder::query()->ownedBy(auth()->user())->findOrFail($orderId);
        $this->authorize('view', $order);

        $requests = $order->approvalRequests()
            ->where('status', ApprovalStatus::PENDING_L1)
            ->get();

        foreach ($requests as $request) {
            $this->authorize('approve', $request);
            $approvals->approveL1($request, auth()->user());
        }

        $this->flash = $requests->isEmpty()
            ? 'This order is already with the admin.'
            : 'Approved. Sent to the admin.';
    }

    public function render()
    {
        $user = auth()->user();
        $this->normalizeStatus();

        $base = SalesOrder::query()->ownedBy($user);

        $activeStatuses = [
            SalesOrderStatus::APPROVED,
            SalesOrderStatus::PARTIALLY_DISPATCHED,
            SalesOrderStatus::DISPATCHED,
        ];

        $counts = [
            'all' => (clone $base)->count(),
            'PENDING_APPROVAL' => (clone $base)->where('status', SalesOrderStatus::PENDING_APPROVAL)->count(),
            'ACTIVE' => (clone $base)->whereIn('status', $activeStatuses)->count(),
            'INVOICED' => (clone $base)->where('status', SalesOrderStatus::INVOICED)->count(),
            'CANCELLED' => (clone $base)->where('status', SalesOrderStatus::CANCELLED)->count(),
        ];

        $allowed = ['so_number', 'order_date', 'status', 'grand_total'];
        $sort = in_array($this->sortField, $allowed, true) ? $this->sortField : 'order_date';

        $orders = SalesOrder::query()
            ->ownedBy($user)
            ->with([
                'customer',
                'owner',
                'invoices' => fn ($q) => $q->where('status', '!=', \App\Enums\InvoiceStatus::CANCELLED),
                'approvalRequests' => fn ($q) => $q->whereIn('status', [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2]),
            ])
            ->when($this->status === 'PENDING_APPROVAL', fn ($q) => $q->where('status', SalesOrderStatus::PENDING_APPROVAL))
            ->when($this->status === 'ACTIVE', fn ($q) => $q->whereIn('status', $activeStatuses))
            ->when($this->status === 'INVOICED', fn ($q) => $q->where('status', SalesOrderStatus::INVOICED))
            ->when($this->status === 'CANCELLED', fn ($q) => $q->where('status', SalesOrderStatus::CANCELLED))
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner
                    ->where('so_number', 'like', $term)
                    ->orWhereHas('customer', fn ($c) => $c
                        ->where('name', 'like', $term)
                        ->orWhere('customer_code', 'like', $term)
                        ->orWhere('city', 'like', $term)));
            })
            ->orderBy($sort, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.ops.orders-index-page', [
            'orders' => $orders,
            'counts' => $counts,
            'activeStatus' => $this->status,
            'statusOptions' => [
                ['key' => 'all', 'label' => 'All', 'tone' => 'all', 'icon' => 'scroll-text', 'foot' => 'Every SO'],
                ['key' => 'PENDING_APPROVAL', 'label' => 'Pending approval', 'tone' => 'hold', 'icon' => 'loader-2', 'foot' => 'Needs decision'],
                ['key' => 'ACTIVE', 'label' => 'Running', 'tone' => 'active', 'icon' => 'truck', 'foot' => 'Approved → dispatch'],
                ['key' => 'INVOICED', 'label' => 'Invoiced', 'tone' => 'converted', 'icon' => 'receipt', 'foot' => 'Billed'],
                ['key' => 'CANCELLED', 'label' => 'Cancelled', 'tone' => 'blacklist', 'icon' => 'x-circle', 'foot' => 'Stopped'],
            ],
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Sales Orders',
        ]);
    }

    private function normalizeStatus(): void
    {
        $allowed = ['all', 'PENDING_APPROVAL', 'ACTIVE', 'INVOICED', 'CANCELLED'];
        if (! in_array($this->status, $allowed, true)) {
            $this->status = 'PENDING_APPROVAL';
        }
    }
}
