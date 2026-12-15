<?php

namespace App\Livewire\Control\Masters;

use App\Enums\HazardClass;
use App\Http\Requests\Control\StoreProductRequest;
use App\Models\Category;
use App\Models\ChemicalGroup;
use App\Models\Product;
use App\Models\ProductPriceHistory;
use App\Models\UnitOfMeasure;
use App\Services\ProductService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.garrisol')]
#[Title('Product Masters')]
class ProductHierarchyPage extends Component
{
    use AuthorizesRequests;
    use WithFileUploads;

    public string $workspace = 'CONTROL';

    #[Url(except: 'categories')]
    public string $tab = 'categories';

    #[Url(as: 'category', except: null)]
    public ?int $categoryFilter = null;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public string $flash = '';

    public string $flashTone = 'ok';

    public ?int $editingCategoryId = null;

    public ?int $editingSubcategoryId = null;

    public ?int $editingProductId = null;

    public bool $showProductForm = false;

    public array $categoryForm = [
        'name' => '',
        'code_prefix' => '',
    ];

    public array $subcategoryForm = [
        'parent_id' => '',
        'name' => '',
        'hsn_code' => '',
        'gst_rate_pct' => '18',
        'uom_id' => '',
    ];

    public array $packs = [];

    public bool $showCustomPack = false;

    public string $customPack = '';

    public $image = null;

    public ?string $existingImagePath = null;

    public array $productForm = [
        'category_id' => '',
        'sub_category_id' => '',
        'name' => '',
        'description' => '',
        'internal_reference' => '',
        'item_code' => '',
        'chemical_group_id' => '',
        'product_family' => '',
        'hsn_code' => '',
        'gst_rate_pct' => '18',
        'uom_id' => '',
        'standard_price' => '',
        'floor_price' => '',
        'landed_cost' => '',
        'reorder_level' => '0',
        'shelf_life_days' => '',
        'batch_tracked' => true,
        'hazard_class' => 'NONE',
        'status' => 'active',
    ];

    public function mount(): void
    {
        $this->authorize('viewAny', Product::class);
        $this->guardTab();
    }

    public function updatedTab(): void
    {
        $this->guardTab();
    }

    public function openTab(string $tab): void
    {
        $this->tab = $tab;
        $this->search = '';
        $this->guardTab();
    }

    public function filterCategory(?int $id = null): void
    {
        $this->categoryFilter = $id ?: null;
    }

    public function editCategory(int $id): void
    {
        $category = Category::query()->whereNull('parent_id')->findOrFail($id);
        $this->authorize('update', $category);
        $this->editingCategoryId = $category->id;
        $this->categoryForm = [
            'name' => $category->name,
            'code_prefix' => $category->code_prefix,
        ];
        $this->tab = 'categories';
    }

    public function cancelCategory(): void
    {
        $this->resetCategoryForm();
    }

    public function saveCategory(): void
    {
        $this->categoryForm['name'] = trim($this->categoryForm['name']);
        $this->categoryForm['code_prefix'] = strtoupper(trim($this->categoryForm['code_prefix']));

        $validated = $this->validate([
            'categoryForm.name' => [
                'required', 'string', 'max:120',
                Rule::unique('categories', 'name')->where(fn ($query) => $query->whereNull('parent_id')->whereNull('deleted_at'))->ignore($this->editingCategoryId),
            ],
            'categoryForm.code_prefix' => ['required', 'string', 'max:20'],
        ]);

        if ($this->editingCategoryId) {
            $category = Category::query()->whereNull('parent_id')->findOrFail($this->editingCategoryId);
            $this->authorize('update', $category);
            $category->update([
                'name' => $validated['categoryForm']['name'],
                'code_prefix' => $validated['categoryForm']['code_prefix'],
            ]);
            $this->note('Category updated.');
        } else {
            $this->authorize('create', Category::class);
            Category::query()->create([
                'name' => $validated['categoryForm']['name'],
                'code_prefix' => $validated['categoryForm']['code_prefix'],
                'parent_id' => null,
                'is_active' => true,
                'sort_order' => 0,
            ]);
            $this->note('Category added.');
        }

        $this->resetCategoryForm();
    }

