<?php

namespace App\Livewire\Portal;

use App\Enums\ApprovalStatus;
use App\Enums\SalesOrderStatus;
use App\Livewire\Concerns\WithDataTable;
use App\Models\SalesOrder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('My Orders')]
class PortalOrdersPage extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public function mount(): void
    {
        $this->authorize('viewAny', SalesOrder::class);
        abort_unless(\App\Support\Navigation::isPortalUser(auth()->user()), 403);
        $this->sortField = 'order_date';
        $this->sortDirection = 'desc';
    }

    public function render()
    {
        $orders = SalesOrder::query()
            ->ownedBy(auth()->user())
            ->with(['customer', 'approvalRequests' => fn ($q) => $q->whereIn('status', [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2])])
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner
                    ->where('so_number', 'like', $term)
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term)));
            })
            ->orderBy($this->sortField === 'so_number' ? 'so_number' : 'order_date', $this->sortDirection)
            ->paginate($this->perPage);

        $blockReasons = [];
        foreach ($orders as $order) {
            $this->authorize('view', $order);
            $blockReasons[$order->id] = $this->blockReason($order);
        }

        return view('livewire.portal.orders-page', [
            'orders' => $orders,
            'blockReasons' => $blockReasons,
        ])->layoutData(['title' => 'My Orders']);
    }

    protected function blockReason(SalesOrder $order): ?string
    {
        if ($order->status !== SalesOrderStatus::PENDING_APPROVAL) {
            return null;
        }

        $types = $order->approvalRequests
            ->pluck('type')
            ->map(fn ($t) => $t?->value)
            ->filter()
            ->unique()
            ->values();

        if ($types->isEmpty()) {
            return 'Awaiting approval';
        }

        $labels = $types->map(fn ($t) => strtolower(str_replace('_', ' ', $t)))->join(' & ');

        return 'Awaiting '.$labels.' approval';
    }
}
