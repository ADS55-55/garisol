<?php

namespace App\Livewire\Ops;

use App\Http\Requests\Ops\StoreGrnRequest;
use App\Models\Grn;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StorageLocation;
use App\Models\Supplier;
use App\Services\GrnService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.garrisol')]
#[Title('GRN Inward')]
class GrnInwardPage extends Component
{
    use AuthorizesRequests;
    use WithFileUploads;

    public string $workspace = 'INVENTORY';

    #[Url(as: 'view', except: 'home')]
    public string $pane = 'home';

    #[Url(as: 'invoice', except: '')]
    public string $logInvoice = '';

    #[Url(as: 'supplier', except: '')]
    public string $logSupplier = '';

    #[Url(as: 'material', except: '')]
    public string $logMaterial = '';

    #[Url(as: 'from', except: '')]
    public string $logFrom = '';

    #[Url(as: 'to', except: '')]
    public string $logTo = '';

    #[Url(as: 'open', except: null)]
    public ?int $logOpen = null;

    public array $header = [];

    public array $lines = [];

    public array $draft = [];

    public string $draftCategory = '';

    public string $draftSubcategory = '';

    public bool $showPreview = false;

    public string $flash = '';

    public ?string $postedNumber = null;

    public $document = null;

    public function mount(GrnService $grns): void
    {
        abort_unless(auth()->user()->can('inventory.view'), 403);
        $this->header = [
            'grn_number' => $grns->previewNumber(),
            'supplier_id' => null,
            'po_ref' => '',
            'purchase_order_id' => request()->filled('po') ? (int) request('po') : null,
            'supplier_invoice_no' => '',
            'supplier_invoice_date' => now()->toDateString(),
            'inspected_by' => auth()->user()->name,
            'msds_verified' => false,
            'condition_note' => '',
            'hazard_override_note' => '',
            'inward_type' => 'third_party',
            'return_invoice_id' => null,
        ];
        $this->lines = [$this->blankLine()];
        $this->resetDraft();
        if (! in_array($this->pane, ['home', 'form', 'log'], true)) {
            $this->pane = 'home';
        }
        if (request()->filled('po')) {
            $this->pane = 'form';
            $this->applyPurchaseOrder((int) request('po'));
        }
    }

    public function updatedHeaderPurchaseOrderId($id): void
    {
        $this->applyPurchaseOrder($id ? (int) $id : null);
    }

    public function resetDraft(): void
    {
        $this->draft = [
            'product_id' => null,
            'batch_no' => '',
            'mfg_date' => '',
            'expiry_date' => '',
            'qty_received' => '',
            'qty_accepted' => '',
            'qty_rejected' => 0,
            'rate' => '',
            'location_id' => null,
            'pack_qty' => '',
            'pack_count' => '',
        ];
    }

    public function updatedDraft($value, string $key): void
    {
        if (in_array($key, ['qty_accepted', 'qty_rejected'], true)) {
            $accepted = (float) ($this->draft['qty_accepted'] ?? 0);
            $rejected = (float) ($this->draft['qty_rejected'] ?? 0);
            $this->draft['qty_received'] = round($accepted + $rejected, 3);
        }
    }

    public function updatedDraftCategory(): void
    {
        $this->draftSubcategory = '';
        $this->draft['product_id'] = null;
    }

    public function updatedDraftSubcategory(): void
    {
        $this->draft['product_id'] = null;
    }

    public function blankLine(): array
    {
        return [
            'category_id' => '',
            'sub_category_id' => '',
            'product_id' => null,
            'material_query' => '',
            'packs' => [
                ['pack_size_id' => '', 'count' => '', 'custom_label' => '', 'custom_qty' => '', 'custom_unit' => 'kg'],
            ],
            'batch_no' => '',
            'mfg_date' => '',
            'expiry_date' => '',
            'qty_received' => 0,
            'qty_accepted' => '',
            'qty_rejected' => 0,
            'rate' => '',
            'location_id' => null,
            'pack_qty' => '',
            'pack_count' => '',
            'purchase_order_line_id' => null,
            'po_open' => '',
        ];
    }

    public function addLine(): void
    {
        abort_unless(auth()->user()->can('inventory.create'), 403);
        $this->lines[] = $this->blankLine();
        $this->showPreview = false;
    }

