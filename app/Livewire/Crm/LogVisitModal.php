<?php

namespace App\Livewire\Crm;

use App\Enums\VisitOutcome;
use App\Enums\VisitType;
use App\Http\Requests\Crm\StoreVisitRequest;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Visit;
use App\Services\VisitService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class LogVisitModal extends Component
{
    use AuthorizesRequests;
    use WithFileUploads;

    public bool $open = false;

    public string $subjectType = 'customer';

    public string $subjectSearch = '';

    public ?int $customerId = null;

    public ?int $leadId = null;

    public ?int $parentVisitId = null;

    public string $visitType = 'NEW';

    public string $visitDate = '';

    public string $customerResponse = '';

    public string $outcome = 'INTERESTED';

    public array $productsDiscussed = [];

    public string $nextAction = '';

    public ?string $nextActionDate = null;

    public $attachments = [];

    public string $flash = '';

    public function mount(): void
    {
        $this->visitDate = now()->format('Y-m-d\\TH:i');
    }

    #[On('open-log-visit')]
    public function open(
        ?int $customerId = null,
        ?int $leadId = null,
        ?int $parentVisitId = null,
    ): void {
        $this->authorize('create', Visit::class);
        $this->resetForm();

        if ($parentVisitId) {
            $parent = Visit::findOrFail($parentVisitId);
            $this->authorize('view', $parent);
            $this->parentVisitId = $parent->id;
            $this->customerId = $parent->customer_id;
            $this->leadId = $parent->lead_id;
            $this->subjectType = $parent->customer_id ? 'customer' : 'lead';
            $this->visitType = VisitType::FOLLOW_UP->value;
            $this->nextAction = $parent->next_action ?? '';
        }

        if ($customerId) {
            $this->subjectType = 'customer';
            $this->customerId = $customerId;
            $this->leadId = null;
        }

        if ($leadId) {
            $this->subjectType = 'lead';
            $this->leadId = $leadId;
            $this->customerId = null;
        }

        $this->open = true;
        $this->flash = '';
    }

    public function updatedSubjectType(): void
    {
        $this->customerId = null;
        $this->leadId = null;
        $this->subjectSearch = '';
    }

    public function selectCustomer(int $id): void
    {
        $this->customerId = $id;
        $this->leadId = null;
        $this->subjectType = 'customer';
        $this->subjectSearch = '';
    }

    public function selectLead(int $id): void
    {
        $this->leadId = $id;
        $this->customerId = null;
        $this->subjectType = 'lead';
        $this->subjectSearch = '';
    }

    public function save(VisitService $visits): void
    {
        $this->authorize('create', Visit::class);

        $payload = [
            'subject_type' => $this->subjectType,
            'customer_id' => $this->subjectType === 'customer' ? $this->customerId : null,
            'lead_id' => $this->subjectType === 'lead' ? $this->leadId : null,
            'parent_visit_id' => $this->parentVisitId,
            'visit_type' => $this->visitType,
            'visit_date' => $this->visitDate,
            'customer_response' => $this->customerResponse,
            'outcome' => $this->outcome,
            'products_discussed' => $this->productsDiscussed,
            'next_action' => $this->nextAction ?: null,
            'next_action_date' => $this->nextActionDate ?: null,
            'attachments' => $this->attachments,
        ];

        $validated = Validator::make($payload, (new StoreVisitRequest)->rules())->validate();

        if ($validated['subject_type'] === 'customer') {
            $customer = Customer::ownedBy(auth()->user())->findOrFail($validated['customer_id']);
            $this->authorize('view', $customer);
        } else {
            $lead = Lead::ownedBy(auth()->user())->findOrFail($validated['lead_id']);
            $this->authorize('view', $lead);
        }

        $files = is_array($this->attachments) ? $this->attachments : [];
        $visit = $visits->log(auth()->user(), $validated, $files);

        $this->open = false;
        $this->resetForm();
        $this->dispatch('visit-logged', visitId: $visit->id);
        $this->flash = 'Visit logged.';
        session()->flash('visit_flash', 'Visit logged.');
    }

    public function render(VisitService $visits)
    {
        $subjects = $this->open
            ? $visits->searchableSubjects(auth()->user(), $this->subjectSearch)
            : ['customers' => [], 'leads' => []];

        $selectedCustomer = $this->customerId ? Customer::find($this->customerId) : null;
        $selectedLead = $this->leadId ? Lead::find($this->leadId) : null;

        return view('livewire.crm.log-visit-modal', [
            'types' => VisitType::cases(),
            'outcomes' => VisitOutcome::cases(),
            'products' => Product::where('is_active', true)->orderBy('name')->get(['id', 'name', 'item_code']),
            'customers' => $subjects['customers'],
            'leads' => $subjects['leads'],
            'selectedCustomer' => $selectedCustomer,
            'selectedLead' => $selectedLead,
            'showOrderLink' => $this->outcome === VisitOutcome::ORDER_PLACED->value,
        ]);
    }

    private function resetForm(): void
    {
        $this->subjectType = 'customer';
        $this->subjectSearch = '';
        $this->customerId = null;
        $this->leadId = null;
        $this->parentVisitId = null;
        $this->visitType = VisitType::NEW->value;
        $this->visitDate = now()->format('Y-m-d\\TH:i');
        $this->customerResponse = '';
        $this->outcome = VisitOutcome::INTERESTED->value;
        $this->productsDiscussed = [];
        $this->nextAction = '';
        $this->nextActionDate = null;
        $this->attachments = [];
    }
}
