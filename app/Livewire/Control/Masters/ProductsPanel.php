<?php

namespace App\Livewire\Control\Masters;

use App\Enums\HazardClass;
use App\Http\Requests\Control\ImportProductsRequest;
use App\Http\Requests\Control\StoreProductRequest;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Category;
use App\Models\ChemicalGroup;
use App\Models\Product;
use App\Models\UnitOfMeasure;
use App\Support\SimpleXlsx;
use App\Services\ProductService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductsPanel extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithFileUploads;
    use WithPagination;

    public bool $showModal = false;

    public bool $showImport = false;

    public ?int $editingId = null;

    public array $form = [];

    public $msds = null;

    public $image = null;

    public $csv = null;

    public array $packs = [];

    public array $importErrors = [];

    public array $importRows = [];

    public string $flash = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Product::class);
        $this->sortField = 'item_code';
        $this->sortDirection = 'asc';
        $this->resetForm();
    }

    public function openCreate(): void
    {
        $this->authorize('create', Product::class);
        $this->editingId = null;
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $product = Product::findOrFail($id);
        $this->authorize('update', $product);
        $this->editingId = $product->id;
        $this->form = $this->formFrom($product);
        $this->packs = $product->packSizes->map(fn ($pack) => [
            'label' => $pack->label,
            'quantity' => $pack->quantity,
            'unit' => $pack->unit,
        ])->all();
        if ($this->packs === [] && $product->pack_size) {
            $this->packs = [['label' => $product->pack_size, 'quantity' => null, 'unit' => $product->uom]];
        }
        $this->msds = null;
        $this->image = null;
        $this->showModal = true;
    }

    public function addPack(): void
    {
        $this->packs[] = ['label' => '', 'quantity' => null, 'unit' => $this->form['uom'] ?? 'KG'];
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

    public function updatedFormCategoryId($value): void
    {
        if ($this->editingId || blank($value)) {
            return;
        }

        $this->form['item_code'] = app(ProductService::class)->suggestItemCode((int) $value);
        $category = Category::with('defaultUnit')->find($value);
        if ($category?->defaultUnit) {
            $this->form['uom'] = $category->defaultUnit->code;
            $this->form['uom_id'] = $category->defaultUnit->id;
        }
    }

    public function save(ProductService $products): void
    {
        $payload = $this->form;
        $payload['batch_tracked'] = (bool) ($payload['batch_tracked'] ?? true);
        $payload['is_active'] = (bool) ($payload['is_active'] ?? true);
        if ($this->msds) {
            $payload['msds'] = $this->msds;
        }
        if (! empty($payload['uom_id'])) {
            $unit = UnitOfMeasure::find($payload['uom_id']);
            if ($unit) {
                $payload['uom'] = $unit->code;
            }
        }
        foreach (['sub_category_id', 'chemical_group_id', 'uom_id', 'shelf_life_days'] as $key) {
            if (($payload[$key] ?? '') === '') {
                $payload[$key] = null;
            }
        }
        $payload['landed_cost'] = $payload['landed_cost'] ?? $payload['purchase_cost'] ?? null;
        $payload['status'] = ($payload['status'] ?? 'active') === 'discontinued' ? 'discontinued' : 'active';
        $payload['is_active'] = $payload['status'] === 'active';

        $request = new StoreProductRequest;
        $validated = Validator::make($payload, $request->rules())->validate();
        unset($validated['msds']);

        if ($this->editingId) {
            $product = Product::findOrFail($this->editingId);
            $this->authorize('update', $product);
            $product = $products->save($validated, $product, $this->msds);
            $this->flash = 'Product updated.';
        } else {
            $this->authorize('create', Product::class);
            $product = $products->save($validated, null, $this->msds);
            $this->flash = 'Product created.';
        }

        $products->syncPacks($product, $this->packs);
        if ($this->image) {
            $path = $this->image->store('products', 'public');
            $product->image_path = $path;
            $product->save();
        }

        $this->showModal = false;
        $this->resetForm();
        $this->msds = null;
        $this->image = null;
    }

    public function delete(int $id): void
    {
        $product = Product::findOrFail($id);
        $this->authorize('delete', $product);
        $product->is_active = false;
        $product->status = 'discontinued';
        $product->save();
        $this->flash = 'Product discontinued.';
    }

    public function openImport(): void
    {
        $this->authorize('create', Product::class);
        $this->showImport = true;
        $this->importErrors = [];
        $this->importRows = [];
        $this->csv = null;
    }

    public function previewImport(ProductService $products): void
    {
        $this->authorize('create', Product::class);
        Validator::make(['csv' => $this->csv], (new ImportProductsRequest)->rules())->validate();

        $parsed = $products->parseUpload($this->csv);
        $result = $products->validateImportRows($parsed);
        $this->importErrors = $result['errors'];
        $this->importRows = $result['rows'];

        if ($this->importErrors !== []) {
            $this->flash = count($this->importErrors).' row(s) failed validation — fix before commit.';
        } else {
            $this->flash = count($this->importRows).' row(s) ready to import.';
        }
    }

    public function commitImport(ProductService $products): void
    {
        $this->authorize('create', Product::class);

        if ($this->importRows === []) {
            $this->flash = 'No valid rows to import.';

            return;
        }

        $count = $products->commitImport($this->importRows);
        $this->flash = "Imported {$count} product(s).";
        $this->showImport = false;
        $this->importRows = [];
        $this->importErrors = [];
        $this->csv = null;
    }

    public function export(): StreamedResponse
    {
        $this->authorize('viewAny', Product::class);

        $rows = [];
        $this->filteredProducts()->orderBy('item_code')->each(function (Product $product) use (&$rows) {
            $rows[] = [
                $product->item_code,
                $product->name,
                $product->category?->code_prefix,
                $product->hsn_code,
                $product->gst_rate_pct,
                $product->uom,
                $product->standard_price,
                $product->floor_price,
                $product->reorder_level,
                $product->hazard_class?->value,
                $product->batch_tracked ? '1' : '0',
                $product->shelf_life_days,
                $product->status ?: ($product->is_active ? 'active' : 'discontinued'),
            ];
        });

        app(\App\Services\AuditService::class)->log('export', Product::class, null, null, ['rows' => count($rows)], module: 'Masters', entityLabel: 'Products export');

        $binary = SimpleXlsx::binary([
            'item_code', 'name', 'category_code', 'hsn_code', 'gst_rate_pct', 'uom',
            'standard_price', 'floor_price', 'reorder_level', 'hazard_class', 'batch_tracked', 'shelf_life_days', 'status',
        ], $rows);

        return Response::streamDownload(function () use ($binary) {
            echo $binary;
        }, 'products-'.now()->format('Ymd-His').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function template(): StreamedResponse
    {
        $this->authorize('create', Product::class);
        $binary = SimpleXlsx::binary([
            'item_code', 'name', 'category_code', 'hsn_code', 'gst_rate_pct', 'uom',
            'standard_price', 'floor_price', 'reorder_level', 'hazard_class', 'batch_tracked', 'shelf_life_days',
        ], [
            ['', 'Silicone Softener', 'AUX', '38099110', '18', 'KG', '185', '160', '20', 'NONE', '1', '365'],
        ]);

        return Response::streamDownload(function () use ($binary) {
            echo $binary;
        }, 'products-template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function render()
    {
        $allowed = ['item_code', 'name', 'standard_price', 'floor_price', 'reorder_level', 'is_active'];
        $sort = in_array($this->sortField, $allowed, true) ? $this->sortField : 'item_code';

        $products = $this->filteredProducts()
            ->orderBy($sort, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.control.masters.products-panel', [
            'products' => $products,
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
            'subcategories' => Category::whereNotNull('parent_id')->orderBy('name')->get(),
            'groups' => ChemicalGroup::where('is_active', true)->orderBy('name')->get(),
            'uoms' => UnitOfMeasure::where('is_active', true)->orderBy('code')->get(),
            'hazards' => HazardClass::cases(),
            'history' => $this->editingId
                ? \App\Models\ProductPriceHistory::with('changedBy')->where('product_id', $this->editingId)->latest('effective_from')->get()
                : collect(),
        ]);
    }

    private function filteredProducts()
    {
        return Product::query()
            ->with(['category', 'chemicalGroup', 'packSizes'])
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner
                    ->where('item_code', 'like', $term)
                    ->orWhere('name', 'like', $term)
                    ->orWhere('hsn_code', 'like', $term));
            });
    }

    private function resetForm(): void
    {
        $this->packs = [];
        $this->form = [
            'id' => null,
            'item_code' => '',
            'name' => '',
            'description' => '',
            'internal_reference' => '',
            'category_id' => null,
            'sub_category_id' => null,
            'chemical_group_id' => null,
            'product_family' => '',
            'style_code' => '',
            'hsn_code' => '',
            'gst_rate_pct' => 18,
            'uom' => 'KG',
            'uom_id' => null,
            'pack_size' => '',
            'standard_price' => null,
            'floor_price' => null,
            'purchase_cost' => null,
            'landed_cost' => null,
            'reorder_level' => 0,
            'shelf_life_days' => null,
            'batch_tracked' => true,
            'hazard_class' => HazardClass::NONE->value,
            'is_active' => true,
            'status' => 'active',
        ];
    }

    private function formFrom(Product $product): array
    {
        return [
            'id' => $product->id,
            'item_code' => $product->item_code,
            'name' => $product->name,
            'description' => $product->description,
            'internal_reference' => $product->internal_reference,
            'category_id' => $product->category_id,
            'sub_category_id' => $product->sub_category_id,
            'chemical_group_id' => $product->chemical_group_id,
            'product_family' => $product->product_family,
            'style_code' => $product->style_code,
            'hsn_code' => $product->hsn_code,
            'gst_rate_pct' => $product->gst_rate_pct,
            'uom' => $product->uom,
            'uom_id' => $product->uom_id,
            'pack_size' => $product->pack_size,
            'standard_price' => $product->standard_price,
            'floor_price' => $product->floor_price,
            'purchase_cost' => $product->purchase_cost,
            'landed_cost' => $product->landed_cost ?? $product->purchase_cost,
            'reorder_level' => $product->reorder_level,
            'shelf_life_days' => $product->shelf_life_days,
            'batch_tracked' => $product->batch_tracked,
            'hazard_class' => $product->hazard_class?->value,
            'is_active' => $product->is_active,
            'status' => $product->status ?: ($product->is_active ? 'active' : 'discontinued'),
        ];
    }
}
