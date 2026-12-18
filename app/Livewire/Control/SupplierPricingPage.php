<?php

namespace App\Livewire\Control;

use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Supplier pricing')]
class SupplierPricingPage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'CONTROL';

    public function mount(): void
    {
        $this->authorize('viewAny', Supplier::class);
    }

    public function render()
    {
        return view('livewire.control.supplier-pricing-page', [
            'productCount' => Product::query()->where('is_active', true)->count(),
            'vendorCount' => Supplier::query()->count(),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Supplier pricing',
        ]);
    }
}
