<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPriceHistory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ProductService
{
    public function __construct(private readonly StorageService $storage) {}

    public function suggestItemCode(int $categoryId): string
    {
        $category = Category::findOrFail($categoryId);
        $prefix = strtoupper(rtrim($category->code_prefix, '-_/'));

        $latest = Product::withTrashed()
            ->where('item_code', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('item_code');

        $next = 1;
        if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
            $next = ((int) $matches[1]) + 1;
        }

        return sprintf('%s-%04d', $prefix, $next);
    }

    public function save(array $data, ?Product $product = null, ?UploadedFile $msds = null): Product
    {
        return DB::transaction(function () use ($data, $product, $msds) {
            $creating = $product === null;
            $product ??= new Product;

            $landed = $data['landed_cost'] ?? $data['purchase_cost'] ?? null;
            $active = ($data['status'] ?? null) === 'discontinued'
                ? false
                : (bool) ($data['is_active'] ?? true);

            $priceChanged = ! $creating && (
                (float) $product->standard_price !== (float) $data['standard_price']
                || (float) $product->floor_price !== (float) $data['floor_price']
                || (float) ($product->landed_cost ?? $product->purchase_cost) !== (float) $landed
            );

            $product->fill([
                'item_code' => $data['item_code'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'internal_reference' => $data['internal_reference'] ?? null,
                'category_id' => $data['category_id'],
                'sub_category_id' => $data['sub_category_id'] ?? null,
                'chemical_group_id' => $data['chemical_group_id'] ?? null,
                'product_family' => $data['product_family'] ?? null,
                'style_code' => $data['style_code'] ?? null,
                'hsn_code' => $data['hsn_code'],
                'gst_rate_pct' => $data['gst_rate_pct'],
                'uom' => $data['uom'],
                'uom_id' => $data['uom_id'] ?? null,
                'pack_size' => $data['pack_size'] ?? null,
                'standard_price' => $data['standard_price'],
                'floor_price' => $data['floor_price'],
                'purchase_cost' => $landed,
                'landed_cost' => $landed,
                'reorder_level' => $data['reorder_level'] ?? 0,
                'shelf_life_days' => $data['shelf_life_days'] ?? null,
                'batch_tracked' => (bool) ($data['batch_tracked'] ?? true),
                'hazard_class' => $data['hazard_class'],
                'is_active' => $active,
                'status' => $active ? 'active' : 'discontinued',
            ]);
            $product->save();

            if ($creating || $priceChanged) {
                ProductPriceHistory::create([
                    'product_id' => $product->id,
                    'standard_price' => $product->standard_price,
                    'floor_price' => $product->floor_price,
                    'landed_cost' => $product->landed_cost,
                    'changed_by' => auth()->id(),
                    'effective_from' => now(),
                ]);
            }

            if ($msds) {
                $this->storage->attachMedia($product, $msds, 'msds');
            }

            return $product->fresh();
        });
    }

    /**
     * @param  list<array{label?:string,quantity?:mixed,unit?:string}>  $packs
     */
    public function syncPacks(Product $product, array $packs): void
    {
        $product->packSizes()->delete();
        $labels = [];

        foreach ($packs as $pack) {
            $label = trim((string) ($pack['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $product->packSizes()->create([
                'label' => $label,
                'quantity' => $pack['quantity'] !== '' && $pack['quantity'] !== null ? $pack['quantity'] : null,
                'unit' => $pack['unit'] ?? null,
            ]);
            $labels[] = $label;
        }

        if ($labels !== []) {
            $product->pack_size = implode(', ', $labels);
            $product->save();
        }
    }

    /**
     * @return array{errors: list<array{row:int,messages:list<string>}>, rows: list<array<string,mixed>>}
     */
    public function validateImportRows(array $rows): array
    {
        $errors = [];
        $valid = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2; // header is row 1
            if (blank($row['item_code'] ?? null)) {
                $row['item_code'] = null;
            }
            $validator = Validator::make($row, [
                'item_code' => ['nullable', 'string', 'max:40', 'unique:products,item_code'],
                'name' => ['required', 'string', 'max:190'],
                'category_code' => ['required', 'string', 'exists:categories,code_prefix'],
                'hsn_code' => ['required', 'string', 'max:20'],
                'gst_rate_pct' => ['required', 'numeric', 'min:0', 'max:100'],
                'uom' => ['required', 'string', 'max:20'],
                'standard_price' => ['required', 'numeric', 'min:0'],
                'floor_price' => ['required', 'numeric', 'min:0'],
                'reorder_level' => ['nullable', 'numeric', 'min:0'],
                'hazard_class' => ['required', 'string'],
                'batch_tracked' => ['nullable'],
                'shelf_life_days' => ['nullable', 'integer', 'min:1'],
            ]);

            if ($validator->fails()) {
                $errors[] = [
                    'row' => $line,
                    'messages' => $validator->errors()->all(),
                ];

                continue;
            }

            $valid[] = $validator->validated();
        }

        return ['errors' => $errors, 'rows' => $valid];
    }

    /**
     * @param  list<array<string,mixed>>  $rows
     */
    public function commitImport(array $rows): int
    {
        $count = 0;

        DB::transaction(function () use ($rows, &$count) {
            foreach ($rows as $row) {
                $category = Category::where('code_prefix', $row['category_code'])->firstOrFail();

                $itemCode = trim((string) ($row['item_code'] ?? ''));
                if ($itemCode === '') {
                    $itemCode = $this->suggestItemCode($category->id);
                }

                $this->save([
                    'item_code' => $itemCode,
                    'name' => $row['name'],
                    'category_id' => $category->id,
                    'hsn_code' => $row['hsn_code'],
                    'gst_rate_pct' => $row['gst_rate_pct'],
                    'uom' => $row['uom'],
                    'standard_price' => $row['standard_price'],
                    'floor_price' => $row['floor_price'],
                    'reorder_level' => $row['reorder_level'] ?? 0,
                    'hazard_class' => $row['hazard_class'],
                    'batch_tracked' => filter_var($row['batch_tracked'] ?? true, FILTER_VALIDATE_BOOLEAN),
                    'shelf_life_days' => $row['shelf_life_days'] ?? null,
                    'is_active' => true,
                ]);
                $count++;
            }
        });

        return $count;
    }

    public function parseCsv(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            throw ValidationException::withMessages(['csv' => 'Unable to read CSV file.']);
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);
            throw ValidationException::withMessages(['csv' => 'CSV is empty.']);
        }

        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header);
        $rows = [];

        while (($data = fgetcsv($handle)) !== false) {
            if (count(array_filter($data, fn ($v) => $v !== null && $v !== '')) === 0) {
                continue;
            }
            $rows[] = array_combine($header, array_pad($data, count($header), null));
        }

        fclose($handle);

        return $rows;
    }

    public function parseUpload(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if ($extension === 'xlsx') {
            return \App\Support\SimpleXlsx::read($file->getRealPath());
        }

        return $this->parseCsv($file);
    }
}
