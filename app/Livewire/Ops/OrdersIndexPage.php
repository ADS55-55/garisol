<?php

namespace App\Livewire\Ops;

use App\Enums\SalesOrderStatus;
use App\Livewire\Concerns\WithDataTable;
use App\Models\SalesOrder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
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

    public string $statusFilter = '';

    public function mount(): void
    {
        $this->authorize('viewAny', SalesOrder::class);
        $this->sortField = 'order_date';
        $this->sortDirection = 'desc';
    }

    public function render()
    {
        $allowed = ['so_number', 'order_date', 'status', 'grand_total'];
        $sort = in_array($this->sortField, $allowed, true) ? $this->sortField : 'order_date';

        $orders = SalesOrder::query()
            ->ownedBy(auth()->user())
            ->with(['customer', 'owner'])
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner
                    ->where('so_number', 'like', $term)
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term)->orWhere('customer_code', 'like', $term)));
            })
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderBy($sort, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.ops.orders-index-page', [
            'orders' => $orders,
            'statuses' => SalesOrderStatus::cases(),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Sales Orders',
        ]);
    }
}
