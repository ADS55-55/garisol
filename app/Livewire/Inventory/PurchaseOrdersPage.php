<?php

namespace App\Livewire\Inventory;

use App\Models\PurchaseOrder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Purchase orders')]
class PurchaseOrdersPage extends Component
{
    public string $workspace = 'INVENTORY';

    #[Url]
    public string $status = 'pending';

    #[Url]
    public string $search = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('inventory.view'), 403);
        if (! in_array($this->status, ['pending', 'approved', 'rejected'], true)) {
            $this->status = 'pending';
        }
    }

    public function render()
    {
        $term = trim($this->search);
        $base = PurchaseOrder::query()
            ->with(['supplier', 'lines'])
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';
                $query->where(fn ($inner) => $inner
                    ->where('po_number', 'like', $like)
                    ->orWhereHas('supplier', fn ($supplier) => $supplier->where('name', 'like', $like)));
            });

        $counts = [
            'pending' => (clone $base)->where('status', 'pending_approval')->count(),
            'approved' => (clone $base)->where('status', 'approved')->count(),
            'rejected' => (clone $base)->where('status', 'rejected')->count(),
        ];

        $orders = (clone $base)
            ->when($this->status === 'pending', fn ($query) => $query->where('status', 'pending_approval'))
            ->when($this->status === 'approved', fn ($query) => $query->where('status', 'approved'))
            ->when($this->status === 'rejected', fn ($query) => $query->where('status', 'rejected'))
            ->latest('id')
            ->get();

        return view('livewire.inventory.purchase-orders-page', [
            'orders' => $orders,
            'counts' => $counts,
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Purchase orders',
        ]);
    }
}
