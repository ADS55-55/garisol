<?php

namespace App\Livewire\Control;

use App\Models\Category;
use App\Models\ChemicalGroup;
use App\Models\CustomerGrade;
use App\Models\CustomerPrice;
use App\Models\LeadSource;
use App\Models\NumberSeries;
use App\Models\OrgUnit;
use App\Models\PaymentTerm;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\TrialParameter;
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
            ['key' => 'products', 'label' => 'Products', 'icon' => 'package', 'count' => Product::count(), 'group' => 'Products & stock'],
            ['key' => 'categories', 'label' => 'Categories', 'icon' => 'folder-tree', 'count' => Category::count(), 'group' => 'Products & stock'],
            ['key' => 'chemgroups', 'label' => 'Chemical Groups', 'icon' => 'flask-conical', 'count' => ChemicalGroup::count(), 'group' => 'Products & stock'],
            ['key' => 'uom', 'label' => 'Units of Measure', 'icon' => 'ruler', 'count' => UnitOfMeasure::count(), 'group' => 'Products & stock'],
            ['key' => 'warehouses', 'label' => 'Warehouses & Locations', 'icon' => 'warehouse', 'count' => Warehouse::count(), 'group' => 'Products & stock'],
            ['key' => 'suppliers', 'label' => 'Suppliers', 'icon' => 'truck', 'count' => Supplier::count(), 'group' => 'Products & stock'],
            ['key' => 'terms', 'label' => 'Payment Terms', 'icon' => 'calendar-clock', 'count' => PaymentTerm::count(), 'group' => 'Commercial'],
            ['key' => 'grading', 'label' => 'Customer Grading', 'icon' => 'award', 'count' => CustomerGrade::count(), 'group' => 'Commercial'],
            ['key' => 'prices', 'label' => 'Customer Price Lists', 'icon' => 'tag', 'count' => CustomerPrice::count(), 'group' => 'Commercial', 'hint' => 'Read-only'],
            ['key' => 'series', 'label' => 'Numbering Series', 'icon' => 'hash', 'count' => NumberSeries::count(), 'group' => 'Commercial'],
            ['key' => 'leadsources', 'label' => 'Lead Sources', 'icon' => 'radar', 'count' => LeadSource::count(), 'group' => 'Sales & people'],
            ['key' => 'org', 'label' => 'Departments & Branches', 'icon' => 'network', 'count' => OrgUnit::count(), 'group' => 'Sales & people'],
            ['key' => 'trials', 'label' => 'Trial Parameters', 'icon' => 'list-checks', 'count' => TrialParameter::count(), 'group' => 'Quality'],
        ];

        return view('livewire.control.masters-hub-page', [
            'cards' => $cards,
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Masters',
        ]);
    }
}
