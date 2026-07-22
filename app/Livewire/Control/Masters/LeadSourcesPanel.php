<?php

namespace App\Livewire\Control\Masters;

use App\Livewire\Concerns\WithDataTable;
use App\Models\LeadSource;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class LeadSourcesPanel extends Component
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
        $this->authorize('viewAny', LeadSource::class);
        $this->sortField = 'sort_order';
        $this->sortDirection = 'asc';
        $this->resetForm();
    }

    public function openCreate(): void
    {
        $this->authorize('create', LeadSource::class);
        $this->editingId = null;
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $source = LeadSource::findOrFail($id);
        $this->authorize('update', $source);
        $this->editingId = $source->id;
        $this->form = [
            'id' => $source->id,
            'name' => $source->name,
            'sort_order' => $source->sort_order,
            'is_active' => $source->is_active,
        ];
        $this->showModal = true;
    }

    public function save(): void
    {
        $validated = Validator::make($this->form, [
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('lead_sources', 'name')->ignore($this->editingId),
            ],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['sometimes', 'boolean'],
        ])->validate();

        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);
        $validated['is_active'] = (bool) ($this->form['is_active'] ?? true);

        if ($this->editingId) {
            $source = LeadSource::findOrFail($this->editingId);
            $this->authorize('update', $source);
            $source->update($validated);
            $this->flash = 'Source type updated.';
        } else {
            $this->authorize('create', LeadSource::class);
            LeadSource::create($validated);
            $this->flash = 'Source type created.';
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function toggleActive(int $id): void
    {
        $source = LeadSource::findOrFail($id);
        $this->authorize('update', $source);
        $source->is_active = ! $source->is_active;
        $source->save();
        $this->flash = $source->is_active ? 'Source activated.' : 'Source deactivated.';
    }

    public function delete(int $id): void
    {
        $source = LeadSource::findOrFail($id);
        $this->authorize('delete', $source);
        $source->delete();
        $this->flash = 'Source type deleted.';
    }

    public function render()
    {
        $sources = LeadSource::query()
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where('name', 'like', $term);
            })
            ->orderBy(
                in_array($this->sortField, ['name', 'sort_order', 'is_active'], true) ? $this->sortField : 'sort_order',
                $this->sortDirection
            )
            ->paginate($this->perPage);

        return view('livewire.control.masters.lead-sources-panel', compact('sources'));
    }

    private function resetForm(): void
    {
        $this->form = [
            'id' => null,
            'name' => '',
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