    public function addToList(): void
    {
        abort_unless(auth()->user()->can('inventory.create'), 403);

        $accepted = (float) ($this->draft['qty_accepted'] ?? 0);
        $rejected = (float) ($this->draft['qty_rejected'] ?? 0);
        $this->draft['qty_received'] = round($accepted + $rejected, 3);

        $this->validate([
            'draft.product_id' => ['required', 'exists:products,id'],
            'draft.batch_no' => ['required', 'string', 'max:80'],
            'draft.mfg_date' => ['nullable', 'date'],
            'draft.expiry_date' => ['nullable', 'date', 'after_or_equal:today'],
            'draft.qty_accepted' => ['required', 'numeric', 'min:0'],
            'draft.qty_rejected' => ['nullable', 'numeric', 'min:0'],
            'draft.qty_received' => ['required', 'numeric', 'gt:0'],
            'draft.rate' => ['required', 'numeric', 'gt:0'],
            'draft.location_id' => ['required', 'exists:storage_locations,id'],
        ], [
            'draft.product_id.required' => 'Choose the material.',
            'draft.batch_no.required' => 'Enter a batch number for this item.',
            'draft.qty_received.gt' => 'Enter how much was accepted or rejected.',
            'draft.rate.required' => 'Enter the rate.',
            'draft.rate.gt' => 'Rate must be greater than zero.',
            'draft.location_id.required' => 'Choose the bin.',
            'draft.expiry_date.after_or_equal' => 'Expiry date cannot be in the past.',
        ]);

        $this->lines[] = $this->draft;
        $this->resetDraft();
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
        if ($this->lines === []) {
            $this->lines = [$this->blankLine()];
        }
    }

    public function updatedLines($value, string $key): void
    {
        if (preg_match('/^(\d+)\.category_id$/', $key, $m)) {
            $i = (int) $m[1];
            $this->lines[$i]['sub_category_id'] = '';
            $this->lines[$i]['product_id'] = null;
            $this->lines[$i]['material_query'] = '';
            $this->lines[$i]['packs'] = [['pack_size_id' => '', 'count' => '', 'custom_label' => '', 'custom_qty' => '', 'custom_unit' => 'kg']];
        }

        if (preg_match('/^(\d+)\.sub_category_id$/', $key, $m)) {
            $i = (int) $m[1];
            $this->lines[$i]['product_id'] = null;
            $this->lines[$i]['material_query'] = '';
            $this->lines[$i]['packs'] = [['pack_size_id' => '', 'count' => '', 'custom_label' => '', 'custom_qty' => '', 'custom_unit' => 'kg']];
        }

        if (preg_match('/^(\d+)\.material_query$/', $key, $m)) {
            $i = (int) $m[1];
            $this->matchMaterial($i, (string) $value);
        }

        if (preg_match('/^(\d+)\.packs\.\d+\.(pack_size_id|count|custom_qty)$/', $key, $m)) {
            $this->fillAcceptedFromPacks((int) $m[1]);
        }

        if (preg_match('/^(\d+)\.(qty_accepted|qty_rejected)$/', $key, $m)) {
            $i = (int) $m[1];
            $accepted = (float) ($this->lines[$i]['qty_accepted'] ?? 0);
            $rejected = (float) ($this->lines[$i]['qty_rejected'] ?? 0);
            $this->lines[$i]['qty_received'] = round($accepted + $rejected, 3);
        }
    }

    public function pickMaterial(int $index, int $productId): void
    {
        $product = Product::query()->where('is_active', true)->find($productId);
        if (! $product || ! isset($this->lines[$index])) {
            return;
        }
        $previous = $this->lines[$index]['product_id'] ?? null;
        $this->lines[$index]['product_id'] = $product->id;
        $this->lines[$index]['material_query'] = $product->item_code.' — '.$product->name;
        if ((string) $previous !== (string) $product->id) {
            $this->lines[$index]['packs'] = [['pack_size_id' => '', 'count' => '', 'custom_label' => '', 'custom_qty' => '', 'custom_unit' => 'kg']];
            $this->lines[$index]['qty_accepted'] = '';
        }
    }

    public function addPackRow(int $line): void
    {
        $this->lines[$line]['packs'][] = ['pack_size_id' => '', 'count' => '', 'custom_label' => '', 'custom_qty' => '', 'custom_unit' => 'kg'];
    }

