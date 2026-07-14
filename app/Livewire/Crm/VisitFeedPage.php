<?php

namespace App\Livewire\Crm;

use App\Enums\UserType;
use App\Enums\VisitOutcome;
use App\Enums\VisitType;
use App\Http\Requests\Crm\AssignFollowUpRequest;
use App\Models\User;
use App\Models\Visit;
use App\Services\VisitService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
#[Title('Visit Feed')]
class VisitFeedPage extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    public string $workspace = 'CRM';

    public string $filterPerson = '';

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
        $query = $visits->feedQuery(auth()->user())
            ->when($this->filterPerson !== '', fn ($q) => $q->where('by_id', $this->filterPerson))
            ->when($this->filterOutcome !== '', fn ($q) => $q->where('outcome', $this->filterOutcome))
            ->when($this->filterType !== '', fn ($q) => $q->where('visit_type', $this->filterType))
            ->when($this->filterFrom !== '', fn ($q) => $q->whereDate('visit_date', '>=', $this->filterFrom))
            ->when($this->filterTo !== '', fn ($q) => $q->whereDate('visit_date', '<=', $this->filterTo))
            ->when($this->unassignedOnly, fn ($q) => $q->whereNull('follow_up_owner_id')->whereNotNull('next_action_date'))
            ->latest('visit_date');

        $items = $query->paginate(15);

        $weekStart = now()->startOfWeek();
        $weekEnd = now()->endOfWeek();
        $weekCount = $visits->feedQuery(auth()->user())
            ->whereBetween('visit_date', [$weekStart, $weekEnd])
            ->count();

        $salesUsers = User::query()
            ->whereIn('user_type', [UserType::AGENT, UserType::IN_HOUSE_SALES, UserType::SALES_HEAD, UserType::ADMIN])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('livewire.crm.visit-feed-page', [
            'items' => $items,
            'weekCount' => $weekCount,
            'types' => VisitType::cases(),
            'outcomes' => VisitOutcome::cases(),
            'people' => $salesUsers,
            'canAssign' => $this->canAssign(),
            'productLookup' => \App\Models\Product::query()->pluck('name', 'id'),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Visit Feed',
        ]);
    }

    private function canAssign(): bool
    {
        $user = auth()->user();

        return $user->user_type === UserType::SALES_HEAD
            || $user->user_type === UserType::ADMIN
            || $user->hasRole('ADMIN');
    }
}
