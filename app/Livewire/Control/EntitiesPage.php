<?php

namespace App\Livewire\Control;

use App\Models\Supplier;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Suppliers')]
class EntitiesPage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'CONTROL';

    public function mount(): void
    {
        $this->authorize('viewAny', Supplier::class);
    }

    public function render()
    {
        return view('livewire.control.entities-page')->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Suppliers',
        ]);
    }
}
