<?php

namespace App\Livewire\Ops;

use App\Enums\UserType;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Dispatch;
use App\Models\SalesOrder;
use App\Services\DispatchService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
#[Title('Dispatch Queue')]
class DispatchQueuePage extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public string $workspace = 'OPS';

    public function mount(): void
    {
        $this->authorize('viewAny', Dispatch::class);
        $this->sortField = 'order_date';
        $this->sortDirection = 'asc';
    }

    public function render(DispatchService $dispatch)
    {
        $user = auth()->user();
        $allowed = ['so_number', 'order_date', 'status', 'grand_total'];
        $sort = in_array($this->sortField, $allowed, true) ? $this->sortField : 'order_date';

        $orders = $dispatch->queueQuery()
            ->when($this->scopesToOwnOrders($user), fn ($q) => $q->ownedBy($user))
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner
                    ->where('so_number', 'like', $term)
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term)->orWhere('customer_code', 'like', $term)));
            })
            ->orderBy($sort, $this->sortDirection)
            ->paginate($this->perPage);

        $fulfillment = [];
        foreach ($orders as $order) {
            $fulfillment[$order->id] = $dispatch->orderFulfillment($order);
        }

        return view('livewire.ops.dispatch-queue-page', [
            'orders' => $orders,
            'fulfillment' => $fulfillment,
            'canCreate' => $user->can('dispatch.create'),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Dispatch Queue',
        ]);
    }

    protected function scopesToOwnOrders($user): bool
    {
        if ($user->can('dispatch.create')) {
            return false;
        }

        return ! in_array($user->user_type, [
            UserType::ADMIN,
            UserType::SALES_HEAD,
            UserType::ACCOUNTS,
        ], true);
    }
}