    public function deleteCategory(int $id): void
    {
        $category = Category::query()->whereNull('parent_id')->withCount(['children', 'products'])->findOrFail($id);
        $this->authorize('delete', $category);

        if ($category->children_count > 0 || $category->products_count > 0) {
            $this->note('Delete its subcategories and products first.', 'bad');

            return;
        }

        $category->delete();
        if ($this->editingCategoryId === $id) {
            $this->resetCategoryForm();
        }
        if ($this->categoryFilter === $id) {
            $this->categoryFilter = null;
        }
        $this->note('Category deleted.');
    }

    public function editSubcategory(int $id): void
    {
        $subcategory = Category::query()->whereNotNull('parent_id')->findOrFail($id);
        $this->authorize('update', $subcategory);
        $this->editingSubcategoryId = $subcategory->id;
        $this->subcategoryForm = [
            'parent_id' => (string) $subcategory->parent_id,
            'name' => $subcategory->name,
            'hsn_code' => $subcategory->hsn_code ?? '',
            'gst_rate_pct' => $subcategory->gst_rate_pct !== null ? (string) $subcategory->gst_rate_pct : '18',
            'uom_id' => $subcategory->default_uom_id ? (string) $subcategory->default_uom_id : '',
        ];
        $this->tab = 'subcategories';
        $this->categoryFilter = $subcategory->parent_id;
    }

    public function cancelSubcategory(): void
    {
        $this->resetSubcategoryForm();
    }

    public function addPack(): void
    {
        $this->showCustomPack = ! $this->showCustomPack;
    }

    public function commitCustomPack(): void
    {
        $label = trim($this->customPack);
        if ($label === '') {
            return;
        }

        $quantity = null;
        $unit = null;
        if (preg_match('/^(\d+(?:\.\d+)?)\s*([A-Za-z]+)$/', $label, $matches)) {
            $quantity = (float) $matches[1];
            $unit = strtoupper($matches[2]);
        }

        foreach ($this->packs as $pack) {
            if (($pack['label'] ?? '') === $label) {
                $this->customPack = '';
                $this->showCustomPack = false;

                return;
            }
        }

        $this->packs[] = ['label' => $label, 'quantity' => $quantity, 'unit' => $unit];
        $this->customPack = '';
        $this->showCustomPack = false;
    }

    public function removePack(int $index): void
    {
        unset($this->packs[$index]);
        $this->packs = array_values($this->packs);
    }

    public function togglePreset(string $label, float $quantity, string $unit): void
    {
        foreach ($this->packs as $index => $pack) {
            if (($pack['label'] ?? '') === $label) {
                unset($this->packs[$index]);
                $this->packs = array_values($this->packs);

                return;
            }
        }

        $this->packs[] = ['label' => $label, 'quantity' => $quantity, 'unit' => $unit];
    }

