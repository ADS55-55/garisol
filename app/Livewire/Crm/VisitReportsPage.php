<?php

namespace App\Livewire\Crm;

use App\Enums\UserType;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitReport;
use App\Services\Settings;
use App\Services\VisitReportService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[Layout('layouts.garrisol')]
#[Title('Visit Reports')]
class VisitReportsPage extends Component
{
    public string $workspace = 'CRM';

    public string $status = '';

    public string $person = '';

    public ?int $overrideId = null;

    public string $overrideReason = '';

    public string $flash = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('visits.view'), 403);
    }

    public function reopen(VisitReportService $reports): void
    {
        $this->validate(['overrideReason' => 'required|string|max:500', 'overrideId' => 'required']);
        try {
            $reports->reopen(VisitReport::query()->findOrFail($this->overrideId), auth()->user(), $this->overrideReason);
            $this->flash = 'Reopened. The original deadline stays.';
            $this->overrideId = null;
            $this->overrideReason = '';
        } catch (HttpException $e) {
            $this->flash = $e->getMessage();
        }
    }

    public function render(Settings $settings, VisitReportService $service)
    {
        Visit::query()->whereDoesntHave('report')->latest('visit_date')->limit(80)->get()
            ->each(fn (Visit $visit) => $service->open($visit));

        $rows = VisitReport::query()
            ->with(['visit.by', 'visit.customer', 'visit.lead', 'events'])
            ->whereHas('visit', function ($query) {
                $user = auth()->user();
                if (! in_array($user->user_type, [UserType::ADMIN, UserType::SALES_HEAD], true)) {
                    $query->where('by_id', $user->id);
                }
                if ($this->person !== '') {
                    $query->where('by_id', $this->person);
                }
            })
            ->latest('deadline_at')
            ->limit(80)
            ->get()
            ->each(fn (VisitReport $report) => $service->refresh($report));

        $counts = [
            'open' => $rows->where('status', 'open')->count(),
            'overdue' => $rows->where('status', 'overdue')->count(),
            'dead' => $rows->where('status', 'dead')->count(),
            'submitted' => $rows->where('status', 'submitted')->count(),
            'late' => $rows->where('status', 'submitted_late')->count(),
        ];
        if ($this->status !== '') {
            $rows = $rows->where('status', $this->status)->values();
        }

        return view('livewire.crm.visit-reports-page', [
            'rows' => $rows,
            'hours' => $service->deadlineHours(),
            'reminder' => $service->reminderHours(),
            'people' => User::query()->whereIn('user_type', ['AGENT', 'IN_HOUSE_SALES'])->where('is_active', true)->orderBy('name')->get(),
            'counts' => $counts,
            'canOverride' => auth()->user()->user_type === UserType::ADMIN || auth()->user()->hasRole('ADMIN'),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Visit Reports']);
    }
}
