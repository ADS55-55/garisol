<?php

namespace App\Livewire\Command;

use App\Http\Requests\Command\BulkTargetsRequest;
use App\Http\Requests\Command\UpsertTargetsRequest;
use App\Models\Target;
use App\Models\User;
use App\Services\PerformanceService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Set Targets')]
class TargetsPage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'COMMAND';

    #[Url]
    public int $month = 0;

    #[Url]
    public int $year = 0;

    /** @var array<int, array{user_id:int,name:string,booked_target:float|string,collected_target:float|string}> */
    public array $rows = [];

    public float $bulkPercent = 10;

    public string $flash = '';

    public bool $canEdit = false;

    public function mount(PerformanceService $performance): void
    {
        $this->authorize('viewAny', Target::class);
        $this->canEdit = auth()->user()->can('create', Target::class)
            || auth()->user()->can('targets.edit');

        if ($this->month < 1 || $this->month > 12) {
            $this->month = (int) now()->month;
        }
        if ($this->year < 2020) {
            $this->year = (int) now()->year;
        }

        $this->loadRows($performance);
    }

    public function updatedMonth(PerformanceService $performance): void
    {
        $this->loadRows($performance);
    }

    public function updatedYear(PerformanceService $performance): void
    {
        $this->loadRows($performance);
    }

    public function save(PerformanceService $performance): void
    {
        abort_unless($this->canEdit, 403);
        $this->authorize('create', Target::class);

        $payload = [
            'month' => $this->month,
            'year' => $this->year,
            'rows' => collect($this->rows)->map(fn ($r) => [
                'user_id' => $r['user_id'],
                'booked_target' => $r['booked_target'],
                'collected_target' => $r['collected_target'],
            ])->all(),
        ];

        Validator::make($payload, (new UpsertTargetsRequest)->rules())->validate();
        $performance->upsertTargets($payload['rows'], $this->month, $this->year, auth()->user());
        $this->loadRows($performance);
        $this->flash = 'Targets saved for '.now()->setMonth($this->month)->setYear($this->year)->format('F Y').'.';
    }

    public function copyLastMonth(PerformanceService $performance): void
    {
        abort_unless($this->canEdit, 403);
        $this->authorize('create', Target::class);
        Validator::make(
            ['month' => $this->month, 'year' => $this->year],
            (new BulkTargetsRequest)->rules()
        )->validate();

        $n = $performance->copyLastMonth($this->month, $this->year, auth()->user());
        $this->loadRows($performance);
        $this->flash = $n > 0
            ? "Copied {$n} target row(s) from previous month."
            : 'No targets found in the previous month to copy.';
    }

    public function applyPercent(PerformanceService $performance): void
    {
        abort_unless($this->canEdit, 403);
        $this->authorize('create', Target::class);
        Validator::make(
            ['month' => $this->month, 'year' => $this->year, 'percent' => $this->bulkPercent],
            (new BulkTargetsRequest)->rules()
        )->validate();

        $n = $performance->applyPercent($this->month, $this->year, (float) $this->bulkPercent, auth()->user());
        $this->loadRows($performance);
        $sign = $this->bulkPercent >= 0 ? '+' : '';
        $this->flash = $n > 0
            ? "Applied {$sign}{$this->bulkPercent}% to {$n} row(s)."
            : 'Nothing to adjust — set base targets first.';
    }

    public function render(PerformanceService $performance)
    {
        $working = $performance->workingDaysRemaining(
            now()->month === $this->month && now()->year === $this->year
                ? now()
                : now()->setMonth($this->month)->setYear($this->year)->startOfMonth()
        );

        $on = now()->setMonth($this->month)->setYear($this->year)->startOfMonth();
        $cards = collect($performance->leaderboard($on, includeAgents: false))->keyBy('user_id');
        $people = User::query()->with('branch')->whereIn('id', collect($this->rows)->pluck('user_id'))->get()->keyBy('id');

        return view('livewire.command.targets-page', [
            'workingDaysLeft' => $working,
            'workingDaysInMonth' => $performance->workingDaysInMonth($on),
            'cards' => $cards,
            'people' => $people,
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Set Targets']);
    }

    protected function loadRows(PerformanceService $performance): void
    {
        $this->rows = $performance->targetsGrid($this->month, $this->year);
    }
}
