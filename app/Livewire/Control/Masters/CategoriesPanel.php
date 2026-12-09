<?php

namespace App\Livewire\Control\Masters;

use App\Http\Requests\Control\StoreCategoryRequest;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Category;
use App\Models\UnitOfMeasure;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\WithPagination;

class CategoriesPanel extends Component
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
        $this->authorize('viewAny', Category::class);
        $this->sortField = 'name';
        $this->sortDirection = 'asc';
        $this->resetForm();
    }

    public function openCreate(?int $parentId = null): void
    {
        $this->authorize('create', Category::class);
        $this->editingId = null;
        $this->resetForm();
        $this->form['parent_id'] = $parentId;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $category = Category::findOrFail($id);
        $this->authorize('update', $category);
        $this->editingId = $category->id;
        $this->form = $category->only(['name', 'code_prefix', 'parent_id', 'default_uom_id', 'sort_order', 'is_active']);
        $this->showModal = true;
    }

    public function save(): void
    {
        $payload = $this->form;
        $payload['is_active'] = (bool) ($payload['is_active'] ?? true);
        if (($payload['parent_id'] ?? '') === '') {
            $payload['parent_id'] = null;
        }
        if (($payload['default_uom_id'] ?? '') === '') {
            $payload['default_uom_id'] = null;
        }
        $payload['sort_order'] = (int) ($payload['sort_order'] ?? 0);

        $request = new StoreCategoryRequest;
        $validated = Validator::make($payload, $request->rules())->validate();

        if ($this->editingId) {
            $category = Category::findOrFail($this->editingId);
            $this->authorize('update', $category);
            $category->update($validated);
            $this->flash = 'Category updated.';
        } else {
            $this->authorize('create', Category::class);
            Category::create($validated);
            $this->flash = 'Category created.';
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $category = Category::findOrFail($id);
        $this->authorize('delete', $category);
        $category->is_active = false;
        $category->save();
        $this->flash = 'Category deactivated.';
    }

    public function move(int $id, string $direction): void
    {
        $category = Category::findOrFail($id);
        $this->authorize('update', $category);
        $category->sort_order = max(0, (int) $category->sort_order + ($direction === 'up' ? -1 : 1));
        $category->save();
    }

    public function render()
    {
        $categories = Category::query()
            ->with('parent')
            ->withCount('products')
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner->where('name', 'like', $term)->orWhere('code_prefix', 'like', $term));
            })
            ->orderBy('sort_order')
            ->orderBy($this->sortField === 'products_count' ? 'products_count' : (in_array($this->sortField, ['name', 'code_prefix'], true) ? $this->sortField : 'name'), $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.control.masters.categories-panel', [
            'categories' => $categories,
            'parents' => Category::whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->get(),
            'units' => UnitOfMeasure::where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    private function resetForm(): void
    {
        $this->form = [
            'name' => '',
            'code_prefix' => '',
            'parent_id' => null,
            'default_uom_id' => null,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
