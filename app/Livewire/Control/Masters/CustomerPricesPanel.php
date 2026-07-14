<?php

namespace App\Livewire\Control\Masters;

use App\Livewire\Concerns\WithDataTable;
use App\Models\CustomerPrice;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;
use Livewire\WithPagination;

class CustomerPricesPanel extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public function mount(): void
    {
        $this->authorize('viewAny', CustomerPrice::class);
        $this->sortField = 'id';
        $this->sortDirection = 'desc';
    }

    public function render()
    {
        $prices = CustomerPrice::query()
            ->with(['customer', 'product'])
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(function ($inner) use ($term) {
                    $inner->whereHas('customer', fn ($c) => $c->where('name', 'like', $term)->orWhere('customer_code', 'like', $term))
                        ->orWhereHas('product', fn ($p) => $p->where('name', 'like', $term)->orWhere('item_code', 'like', $term));
                });
            })
            ->orderBy($this->sortField === 'special_rate' ? 'special_rate' : 'id', $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.control.masters.customer-prices-panel', [
            'prices' => $prices,
        ]);
    }
}
