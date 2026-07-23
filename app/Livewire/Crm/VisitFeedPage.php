<?php

namespace App\Livewire\Crm;

use App\Enums\UserType;
use App\Enums\VisitOutcome;
use App\Enums\VisitType;
use App\Http\Requests\Crm\AssignFollowUpRequest;
use App\Models\Customer;
use App\Models\User;
use App\Models\Visit;
use App\Services\VisitService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
#[Title('Visit Feed')]
class VisitFeedPage extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    public string $workspace = 'CRM';

    /** @var string all|AGENT|IN_HOUSE_SALES */
    #[Url(as: 'role', except: 'all', history: true, keep: false)]
    public string $filterRole = 'all';

    #[Url(as: 'person', except: '', history: true, keep: false)]
    public string $filterPerson = '';

    #[Url(as: 'company', except: '', history: true, keep: false)]
    public string $filterCompany = '';

    public string $filterOutcome = '';

    public string $filterType = '';

    public string $filterFrom = '';

    public string $filterTo = '';

    public bool $unassignedOnly = false;

    public ?int $assignVisitId = null;

    public array $assignForm = [
        'follow_up_owner_id' => null,
        'next_action_date' => null,
    ];

    public string $flash = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Visit::class);
        $this->workspace = request()->routeIs('portal.*') ? 'PORTAL' : 'CRM';
        $this->normalizeRole();
    }

    public function setRole(string $role): void
    {
        $this->filterRole = $role;
        $this->normalizeRole();
        $this->filterPerson = '';
        $this->resetPage();
    }

    public function updatedFilterRole(): void
    {
        $this->normalizeRole();
        $this->filterPerson = '';
        $this->resetPage();
    }

    public function updatedFilterPerson(): void
    {
        $this->resetPage();
    }

    public function updatedFilterCompany(): void
    {
        $this->resetPage();
    }

    public function updatedFilterOutcome(): void
    {
        $this->resetPage();
    }

    public function updatedFilterType(): void
    {
        $this->resetPage();
    }

    public function updatedFilterFrom(): void
    {
        $this->resetPage();
    }

    public function updatedFilterTo(): void
    {
        $this->resetPage();
    }

    public function updatedUnassignedOnly(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->filterRole = 'all';
        $this->filterPerson = '';
        $this->filterCompany = '';
        $this->filterOutcome = '';
        $this->filterType = '';
        $this->filterFrom = '';
        $this->filterTo = '';
        $this->unassignedOnly = false;
        $this->resetPage();
    }

    #[On('visit-logged')]
    public function refreshFeed(): void
    {
        $this->flash = 'Visit logged.';
        $this->resetPage();
    }

    public function openAssign(int $visitId): void
    {
        abort_unless($this->canAssign(), 403);
        $visit = Visit::findOrFail($visitId);
        $this->authorize('update', $visit);
        $this->assignVisitId = $visitId;
        $this->assignForm = [
            'follow_up_owner_id' => $visit->follow_up_owner_id,
            'next_action_date' => $visit->next_action_date?->toDateString() ?? now()->toDateString(),
        ];
    }

    public function saveAssign(VisitService $visits): void
    {
        abort_unless($this->canAssign(), 403);
        $visit = Visit::findOrFail($this->assignVisitId);
        $this->authorize('update', $visit);

        $validated = Validator::make($this->assignForm, (new AssignFollowUpRequest)->rules())->validate();
        $assignee = User::findOrFail($validated['follow_up_owner_id']);
        $visits->assignFollowUp($visit, $assignee, auth()->user(), $validated['next_action_date']);

        $this->flash = 'Follow-up assigned.';
        $this->assignVisitId = null;
    }

    public function render(VisitService $visits)
    {
        $this->normalizeRole();
        $user = auth()->user();
        $base = $visits->feedQuery($user)->with(['by', 'customer', 'lead', 'followUpOwner']);

        $weekStart = now()->startOfWeek();
        $weekEnd = now()->endOfWeek();

        $counts = [
            'all' => (clone $base)->count(),
            'week' => (clone $base)->whereBetween('visit_date', [$weekStart, $weekEnd])->count(),
            'agents' => (clone $base)->whereHas('by', fn ($q) => $q->where('user_type', UserType::AGENT))->count(),
            'in_house' => (clone $base)->whereHas('by', fn ($q) => $q->where('user_type', UserType::IN_HOUSE_SALES))->count(),
            'unassigned' => (clone $base)->whereNull('follow_up_owner_id')->whereNotNull('next_action_date')->count(),
        ];

        $query = clone $base;
        $this->applyFilters($query);

        $items = $query->latest('visit_date')->paginate(15);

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

        $assignPeople = User::query()
            ->whereIn('user_type', [UserType::AGENT, UserType::IN_HOUSE_SALES, UserType::SALES_HEAD, UserType::ADMIN])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $companies = Customer::query()
            ->when(! in_array($user->user_type, [UserType::ADMIN, UserType::SALES_HEAD, UserType::ACCOUNTS], true), function ($q) use ($user) {
                $q->ownedBy($user);
            })
            ->orderBy('name')
            ->get(['id', 'name', 'customer_code']);

        return view('livewire.crm.visit-feed-page', [
            'items' => $items,
            'counts' => $counts,
            'types' => VisitType::cases(),
            'outcomes' => VisitOutcome::cases(),
            'people' => $people,
            'assignPeople' => $assignPeople,
            'companies' => $companies,
            'canAssign' => $this->canAssign(),
            'productLookup' => \App\Models\Product::query()->pluck('name', 'id'),
            'activeRole' => $this->filterRole,
            'kpis' => [
                ['key' => 'all', 'label' => 'Total visits', 'tone' => 'all', 'icon' => 'map-pin', 'foot' => 'All logged visits', 'value' => $counts['all']],
                ['key' => 'week', 'label' => 'This week', 'tone' => 'active', 'icon' => 'calendar-days', 'foot' => 'Mon–Sun', 'value' => $counts['week']],
                ['key' => 'agents', 'label' => 'Field agents', 'tone' => 'open', 'icon' => 'users', 'foot' => 'Agent visits', 'value' => $counts['agents']],
                ['key' => 'in_house', 'label' => 'In-house', 'tone' => 'converted', 'icon' => 'building-2', 'foot' => 'In-house sales', 'value' => $counts['in_house']],
                ['key' => 'unassigned', 'label' => 'Unassigned FU', 'tone' => 'hold', 'icon' => 'bell-ring', 'foot' => 'Need owner', 'value' => $counts['unassigned']],
            ],
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Visit Feed',
        ]);
    }

    private function applyFilters($query): void
    {
        if ($this->filterRole === 'AGENT') {
            $query->whereHas('by', fn ($q) => $q->where('user_type', UserType::AGENT));
        } elseif ($this->filterRole === 'IN_HOUSE_SALES') {
            $query->whereHas('by', fn ($q) => $q->where('user_type', UserType::IN_HOUSE_SALES));
        }

        if ($this->filterPerson !== '') {
            $query->where('by_id', $this->filterPerson);
        }

        if ($this->filterCompany !== '') {
            $company = $this->filterCompany;
            $query->where(function ($q) use ($company) {
                if (ctype_digit($company)) {
                    $q->where('customer_id', (int) $company);
                } else {
                    $term = '%'.$company.'%';
                    $q->whereHas('customer', fn ($c) => $c->where('name', 'like', $term)->orWhere('customer_code', 'like', $term))
                        ->orWhereHas('lead', fn ($l) => $l->where('company_name', 'like', $term));
                }
            });
        }

        if ($this->filterOutcome !== '') {
            $query->where('outcome', $this->filterOutcome);
        }

        if ($this->filterType !== '') {
            $query->where('visit_type', $this->filterType);
        }

        if ($this->filterFrom !== '') {
            $query->whereDate('visit_date', '>=', $this->filterFrom);
        }

        if ($this->filterTo !== '') {
            $query->whereDate('visit_date', '<=', $this->filterTo);
        }

        if ($this->unassignedOnly) {
            $query->whereNull('follow_up_owner_id')->whereNotNull('next_action_date');
        }
    }

    private function normalizeRole(): void
    {
        if (! in_array($this->filterRole, ['all', 'AGENT', 'IN_HOUSE_SALES'], true)) {
            $this->filterRole = 'all';
        }
    }

    private function canAssign(): bool
    {
        $user = auth()->user();

        return $user->user_type === UserType::SALES_HEAD
            || $user->user_type === UserType::ADMIN
            || $user->hasRole('ADMIN');
    }
}
