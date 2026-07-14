<?php

namespace App\Livewire\Control;

use App\Models\Category;
use App\Models\CustomerPrice;
use App\Models\NumberSeries;
use App\Models\PaymentTerm;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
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

    public ?string $panel = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Product::class);
    }

    public function openPanel(string $panel): void
    {
        $this->authorize('viewAny', Product::class);
        $this->panel = $panel;
    }

    public function closePanel(): void
    {
        $this->panel = null;
    }

    public function render()
    {
        $cards = [
            ['key' => 'categories', 'label' => 'Categories', 'icon' => 'folder-tree', 'count' => Category::count()],
            ['key' => 'products', 'label' => 'Products', 'icon' => 'package', 'count' => Product::count()],
            ['key' => 'prices', 'label' => 'Customer Price Lists', 'icon' => 'tags', 'count' => CustomerPrice::count()],
            ['key' => 'suppliers', 'label' => 'Suppliers', 'icon' => 'truck', 'count' => Supplier::count()],
            ['key' => 'warehouses', 'label' => 'Warehouses & Locations', 'icon' => 'warehouse', 'count' => Warehouse::count()],
            ['key' => 'uom', 'label' => 'Units of Measure', 'icon' => 'ruler', 'count' => UnitOfMeasure::count()],
            ['key' => 'terms', 'label' => 'Payment Terms', 'icon' => 'calendar-clock', 'count' => PaymentTerm::count()],
            ['key' => 'series', 'label' => 'Numbering Series', 'icon' => 'hash', 'count' => NumberSeries::count()],
        ];

        return view('livewire.control.masters-hub-page', [
            'cards' => $cards,
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Masters',
        ]);
    }
}
