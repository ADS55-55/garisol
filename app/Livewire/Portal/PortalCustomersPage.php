<?php

namespace App\Livewire\Portal;

use App\Livewire\Concerns\WithDataTable;
use App\Models\Customer;
use App\Services\CreditService;
use App\Support\Navigation;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('My Customers')]
class PortalCustomersPage extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public function mount(): void
    {
        $this->authorize('viewAny', Customer::class);
        abort_unless(Navigation::isPortalUser(auth()->user()), 403);
        $this->sortField = 'name';
        $this->sortDirection = 'asc';
    }

    public function render(CreditService $credit)
    {
        $allowed = ['customer_code', 'name', 'city'];
        $sort = in_array($this->sortField, $allowed, true) ? $this->sortField : 'name';

        $customers = Customer::query()
            ->ownedBy(auth()->user())
            ->with('grade')
            ->withMax('visits as last_visit_at', 'visit_date')
            ->withMax('salesOrders as last_order_at', 'order_date')
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner
                    ->where('name', 'like', $term)
                    ->orWhere('customer_code', 'like', $term)
                    ->orWhere('city', 'like', $term));
            })
            ->orderBy($sort, $this->sortDirection)
            ->paginate($this->perPage);

        $meta = [];
        foreach ($customers as $customer) {
            $this->authorize('view', $customer);
            $out = $credit->outstanding($customer);
            $meta[$customer->id] = [
                'outstanding' => $out['outstanding'],
                'overdue' => $out['overdue_days'] > 0,
                'overdue_days' => $out['overdue_days'],
            ];
        }

        return view('livewire.portal.customers-page', [
            'customers' => $customers,
            'meta' => $meta,
        ])->layoutData(['title' => 'My Customers']);
    }
}
