<?php

namespace App\Livewire\Crm;

use App\Enums\LeadStatus;
use App\Enums\VisitOutcome;
use App\Enums\VisitType;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\Visit;
use App\Services\VisitService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
#[Title('Leads')]
class LeadsPage extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public string $workspace = 'CRM';

    #[Url(as: 'stage', except: 'all', history: true, keep: false)]
    public string $stage = 'all';

    public bool $showModal = false;

    public bool $showDetail = false;

    public ?int $detailId = null;

    public string $modalStep = 'details';

    public ?int $createdLeadId = null;

    public string $visitResponse = '';

    public string $visitOutcome = '';

    public bool $giveSample = false;

    public array $form = [];

    public string $productsText = '';

    public string $flash = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Lead::class);
        $this->sortField = 'created_at';
        $this->sortDirection = 'desc';
        $this->normalizeStage();
        $this->resetForm();
    }

    public function setStage(string $stage): void
    {
        $this->stage = $stage;
        $this->normalizeStage();
        $this->resetPage();
    }

    public function updatedStage(): void
    {
        $this->normalizeStage();
        $this->resetPage();
    }

    public function sortLatest(): void
    {
        $this->sortField = 'created_at';
        $this->sortDirection = 'desc';
        $this->resetPage();
    }

    public function sortOldest(): void
    {
        $this->sortField = 'created_at';
        $this->sortDirection = 'asc';
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->authorize('create', Lead::class);
        $this->resetForm();
        $this->modalStep = 'details';
        $this->createdLeadId = null;
        $this->visitResponse = '';
        $this->visitOutcome = '';
        $this->giveSample = false;
        $this->showModal = true;
    }

    public function openDetail(int $id): void
    {
        $lead = Lead::ownedBy(auth()->user())->findOrFail($id);
        $this->authorize('view', $lead);
        $this->detailId = $lead->id;
        $this->showDetail = true;
    }

    public function closeDetail(): void
    {
        $this->showDetail = false;
        $this->detailId = null;
    }

    public function save(VisitService $visits)
    {
        if ($this->modalStep === 'visit') {
            $this->saveVisit($visits);

            return;
        }

        $this->authorize('create', Lead::class);

        $payload = $this->form;
        $payload['products_discussed'] = collect(preg_split('/[\n,]+/', $this->productsText))
            ->map(fn ($v) => trim($v))
            ->filter()
            ->values()
            ->all();

        $validated = Validator::make($payload, [
            'company_name' => ['required', 'string', 'max:190'],
            'contact_name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'city' => ['required', 'string', 'max:80'],
            'lead_source_id' => ['nullable', 'integer', Rule::exists('lead_sources', 'id')->where('is_active', true)],
            'interest_level' => ['nullable', 'string', 'max:40'],
            'products_discussed' => ['nullable', 'array'],
            'products_discussed.*' => ['string', 'max:120'],
        ])->validate();

        $source = null;
        if (! empty($validated['lead_source_id'])) {
            $source = LeadSource::query()->find($validated['lead_source_id']);
        }

        $lead = Lead::create([
            'company_name' => $validated['company_name'],
            'contact_name' => $validated['contact_name'],
            'phone' => $validated['phone'] ?? '',
            'city' => $validated['city'],
            'lead_source_id' => $source?->id,
            'source' => $source?->name,
            'interest_level' => $validated['interest_level'] ?? null,
            'products_discussed' => $validated['products_discussed'] ?? [],
            'met_by_id' => auth()->id(),
            'status' => LeadStatus::OPEN,
        ]);

        $this->createdLeadId = $lead->id;
        $this->modalStep = 'visit';
        $this->visitOutcome = '';
        $this->visitResponse = '';
        $this->giveSample = false;
    }

    public function updatedGiveSample($value): void
    {
        if ($value) {
            $this->visitOutcome = VisitOutcome::NEGOTIATING->value;
        }
    }

    public function saveVisit(VisitService $visits): void
    {
        $this->authorize('create', Visit::class);
        $lead = Lead::ownedBy(auth()->user())->findOrFail($this->createdLeadId);
        $this->authorize('update', $lead);

        if ($this->giveSample) {
            $this->visitOutcome = VisitOutcome::NEGOTIATING->value;
        }

        $validated = Validator::make([
            'visitResponse' => $this->visitResponse,
            'visitOutcome' => $this->visitOutcome,
        ], [
            'visitResponse' => ['required', 'string', 'min:3', 'max:2000'],
            'visitOutcome' => ['required', 'in:INTERESTED,NEGOTIATING,NOT_INTERESTED'],
        ], [
            'visitResponse.required' => 'Note what they said.',
            'visitOutcome.required' => 'Choose how the meeting went.',
        ])->validate();

        $interested = $validated['visitOutcome'] === VisitOutcome::INTERESTED->value;

        $visits->log(auth()->user(), [
            'lead_id' => $lead->id,
            'visit_type' => VisitType::NEW,
            'visit_date' => now(),
            'customer_response' => $validated['visitResponse'],
            'outcome' => VisitOutcome::from($validated['visitOutcome']),
            'products_discussed' => $lead->products_discussed ?? [],
            'follow_up_owner_id' => auth()->id(),
        ]);

        if ($this->giveSample) {
            $this->showModal = false;
            $this->resetForm();
            $this->flash = 'Visit saved as Negotiating. Choose inventory for the sample.';
            $this->dispatch('open-give-sample', leadId: $lead->id);

            return;
        }

        if ($interested) {
            $lead->update(['promoted_at' => now()]);
            $this->showModal = false;
            $this->flash = $lead->company_name.' is a CRM customer. Continue onboarding when you have the KYC.';

            $this->redirect(route('crm.customers'));

            return;
        }

        $this->flash = 'Visit saved. They stay a lead until onboarding.';
        $this->showModal = false;
        $this->resetForm();
    }

    public function render()
    {
        $user = auth()->user();

        $counts = [
            'all' => Lead::query()->ownedBy($user)->whereNull('crm_customer_id')->count(),
            LeadStatus::OPEN->value => Lead::query()->ownedBy($user)->whereNull('crm_customer_id')->where('status', LeadStatus::OPEN)->count(),
            LeadStatus::CONVERTING->value => Lead::query()->ownedBy($user)->whereNull('crm_customer_id')->where('status', LeadStatus::CONVERTING)->count(),
            LeadStatus::CONVERTED->value => Lead::query()->ownedBy($user)->whereNull('crm_customer_id')->where('status', LeadStatus::CONVERTED)->count(),
            LeadStatus::DROPPED->value => Lead::query()->ownedBy($user)->whereNull('crm_customer_id')->where('status', LeadStatus::DROPPED)->count(),
        ];

        $status = LeadStatus::tryFrom($this->stage);

        $leads = Lead::query()
            ->ownedBy($user)
            ->with(['metBy', 'leadSource'])
            ->withCount('visits')
            ->when($status !== null, fn ($q) => $q->where('status', $status))
            ->whereNull('crm_customer_id')
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner
                    ->where('company_name', 'like', $term)
                    ->orWhere('contact_name', 'like', $term)
                    ->orWhere('city', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('source', 'like', $term));
            })
            ->orderBy('created_at', $this->sortDirection === 'asc' ? 'asc' : 'desc')
            ->paginate($this->perPage);

        $detail = $this->detailId
            ? Lead::ownedBy($user)->with(['metBy', 'leadSource', 'visits.by'])->withCount('visits')->find($this->detailId)
            : null;

        return view('livewire.crm.leads-page', [
            'leads' => $leads,
            'detail' => $detail,
            'counts' => $counts,
            'sources' => LeadSource::query()->active()->get(),
            'stages' => [
                ['key' => 'all', 'label' => 'All'],
                ['key' => LeadStatus::OPEN->value, 'label' => 'Open'],
                ['key' => LeadStatus::CONVERTING->value, 'label' => 'Converting'],
                ['key' => LeadStatus::CONVERTED->value, 'label' => 'Converted'],
                ['key' => LeadStatus::DROPPED->value, 'label' => 'Dropped'],
            ],
            'isLatest' => $this->sortDirection !== 'asc',
            'activeStage' => $this->stage,
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Leads',
        ]);
    }

    private function normalizeStage(): void
    {
        $allowed = ['all', ...array_map(fn (LeadStatus $case) => $case->value, LeadStatus::cases())];

        if (! in_array($this->stage, $allowed, true)) {
            $this->stage = 'all';
        }
    }

    private function resetForm(): void
    {
        $this->form = [
            'company_name' => '',
            'contact_name' => '',
            'phone' => '',
            'city' => '',
            'lead_source_id' => '',
            'interest_level' => '',
        ];
        $this->productsText = '';
    }
}