    public function saveSubcategory(): void
    {
        $this->subcategoryForm['name'] = trim($this->subcategoryForm['name']);
        $this->subcategoryForm['hsn_code'] = trim($this->subcategoryForm['hsn_code']);
        $parentId = (int) $this->subcategoryForm['parent_id'];

        $validated = $this->validate([
            'subcategoryForm.parent_id' => [
                'required',
                Rule::exists('categories', 'id')->where(fn ($query) => $query->whereNull('parent_id')->whereNull('deleted_at')),
            ],
            'subcategoryForm.name' => [
                'required', 'string', 'max:120',
                Rule::unique('categories', 'name')->where(fn ($query) => $query->where('parent_id', $parentId)->whereNull('deleted_at'))->ignore($this->editingSubcategoryId),
            ],
            'subcategoryForm.hsn_code' => ['required', 'string', 'max:20'],
            'subcategoryForm.gst_rate_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'subcategoryForm.uom_id' => ['required', 'exists:units_of_measure,id'],
        ]);

        $parent = Category::query()->findOrFail($parentId);
        $payload = [
            'name' => $validated['subcategoryForm']['name'],
            'parent_id' => $parent->id,
            'code_prefix' => strtoupper(substr($parent->code_prefix, 0, 20)),
            'hsn_code' => $validated['subcategoryForm']['hsn_code'],
            'gst_rate_pct' => $validated['subcategoryForm']['gst_rate_pct'],
            'default_uom_id' => $validated['subcategoryForm']['uom_id'],
            'pack_sizes' => null,
            'is_active' => true,
        ];

        if ($this->editingSubcategoryId) {
            $subcategory = Category::query()->whereNotNull('parent_id')->findOrFail($this->editingSubcategoryId);
            $this->authorize('update', $subcategory);
            $subcategory->update($payload);
            $this->note('Subcategory updated.');
        } else {
            $this->authorize('create', Category::class);
            $payload['sort_order'] = 0;
            Category::query()->create($payload);
            $this->note('Subcategory added.');
        }

        $this->categoryFilter = $parent->id;
        $this->resetSubcategoryForm();
    }

    public function deleteSubcategory(int $id): void
    {
        $subcategory = Category::query()->whereNotNull('parent_id')->withCount('subProducts')->findOrFail($id);
        $this->authorize('delete', $subcategory);

        if ($subcategory->sub_products_count > 0) {
            $this->note('Delete the products in this subcategory first.', 'bad');

            return;
        }

        $subcategory->delete();
        if ($this->editingSubcategoryId === $id) {
            $this->resetSubcategoryForm();
        }
        $this->note('Subcategory deleted.');
    }

    public function updatedProductFormCategoryId($value): void
    {
        $subId = (int) ($this->productForm['sub_category_id'] ?? 0);
        if ($subId && ! Category::query()->whereKey($subId)->where('parent_id', $value)->exists()) {
            $this->productForm['sub_category_id'] = '';
            if (! $this->editingProductId) {
                $this->packs = [];
            }
        }

        if ($this->editingProductId || blank($value)) {
            return;
        }

        $this->productForm['item_code'] = app(ProductService::class)->suggestItemCode((int) $value);
    }

    public function updatedProductFormSubCategoryId($value): void
    {
        if ($this->editingProductId || blank($value)) {
            return;
        }

        $subcategory = Category::query()->with('defaultUnit')->find($value);
        if ($subcategory) {
            $this->applySubcategoryDefaults($subcategory);
        }
    }

    public function openProductForm(): void
    {
        $this->authorize('create', Product::class);
        $this->editingProductId = null;
        $this->image = null;
        $this->existingImagePath = null;
        $this->resetProductForm();
        $this->tab = 'products';
        if ($this->categoryFilter) {
            $this->productForm['category_id'] = (string) $this->categoryFilter;
            $this->productForm['item_code'] = app(ProductService::class)->suggestItemCode($this->categoryFilter);
        }
        $this->showProductForm = true;
    }

    public function editProduct(int $id): void
    {
        $product = Product::query()->findOrFail($id);
        $this->authorize('update', $product);
        $this->editingProductId = $product->id;
        $this->productForm = [
            'category_id' => (string) $product->category_id,
            'sub_category_id' => $product->sub_category_id ? (string) $product->sub_category_id : '',
            'name' => $product->name,
            'description' => $product->description ?? '',
            'internal_reference' => $product->internal_reference ?? '',
            'item_code' => $product->item_code,
            'chemical_group_id' => $product->chemical_group_id ? (string) $product->chemical_group_id : '',
            'product_family' => $product->product_family ?? '',
            'hsn_code' => $product->hsn_code,
            'gst_rate_pct' => (string) $product->gst_rate_pct,
            'uom_id' => $product->uom_id ? (string) $product->uom_id : '',
            'standard_price' => (string) $product->standard_price,
            'floor_price' => (string) $product->floor_price,
            'landed_cost' => $product->landed_cost !== null ? (string) $product->landed_cost : '',
            'reorder_level' => (string) $product->reorder_level,
            'shelf_life_days' => $product->shelf_life_days ? (string) $product->shelf_life_days : '',
            'batch_tracked' => (bool) $product->batch_tracked,
            'hazard_class' => $product->hazard_class?->value ?? HazardClass::NONE->value,
            'status' => $product->status ?: ($product->is_active ? 'active' : 'discontinued'),
        ];
        $this->packs = $product->packSizes->map(fn ($pack) => [
            'label' => $pack->label,
            'quantity' => $pack->quantity,
            'unit' => $pack->unit,
        ])->all();
        $this->image = null;
        $this->existingImagePath = $product->image_path;
        $this->tab = 'products';
        $this->showProductForm = true;
    }

