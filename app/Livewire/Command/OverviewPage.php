<?php

namespace App\Livewire\Command;

use App\Enums\UserType;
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

    public string $period = 'mtd';

    public function render(DashboardService $dashboard)
    {
        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'morning' : ($hour < 17 ? 'afternoon' : 'evening');
        $name = explode(' ', auth()->user()->name)[0];
        $figures = $dashboard->figures($this->period);
        $ageing = $dashboard->receivablesAgeing();

        return view('livewire.command.overview-page', [
            'greeting' => $greeting,
            'firstName' => $name,
            'figures' => $figures,
            'trend' => $dashboard->monthlyTrend(),
            'ageing' => $ageing,
            'ageingTotal' => array_sum($ageing['values']),
            'inbox' => array_slice($dashboard->actionInbox(8), 0, 4),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Overview',
        ]);
    }
}
