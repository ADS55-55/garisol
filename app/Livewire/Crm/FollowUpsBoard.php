<?php

namespace App\Livewire\Crm;

use App\Enums\FollowUpType;
use App\Enums\UserType;
use App\Http\Requests\Crm\AssignFollowUpRequest;
use App\Models\User;
use App\Models\Visit;
use App\Services\VisitService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Follow-Ups')]
class FollowUpsBoard extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'CRM';

    public string $flash = '';

    #[Url(as: 'type', except: '')]
    public string $type = '';

    public string $search = '';

    public ?int $reassignVisitId = null;

    public ?int $reassignOwnerId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Visit::class);

        if ($this->type !== '' && FollowUpType::tryFrom($this->type) === null) {
            $this->type = '';
        }
    }

    #[On('visit-logged')]
    public function onVisitLogged(): void
    {
        $this->flash = 'Follow-up completed with a new visit.';
    }

    public function updatedSearch(): void
    {
        // Live search — render refreshes automatically.
    }

    public function openReassign(int $visitId): void
    {
        abort_unless($this->isSalesHead(), 403);
        $visit = Visit::findOrFail($visitId);
        $this->authorize('update', $visit);
        $this->reassignVisitId = $visitId;
        $this->reassignOwnerId = $visit->follow_up_owner_id ?: $visit->by_id;
    }

    public function saveReassign(VisitService $visits): void
    {
        abort_unless($this->isSalesHead(), 403);
        $visit = Visit::findOrFail($this->reassignVisitId);
        $this->authorize('update', $visit);

        Validator::make([
            'follow_up_owner_id' => $this->reassignOwnerId,
            'next_action_date' => $visit->next_action_date?->toDateString() ?? now()->toDateString(),
        ], (new AssignFollowUpRequest)->rules())->validate();

        $visits->reassignOwner($visit, User::findOrFail($this->reassignOwnerId), auth()->user());
        $this->flash = 'Owner reassigned.';
        $this->reassignVisitId = null;
    }

    public function render(VisitService $visits)
    {
        $today = Carbon::today();
        $query = $visits->followUpQuery(auth()->user())->orderBy('next_action_date');

        if ($this->type !== '') {
            $query->where('follow_up_type', $this->type);
        }

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($term) {
                $q->where('next_action', 'like', $term)
                    ->orWhereHas('lead', fn ($lead) => $lead->where('company_name', 'like', $term)
                        ->orWhere('contact_name', 'like', $term)
                        ->orWhere('city', 'like', $term))
                    ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', $term)
                        ->orWhere('customer_code', 'like', $term)
                        ->orWhere('city', 'like', $term));
            });
        }

        $rows = $query->get();

        $counts = [
            '' => $visits->followUpQuery(auth()->user())->count(),
            FollowUpType::VISIT->value => $visits->followUpQuery(auth()->user())->where('follow_up_type', FollowUpType::VISIT)->count(),
            FollowUpType::BILLING->value => $visits->followUpQuery(auth()->user())->where('follow_up_type', FollowUpType::BILLING)->count(),
            FollowUpType::ONBOARDING->value => $visits->followUpQuery(auth()->user())->where('follow_up_type', FollowUpType::ONBOARDING)->count(),
        ];

        return view('livewire.crm.follow-ups-board', [
            'rows' => $rows,
            'today' => $today,
            'counts' => $counts,
            'typeOptions' => [
                ['value' => '', 'label' => 'All', 'hint' => 'Every open follow-up'],
                ['value' => FollowUpType::VISIT->value, 'label' => 'Visit', 'hint' => FollowUpType::VISIT->hint()],
                ['value' => FollowUpType::BILLING->value, 'label' => 'Billing', 'hint' => FollowUpType::BILLING->hint()],
                ['value' => FollowUpType::ONBOARDING->value, 'label' => 'Onboarding', 'hint' => FollowUpType::ONBOARDING->hint()],
            ],
            'isSalesHead' => $this->isSalesHead(),
            'salesUsers' => User::query()
                ->whereIn('user_type', [UserType::AGENT, UserType::IN_HOUSE_SALES, UserType::SALES_HEAD])
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Follow-Ups',
        ]);
    }

    private function isSalesHead(): bool
    {
        $user = auth()->user();

        return $user->user_type === UserType::SALES_HEAD
            || $user->user_type === UserType::ADMIN
            || $user->hasRole('ADMIN');
    }
}
