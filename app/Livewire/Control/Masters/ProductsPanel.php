<?php

namespace App\Livewire\Control\Masters;

use App\Enums\HazardClass;
use App\Http\Requests\Control\ImportProductsRequest;
use App\Http\Requests\Control\StoreProductRequest;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Category;
use App\Models\Product;
use App\Models\UnitOfMeasure;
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

    public $csv = null;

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
        $this->form = [
            'id' => $product->id,
            'item_code' => $product->item_code,
            'name' => $product->name,
            'category_id' => $product->category_id,
            'hsn_code' => $product->hsn_code,
            'gst_rate_pct' => $product->gst_rate_pct,
            'uom' => $product->uom,
            'pack_size' => $product->pack_size,
            'standard_price' => $product->standard_price,
            'floor_price' => $product->floor_price,
            'purchase_cost' => $product->purchase_cost,
            'reorder_level' => $product->reorder_level,
            'shelf_life_days' => $product->shelf_life_days,
            'batch_tracked' => $product->batch_tracked,
            'hazard_class' => $product->hazard_class?->value,
            'is_active' => $product->is_active,
        ];
        $this->msds = null;
        $this->showModal = true;
    }

    public function updatedFormCategoryId($value): void
    {
        if ($this->editingId || blank($value)) {
            return;
        }

        $this->form['item_code'] = app(ProductService::class)->suggestItemCode((int) $value);
    }

    public function save(ProductService $products): void
    {
        $payload = $this->form;
        $payload['batch_tracked'] = (bool) ($payload['batch_tracked'] ?? true);
        $payload['is_active'] = (bool) ($payload['is_active'] ?? true);
        if ($this->msds) {
            $payload['msds'] = $this->msds;
        }

        $request = new StoreProductRequest;
        $validated = Validator::make($payload, $request->rules())->validate();
        unset($validated['msds']);

        if ($this->editingId) {
            $product = Product::findOrFail($this->editingId);
            $this->authorize('update', $product);
            $products->save($validated, $product, $this->msds);
            $this->flash = 'Product updated.';
        } else {
            $this->authorize('create', Product::class);
            $products->save($validated, null, $this->msds);
            $this->flash = 'Product created.';
        }

        $this->showModal = false;
        $this->resetForm();
        $this->msds = null;
    }

    public function delete(int $id): void
    {
        $product = Product::findOrFail($id);
        $this->authorize('delete', $product);
        $product->delete();
        $this->flash = 'Product deactivated (soft-deleted).';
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

        $parsed = $products->parseCsv($this->csv);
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

        if ($this->importErrors !== [] || $this->importRows === []) {
            $this->flash = 'Resolve all row errors before committing.';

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

        $filename = 'products-'.now()->format('Ymd-His').'.csv';

        return Response::streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'item_code', 'name', 'category_code', 'hsn_code', 'gst_rate_pct', 'uom',
                'standard_price', 'floor_price', 'reorder_level', 'hazard_class', 'batch_tracked', 'shelf_life_days', 'is_active',
            ]);

            Product::with('category')->orderBy('item_code')->chunk(200, function ($chunk) use ($out) {
                foreach ($chunk as $product) {
                    fputcsv($out, [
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
                        $product->is_active ? '1' : '0',
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function render()
    {
        $allowed = ['item_code', 'name', 'standard_price', 'floor_price', 'reorder_level', 'is_active'];
        $sort = in_array($this->sortField, $allowed, true) ? $this->sortField : 'item_code';

        $products = Product::query()
            ->with('category')
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner
                    ->where('item_code', 'like', $term)
                    ->orWhere('name', 'like', $term)
                    ->orWhere('hsn_code', 'like', $term));
            })
            ->orderBy($sort, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.control.masters.products-panel', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
            'uoms' => UnitOfMeasure::where('is_active', true)->orderBy('code')->get(),
            'hazards' => HazardClass::cases(),
        ]);
    }

    private function resetForm(): void
    {
        $this->form = [
            'id' => null,
            'item_code' => '',
            'name' => '',
            'category_id' => null,
            'hsn_code' => '',
            'gst_rate_pct' => 18,
            'uom' => 'KG',
            'pack_size' => '',
            'standard_price' => null,
            'floor_price' => null,
            'purchase_cost' => null,
            'reorder_level' => 0,
            'shelf_life_days' => null,
            'batch_tracked' => true,
            'hazard_class' => HazardClass::NONE->value,
            'is_active' => true,
        ];
    }
}
