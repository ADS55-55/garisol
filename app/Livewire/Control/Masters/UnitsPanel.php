<?php

namespace App\Livewire\Control\Masters;

use App\Http\Requests\Control\StoreUnitOfMeasureRequest;
use App\Livewire\Concerns\WithDataTable;
use App\Models\UnitOfMeasure;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\WithPagination;

class UnitsPanel extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public bool $showModal = false;

    public ?int $editingId = null;

    public array $form = [];

    public string $flash = '';

    public function mount(): void
    {
        $this->authorize('viewAny', UnitOfMeasure::class);
        $this->sortField = 'code';
        $this->sortDirection = 'asc';
        $this->resetForm();
    }

    public function openCreate(): void
    {
        $this->authorize('create', UnitOfMeasure::class);
        $this->editingId = null;
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $uom = UnitOfMeasure::findOrFail($id);
        $this->authorize('update', $uom);
        $this->editingId = $uom->id;
        $this->form = array_merge($uom->only(['code', 'name', 'base_unit_id', 'base_factor', 'is_active']), ['id' => $uom->id]);
        $this->showModal = true;
    }

    public function save(): void
    {
        $payload = $this->form;
        $payload['is_active'] = (bool) ($payload['is_active'] ?? true);
        if (($payload['base_unit_id'] ?? '') === '') {
            $payload['base_unit_id'] = null;
        }
        $validated = Validator::make($payload, (new StoreUnitOfMeasureRequest)->rules())->validate();
        unset($validated['id']);

        if ($this->editingId) {
            $uom = UnitOfMeasure::findOrFail($this->editingId);
            $this->authorize('update', $uom);
            $uom->update($validated);
            $this->flash = 'Unit updated.';
        } else {
            $this->authorize('create', UnitOfMeasure::class);
            UnitOfMeasure::create($validated);
            $this->flash = 'Unit created.';
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $uom = UnitOfMeasure::findOrFail($id);
        $this->authorize('delete', $uom);
        $uom->is_active = false;
        $uom->save();
        $this->flash = 'Unit deactivated.';
    }

    public function render()
    {
        $units = UnitOfMeasure::query()
            ->with('baseUnit')
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner->where('code', 'like', $term)->orWhere('name', 'like', $term));
            })
            ->orderBy(in_array($this->sortField, ['code', 'name', 'base_factor'], true) ? $this->sortField : 'code', $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.control.masters.units-panel', [
            'units' => $units,
            'bases' => UnitOfMeasure::query()->where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    private function resetForm(): void
    {
        $this->form = [
            'id' => null,
            'code' => '',
            'name' => '',
            'base_unit_id' => null,
            'base_factor' => 1,
            'is_active' => true,
        ];
    }
}
