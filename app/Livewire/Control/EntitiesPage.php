<?php

namespace App\Livewire\Control;

use App\Models\Supplier;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Entities')]
class EntitiesPage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'CONTROL';

    public function mount(): void
    {
        $this->authorize('viewAny', Supplier::class);
    }

    #[On('vendors-updated')]
    public function refreshCounts(): void {}

    public function render()
    {
        $vendors = Supplier::query();

        return view('livewire.control.entities-page', [
            'vendorCount' => (clone $vendors)->count(),
            'activeCount' => (clone $vendors)->where('is_active', true)->count(),
            'inactiveCount' => (clone $vendors)->where('is_active', false)->count(),
            'termsCount' => (clone $vendors)->whereNotNull('payment_term_id')->count(),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Entities',
        ]);
    }
}
