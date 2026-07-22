<?php

namespace App\Livewire\Portal;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Support\Navigation;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Meet a new person')]
class PortalMeetNewPage extends Component
{
    use AuthorizesRequests;

    public string $company_name = '';

    public string $contact_name = '';

    public string $city = '';

    public string $products_text = '';

    public string $lead_source_id = '';

    public function mount(): void
    {
        abort_unless(Navigation::isPortalUser(auth()->user()), 403);
        $this->authorize('create', Lead::class);
    }

    public function createLead()
    {
        $this->authorize('create', Lead::class);

        $products = collect(preg_split('/[\n,]+/', $this->products_text))
            ->map(fn ($v) => trim($v))
            ->filter()
            ->values()
            ->all();

        $validated = Validator::make([
            'company_name' => $this->company_name,
            'contact_name' => $this->contact_name,
            'city' => $this->city,
            'lead_source_id' => $this->lead_source_id,
            'products_discussed' => $products,
        ], [
            'company_name' => ['required', 'string', 'max:190'],
            'contact_name' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:80'],
            'lead_source_id' => ['required', 'integer', Rule::exists('lead_sources', 'id')->where('is_active', true)],
            'products_discussed' => ['nullable', 'array'],
            'products_discussed.*' => ['string', 'max:120'],
        ])->validate();

        $source = LeadSource::query()->findOrFail($validated['lead_source_id']);

        $lead = Lead::create([
            'company_name' => $validated['company_name'],
            'contact_name' => $validated['contact_name'],
            'city' => $validated['city'],
            'phone' => '',
            'lead_source_id' => $source->id,
            'source' => $source->name,
            'products_discussed' => $validated['products_discussed'] ?? [],
            'met_by_id' => auth()->id(),
            'status' => LeadStatus::OPEN,
        ]);

        return $this->redirect(route('portal.meet.visit', $lead));
    }

    public function render()
    {
        return view('livewire.portal.meet-new-page', [
            'sources' => LeadSource::query()->active()->get(),
        ])->layoutData(['title' => 'Meet a new person']);
    }
}
