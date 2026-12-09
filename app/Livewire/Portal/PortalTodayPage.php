<?php

namespace App\Livewire\Portal;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Enums\UserType;
use App\Models\ApprovalRequest;
use App\Models\Visit;
use App\Models\VisitReport;
use App\Services\PerformanceService;
use App\Services\VisitReportService;
use App\Services\VisitService;
use App\Support\Navigation;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Today')]
class PortalTodayPage extends Component
{
    public function mount(): void
    {
        abort_unless(Navigation::isPortalUser(auth()->user()), 403);
    }

    public function render(VisitService $visits, PerformanceService $performance, VisitReportService $reports)
    {
        $user = auth()->user()->loadMissing('reportingManager');
        Visit::query()->where('by_id', $user->id)->whereDoesntHave('report')->limit(30)->get()
            ->each(fn (Visit $visit) => $reports->open($visit));
        $followUps = $visits->followUpQuery($user)
            ->with(['customer', 'lead'])
            ->orderBy('next_action_date')
            ->limit(6)
            ->get();
        $recentVisits = Visit::query()
            ->where('by_id', $user->id)
            ->with(['customer', 'lead'])
            ->latest('visit_date')
            ->limit(4)
            ->get();

        return view('livewire.portal.today-page', [
            'followUps' => $followUps,
            'recentVisits' => $recentVisits,
            'notifications' => $user->notifications()->latest()->limit(5)->get(),
            'target' => $performance->monthProgress($user),
            'isInHouse' => $user->user_type === UserType::IN_HOUSE_SALES,
            'firstName' => explode(' ', $user->name)[0],
            'roleLabel' => $user->user_type === UserType::AGENT ? 'Agent' : 'In-house',
            'manager' => $user->reportingManager?->name,
            'reports' => VisitReport::query()
                ->whereHas('visit', fn ($q) => $q->where('by_id', $user->id))
                ->whereIn('status', ['open', 'overdue', 'dead'])
                ->with('visit.customer', 'visit.lead')
                ->orderBy('deadline_at')
                ->limit(6)
                ->get(),
            'onboarding' => $this->onboardingRows($user),
        ])->layoutData(['title' => 'Today']);
    }

    private function onboardingRows($user)
    {
        return ApprovalRequest::query()
            ->where('type', ApprovalType::NEW_CUSTOMER)
            ->where('requested_by_id', $user->id)
            ->latest()
            ->limit(8)
            ->get()
            ->map(function (ApprovalRequest $request) {
                $status = match ($request->status) {
                    ApprovalStatus::APPROVED => 'Approved',
                    ApprovalStatus::REJECTED => 'Rejected',
                    ApprovalStatus::SENT_BACK => 'Rejected',
                    default => 'Pending',
                };
                $reason = in_array($request->status, [ApprovalStatus::REJECTED, ApprovalStatus::SENT_BACK], true)
                    ? ($request->l2_note ?: $request->l1_note)
                    : null;

                return [
                    'name' => $request->payload['name'] ?? 'Onboarding',
                    'status' => $status,
                    'reason' => $reason,
                ];
            });
    }
}
