<?php

namespace App\Livewire\Crm;

use App\Enums\UserType;
use App\Models\Customer;
use App\Models\SalesOrder;
use App\Models\Target;
use App\Models\User;
use App\Models\Visit;
use App\Services\AuditService;
use App\Services\PerformanceService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Sales Team')]
class SalesTeamPage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'CRM';

    #[Url]
    public int $month = 0;

    #[Url]
    public int $year = 0;

    public string $kind = 'all';

    #[Url]
    public ?int $person = null;

    public ?int $editing = null;

    public string $bookedTarget = '';

    public string $collectedTarget = '';

    public string $flash = '';

    public bool $canEdit = false;

    public bool $canAdd = false;

    public bool $adding = false;

    public string $memberKind = 'inhouse';

    public string $memberName = '';

    public string $memberEmail = '';

    public string $memberPassword = '';

    public string $memberPasswordConfirmation = '';

    public string $memberPhone = '';

    public string $memberTerritory = '';

    public string $memberAgency = '';

    public string $memberCommission = '';

    public string $memberAgreement = '';

    public string $memberJoining = '';

    public string $memberManager = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Target::class);
        $this->canEdit = auth()->user()->can('create', Target::class)
            || auth()->user()->user_type === UserType::SALES_HEAD;
        $this->canAdd = auth()->user()->can('users.create')
            || auth()->user()->user_type === UserType::SALES_HEAD;

        if ($this->month < 1 || $this->month > 12) {
            $this->month = (int) now()->month;
        }
        if ($this->year < 2020) {
            $this->year = (int) now()->year;
        }

        if ($this->person) {
            $this->viewPerson($this->person);
        }
    }

    public function updatedMonth(): void
    {
        $this->refreshTargetFields();
    }

    public function updatedYear(): void
    {
        $this->refreshTargetFields();
    }

    public function viewPerson(int $userId): void
    {
        $this->person = $userId;
        $user = User::query()->find($userId);
        if ($user && in_array($user->user_type, [UserType::IN_HOUSE_SALES, UserType::AGENT], true) && $this->canEdit) {
            $this->editing = $userId;
            $this->refreshTargetFields();
        } else {
            $this->editing = null;
        }
    }

    public function back(): void
    {
        $this->person = null;
        $this->editing = null;
        $this->adding = false;
        $this->flash = '';
    }

    public function startAdd(): void
    {
        abort_unless($this->canAdd, 403);
        $this->adding = true;
        $this->person = null;
        $this->editing = null;
        $this->reset([
            'memberKind', 'memberName', 'memberEmail', 'memberPassword', 'memberPasswordConfirmation',
            'memberPhone', 'memberTerritory', 'memberAgency', 'memberCommission', 'memberAgreement', 'memberJoining', 'memberManager',
            'bookedTarget', 'collectedTarget',
        ]);
        $this->memberKind = 'inhouse';
    }

    public function openTargets(int $userId): void
    {
        abort_unless($this->canEdit, 403);
        if (auth()->user()->can('create', Target::class)) {
            $this->authorize('create', Target::class);
        }
        User::query()->whereIn('user_type', [UserType::IN_HOUSE_SALES, UserType::AGENT])->whereKey($userId)->firstOrFail();
        $this->editing = $userId;
        $this->person = $userId;
        $this->refreshTargetFields();
    }

    public function saveTarget(PerformanceService $performance): void
    {
        abort_unless($this->canEdit && $this->editing, 403);
        if (auth()->user()->can('create', Target::class)) {
            $this->authorize('create', Target::class);
        }
        User::query()->whereIn('user_type', [UserType::IN_HOUSE_SALES, UserType::AGENT])->whereKey($this->editing)->firstOrFail();

        $this->validate([
            'bookedTarget' => ['required', 'numeric', 'min:0'],
            'collectedTarget' => ['required', 'numeric', 'min:0'],
        ]);

        $performance->upsertTargets([[
            'user_id' => $this->editing,
            'booked_target' => $this->bookedTarget,
            'collected_target' => $this->collectedTarget,
        ]], $this->month, $this->year, auth()->user());

        $this->flash = 'Targets saved for '.$this->monthLabel().'.';
    }

    public function closeTargets(): void
    {
        $this->editing = null;
    }

    public function saveMember(PerformanceService $performance, AuditService $audit): void
    {
        abort_unless($this->canAdd, 403);

        $rules = [
            'memberKind' => ['required', 'in:inhouse,agent'],
            'memberName' => ['required', 'string', 'max:120'],
            'memberEmail' => ['required', 'email', 'max:190', 'unique:users,email'],
            'memberPassword' => ['required', 'string', 'min:8'],
            'memberPasswordConfirmation' => ['required', 'same:memberPassword'],
            'memberPhone' => ['required', 'string', 'max:20'],
            'memberTerritory' => ['required', 'string', 'max:120'],
            'bookedTarget' => ['required', 'numeric', 'min:0'],
            'collectedTarget' => ['required', 'numeric', 'min:0'],
        ];
        if ($this->memberKind === 'agent') {
            $rules['memberAgency'] = ['required', 'string', 'max:160'];
            $rules['memberCommission'] = ['required', 'numeric', 'min:0', 'max:100'];
            $rules['memberAgreement'] = ['required', 'date'];
        } else {
            $rules['memberJoining'] = ['nullable', 'date'];
            if ($this->memberManager !== '') {
                $rules['memberManager'] = ['exists:users,id'];
            }
        }
        $this->validate($rules);

        $type = $this->memberKind === 'agent' ? UserType::AGENT : UserType::IN_HOUSE_SALES;
        $user = User::create([
            'name' => $this->memberName,
            'email' => $this->memberEmail,
            'password' => $this->memberPassword,
            'phone' => $this->memberPhone,
            'user_type' => $type,
            'employee_code' => $this->nextCode($type),
            'territory' => $this->memberTerritory,
            'is_active' => true,
            'agency_name' => $type === UserType::AGENT ? $this->memberAgency : null,
            'commission_pct' => $type === UserType::AGENT ? $this->memberCommission : null,
            'agreement_valid_till' => $type === UserType::AGENT ? $this->memberAgreement : null,
            'joining_date' => $type === UserType::IN_HOUSE_SALES && $this->memberJoining !== '' ? $this->memberJoining : null,
            'reporting_manager_id' => $type === UserType::IN_HOUSE_SALES && $this->memberManager !== '' ? (int) $this->memberManager : null,
        ]);
        $user->syncRoles([$type->value]);
        if ($type === UserType::AGENT) {
            $user->givePermissionTo('targets.view');
        }

        $booked = (float) $this->bookedTarget;
        $collected = (float) $this->collectedTarget;
        if ($booked > 0 || $collected > 0) {
            $performance->upsertTargets([[
                'user_id' => $user->id,
                'booked_target' => $booked,
                'collected_target' => $collected,
            ]], $this->month, $this->year, auth()->user());
        }

        $audit->log('user.created', User::class, $user->id, null, [
            'name' => $user->name,
            'email' => $user->email,
            'user_type' => $type->value,
        ], module: 'CRM', entityLabel: $user->email);

        $this->adding = false;
        $this->flash = $user->name.' can sign in with '.$user->email.'.';
        $this->viewPerson($user->id);
    }

    public function render(PerformanceService $performance)
    {
        $on = Carbon::create($this->year, $this->month, 1);
        $all = collect($performance->leaderboard($on, includeAgents: true));
        $cards = match ($this->kind) {
            'agent' => $all->where('is_agent', true)->values(),
            'inhouse' => $all->where('is_agent', false)->values(),
            default => $all,
        };
        $selected = $this->person ? $all->firstWhere('user_id', $this->person) : null;
        if ($this->person && ! $selected && ! $this->adding) {
            $this->person = null;
            $this->editing = null;
        }
        $added = User::query()
            ->whereIn('id', $all->pluck('user_id'))
            ->pluck('created_at', 'id');
        $profile = $selected
            ? User::query()->with('reportingManager')->find($selected['user_id'])
            : null;

        return view('livewire.crm.sales-team-page', [
            'cards' => $cards,
            'selected' => $selected,
            'profile' => $profile,
            'customers' => $profile
                ? Customer::query()->with('grade')->where('owner_id', $profile->id)->orderBy('name')->get()
                : collect(),
            'orders' => $profile
                ? SalesOrder::query()->where('owner_id', $profile->id)->latest('order_date')->limit(8)->get()
                : collect(),
            'visits' => $profile
                ? Visit::query()->with(['customer', 'lead'])->where('by_id', $profile->id)->latest('visit_date')->limit(8)->get()
                : collect(),
            'breakdown' => $profile ? $performance->customerBreakdown($profile, $on) : [],
            'added' => $added,
            'managers' => User::query()
                ->whereIn('user_type', [UserType::SALES_HEAD, UserType::IN_HOUSE_SALES])
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'monthLabel' => $on->format('F Y'),
            'peopleCount' => $cards->count(),
            'inHouseCount' => $all->where('is_agent', false)->count(),
            'agentCount' => $all->where('is_agent', true)->count(),
            'bookedTotal' => round((float) $cards->sum('booked_actual'), 2),
            'collectedTotal' => round((float) $cards->sum('collected_actual'), 2),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Sales Team']);
    }

    protected function nextCode(UserType $type): string
    {
        $prefix = $type === UserType::AGENT ? 'AGT' : 'EMP';
        $latest = User::withTrashed()->where('employee_code', 'like', $prefix.'-%')->orderByDesc('id')->value('employee_code');
        $next = 1;
        if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
            $next = ((int) $matches[1]) + 1;
        }

        return sprintf('%s-%03d', $prefix, $next);
    }

    protected function monthLabel(): string
    {
        return Carbon::create($this->year, $this->month, 1)->format('F Y');
    }

    protected function refreshTargetFields(): void
    {
        if (! $this->editing) {
            return;
        }

        $target = Target::query()
            ->where('user_id', $this->editing)
            ->where('month', $this->month)
            ->where('year', $this->year)
            ->first();

        $this->bookedTarget = $target ? (string) $target->booked_target : '';
        $this->collectedTarget = $target ? (string) $target->collected_target : '';
    }
}
