<?php

namespace App\Livewire\Portal;

use App\Enums\FollowUpType;
use App\Enums\LeadStatus;
use App\Enums\VisitOutcome;
use App\Enums\VisitType;
use App\Models\Lead;
use App\Models\Visit;
use App\Services\VisitService;
use App\Support\Navigation;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Log the visit')]
class PortalMeetVisitPage extends Component
{
    use AuthorizesRequests;

    public Lead $lead;

    public string $customer_response = '';

    public string $outcome = '';

    public string $next_action = '';

    public string $next_action_date = '';

    public function mount(Lead $lead): void
    {
        abort_unless(Navigation::isPortalUser(auth()->user()), 403);

        $this->authorize('view', $lead);
        abort_unless($lead->status === LeadStatus::OPEN, 422, 'This lead is no longer open for a first visit.');

        $this->lead = $lead;
        $this->next_action_date = now()->addDay()->toDateString();
    }

    public function selectOutcome(string $outcome): void
    {
        if (! in_array($outcome, [
            VisitOutcome::NOT_INTERESTED->value,
            VisitOutcome::NEGOTIATING->value,
            VisitOutcome::INTERESTED->value,
        ], true)) {
            return;
        }

        $this->outcome = $outcome;
        $this->resetValidation(['outcome', 'next_action', 'next_action_date']);
    }

    public function save(VisitService $visits)
    {
        $this->authorize('create', Visit::class);
        $this->authorize('view', $this->lead);

        $rules = [
            'customer_response' => ['required', 'string', 'min:3', 'max:2000'],
            'outcome' => ['required', Rule::in([
                VisitOutcome::NOT_INTERESTED->value,
                VisitOutcome::NEGOTIATING->value,
                VisitOutcome::INTERESTED->value,
            ])],
            'next_action' => ['nullable', 'string', 'max:500'],
            'next_action_date' => ['nullable', 'date'],
        ];

        if ($this->outcome === VisitOutcome::NEGOTIATING->value) {
            $rules['next_action'] = ['required', 'string', 'min:3', 'max:500'];
            $rules['next_action_date'] = ['required', 'date', 'after_or_equal:today'];
        }

        $validated = Validator::make([
            'customer_response' => $this->customer_response,
            'outcome' => $this->outcome,
            'next_action' => $this->next_action,
            'next_action_date' => $this->next_action_date,
        ], $rules, [
            'customer_response.required' => 'Note what they said.',
            'outcome.required' => 'Choose how the meeting went.',
            'next_action.required' => 'What should happen next?',
            'next_action_date.required' => 'When should you come back?',
        ])->validate();

        $visits->log(auth()->user(), [
            'lead_id' => $this->lead->id,
            'visit_type' => VisitType::NEW,
            'visit_date' => now(),
            'customer_response' => $validated['customer_response'],
            'outcome' => VisitOutcome::from($validated['outcome']),
            'products_discussed' => $this->lead->products_discussed ?? [],
            'next_action' => $validated['outcome'] === VisitOutcome::NEGOTIATING->value
                ? $validated['next_action']
                : null,
            'next_action_date' => $validated['outcome'] === VisitOutcome::NEGOTIATING->value
                ? $validated['next_action_date']
                : null,
            'follow_up_owner_id' => auth()->id(),
            'follow_up_type' => $validated['outcome'] === VisitOutcome::NEGOTIATING->value
                ? FollowUpType::VISIT
                : null,
        ]);

        if ($validated['outcome'] === VisitOutcome::INTERESTED->value) {
            session()->flash('portal_flash', 'Visit saved. Continue with onboarding.');

            return $this->redirect(route('portal.onboarding', $this->lead));
        }

        if ($validated['outcome'] === VisitOutcome::NEGOTIATING->value) {
            session()->flash(
                'portal_flash',
                'Follow-up set for '.\Illuminate\Support\Carbon::parse($validated['next_action_date'])->format('d M Y').'.'
            );

            return $this->redirect(route('portal.followups', ['type' => FollowUpType::VISIT->value]));
        }

        session()->flash('portal_flash', 'Noted — lead stays open. You can drop it later from CRM if needed.');

        return $this->redirect(route('portal.today'));
    }

    public function render()
    {
        return view('livewire.portal.meet-visit-page', [
            'outcomes' => [
                [
                    'value' => VisitOutcome::NOT_INTERESTED->value,
                    'label' => 'Not interested',
                    'hint' => 'Close for now — lead stays open',
                    'icon' => 'x-circle',
                ],
                [
                    'value' => VisitOutcome::NEGOTIATING->value,
                    'label' => 'Negotiating',
                    'hint' => 'Set next action & date',
                    'icon' => 'message-circle',
                ],
                [
                    'value' => VisitOutcome::INTERESTED->value,
                    'label' => 'Interested',
                    'hint' => 'Continue to onboarding',
                    'icon' => 'badge-check',
                ],
            ],
        ])->layoutData(['title' => 'Log the visit']);
    }
}
