<?php

namespace App\Livewire\Control\Masters;

use App\Enums\ScoringType;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Category;
use App\Models\TrialParameter;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class TrialParametersPanel extends Component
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
        $row = TrialParameter::findOrFail($id);
        $this->editingId = $row->id;
        $this->form = [
            'name' => $row->name,
            'category_id' => $row->category_id,
            'scoring_type' => $row->scoring_type?->value,
            'weight_percent' => $row->weight_percent,
            'pass_mark' => $row->pass_mark,
            'is_mandatory' => $row->is_mandatory,
            'is_active' => $row->is_active,
        ];
        $this->showModal = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'form.name' => ['required', 'string', 'max:120'],
            'form.category_id' => ['nullable', 'exists:categories,id'],
            'form.scoring_type' => ['required', Rule::enum(ScoringType::class)],
            'form.weight_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'form.pass_mark' => ['nullable', 'string', 'max:40'],
            'form.is_mandatory' => ['boolean'],
            'form.is_active' => ['boolean'],
        ])['form'];
        $data['category_id'] = ($data['category_id'] ?? '') === '' ? null : $data['category_id'];
        $data['is_mandatory'] = (bool) ($data['is_mandatory'] ?? false);
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        if ($this->editingId) {
            TrialParameter::findOrFail($this->editingId)->update($data);
            $this->flash = 'Parameter updated.';
        } else {
            TrialParameter::create($data);
            $this->flash = 'Parameter created.';
        }
        $this->showModal = false;
    }

    public function render()
    {
        $rows = TrialParameter::query()->with('category')
            ->when($this->search, fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->orderBy('name')
            ->paginate($this->perPage);

        return view('livewire.control.masters.trial-parameters-panel', [
            'rows' => $rows,
            'categories' => Category::orderBy('name')->get(),
            'types' => ScoringType::cases(),
        ]);
    }

    private function resetForm(): void
    {
        $this->form = [
            'name' => '', 'category_id' => null, 'scoring_type' => ScoringType::RATING_1_5->value,
            'weight_percent' => null, 'pass_mark' => '', 'is_mandatory' => false, 'is_active' => true,
        ];
    }
}
