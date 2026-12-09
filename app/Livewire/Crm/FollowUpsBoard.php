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

    /** @var string all|overdue|today|soon */
    #[Url(as: 'due', except: 'all', history: true, keep: false)]
    public string $dueFilter = 'all';

    /** @var string all|AGENT|IN_HOUSE_SALES */
    #[Url(as: 'role', except: 'all', history: true, keep: false)]
    public string $filterRole = 'all';

    #[Url(as: 'person', except: '', history: true, keep: false)]
    public string $filterPerson = '';

    public string $search = '';

    public ?int $reassignVisitId = null;

    public ?int $reassignOwnerId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Visit::class);

        if ($this->type !== '' && FollowUpType::tryFrom($this->type) === null) {
            $this->type = '';
        }

        $this->normalizeDueFilter();
        $this->normalizeRole();
    }

    public function setDueFilter(string $due): void
    {
        $this->dueFilter = $due;
        $this->normalizeDueFilter();
    }

    public function setType(string $type): void
    {
        $this->type = $type === 'all' ? '' : $type;
        if ($this->type !== '' && FollowUpType::tryFrom($this->type) === null) {
            $this->type = '';
        }
    }

    public function setRole(string $role): void
    {
        $this->filterRole = $role;
        $this->normalizeRole();
        $this->filterPerson = '';
    }

    public function clearPeopleFilters(): void
    {
        $this->filterRole = 'all';
        $this->filterPerson = '';
    }

    public function updatedSearch(): void
    {
        // Live search — render refreshes automatically.
    }

    public function updatedDueFilter(): void
    {
        $this->normalizeDueFilter();
    }

    public function updatedFilterRole(): void
    {
        $this->normalizeRole();
        $this->filterPerson = '';
    }

    #[On('visit-logged')]
    public function onVisitLogged(): void
    {
        $this->flash = 'Follow-up completed with a new visit.';
    }

    public function place(int $visitId, string $column): void
    {
        if ($column === 'overdue') {
            return;
        }
        $visit = Visit::query()->findOrFail($visitId);
        $this->authorize('update', $visit);
        $date = match ($column) {
            'today' => now()->timezone('Asia/Kolkata')->toDateString(),
            'week' => now()->timezone('Asia/Kolkata')->addDays(3)->toDateString(),
            'later' => now()->timezone('Asia/Kolkata')->addDays(7)->toDateString(),
            default => null,
        };
        if (! $date) {
            return;
        }
        $visit->update(['next_action_date' => $date]);
        $this->flash = 'Due date moved to '.$date.'.';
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
        $this->normalizeDueFilter();
        $this->normalizeRole();
        $today = Carbon::today();
        $soonEnd = $today->copy()->addDays(7);
        $base = $visits->followUpQuery(auth()->user())->with(['by', 'customer', 'lead', 'followUpOwner']);

        $allRows = (clone $base)->orderBy('next_action_date')->get();

        $dueCounts = [
            'all' => $allRows->count(),
            'overdue' => $allRows->filter(fn (Visit $v) => $v->next_action_date && $v->next_action_date->startOfDay()->lt($today))->count(),
            'today' => $allRows->filter(fn (Visit $v) => $v->next_action_date && $v->next_action_date->startOfDay()->equalTo($today))->count(),
            'soon' => $allRows->filter(function (Visit $v) use ($today, $soonEnd) {
                $due = $v->next_action_date?->startOfDay();

                return $due && $due->gt($today) && $due->lte($soonEnd);
            })->count(),
        ];

        $typeCounts = [
            '' => (clone $base)->count(),
            FollowUpType::VISIT->value => (clone $base)->where('follow_up_type', FollowUpType::VISIT)->count(),
            FollowUpType::BILLING->value => (clone $base)->where('follow_up_type', FollowUpType::BILLING)->count(),
            FollowUpType::ONBOARDING->value => (clone $base)->where('follow_up_type', FollowUpType::ONBOARDING)->count(),
        ];

        $query = clone $base;
        $query->orderBy('next_action_date');

        if ($this->type !== '') {
            $query->where('follow_up_type', $this->type);
        }

        $this->applyPeopleFilters($query);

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

        $rows = $query->get()->filter(function (Visit $visit) use ($today, $soonEnd) {
            $due = $visit->next_action_date?->startOfDay();

            return match ($this->dueFilter) {
                'overdue' => $due && $due->lt($today),
                'today' => $due && $due->equalTo($today),
                'soon' => $due && $due->gt($today) && $due->lte($soonEnd),
                default => true,
            };
        })->values();

        $agents = User::query()
            ->where('user_type', UserType::AGENT)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'user_type']);

        $inHouse = User::query()
            ->where('user_type', UserType::IN_HOUSE_SALES)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'user_type']);

        $people = match ($this->filterRole) {
            'AGENT' => $agents,
            'IN_HOUSE_SALES' => $inHouse,
            default => $agents->concat($inHouse)->sortBy('name')->values(),
        };

        return view('livewire.crm.follow-ups-board', [
            'rows' => $rows,
            'today' => $today,
            'counts' => $typeCounts,
            'dueCounts' => $dueCounts,
            'dueFilter' => $this->dueFilter,
            'activeRole' => $this->filterRole,
            'people' => $people,
            'typeOptions' => [
                ['value' => '', 'label' => 'All', 'hint' => 'Every open follow-up'],
                ['value' => FollowUpType::VISIT->value, 'label' => 'Visit', 'hint' => FollowUpType::VISIT->hint()],
                ['value' => FollowUpType::BILLING->value, 'label' => 'Billing', 'hint' => FollowUpType::BILLING->hint()],
                ['value' => FollowUpType::ONBOARDING->value, 'label' => 'Onboarding', 'hint' => FollowUpType::ONBOARDING->hint()],
            ],
            'dueKpis' => [
                ['key' => 'all', 'label' => 'Total open', 'tone' => 'all', 'icon' => 'layers', 'foot' => 'All chases', 'value' => $dueCounts['all']],
                ['key' => 'overdue', 'label' => 'Overdue', 'tone' => 'blacklist', 'icon' => 'x-circle', 'foot' => 'Past due', 'value' => $dueCounts['overdue']],
                ['key' => 'today', 'label' => 'Due today', 'tone' => 'hold', 'icon' => 'calendar-days', 'foot' => 'Act now', 'value' => $dueCounts['today']],
                ['key' => 'soon', 'label' => 'Due soon', 'tone' => 'open', 'icon' => 'bell', 'foot' => 'Next 7 days', 'value' => $dueCounts['soon']],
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

    private function applyPeopleFilters($query): void
    {
        if ($this->filterPerson !== '') {
            $personId = (int) $this->filterPerson;
            $query->where(function ($q) use ($personId) {
                $q->where('follow_up_owner_id', $personId)
                    ->orWhere(function ($inner) use ($personId) {
                        $inner->whereNull('follow_up_owner_id')->where('by_id', $personId);
                    });
            });

            return;
        }

        if ($this->filterRole === 'AGENT') {
            $query->where(function ($q) {
                $q->whereHas('followUpOwner', fn ($u) => $u->where('user_type', UserType::AGENT))
                    ->orWhere(function ($inner) {
                        $inner->whereNull('follow_up_owner_id')
                            ->whereHas('by', fn ($u) => $u->where('user_type', UserType::AGENT));
                    });
            });
        } elseif ($this->filterRole === 'IN_HOUSE_SALES') {
            $query->where(function ($q) {
                $q->whereHas('followUpOwner', fn ($u) => $u->where('user_type', UserType::IN_HOUSE_SALES))
                    ->orWhere(function ($inner) {
                        $inner->whereNull('follow_up_owner_id')
                            ->whereHas('by', fn ($u) => $u->where('user_type', UserType::IN_HOUSE_SALES));
                    });
            });
        }
    }

    private function normalizeDueFilter(): void
    {
        if (! in_array($this->dueFilter, ['all', 'overdue', 'today', 'soon'], true)) {
            $this->dueFilter = 'all';
        }
    }

    private function normalizeRole(): void
    {
        if (! in_array($this->filterRole, ['all', 'AGENT', 'IN_HOUSE_SALES'], true)) {
            $this->filterRole = 'all';
        }
    }

    private function isSalesHead(): bool
    {
        $user = auth()->user();

        return $user->user_type === UserType::SALES_HEAD
            || $user->user_type === UserType::ADMIN
            || $user->hasRole('ADMIN');
    }
}
