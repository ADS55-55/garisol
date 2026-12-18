<?php

namespace App\Livewire\Portal;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Enums\LeadStatus;
use App\Livewire\Concerns\WithDataTable;
use App\Models\ApprovalRequest;
use App\Models\Customer;
use App\Models\Lead;
use App\Services\CreditService;
use App\Services\CrmCustomerService;
use App\Support\Navigation;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('My Customers')]
class PortalCustomersPage extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    #[Url(except: 'leads')]
    public string $book = 'leads';

    public string $flash = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Customer::class);
        abort_unless(Navigation::isPortalUser(auth()->user()), 403);
        $this->sortField = 'name';
        $this->sortDirection = 'asc';
        if (! in_array($this->book, ['leads', 'crm', 'customers'], true)) {
            $this->book = 'leads';
        }
    }

    public function setBook(string $book): void
    {
        $this->book = in_array($book, ['leads', 'crm', 'customers'], true) ? $book : 'leads';
        $this->resetPage();
    }

    public function convert(int $customerId, CrmCustomerService $crm): void
    {
        $this->authorize('create', Customer::class);
        $customer = Customer::query()->ownedBy(auth()->user())->where('in_main_book', false)->findOrFail($customerId);
        $crm->requestTransfer(auth()->user(), $customer);
        $this->flash = $customer->name.' sent to L1. They move into Customers once it is approved.';
        $this->book = 'crm';
    }

    public function render(CreditService $credit)
    {
        $user = auth()->user();
        $term = '%'.$this->search.'%';

        $leadCount = Lead::query()
            ->ownedBy($user)
            ->whereNull('crm_customer_id')
            ->whereIn('status', [LeadStatus::OPEN, LeadStatus::CONVERTING])
            ->count();

        $crmBase = Customer::query()->ownedBy($user)->where('in_main_book', false);
        $bookBase = Customer::query()->ownedBy($user)->where('in_main_book', true);

        $counts = [
            'leads' => $leadCount,
            'crm' => (clone $crmBase)->count(),
            'customers' => (clone $bookBase)->count(),
        ];

        $leads = collect();
        $customers = null;
        $meta = [];

        if ($this->book === 'leads') {
            $leads = Lead::query()
                ->ownedBy($user)
                ->with('leadSource')
                ->withCount('visits')
                ->whereNull('crm_customer_id')
                ->whereIn('status', [LeadStatus::OPEN, LeadStatus::CONVERTING])
                ->when($this->search !== '', function ($q) use ($term) {
                    $q->where(fn ($inner) => $inner
                        ->where('company_name', 'like', $term)
                        ->orWhere('contact_name', 'like', $term)
                        ->orWhere('city', 'like', $term));
                })
                ->latest('id')
                ->paginate($this->perPage);
        } else {
            $allowed = ['customer_code', 'name', 'city'];
            $sort = in_array($this->sortField, $allowed, true) ? $this->sortField : 'name';
            $base = $this->book === 'crm' ? $crmBase : $bookBase;
            $customers = $base
                ->with(['grade', 'paymentTerm'])
                ->withCount('salesOrders')
                ->withMax('visits as last_visit_at', 'visit_date')
                ->withMax('salesOrders as last_order_at', 'order_date')
                ->when($this->search !== '', function ($q) use ($term) {
                    $q->where(fn ($inner) => $inner
                        ->where('name', 'like', $term)
                        ->orWhere('customer_code', 'like', $term)
                        ->orWhere('city', 'like', $term));
                })
                ->orderBy($sort, $this->sortDirection)
                ->paginate($this->perPage);

            $pendingIds = [];
            if ($this->book === 'crm') {
                $pendingIds = ApprovalRequest::query()
                    ->where('type', ApprovalType::NEW_CUSTOMER)
                    ->where('entity_type', (new Customer)->getMorphClass())
                    ->whereIn('entity_id', $customers->pluck('id'))
                    ->whereIn('status', [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2])
                    ->pluck('entity_id')
                    ->all();
            }

            foreach ($customers as $customer) {
                $this->authorize('view', $customer);
                $out = $credit->outstanding($customer);
                $meta[$customer->id] = [
                    'outstanding' => $out['outstanding'],
                    'overdue' => $out['overdue_days'] > 0,
                    'waiting' => in_array($customer->id, $pendingIds, true),
                ];
            }
        }

        return view('livewire.portal.customers-page', [
            'counts' => $counts,
            'leads' => $leads,
            'customers' => $customers,
            'meta' => $meta,
        ])->layoutData(['title' => 'My Customers']);
    }
}
