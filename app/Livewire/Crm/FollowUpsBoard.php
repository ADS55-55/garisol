<?php

namespace App\Livewire\Crm;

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
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Follow-Ups')]
class FollowUpsBoard extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'CRM';

    public string $flash = '';

    public ?int $reassignVisitId = null;

    public ?int $reassignOwnerId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Visit::class);
    }

    #[On('visit-logged')]
    public function onVisitLogged(): void
    {
        $this->flash = 'Follow-up completed with a new visit.';
    }

    public function moveCard(int $visitId, string $column): void
    {
        if ($column === 'overdue') {
            return;
        }

        $visit = Visit::findOrFail($visitId);
        $this->authorize('update', $visit);

        $date = match ($column) {
            'today' => Carbon::today(),
            'week' => Carbon::today()->isEndOfWeek()
                ? Carbon::today()
                : Carbon::today()->endOfWeek(),
            'later' => Carbon::today()->addDays(14),
            default => null,
        };

        if (! $date) {
            return;
        }

        app(VisitService::class)->moveNextActionDate($visit, $date);
        $this->flash = 'Follow-up date updated.';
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
        $all = $visits->followUpQuery(auth()->user())->orderBy('next_action_date')->get();

        $today = Carbon::today();
        $weekEnd = Carbon::today()->endOfWeek();

        $columns = [
            'overdue' => ['key' => 'overdue', 'label' => 'Overdue', 'droppable' => false, 'cards' => []],
            'today' => ['key' => 'today', 'label' => 'Today', 'droppable' => true, 'cards' => []],
            'week' => ['key' => 'week', 'label' => 'This Week', 'droppable' => true, 'cards' => []],
            'later' => ['key' => 'later', 'label' => 'Later', 'droppable' => true, 'cards' => []],
        ];

        foreach ($all as $visit) {
            $date = $visit->next_action_date?->startOfDay();
            if (! $date) {
                continue;
            }
            if ($date->lt($today)) {
                $columns['overdue']['cards'][] = $visit;
            } elseif ($date->equalTo($today)) {
                $columns['today']['cards'][] = $visit;
            } elseif ($date->lte($weekEnd)) {
                $columns['week']['cards'][] = $visit;
            } else {
                $columns['later']['cards'][] = $visit;
            }
        }

        return view('livewire.crm.follow-ups-board', [
            'columns' => $columns,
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
