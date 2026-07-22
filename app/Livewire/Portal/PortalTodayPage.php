<?php

namespace App\Livewire\Portal;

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

    public function render()
    {
        return view('livewire.portal.today-page')->layoutData(['title' => 'Today']);
    }
}
