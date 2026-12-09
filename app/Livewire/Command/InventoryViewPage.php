<?php

namespace App\Livewire\Command;

use App\Services\DashboardService;
use App\Support\Navigation;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Inventory View')]
class InventoryViewPage extends Component
{
    public string $workspace = 'COMMAND';

    public function mount(): void
    {
        abort_if(Navigation::isPortalUser(auth()->user()), 403);
    }

    public function render(DashboardService $dashboard)
    {
        return view('livewire.command.inventory-view-page', [
            'stock' => $dashboard->stockGlance(),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Inventory View']);
    }
}
