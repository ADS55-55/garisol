<?php

namespace App\Livewire\Portal;

use App\Enums\UserType;
use App\Services\PerformanceService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Targets')]
class PortalTargetsPage extends Component
{
    public function mount(): void
    {
        abort_unless(\App\Support\Navigation::isPortalUser(auth()->user()), 403);
        abort_unless(in_array(auth()->user()->user_type, [UserType::IN_HOUSE_SALES, UserType::AGENT], true), 403);
        abort_unless(auth()->user()->can('targets.view'), 403);
    }

    public function render(PerformanceService $performance)
    {
        $user = auth()->user();

        return view('livewire.portal.targets-page', [
            'target' => $performance->monthProgress($user),
            'customers' => $performance->customerBreakdown($user),
            'history' => $performance->momSparkline($user, 6),
        ])->layoutData(['title' => 'Targets']);
    }
}
