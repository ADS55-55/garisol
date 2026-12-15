<?php

namespace App\Livewire\Control;

use App\Models\Product;
use App\Support\MasterCatalog;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Masters')]
class MasterDetailPage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'CONTROL';

    public string $master;

    public function mount(string $master): void
    {
        $this->authorize('viewAny', Product::class);
        abort_unless(MasterCatalog::find($master)['component'] ?? null, 404);
        $this->master = $master;
    }

    public function render()
    {
        $screen = MasterCatalog::find($this->master);

        return view('livewire.control.master-detail-page', [
            'screen' => $screen,
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => $screen['label'],
        ]);
    }
}
