<?php

namespace App\Livewire\Portal;

use App\Enums\VisitOutcome;
use App\Enums\VisitType;
use App\Models\Customer;
use App\Models\Visit;
use App\Services\VisitService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Relationship visit')]
class PortalRelationshipVisitPage extends Component
{
    use AuthorizesRequests;

    public Customer $customer;

    public string $customer_response = '';

    public string $flash = '';

    public function mount(Customer $customer): void
    {
        abort_unless(\App\Support\Navigation::isPortalUser(auth()->user()), 403);
        $this->authorize('view', $customer);
        $this->authorize('create', Visit::class);
        $this->customer = $customer;
    }

    public function save(VisitService $visits)
    {
        $this->authorize('create', Visit::class);

        $validated = Validator::make([
            'customer_response' => $this->customer_response,
        ], [
            'customer_response' => ['required', 'string', 'min:8', 'max:2000'],
        ])->validate();

        $visits->log(auth()->user(), [
            'customer_id' => $this->customer->id,
            'visit_type' => VisitType::RECURRING,
            'visit_date' => now(),
            'customer_response' => $validated['customer_response'],
            'outcome' => VisitOutcome::DEFERRED,
            'products_discussed' => [],
        ]);

        session()->flash('portal_flash', 'Relationship visit logged for '.$this->customer->name.'.');

        return $this->redirect(route('portal.customers.show', $this->customer));
    }

    public function render()
    {
        return view('livewire.portal.relationship-visit-page')
            ->layoutData(['title' => 'Relationship visit']);
    }
}
