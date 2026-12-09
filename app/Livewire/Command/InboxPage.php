<?php

namespace App\Livewire\Command;

use App\Services\DashboardService;
use App\Support\Navigation;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Action Inbox')]
class InboxPage extends Component
{
    public string $workspace = 'COMMAND';

    public string $type = 'all';

    public function mount(): void
    {
        abort_if(Navigation::isPortalUser(auth()->user()), 403);
    }

    public function render(DashboardService $dashboard)
    {
        $items = collect($dashboard->actionInbox(40));
        $counts = $items->countBy('type');
        $shown = $this->type === 'all' ? $items : $items->where('type', $this->type);

        return view('livewire.command.inbox-page', [
            'items' => $shown->values(),
            'total' => $items->count(),
            'counts' => $counts,
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Action Inbox']);
    }
}