    public function removePackRow(int $line, int $index): void
    {
        unset($this->lines[$line]['packs'][$index]);
        $this->lines[$line]['packs'] = array_values($this->lines[$line]['packs']);
        if ($this->lines[$line]['packs'] === []) {
            $this->lines[$line]['packs'] = [['pack_size_id' => '', 'count' => '', 'custom_label' => '', 'custom_qty' => '', 'custom_unit' => 'kg']];
        }
        $this->fillAcceptedFromPacks($line);
    }

    public function toggleMsds(): void
    {
        $this->header['msds_verified'] = ! (bool) ($this->header['msds_verified'] ?? false);
    }

    public function clearLog(): void
    {
        $this->logInvoice = '';
        $this->logSupplier = '';
        $this->logMaterial = '';
        $this->logFrom = '';
        $this->logTo = '';
    }

    public function openPreview(): void
    {
        $this->showPreview = true;
    }

    public function closePreview(): void
    {
        $this->showPreview = false;
    }

    public function save(GrnService $grns): void
    {
        abort_unless(auth()->user()->can('inventory.create'), 403);

        $ready = $this->preparedLines();
        if ($ready === []) {
            throw ValidationException::withMessages(['lines' => 'Add at least one item.']);
        }

        $payload = array_merge($this->header, ['lines' => $ready]);
        unset($payload['grn_number']);
        foreach (['po_ref', 'condition_note', 'hazard_override_note', 'inspected_by'] as $key) {
            if (blank($payload[$key] ?? null)) {
                $payload[$key] = null;
            }
        }
        $payload['msds_verified'] = (bool) ($payload['msds_verified'] ?? false);

        $rules = (new StoreGrnRequest)->rules();
        $rules['lines.*.mfg_date'] = ['nullable', 'date'];
        $rules['lines.*.expiry_date'] = ['nullable', 'date', 'after_or_equal:today'];

        $validated = Validator::make($payload, $rules)->validate();

        foreach ($validated['lines'] as $i => &$line) {
            $product = Product::find($line['product_id']);
            $line['packs'] = $ready[$i]['packs'] ?? [];
            $line['purchase_order_line_id'] = $ready[$i]['purchase_order_line_id'] ?? null;
            $line['mfg_date'] = $line['mfg_date'] ?: null;
            $line['expiry_date'] = $line['expiry_date'] ?: null;
            if (blank($line['batch_no'] ?? null)) {
                throw ValidationException::withMessages(["lines.$i.batch_no" => 'Enter a batch number for this item.']);
            }
            if ($product?->shelf_life_days && blank($line['expiry_date'] ?? null)) {
                throw ValidationException::withMessages(["lines.$i.expiry_date" => 'Enter the expiry date.']);
            }
            if (filled($line['mfg_date']) && filled($line['expiry_date']) && \Illuminate\Support\Carbon::parse($line['expiry_date'])->lt(\Illuminate\Support\Carbon::parse($line['mfg_date']))) {
                throw ValidationException::withMessages(["lines.$i.expiry_date" => 'Expiry date cannot be before the manufactured date.']);
            }
        }
        unset($line);

        $this->validate(['document' => ['nullable', 'file', 'max:8192']]);

        try {
            $grn = $grns->post(array_merge($validated, [
                'purchase_order_id' => $this->header['purchase_order_id'] ?: null,
                'hazard_override_note' => $this->header['hazard_override_note'] ?: null,
                'msds_verified' => (bool) ($this->header['msds_verified'] ?? false),
                'inspected_by' => $this->header['inspected_by'] ?? null,
                'condition_note' => $this->header['condition_note'] ?? null,
            ]), auth()->user());
            if ($this->document) {
                $path = app(\App\Services\StorageService::class)->storeUploadedFile($this->document, 'grn');
                \App\Models\Document::create([
                    'documentable_type' => $grn->getMorphClass(),
                    'documentable_id' => $grn->id,
                    'label' => 'GRN document',
                    'path' => $path,
                    'original_name' => $this->document->getClientOriginalName(),
                    'uploaded_by' => auth()->id(),
                ]);
                $this->document = null;
            }
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['hazard_override_note' => $e->getMessage()]);
        }

