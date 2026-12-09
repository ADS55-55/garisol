<?php

namespace App\Livewire\Command;

use App\Services\DashboardService;
use App\Support\Navigation;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Customer Intelligence')]
class IntelligencePage extends Component
{
    public string $workspace = 'COMMAND';

    public string $period = 'fy';

    public function mount(): void
    {
        abort_if(Navigation::isPortalUser(auth()->user()), 403);
    }

    public function render(DashboardService $dashboard)
    {
        [$from, $to] = array_slice($dashboard->periodRange($this->period), 0, 2);

        return view('livewire.command.intelligence-page', [
            'glance' => $dashboard->customerGlance($from, $to),
            'label' => $dashboard->periodRange($this->period)[2],
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Customer Intelligence']);
    }
}
