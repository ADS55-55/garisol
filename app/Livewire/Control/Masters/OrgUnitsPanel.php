<?php

namespace App\Livewire\Control\Masters;

use App\Enums\OrgUnitType;
use App\Livewire\Concerns\WithDataTable;
use App\Models\OrgUnit;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class OrgUnitsPanel extends Component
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
        $this->authorize('viewAny', \App\Models\Product::class);
        $this->resetForm();
    }

    public function openCreate(): void
    {
        $this->authorize('create', \App\Models\Product::class);
        $this->editingId = null;
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $row = OrgUnit::findOrFail($id);
        $this->editingId = $row->id;
        $this->form = ['type' => $row->type?->value, 'name' => $row->name, 'is_active' => $row->is_active];
        $this->showModal = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'form.type' => ['required', Rule::enum(OrgUnitType::class)],
            'form.name' => ['required', 'string', 'max:120'],
            'form.is_active' => ['boolean'],
        ])['form'];
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        if ($this->editingId) {
            OrgUnit::findOrFail($this->editingId)->update($data);
            $this->flash = 'Entry updated.';
        } else {
            OrgUnit::create($data);
            $this->flash = 'Entry created.';
        }
        $this->showModal = false;
    }

    public function deactivate(int $id): void
    {
        OrgUnit::findOrFail($id)->update(['is_active' => false]);
        $this->flash = 'Entry deactivated.';
    }

    public function render()
    {
        $rows = OrgUnit::query()
            ->when($this->search, fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->orderBy('type')->orderBy('name')
            ->paginate($this->perPage);

        return view('livewire.control.masters.org-units-panel', [
            'rows' => $rows,
            'types' => OrgUnitType::cases(),
        ]);
    }

    private function resetForm(): void
    {
        $this->form = ['type' => OrgUnitType::DEPARTMENT->value, 'name' => '', 'is_active' => true];
    }
}
