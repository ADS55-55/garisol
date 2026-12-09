<?php

namespace App\Livewire\Command;

use App\Models\Target;
use App\Services\PerformanceService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Performance')]
class PerformanceBoardPage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'COMMAND';

    #[Url]
    public int $month = 0;

    #[Url]
    public int $year = 0;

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
        $cards = collect($performance->leaderboard($on, includeAgents: true))
            ->sortByDesc('booked_actual')
            ->values();

        return view('livewire.command.performance-board-page', [
            'cards' => $cards,
            'monthLabel' => $on->format('F Y'),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Performance']);
    }
}
