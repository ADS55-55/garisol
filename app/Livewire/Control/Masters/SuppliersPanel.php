<?php

namespace App\Livewire\Control\Masters;

use App\Http\Requests\Control\StoreSupplierRequest;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Supplier;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\WithPagination;

class SuppliersPanel extends Component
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
        $this->authorize('viewAny', Supplier::class);
        $this->sortField = 'name';
        $this->sortDirection = 'asc';
        $this->resetForm();
    }

    public function openCreate(): void
    {
        $this->authorize('create', Supplier::class);
        $this->editingId = null;
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $supplier = Supplier::findOrFail($id);
        $this->authorize('update', $supplier);
        $this->editingId = $supplier->id;
        $this->form = $supplier->only([
            'name', 'gstin', 'pan', 'address', 'contact_name', 'phone', 'payment_terms', 'is_active',
        ]);
        $this->showModal = true;
    }

    public function save(): void
    {
        $payload = $this->form;
        $payload['is_active'] = (bool) ($payload['is_active'] ?? true);
        $validated = Validator::make($payload, (new StoreSupplierRequest)->rules())->validate();

        if ($this->editingId) {
            $supplier = Supplier::findOrFail($this->editingId);
            $this->authorize('update', $supplier);
            $supplier->update($validated);
            $this->flash = 'Supplier updated.';
        } else {
            $this->authorize('create', Supplier::class);
            Supplier::create($validated);
            $this->flash = 'Supplier created.';
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $supplier = Supplier::findOrFail($id);
        $this->authorize('delete', $supplier);
        $supplier->delete();
        $this->flash = 'Supplier deleted.';
    }

    public function render()
    {
        $suppliers = Supplier::query()
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner->where('name', 'like', $term)->orWhere('gstin', 'like', $term)->orWhere('phone', 'like', $term));
            })
            ->orderBy(in_array($this->sortField, ['name', 'gstin'], true) ? $this->sortField : 'name', $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.control.masters.suppliers-panel', compact('suppliers'));
    }

    private function resetForm(): void
    {
        $this->form = [
            'name' => '',
            'gstin' => '',
            'pan' => '',
            'address' => '',
            'contact_name' => '',
            'phone' => '',
            'payment_terms' => '',
            'is_active' => true,
        ];
    }
}
