<?php

namespace App\Livewire\Crm;

use App\Enums\LeadStatus;
use App\Http\Requests\Crm\StoreLeadRequest;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Lead;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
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

    public bool $showModal = false;

    public array $form = [];

    public string $productsText = '';

    public string $flash = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Lead::class);
        $this->resetForm();
    }

    public function openCreate(): void
    {
        $this->authorize('create', Lead::class);
        $this->resetForm();
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('create', Lead::class);

        $payload = $this->form;
        $payload['products_discussed'] = collect(preg_split('/[\n,]+/', $this->productsText))
            ->map(fn ($v) => trim($v))
            ->filter()
            ->values()
            ->all();

        $validated = Validator::make($payload, (new StoreLeadRequest)->rules())->validate();
        $validated['met_by_id'] = auth()->id();
        $validated['status'] = LeadStatus::OPEN;

        Lead::create($validated);
        $this->flash = 'Lead created.';
        $this->showModal = false;
        $this->resetForm();
    }

    public function render()
    {
        $leads = Lead::query()
            ->ownedBy(auth()->user())
            ->with('metBy')
            ->withCount('visits')
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner
                    ->where('company_name', 'like', $term)
                    ->orWhere('contact_name', 'like', $term)
                    ->orWhere('city', 'like', $term)
                    ->orWhere('phone', 'like', $term));
            })
            ->latest()
            ->paginate($this->perPage);

        return view('livewire.crm.leads-page', compact('leads'))->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Leads',
        ]);
    }

    private function resetForm(): void
    {
        $this->form = [
            'company_name' => '',
            'contact_name' => '',
            'phone' => '',
            'city' => '',
            'source' => '',
            'interest_level' => '',
        ];
        $this->productsText = '';
    }
}
