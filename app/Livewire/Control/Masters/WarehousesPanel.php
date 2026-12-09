<?php

namespace App\Livewire\Control\Masters;

use App\Enums\HazardClass;
use App\Http\Requests\Control\StoreStorageLocationRequest;
use App\Http\Requests\Control\StoreWarehouseRequest;
use App\Livewire\Concerns\WithDataTable;
use App\Models\StorageLocation;
use App\Models\Warehouse;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\WithPagination;

class WarehousesPanel extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public bool $showWarehouseModal = false;

    public bool $showLocationModal = false;

    public ?int $editingWarehouseId = null;

    public ?int $editingLocationId = null;

    public array $warehouseForm = [];

    public array $locationForm = [];

    public string $flash = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Warehouse::class);
        $this->resetForms();
    }

    public function openCreateWarehouse(): void
    {
        $this->authorize('create', Warehouse::class);
        $this->editingWarehouseId = null;
        $this->warehouseForm = ['name' => '', 'code' => '', 'address' => '', 'is_active' => true];
        $this->showWarehouseModal = true;
    }

    public function openEditWarehouse(int $id): void
    {
        $warehouse = Warehouse::findOrFail($id);
        $this->authorize('update', $warehouse);
        $this->editingWarehouseId = $warehouse->id;
        $this->warehouseForm = $warehouse->only(['name', 'code', 'address', 'is_active']);
        $this->showWarehouseModal = true;
    }

    public function saveWarehouse(): void
    {
        $payload = $this->warehouseForm;
        $payload['is_active'] = (bool) ($payload['is_active'] ?? true);
        $validated = Validator::make($payload, (new StoreWarehouseRequest)->rules())->validate();

        if ($this->editingWarehouseId) {
            $warehouse = Warehouse::findOrFail($this->editingWarehouseId);
            $this->authorize('update', $warehouse);
            $warehouse->update($validated);
            $this->flash = 'Warehouse updated.';
        } else {
            $this->authorize('create', Warehouse::class);
            Warehouse::create($validated);
            $this->flash = 'Warehouse created.';
        }

        $this->showWarehouseModal = false;
    }

    public function deleteWarehouse(int $id): void
    {
        $warehouse = Warehouse::findOrFail($id);
        $this->authorize('delete', $warehouse);
        $warehouse->is_active = false;
        $warehouse->save();
        $this->flash = 'Warehouse deactivated.';
    }

    public function openCreateLocation(?int $warehouseId = null): void
    {
        $this->authorize('create', StorageLocation::class);
        $this->editingLocationId = null;
        $this->locationForm = [
            'warehouse_id' => $warehouseId,
            'zone' => '',
            'purpose' => '',
            'capacity_notes' => '',
            'bin_code' => '',
            'is_active' => true,
            'hazard_class' => HazardClass::NONE->value,
        ];
        $this->showLocationModal = true;
    }

    public function openEditLocation(int $id): void
    {
        $location = StorageLocation::findOrFail($id);
        $this->authorize('update', $location);
        $this->editingLocationId = $location->id;
        $this->locationForm = [
            'warehouse_id' => $location->warehouse_id,
            'zone' => $location->zone,
            'purpose' => $location->purpose,
            'capacity_notes' => $location->capacity_notes,
            'is_active' => $location->is_active,
            'bin_code' => $location->bin_code,
            'hazard_class' => $location->hazard_class?->value ?? HazardClass::NONE->value,
        ];
        $this->showLocationModal = true;
    }

    public function saveLocation(): void
    {
        $payload = $this->locationForm;
        $payload['is_active'] = (bool) ($payload['is_active'] ?? true);
        $validated = Validator::make($payload, (new StoreStorageLocationRequest)->rules())->validate();

        if ($this->editingLocationId) {
            $location = StorageLocation::findOrFail($this->editingLocationId);
            $this->authorize('update', $location);
            $location->update($validated);
            $this->flash = 'Location updated.';
        } else {
            $this->authorize('create', StorageLocation::class);
            StorageLocation::create($validated);
            $this->flash = 'Location created.';
        }

        $this->showLocationModal = false;
    }

    public function deleteLocation(int $id): void
    {
        $location = StorageLocation::findOrFail($id);
        $this->authorize('delete', $location);
        $location->is_active = false;
        $location->save();
        $this->flash = 'Location deactivated.';
    }

    public function render()
    {
        $warehouses = Warehouse::query()
            ->with(['locations' => fn ($q) => $q->orderBy('zone')->orderBy('bin_code')])
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner->where('name', 'like', $term)->orWhere('address', 'like', $term));
            })
            ->orderBy('name')
            ->paginate($this->perPage);

        return view('livewire.control.masters.warehouses-panel', [
            'warehouses' => $warehouses,
            'allWarehouses' => Warehouse::orderBy('name')->get(),
            'hazards' => HazardClass::cases(),
        ]);
    }

    private function resetForms(): void
    {
        $this->warehouseForm = ['name' => '', 'code' => '', 'address' => '', 'is_active' => true];
        $this->locationForm = [
            'warehouse_id' => null,
            'zone' => '',
            'purpose' => '',
            'capacity_notes' => '',
            'bin_code' => '',
            'is_active' => true,
            'hazard_class' => HazardClass::NONE->value,
        ];
    }
}
