<?php

namespace App\Livewire\Control\Masters;

use App\Http\Requests\Control\StorePaymentTermRequest;
use App\Livewire\Concerns\WithDataTable;
use App\Models\PaymentTerm;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\WithPagination;

class PaymentTermsPanel extends Component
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
        $this->authorize('viewAny', PaymentTerm::class);
        $this->sortField = 'label';
        $this->sortDirection = 'asc';
        $this->resetForm();
    }

    public function openCreate(): void
    {
        $this->authorize('create', PaymentTerm::class);
        $this->editingId = null;
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $term = PaymentTerm::findOrFail($id);
        $this->authorize('update', $term);
        $this->editingId = $term->id;
        $this->form = array_merge($term->only(['label', 'credit_days', 'advance_pct', 'description']), ['id' => $term->id]);
        $this->showModal = true;
    }

    public function save(): void
    {
        $validated = Validator::make($this->form, (new StorePaymentTermRequest)->rules())->validate();
        unset($validated['id']);

        if ($this->editingId) {
            $term = PaymentTerm::findOrFail($this->editingId);
            $this->authorize('update', $term);
            $term->update($validated);
            $this->flash = 'Payment term updated.';
        } else {
            $this->authorize('create', PaymentTerm::class);
            PaymentTerm::create($validated);
            $this->flash = 'Payment term created.';
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $term = PaymentTerm::findOrFail($id);
        $this->authorize('delete', $term);
        $term->delete();
        $this->flash = 'Payment term deleted.';
    }

    public function render()
    {
        $terms = PaymentTerm::query()
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner->where('label', 'like', $term)->orWhere('description', 'like', $term));
            })
            ->orderBy(in_array($this->sortField, ['label', 'credit_days', 'advance_pct'], true) ? $this->sortField : 'label', $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.control.masters.payment-terms-panel', compact('terms'));
    }

    private function resetForm(): void
    {
        $this->form = [
            'id' => null,
            'label' => '',
            'credit_days' => 0,
            'advance_pct' => 0,
            'description' => '',
        ];
    }
}
