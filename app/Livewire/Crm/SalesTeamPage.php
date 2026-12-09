<?php

namespace App\Livewire\Crm;

use App\Models\Customer;
use App\Models\SalesOrder;
use App\Models\Target;
use App\Models\Visit;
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

    public ?int $person = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Target::class);

        if ($this->month < 1 || $this->month > 12) {
            $this->month = (int) now()->month;
        }
        if ($this->year < 2020) {
            $this->year = (int) now()->year;
        }
    }

    public function render(PerformanceService $performance)
    {
        $on = Carbon::create($this->year, $this->month, 1);
        $cards = collect($performance->leaderboard($on, includeAgents: true));
        if ($this->kind === 'agent') {
            $cards = $cards->where('is_agent', true)->values();
        } elseif ($this->kind === 'inhouse') {
            $cards = $cards->where('is_agent', false)->values();
        }
        if ($this->person && ! $cards->contains(fn ($card) => (int) $card['user_id'] === $this->person)) {
            $this->person = $cards->first()['user_id'] ?? null;
        }
        $selected = $cards->firstWhere('user_id', $this->person) ?? $cards->first();
        $customers = collect();
        $activity = collect();
        if ($selected) {
            $customers = Customer::query()
                ->with('grade')
                ->where('owner_id', $selected['user_id'])
                ->orderBy('name')
                ->limit(8)
                ->get();
            $activity = Visit::query()
                ->with(['customer', 'lead'])
                ->where('by_id', $selected['user_id'])
                ->latest('visit_date')
                ->limit(4)
                ->get();
        }

        return view('livewire.crm.sales-team-page', [
            'cards' => $cards,
            'selected' => $selected,
            'customers' => $customers,
            'activity' => $activity,
            'recentOrders' => $selected
                ? SalesOrder::query()->where('owner_id', $selected['user_id'])->latest('order_date')->limit(3)->get()
                : collect(),
            'monthLabel' => $on->format('F Y'),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Sales Team']);
    }
}
