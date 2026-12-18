<?php

namespace App\Livewire\Control\Masters;

use App\Livewire\Concerns\WithDataTable;
use App\Models\ExpenseHead;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;
use Livewire\WithPagination;

class ExpenseHeadsPanel extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $flash = '';

    public function mount(): void
    {
        $this->authorize('viewAny', ExpenseHead::class);
        $this->sortField = 'name';
    }

    public function openCreate(): void
    {
        $this->authorize('create', ExpenseHead::class);
        $this->editingId = null;
        $this->name = '';
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $head = ExpenseHead::query()->findOrFail($id);
        $this->authorize('update', $head);
        $this->editingId = $head->id;
        $this->name = $head->name;
        $this->showModal = true;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        if ($this->editingId) {
            $head = ExpenseHead::query()->findOrFail($this->editingId);
            $this->authorize('update', $head);
            $head->update($validated);
            $this->flash = 'Sundry expense updated.';
        } else {
            $this->authorize('create', ExpenseHead::class);
            ExpenseHead::create($validated + ['is_active' => true]);
            $this->flash = 'Sundry expense added.';
        }

        $this->showModal = false;
    }

    public function delete(int $id): void
    {
        $head = ExpenseHead::query()->findOrFail($id);
        $this->authorize('delete', $head);
        $head->delete();
        $this->flash = 'Sundry expense removed.';
    }

    public function render()
    {
        $heads = ExpenseHead::query()
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->orderBy('name')
            ->paginate($this->perPage);

        return view('livewire.control.masters.expense-heads-panel', compact('heads'));
    }
}