        $this->postedNumber = $grn->grn_number;
        $this->flash = "GRN {$grn->grn_number} posted. The accepted quantity is on its batch. Rejected quantity is in quarantine.";
        $this->header['grn_number'] = $grns->previewNumber();
        $this->lines = [$this->blankLine()];
        $this->resetDraft();
        $this->showPreview = false;
        $this->pane = 'log';
    }

    public function canPost(): bool
    {
        return $this->postHint() === '';
    }

    public function postHint(): string
    {
        if (($this->header['inward_type'] ?? 'third_party') !== 'customer_return' && blank($this->header['purchase_order_id'] ?? null)) {
            return 'Choose the approved purchase order.';
        }
        if (blank($this->header['supplier_id'] ?? null)) {
            return 'Choose a supplier.';
        }
        if (blank($this->header['supplier_invoice_no'] ?? null)) {
            return 'Enter the invoice number.';
        }
        if (blank($this->header['supplier_invoice_date'] ?? null)) {
            return 'Enter the invoice date.';
        }

        $active = array_values(array_filter($this->lines, fn (array $line) => ! $this->lineIsBlank($line)));
        if ($active === []) {
            return 'Add an item.';
        }

        $products = Product::query()
            ->whereIn('id', collect($active)->pluck('product_id')->filter())
            ->get()
            ->keyBy('id');

        foreach ($active as $line) {
            $product = $products->get($line['product_id'] ?? null);
            $hint = $this->lineHint($line, $product);
            if ($hint !== '') {
                return $hint;
            }
        }

        return '';
    }

    private function lineHint(array $line, ?Product $product): string
    {
        if (blank($line['product_id'] ?? null)) {
            return 'Choose a material.';
        }
        if ($this->comingQty($line) <= 0) {
            return 'Choose a packing size and how many.';
        }
        if (blank($line['batch_no'] ?? null)) {
            return 'Enter the batch number.';
        }
        if (blank($line['location_id'] ?? null)) {
            return 'Choose a storage bin.';
        }
        if ((float) ($line['rate'] ?? 0) <= 0) {
            return 'Enter the rate.';
        }

        $coming = $this->comingQty($line);
        $accepted = (float) ($line['qty_accepted'] ?? 0);
        $rejected = (float) ($line['qty_rejected'] ?? 0);
        if (abs(($accepted + $rejected) - $coming) > 0.001) {
            return 'Accepted and rejected must add up to the quantity coming in.';
        }
        if ($product?->shelf_life_days && blank($line['expiry_date'] ?? null)) {
            return 'Enter the expiry date.';
        }
        if (filled($line['expiry_date'] ?? null) && \Illuminate\Support\Carbon::parse($line['expiry_date'])->lt(now()->startOfDay())) {
            return 'Expiry date cannot be in the past.';
        }

        return '';
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function applyPurchaseOrder(?int $id): void
    {
        if (! $id) {
            $this->header['purchase_order_id'] = null;
            $this->header['po_ref'] = '';

            return;
        }

        $order = PurchaseOrder::query()->with('lines.product')->where('status', 'approved')->find($id);
        if (! $order) {
            return;
        }

        $this->header['purchase_order_id'] = $order->id;
        $this->header['supplier_id'] = $order->supplier_id;
        $this->header['po_ref'] = $order->po_number;
        $open = $order->lines->filter(fn ($line) => $line->remaining() > 0.0001)->values();
        if ($open->isEmpty()) {
            return;
        }

        $this->lines = $open->map(function ($line) {
            $row = $this->blankLine();
            $row['product_id'] = $line->product_id;
            $row['material_query'] = trim(($line->product?->item_code ?? '').' — '.($line->product?->name ?? ''));
            $row['rate'] = (string) $line->rate;
            $row['purchase_order_line_id'] = $line->id;
            $row['po_open'] = rtrim(rtrim(number_format($line->remaining(), 3, '.', ''), '0'), '.');

            return $row;
        })->all();
    }

    private function preparedLines(): array
    {
        $ready = [];
        foreach ($this->lines as $line) {
            if ($this->lineIsBlank($line)) {
                continue;
            }
            $coming = $this->comingQty($line);
            $accepted = (float) ($line['qty_accepted'] ?? 0);
            $rejected = (float) ($line['qty_rejected'] ?? 0);
            if ($coming > 0 && abs(($accepted + $rejected) - $coming) > 0.001) {
                throw ValidationException::withMessages([
                    'lines' => 'Accepted and rejected must add up to the quantity coming in.',
                ]);
            }
            $built = $this->servicePacks($line);
            $line['qty_accepted'] = $accepted;
            $line['qty_rejected'] = $rejected;
            $line['qty_received'] = round($accepted + $rejected, 3);
            $line['mfg_date'] = filled($line['mfg_date'] ?? null) ? $line['mfg_date'] : null;
            $line['expiry_date'] = filled($line['expiry_date'] ?? null) ? $line['expiry_date'] : null;
            $line['packs'] = $built;
            unset($line['category_id'], $line['sub_category_id'], $line['material_query'], $line['pack_qty'], $line['pack_count']);
            $ready[] = $line;
        }

        return $ready;
    }

    private function lineIsBlank(array $line): bool
    {
        return blank($line['product_id'] ?? null)
            && blank($line['batch_no'] ?? null)
            && (float) ($line['qty_accepted'] ?? 0) <= 0
            && (float) ($line['qty_rejected'] ?? 0) <= 0
            && blank($line['rate'] ?? null)
            && blank($line['location_id'] ?? null);
    }

    private function matchMaterial(int $index, string $query): void
    {
        $query = trim($query);
        $previous = $this->lines[$index]['product_id'] ?? null;
        if ($query === '') {
            $this->lines[$index]['product_id'] = null;

            return;
        }

        $product = Product::query()->where('is_active', true)->where('item_code', $query)->first();
        if (! $product && str_contains($query, ' — ')) {
            [$code, $name] = explode(' — ', $query, 2);
            $product = Product::query()
                ->where('is_active', true)
                ->where('item_code', trim($code))
                ->where('name', trim($name))
                ->first();
        }

        if (! $product && $previous) {
            $kept = Product::query()->find($previous);
            $label = $kept ? mb_strtolower($kept->item_code.' — '.$kept->name) : '';
            $typed = mb_strtolower($query);
            if ($label !== '' && (str_starts_with($label, $typed) || str_starts_with(mb_strtolower($kept->item_code), $typed))) {
                return;
            }
        }

        $this->lines[$index]['product_id'] = $product?->id;
        if ((string) $previous !== (string) ($product?->id)) {
            $this->lines[$index]['packs'] = [['pack_size_id' => '', 'count' => '', 'custom_label' => '', 'custom_qty' => '', 'custom_unit' => 'kg']];
            $this->lines[$index]['qty_accepted'] = '';
        }
    }

    private function fillAcceptedFromPacks(int $index): void
    {
        $coming = $this->comingQty($this->lines[$index]);
        $rejected = (float) ($this->lines[$index]['qty_rejected'] ?? 0);
        if ($coming <= 0) {
            return;
        }
        $accepted = round(max(0, $coming - $rejected), 3);
        $this->lines[$index]['qty_accepted'] = $accepted;
        $this->lines[$index]['qty_received'] = round($accepted + $rejected, 3);
    }

    private function comingQty(array $line): float
    {
        $ids = collect($line['packs'] ?? [])
            ->pluck('pack_size_id')
            ->filter(fn ($id) => $id !== '' && $id !== 'custom')
            ->map(fn ($id) => (int) $id);
        $sizes = $ids->isEmpty()
            ? collect()
            : \App\Models\ProductPackSize::query()->whereIn('id', $ids)->get()->keyBy('id');
        $total = 0;
        foreach ($line['packs'] ?? [] as $pack) {
            $count = (float) ($pack['count'] ?? 0);
            if ($count <= 0) {
                continue;
            }
            if (($pack['pack_size_id'] ?? '') === 'custom') {
                $each = (float) ($pack['custom_qty'] ?? 0);
                if ($each > 0) {
                    $total += $each * $count;
                }
                continue;
            }
            $size = $sizes->get((int) ($pack['pack_size_id'] ?? 0));
            if ($size && $size->quantity !== null) {
                $total += (float) $size->quantity * $count;
            }
        }

        return round($total, 3);
    }

    /**
     * @return list<array{label: string, pack_qty: mixed, count: mixed}>
     */
    private function servicePacks(array $line): array
    {
        $ids = collect($line['packs'] ?? [])
            ->pluck('pack_size_id')
            ->filter(fn ($id) => $id !== '' && $id !== 'custom')
            ->map(fn ($id) => (int) $id);
        $sizes = $ids->isEmpty()
            ? collect()
            : \App\Models\ProductPackSize::query()->whereIn('id', $ids)->get()->keyBy('id');
        $built = [];
        foreach ($line['packs'] ?? [] as $pack) {
            $count = (float) ($pack['count'] ?? 0);
            if ($count <= 0) {
                continue;
            }
            if (($pack['pack_size_id'] ?? '') === 'custom') {
                $each = (float) ($pack['custom_qty'] ?? 0);
                if ($each <= 0) {
                    continue;
                }
                $unit = trim((string) ($pack['custom_unit'] ?? '')) ?: 'kg';
                $name = trim((string) ($pack['custom_label'] ?? ''));
                $built[] = [
                    'label' => $name !== '' ? $name : rtrim(rtrim(number_format($each, 3, '.', ''), '0'), '.').' '.$unit,
                    'pack_qty' => $each,
                    'count' => $count,
                ];
                continue;
            }
            $size = $sizes->get((int) ($pack['pack_size_id'] ?? 0));
            if (! $size) {
                continue;
            }
            $built[] = [
                'label' => $size->label,
                'pack_qty' => $size->quantity,
                'count' => $count,
            ];
        }

        return $built;
    }

    public function render()
    {
        $products = Product::where('is_active', true)->with(['category', 'subCategory', 'packSizes', 'unit'])->orderBy('item_code')->get();
        $categories = \App\Models\Category::query()
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->orderBy('name')])
            ->orderBy('name')
            ->get();
        $subcategories = $this->draftCategory !== ''
            ? ($categories->firstWhere('id', (int) $this->draftCategory)?->children ?? collect())
            : collect();
        $draftProducts = $products
            ->when($this->draftCategory !== '', fn ($rows) => $rows->where('category_id', (int) $this->draftCategory))
            ->when($this->draftSubcategory !== '', fn ($rows) => $rows->where('sub_category_id', (int) $this->draftSubcategory))
            ->values();

        $grns = Grn::query()
            ->with(['supplier', 'enteredBy', 'lines.product.unit', 'lines.location.warehouse', 'stockBatches.packs'])
            ->when($this->logInvoice !== '', fn ($q) => $q->where('supplier_invoice_no', 'like', '%'.$this->logInvoice.'%'))
            ->when($this->logSupplier !== '', fn ($q) => $q->where('supplier_id', $this->logSupplier))
            ->when($this->logFrom !== '', fn ($q) => $q->whereDate('supplier_invoice_date', '>=', $this->logFrom))
            ->when($this->logTo !== '', fn ($q) => $q->whereDate('supplier_invoice_date', '<=', $this->logTo))
            ->when($this->logMaterial !== '', function ($q) {
                $term = '%'.$this->logMaterial.'%';
                $q->whereHas('lines.product', fn ($product) => $product->where('item_code', 'like', $term)->orWhere('name', 'like', $term));
            })
            ->latest()
            ->limit(60)
            ->get();

        $openGrn = null;
        if ($this->logOpen) {
            $openGrn = $grns->firstWhere('id', $this->logOpen)
                ?? Grn::query()
                    ->with(['supplier', 'enteredBy', 'lines.product.unit', 'lines.location.warehouse', 'stockBatches.packs'])
                    ->find($this->logOpen);
        }

        return view('livewire.ops.grn-inward-page', [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'purchaseOrders' => PurchaseOrder::query()
                ->with(['supplier', 'lines'])
                ->where('status', 'approved')
                ->latest('id')
                ->get()
                ->filter(fn (PurchaseOrder $order) => $order->hasRemaining())
                ->values(),
            'products' => $products,
            'draftProducts' => $draftProducts,
            'categories' => $categories,
            'subcategories' => $subcategories,
            'locations' => StorageLocation::with('warehouse')->orderBy('bin_code')->get(),
            'grns' => $grns,
            'openGrn' => $openGrn,
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Inward (GRN)', 'hideBreadcrumb' => true]);
    }
}
