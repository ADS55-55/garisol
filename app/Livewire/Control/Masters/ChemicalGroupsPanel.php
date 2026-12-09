<?php

namespace App\Livewire\Control\Masters;

use App\Livewire\Concerns\WithDataTable;
use App\Models\ChemicalGroup;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;
use Livewire\WithPagination;

class ChemicalGroupsPanel extends Component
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
        $row = ChemicalGroup::withCount('products')->findOrFail($id);
        abort_unless(auth()->user()?->can('masters.edit'), 403);
        $this->editingId = $row->id;
        $this->form = ['name' => $row->name, 'description' => $row->description, 'is_active' => $row->is_active];
        $this->showModal = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'form.name' => ['required', 'string', 'max:120'],
            'form.description' => ['nullable', 'string'],
            'form.is_active' => ['boolean'],
        ])['form'];
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        if ($this->editingId) {
            ChemicalGroup::findOrFail($this->editingId)->update($data);
            $this->flash = 'Chemical group updated.';
        } else {
            $this->authorize('create', \App\Models\Product::class);
            ChemicalGroup::create($data);
            $this->flash = 'Chemical group created.';
        }

        $this->showModal = false;
    }

    public function deactivate(int $id): void
    {
        abort_unless(auth()->user()?->can('masters.delete'), 403);
        ChemicalGroup::findOrFail($id)->update(['is_active' => false]);
        $this->flash = 'Chemical group deactivated.';
    }

    public function render()
    {
        $rows = ChemicalGroup::query()
            ->withCount('products')
            ->when($this->search, fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->orderBy('name')
            ->paginate($this->perPage);

        return view('livewire.control.masters.chemical-groups-panel', compact('rows'));
    }

    private function resetForm(): void
    {
        $this->form = ['name' => '', 'description' => '', 'is_active' => true];
    }
}
