<?php

namespace App\Livewire\Portal;

use App\Models\Visit;
use App\Models\VisitReport;
use App\Services\VisitReportService;
use App\Services\VisitService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[Layout('layouts.portal')]
#[Title('Visits')]
class PortalVisitsPage extends Component
{
    use AuthorizesRequests;
    use WithFileUploads;
    use WithPagination;

    public string $flash = '';

    public ?int $reportId = null;

    public string $summary = '';

    public string $lateReason = '';

    public array $files = [];

    public function mount(): void
    {
        $this->authorize('viewAny', Visit::class);
        abort_unless(\App\Support\Navigation::isPortalUser(auth()->user()), 403);
    }

    #[On('visit-logged')]
    public function onVisitLogged(): void
    {
        $this->flash = 'Visit logged.';
        $this->resetPage();
    }

    public function openReport(int $id): void
    {
        $report = VisitReport::query()->with('visit')->findOrFail($id);
        $this->authorize('view', $report->visit);
        abort_unless((int) $report->visit->by_id === (int) auth()->id(), 403);
        $this->reportId = $report->id;
        $this->summary = (string) $report->summary;
        $this->lateReason = '';
        $this->files = [];
    }

    public function submitReport(VisitReportService $reports): void
    {
        $this->validate([
            'summary' => 'required|string|max:2000',
            'lateReason' => 'nullable|string|max:500',
            'files.*' => 'file|max:10240|mimes:pdf,jpg,jpeg,png,webp,doc,docx',
        ]);
        $report = VisitReport::query()->with('visit')->findOrFail($this->reportId);
        $this->authorize('view', $report->visit);
        try {
            $reports->submit($report, auth()->user(), $this->summary, $this->lateReason ?: null, $this->files);
            $this->flash = 'Report filed. The original deadline is unchanged.';
            $this->reportId = null;
        } catch (HttpException $e) {
            $this->flash = $e->getMessage();
        }
    }

    public function render(VisitService $visits, VisitReportService $reports)
    {
        $user = auth()->user();

        $pinned = $visits->followUpQuery($user)
            ->where('follow_up_owner_id', $user->id)
            ->orderByRaw('CASE WHEN next_action_date < ? THEN 0 ELSE 1 END', [now()->toDateString()])
            ->orderBy('next_action_date')
            ->limit(20)
            ->get();

        foreach ($pinned as $visit) {
            $this->authorize('view', $visit);
        }

        $feed = $visits->feedQuery($user)
            ->latest('visit_date')
            ->paginate(15);

        foreach ($feed as $visit) {
            $this->authorize('view', $visit);
            $reports->open($visit);
        }
        $feed->load('report');

        return view('livewire.portal.visits-page', [
            'pinned' => $pinned,
            'feed' => $feed,
        ])->layoutData(['title' => 'Visits']);
    }
}
