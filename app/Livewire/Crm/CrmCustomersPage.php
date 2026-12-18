<?php

namespace App\Livewire\Crm;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Models\ApprovalRequest;
use App\Models\Customer;
use App\Models\Lead;
use App\Services\CrmCustomerService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('CRM customers')]
class CrmCustomersPage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'CRM';

    #[Url(as: 'stage', except: 'all')]
    public string $stage = 'all';

    public string $search = '';

    public string $flash = '';

    public ?string $detailKey = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Customer::class);
        if (! in_array($this->stage, ['all', 'interested', 'onboarded', 'waiting'], true)) {
            $this->stage = 'all';
        }
    }

    public function setStage(string $stage): void
    {
        $this->stage = in_array($stage, ['all', 'interested', 'onboarded', 'waiting'], true) ? $stage : 'all';
        $this->detailKey = null;
    }

    public function openDetail(string $key): void
    {
        $this->detailKey = $key;
    }

    public function closeDetail(): void
    {
        $this->detailKey = null;
    }

    public function convert(int $customerId, CrmCustomerService $crm): void
    {
        $this->authorize('create', Customer::class);
        $customer = Customer::query()->ownedBy(auth()->user())->where('in_main_book', false)->findOrFail($customerId);
        $request = $crm->requestTransfer(auth()->user(), $customer);
        $this->detailKey = null;
        $this->flash = $customer->name.' sent to L1 (approval #'.$request->id.'). They land in Control → Customers once it is approved.';
    }

    public function render()
    {
        $user = auth()->user();
        $term = '%'.$this->search.'%';

        $interested = Lead::query()
            ->ownedBy($user)
            ->with('metBy')
            ->whereNotNull('promoted_at')
            ->whereNull('crm_customer_id')
            ->when($this->search !== '', function ($q) use ($term) {
                $q->where(fn ($inner) => $inner
                    ->where('company_name', 'like', $term)
                    ->orWhere('contact_name', 'like', $term)
                    ->orWhere('city', 'like', $term));
            })
            ->latest('promoted_at')
            ->get();

        $customers = Customer::query()
            ->ownedBy($user)
            ->with(['paymentTerm', 'owner'])
            ->withCount('salesOrders')
            ->where('in_main_book', false)
            ->when($this->search !== '', function ($q) use ($term) {
                $q->where(fn ($inner) => $inner
                    ->where('name', 'like', $term)
                    ->orWhere('city', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('customer_code', 'like', $term));
            })
            ->latest('id')
            ->get();

        $pendingIds = ApprovalRequest::query()
            ->where('type', ApprovalType::NEW_CUSTOMER)
            ->where('entity_type', (new Customer)->getMorphClass())
            ->whereIn('entity_id', $customers->pluck('id'))
            ->whereIn('status', [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2])
            ->pluck('entity_id')
            ->all();

        $rows = collect();

        foreach ($interested as $lead) {
            $rows->push([
                'key' => 'lead-'.$lead->id,
                'stage' => 'interested',
                'name' => $lead->company_name,
                'city' => $lead->city,
                'contact' => $lead->contact_name,
                'phone' => $lead->phone,
                'meta' => 'Interested',
                'owner' => $lead->metBy?->name,
                'lead_id' => $lead->id,
                'customer_id' => null,
                'orders' => 0,
            ]);
        }

        foreach ($customers as $customer) {
            $waiting = in_array($customer->id, $pendingIds, true);
            $rows->push([
                'key' => 'customer-'.$customer->id,
                'stage' => $waiting ? 'waiting' : 'onboarded',
                'name' => $customer->name,
                'city' => $customer->city,
                'contact' => $customer->contact_name,
                'phone' => $customer->phone,
                'meta' => $waiting ? 'Waiting for approval' : 'Ready to convert',
                'owner' => $customer->owner?->name,
                'lead_id' => $customer->onboarded_from_lead_id,
                'customer_id' => $customer->id,
                'orders' => (int) $customer->sales_orders_count,
            ]);
        }

        $counts = [
            'all' => $rows->count(),
            'interested' => $rows->where('stage', 'interested')->count(),
            'onboarded' => $rows->where('stage', 'onboarded')->count(),
            'waiting' => $rows->where('stage', 'waiting')->count(),
        ];

        $visible = $this->stage === 'all'
            ? $rows
            : $rows->where('stage', $this->stage)->values();

        $detail = $this->detailKey
            ? $rows->firstWhere('key', $this->detailKey)
            : null;

        $detailOrders = collect();
        if ($detail && $detail['customer_id']) {
            $detailOrders = Customer::query()
                ->ownedBy($user)
                ->find($detail['customer_id'])
                ?->salesOrders()
                ->latest('order_date')
                ->limit(8)
                ->get() ?? collect();
        }

        return view('livewire.crm.crm-customers-page', [
            'rows' => $visible,
            'counts' => $counts,
            'detail' => $detail,
            'detailOrders' => $detailOrders,
            'stages' => [
                ['key' => 'all', 'label' => 'All', 'icon' => 'layout-grid', 'tone' => 'open', 'foot' => 'In this book'],
                ['key' => 'interested', 'label' => 'Interested', 'icon' => 'user-plus', 'tone' => 'open', 'foot' => 'Visit saved, not onboarded'],
                ['key' => 'onboarded', 'label' => 'Ready', 'icon' => 'user-check', 'tone' => 'converted', 'foot' => 'Can convert to the main book'],
                ['key' => 'waiting', 'label' => 'Waiting', 'icon' => 'arrow-left-right', 'tone' => 'hold', 'foot' => 'Sent for approval'],
            ],
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'CRM customers',
        ]);
    }
}
