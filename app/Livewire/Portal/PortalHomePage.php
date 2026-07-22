<?php

namespace App\Livewire\Portal;

use App\Enums\ApprovalStatus;
use App\Enums\UserType;
use App\Models\ApprovalRequest;
use App\Models\Visit;
use App\Services\PerformanceService;
use App\Services\VisitService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Dashboard')]
class PortalHomePage extends Component
{
    public function mount(): void
    {
        abort_unless(\App\Support\Navigation::isPortalUser(auth()->user()), 403);
    }

    public function render(VisitService $visits, PerformanceService $performance)
    {
        $user = auth()->user();

        $todayFollowUps = $visits->followUpQuery($user)
            ->whereDate('next_action_date', '<=', now()->toDateString())
            ->orderBy('next_action_date')
            ->limit(8)
            ->get();

        $myApprovals = ApprovalRequest::query()
            ->where('requested_by_id', $user->id)
            ->whereIn('status', [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2])
            ->latest()
            ->limit(8)
            ->get();

        $notifications = $user->notifications()->latest()->limit(5)->get();
        $target = $performance->monthProgress($user);

        return view('livewire.portal.home-page', [
            'todayFollowUps' => $todayFollowUps,
            'myApprovals' => $myApprovals,
            'notifications' => $notifications,
            'target' => $target,
            'isInHouse' => $user->user_type === UserType::IN_HOUSE_SALES,
            'firstName' => explode(' ', $user->name)[0],
            'roleLabel' => $user->user_type === UserType::AGENT ? 'Sales agent' : 'In-house sales',
        ])->layoutData(['title' => 'Dashboard']);
    }
}
