<?php

namespace App\Livewire\Command;

use App\Enums\UserType;
use App\Models\ApprovalRequest;
use App\Services\DashboardService;
use App\Support\Navigation;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Overview')]
class OverviewPage extends Component
{
    public string $workspace = 'COMMAND';

    public function mount(): void
    {
        abort_if(Navigation::isPortalUser(auth()->user()), 403);
        abort_unless(
            in_array(auth()->user()?->user_type, [UserType::ADMIN, UserType::SALES_HEAD, UserType::ACCOUNTS], true)
            || auth()->user()?->can('targets.view')
            || auth()->user()?->can('approvals.approve'),
            403
        );
    }

    public function render(DashboardService $dashboard)
    {
        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'morning' : ($hour < 17 ? 'afternoon' : 'evening');

        return view('livewire.command.overview-page', [
            'greeting' => $greeting,
            'firstName' => explode(' ', auth()->user()->name)[0],
            'kpis' => $dashboard->kpiCards(),
            'hero' => $dashboard->heroTrend(),
            'ageing' => $dashboard->receivablesAgeing(),
            'inbox' => $dashboard->actionInbox(),
            'team' => $dashboard->teamLeaderboard(5),
            'topCustomers' => $dashboard->topCustomers(10),
            'topProducts' => $dashboard->topProducts(10),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Overview',
        ]);
    }
}
