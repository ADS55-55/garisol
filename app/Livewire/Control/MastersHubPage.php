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
class MastersHubPage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'CONTROL';

    public function mount(): void
    {
        $this->authorize('viewAny', Product::class);
    }

    public function render()
    {
        $cards = collect(MasterCatalog::cards())->map(function (array $card) {
            $card['count'] = MasterCatalog::count($card['key']);
            $card['url'] = MasterCatalog::url($card);

            return $card;
        });

        return view('livewire.control.masters-hub-page', [
            'cards' => $cards,
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Masters',
        ]);
    }
}
