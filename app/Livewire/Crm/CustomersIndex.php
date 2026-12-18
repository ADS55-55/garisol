<?php

namespace App\Livewire\Crm;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Enums\CustomerStatus;
use App\Livewire\Concerns\WithDataTable;
use App\Models\ApprovalRequest;
use App\Models\Customer;
use App\Services\CreditService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
#[Title('Customers')]
class CustomersIndex extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public string $workspace = 'CONTROL';

    #[Url(as: 'status', except: 'ACTIVE', history: true, keep: false)]
    public string $status = 'ACTIVE';

    #[On('customer-graded')]
    public function refreshGrades(): void {}

    public function mount(): void
    {
        $this->authorize('viewAny', Customer::class);
        $this->sortField = 'name';
        $this->sortDirection = 'asc';
        $this->perPage = 20;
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

    public function render(CreditService $credit)
    {
        $user = auth()->user();
        $this->normalizeStatus();

        $base = Customer::query()->ownedBy($user)->where('in_main_book', true);

        $counts = [
            'all' => (clone $base)->count(),
            CustomerStatus::ACTIVE->value => (clone $base)->where('status', CustomerStatus::ACTIVE)->count(),
            'waiting' => ApprovalRequest::query()
                ->where('type', ApprovalType::NEW_CUSTOMER)
                ->whereIn('status', [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2])
                ->count(),
            CustomerStatus::ON_HOLD->value => (clone $base)->where('status', CustomerStatus::ON_HOLD)->count(),
            CustomerStatus::BLACKLISTED->value => (clone $base)->where('status', CustomerStatus::BLACKLISTED)->count(),
        ];

        $waitingRows = null;
        if ($this->status === 'waiting') {
            $waitingRows = ApprovalRequest::query()
                ->with('requestedBy')
                ->where('type', ApprovalType::NEW_CUSTOMER)
                ->whereIn('status', [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2])
                ->when($this->search !== '', function ($q) {
                    $term = '%'.$this->search.'%';
                    $q->where(function ($inner) use ($term) {
                        $inner->where('payload->name', 'like', $term)
                            ->orWhere('payload->city', 'like', $term)
                            ->orWhere('payload->phone', 'like', $term)
                            ->orWhere('payload->gstin', 'like', $term);
                    });
                })
                ->latest()
                ->paginate($this->perPage);
        }

        $statusFilter = CustomerStatus::tryFrom($this->status);

        $allowed = ['customer_code', 'name', 'credit_limit', 'credit_period_days', 'status'];
        $sort = in_array($this->sortField, $allowed, true) ? $this->sortField : 'name';

        $customers = collect();
        $outstandings = [];
        if ($this->status !== 'waiting') {
            $customers = Customer::query()
                ->ownedBy($user)
                ->where('in_main_book', true)
                ->with(['paymentTerm', 'grade'])
                ->withMax('salesOrders as last_order_at', 'order_date')
                ->when($statusFilter !== null, fn ($q) => $q->where('status', $statusFilter))
                ->when($this->search !== '', function ($q) {
                    $term = '%'.$this->search.'%';
                    $q->where(fn ($inner) => $inner
                        ->where('name', 'like', $term)
                        ->orWhere('customer_code', 'like', $term)
                        ->orWhere('gstin', 'like', $term)
                        ->orWhere('city', 'like', $term)
                        ->orWhere('phone', 'like', $term));
                })
                ->orderBy($sort, $this->sortDirection)
                ->paginate($this->perPage);

            foreach ($customers as $customer) {
                $outstandings[$customer->id] = $credit->outstanding($customer)['outstanding'] ?? 0;
            }
        }

        return view('livewire.crm.customers-index', [
            'customers' => $customers,
            'waitingRows' => $waitingRows,
            'counts' => $counts,
            'outstandings' => $outstandings,
            'activeStatus' => $this->status,
            'statuses' => [
                ['key' => 'all', 'label' => 'All', 'tone' => 'all', 'icon' => 'users', 'foot' => 'All accounts'],
                ['key' => CustomerStatus::ACTIVE->value, 'label' => 'Active', 'tone' => 'active', 'icon' => 'badge-check', 'foot' => 'Trading now'],
                ['key' => 'waiting', 'label' => 'Waiting for approval', 'tone' => 'hold', 'icon' => 'file-clock', 'foot' => 'Not a customer yet'],
                ['key' => CustomerStatus::ON_HOLD->value, 'label' => 'On hold', 'tone' => 'hold', 'icon' => 'circle-pause', 'foot' => 'Temporarily stopped'],
                ['key' => CustomerStatus::BLACKLISTED->value, 'label' => 'Blacklisted', 'tone' => 'blacklist', 'icon' => 'shield-off', 'foot' => 'Blocked'],
            ],
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Customers',
        ]);
    }

    private function normalizeStatus(): void
    {
        $allowed = ['all', 'waiting', ...array_map(fn (CustomerStatus $case) => $case->value, CustomerStatus::cases())];

        if (! in_array($this->status, $allowed, true)) {
            $this->status = CustomerStatus::ACTIVE->value;
        }
    }
}
