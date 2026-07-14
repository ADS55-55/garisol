<?php

namespace App\Livewire\Crm;

use App\Livewire\Concerns\WithDataTable;
use App\Models\Customer;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
#[Title('Customers')]
class CustomersIndex extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public string $workspace = 'CRM';

    public function mount(): void
    {
        $this->authorize('viewAny', Customer::class);
        $this->sortField = 'name';
        $this->sortDirection = 'asc';
    }

    public function render()
    {
        $allowed = ['customer_code', 'name', 'city', 'credit_limit', 'credit_period_days', 'status'];
        $sort = in_array($this->sortField, $allowed, true) ? $this->sortField : 'name';

        $customers = Customer::query()
            ->ownedBy(auth()->user())
            ->with(['owner', 'paymentTerm'])
            ->withMax('salesOrders as last_order_at', 'order_date')
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner
                    ->where('name', 'like', $term)
                    ->orWhere('customer_code', 'like', $term)
                    ->orWhere('gstin', 'like', $term)
                    ->orWhere('city', 'like', $term));
            })
            ->orderBy($sort, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.crm.customers-index', compact('customers'))->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Customers',
        ]);
    }
}
