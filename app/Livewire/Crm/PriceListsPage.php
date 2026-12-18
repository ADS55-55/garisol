<?php

namespace App\Livewire\Crm;

use App\Models\Category;
use App\Models\Product;
use App\Services\PricingService;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
#[Title('Buyer pricing')]
class PriceListsPage extends Component
{
    use WithPagination;

    public string $workspace = 'CONTROL';

    #[Url(except: 'all')]
    public string $filter = 'all';

    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: '')]
    public string $subcategory = '';

    public ?int $editingId = null;

    public string $editPrice = '';

    public string $flash = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('masters.view') || auth()->user()->can('customers.view'), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function updatedCategory(): void
    {
        $this->subcategory = '';
        $this->resetPage();
    }

    public function updatedSubcategory(): void
    {
        $this->resetPage();
    }

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, ['all', 'priced', 'attention'], true) ? $filter : 'all';
        $this->resetPage();
    }

    public function editMaster(int $productId): void
    {
        abort_unless($this->canEditMaster(), 403);
        $product = Product::query()->findOrFail($productId);
        $this->editingId = $product->id;
        $this->editPrice = (string) $product->standard_price;
        $this->resetErrorBag();
    }

    public function saveMaster(PricingService $pricing): void
    {
        abort_unless($this->canEditMaster(), 403);
        $product = Product::query()->findOrFail($this->editingId);
        $validated = Validator::make([
            'standard_price' => $this->editPrice,
        ], [
            'standard_price' => ['required', 'numeric', 'gt:0'],
        ], [
            'standard_price.gt' => 'The base selling price has to be greater than zero.',
        ])->validate();
        $pricing->setMasterPrice($product, (float) $validated['standard_price'], auth()->user(), (float) $validated['standard_price']);
        $this->editingId = null;
        $this->flash = $product->name.' base selling price is '.format_inr($validated['standard_price']).'. Orders have to sit above that.';
    }

    public function render()
    {
        $categories = Category::query()
            ->whereNull('parent_id')
            ->withCount(['products as products_count' => fn ($q) => $q->where('is_active', true)])
            ->with(['children' => fn ($q) => $q->orderBy('name')])
            ->orderBy('name')
            ->get();

        $selectedCategory = $this->category !== ''
            ? $categories->firstWhere('id', (int) $this->category)
            : null;
        $subcategories = $selectedCategory?->children ?? collect();
        if ($this->subcategory !== '' && ! $subcategories->contains('id', (int) $this->subcategory)) {
            $this->subcategory = '';
        }

        $base = Product::query()
            ->where('is_active', true)
            ->when($this->category !== '', fn ($q) => $q->where('category_id', $this->category))
            ->when($this->subcategory !== '', fn ($q) => $q->where('sub_category_id', $this->subcategory))
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)->orWhere('item_code', 'like', $term);
                });
            });

        $total = (clone $base)->count();
        $priced = (clone $base)->where('standard_price', '>', 0)->count();

        $page = (clone $base)
            ->with(['category', 'subCategory'])
            ->when($this->filter === 'priced', fn ($q) => $q->where('standard_price', '>', 0))
            ->when($this->filter === 'attention', fn ($q) => $q->where(function ($inner) {
                $inner->whereNull('standard_price')->orWhere('standard_price', '<=', 0);
            }))
            ->orderBy('name')
            ->paginate(9);

        return view('livewire.crm.price-lists-page', [
            'products' => $page,
            'totalCount' => $total,
            'pricedCount' => $priced,
            'attentionCount' => $total - $priced,
            'categories' => $categories,
            'subcategories' => $subcategories,
            'editing' => $this->editingId ? Product::query()->find($this->editingId) : null,
            'canEditMaster' => $this->canEditMaster(),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Buyer pricing']);
    }

    private function canEditMaster(): bool
    {
        $user = auth()->user();

        return $user->can('masters.edit') || $user->can('customers.edit');
    }
}