    public function cancelProduct(): void
    {
        $this->showProductForm = false;
        $this->editingProductId = null;
        $this->image = null;
        $this->existingImagePath = null;
        $this->resetProductForm();
    }

    public function saveProduct(ProductService $products): void
    {
        $this->productForm['name'] = trim($this->productForm['name']);
        if ($this->productForm['shelf_life_days'] === '') {
            $this->productForm['shelf_life_days'] = null;
        }
        if ($this->productForm['reorder_level'] === '' || $this->productForm['reorder_level'] === null) {
            $this->productForm['reorder_level'] = 0;
        }

        foreach (['description', 'internal_reference', 'chemical_group_id', 'product_family', 'landed_cost'] as $key) {
            if (($this->productForm[$key] ?? '') === '') {
                $this->productForm[$key] = null;
            }
        }

        $this->validate([
            'productForm.category_id' => ['required', Rule::exists('categories', 'id')->where(fn ($query) => $query->whereNull('parent_id')->whereNull('deleted_at'))],
            'productForm.sub_category_id' => ['required', 'exists:categories,id'],
            'productForm.name' => ['required', 'string', 'max:190'],
            'productForm.description' => ['nullable', 'string'],
            'productForm.internal_reference' => ['nullable', 'string', 'max:80'],
            'productForm.item_code' => ['required', 'string', 'max:40'],
            'productForm.chemical_group_id' => ['nullable', 'exists:chemical_groups,id'],
            'productForm.product_family' => ['nullable', 'string', 'max:80'],
            'productForm.hsn_code' => ['required', 'string', 'max:20'],
            'productForm.gst_rate_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'productForm.uom_id' => ['required', 'exists:units_of_measure,id'],
            'productForm.standard_price' => ['required', 'numeric', 'min:0'],
            'productForm.floor_price' => ['required', 'numeric', 'min:0'],
            'productForm.landed_cost' => ['nullable', 'numeric', 'min:0'],
            'productForm.reorder_level' => ['nullable', 'numeric', 'min:0'],
            'productForm.shelf_life_days' => ['nullable', 'integer', 'min:1'],
            'productForm.batch_tracked' => ['boolean'],
            'productForm.hazard_class' => ['required', Rule::enum(HazardClass::class)],
            'productForm.status' => ['required', 'in:active,discontinued'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        if ((float) $this->productForm['floor_price'] > (float) $this->productForm['standard_price']) {
            $this->addError('productForm.floor_price', 'Floor price cannot be above the standard selling price.');

            return;
        }

        $packs = $this->cleanPacks();
        if ($packs === []) {
            $this->addError('packs', 'Add at least one packing size.');

            return;
        }

        $subcategory = Category::query()->whereNotNull('parent_id')->find($this->productForm['sub_category_id']);
        if (! $subcategory || (int) $subcategory->parent_id !== (int) $this->productForm['category_id']) {
            $this->addError('productForm.sub_category_id', 'Choose a subcategory under this category.');

            return;
        }

        $unit = UnitOfMeasure::query()->findOrFail($this->productForm['uom_id']);
        $active = $this->productForm['status'] !== 'discontinued';
        $shelf = $this->productForm['shelf_life_days'];

        $payload = [
            'id' => $this->editingProductId,
            'item_code' => $this->productForm['item_code'],
            'name' => $this->productForm['name'],
            'description' => $this->productForm['description'],
            'internal_reference' => $this->productForm['internal_reference'],
            'category_id' => (int) $this->productForm['category_id'],
            'sub_category_id' => $subcategory->id,
            'chemical_group_id' => $this->productForm['chemical_group_id'],
            'product_family' => $this->productForm['product_family'],
            'style_code' => null,
            'hsn_code' => $this->productForm['hsn_code'],
            'gst_rate_pct' => $this->productForm['gst_rate_pct'],
            'uom' => $unit->code,
            'uom_id' => $unit->id,
            'standard_price' => $this->productForm['standard_price'],
            'floor_price' => $this->productForm['floor_price'],
            'purchase_cost' => $this->productForm['landed_cost'],
            'landed_cost' => $this->productForm['landed_cost'],
            'reorder_level' => $this->productForm['reorder_level'] === '' ? 0 : $this->productForm['reorder_level'],
            'shelf_life_days' => ($shelf === '' || $shelf === null) ? null : (int) $shelf,
            'batch_tracked' => (bool) $this->productForm['batch_tracked'],
            'hazard_class' => $this->productForm['hazard_class'],
            'is_active' => $active,
            'status' => $active ? 'active' : 'discontinued',
        ];

        $request = new StoreProductRequest;
        $request->merge($payload);
        $validated = Validator::make($payload, $request->rules())->validate();
        unset($validated['id']);

        $existing = $this->editingProductId ? Product::query()->findOrFail($this->editingProductId) : null;

        if ($existing) {
            $this->authorize('update', $existing);
            $product = $products->save($validated, $existing);
            $this->note('Product updated.');
        } else {
            $this->authorize('create', Product::class);
            $product = $products->save($validated);
            $this->note('Product added.');
        }

        $products->syncPacks($product, $packs);
        if ($this->image) {
            $product->image_path = $this->image->store('products', 'public');
            $product->save();
        }

        $this->cancelProduct();
    }

    public function discontinueProduct(int $id): void
    {
        $product = Product::query()->findOrFail($id);
        $this->authorize('delete', $product);
        $product->is_active = false;
        $product->status = 'discontinued';
        $product->save();
        $this->note('Product discontinued.');
    }

    public function render()
    {
        $search = trim($this->search);
        $allCategories = Category::query()
            ->whereNull('parent_id')
            ->withCount(['children', 'products'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $categories = $allCategories;
        if ($this->tab === 'categories' && $search !== '') {
            $needle = mb_strtolower($search);
            $categories = $allCategories->filter(function (Category $category) use ($needle) {
                return str_contains(mb_strtolower($category->name), $needle)
                    || str_contains(mb_strtolower($category->code_prefix), $needle);
            })->values();
        }

        $groups = Category::query()
            ->whereNull('parent_id')
            ->with(['children' => fn ($query) => $query->with('defaultUnit')->withCount('subProducts')->orderBy('name')])
            ->withCount('children')
            ->when($this->categoryFilter, fn ($query) => $query->whereKey($this->categoryFilter))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        if ($this->tab === 'subcategories' && $search !== '') {
            $needle = mb_strtolower($search);
            $groups = $groups->map(function (Category $category) use ($needle) {
                if (! str_contains(mb_strtolower($category->name), $needle)) {
                    $category->setRelation('children', $category->children->filter(function (Category $child) use ($needle) {
                        $hay = mb_strtolower($child->name.' '.($child->hsn_code ?? ''));

                        return str_contains($hay, $needle);
                    })->values());
                }

                return $category;
            })->filter(fn (Category $category) => str_contains(mb_strtolower($category->name), $needle) || $category->children->isNotEmpty())->values();
        }

        $products = collect();
        if ($this->tab === 'products') {
            $products = Product::query()
                ->with(['category', 'subCategory', 'packSizes', 'unit'])
                ->when($this->categoryFilter, fn ($query) => $query->where('category_id', $this->categoryFilter))
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($inner) use ($search) {
                        $inner->where('name', 'like', "%{$search}%")
                            ->orWhere('item_code', 'like', "%{$search}%")
                            ->orWhere('hsn_code', 'like', "%{$search}%");
                    });
                })
                ->orderBy('item_code')
                ->get();
        }

        $productSubs = Category::query()
            ->whereNotNull('parent_id')
            ->when(filled($this->productForm['category_id'] ?? null), fn ($query) => $query->where('parent_id', $this->productForm['category_id']))
            ->orderBy('name')
            ->get();

        return view('livewire.control.masters.product-hierarchy-page', [
            'categories' => $categories,
            'allCategories' => $allCategories,
            'groups' => $groups,
            'products' => $products,
            'units' => UnitOfMeasure::query()->where('is_active', true)->orderBy('code')->get(),
            'hazards' => HazardClass::cases(),
            'productSubs' => $productSubs,
            'groupsChemical' => ChemicalGroup::query()->where('is_active', true)->orderBy('name')->get(),
            'priceHistory' => $this->editingProductId
                ? ProductPriceHistory::query()->with('changedBy')->where('product_id', $this->editingProductId)->latest('effective_from')->get()
                : collect(),
            'categoryCount' => Category::query()->whereNull('parent_id')->count(),
            'subcategoryCount' => Category::query()->whereNotNull('parent_id')->count(),
            'productCount' => Product::query()->count(),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Product Masters',
        ]);
    }

    private function guardTab(): void
    {
        if (! in_array($this->tab, ['categories', 'subcategories', 'products'], true)) {
            $this->tab = 'categories';
        }
    }

    private function note(string $message, string $tone = 'ok'): void
    {
        $this->flash = $message;
        $this->flashTone = $tone;
    }

    private function resetCategoryForm(): void
    {
        $this->editingCategoryId = null;
        $this->categoryForm = ['name' => '', 'code_prefix' => ''];
    }

    private function resetSubcategoryForm(): void
    {
        $this->editingSubcategoryId = null;
        $this->subcategoryForm = [
            'parent_id' => $this->categoryFilter ? (string) $this->categoryFilter : '',
            'name' => '',
            'hsn_code' => '',
            'gst_rate_pct' => '18',
            'uom_id' => '',
        ];
    }

    private function resetProductForm(): void
    {
        $this->packs = [];
        $this->showCustomPack = false;
        $this->customPack = '';
        $this->productForm = [
            'category_id' => '',
            'sub_category_id' => '',
            'name' => '',
            'description' => '',
            'internal_reference' => '',
            'item_code' => '',
            'chemical_group_id' => '',
            'product_family' => '',
            'hsn_code' => '',
            'gst_rate_pct' => '18',
            'uom_id' => '',
            'standard_price' => '',
            'floor_price' => '',
            'landed_cost' => '',
            'reorder_level' => '0',
            'shelf_life_days' => '',
            'batch_tracked' => true,
            'hazard_class' => HazardClass::NONE->value,
            'status' => 'active',
        ];
    }

    private function applySubcategoryDefaults(Category $subcategory): void
    {
        if (filled($subcategory->hsn_code)) {
            $this->productForm['hsn_code'] = $subcategory->hsn_code;
        }
        if ($subcategory->gst_rate_pct !== null) {
            $this->productForm['gst_rate_pct'] = (string) $subcategory->gst_rate_pct;
        }
        if ($subcategory->defaultUnit) {
            $this->productForm['uom_id'] = (string) $subcategory->defaultUnit->id;
        }
    }

    /**
     * @return list<array{label:string,quantity:?float,unit:?string}>
     */
    private function cleanPacks(): array
    {
        $packs = [];
        foreach ($this->packs as $pack) {
            $label = trim((string) ($pack['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $quantity = $pack['quantity'] ?? null;
            $packs[] = [
                'label' => $label,
                'quantity' => ($quantity === '' || $quantity === null) ? null : (float) $quantity,
                'unit' => trim((string) ($pack['unit'] ?? '')) ?: null,
            ];
        }

        return $packs;
    }
}
