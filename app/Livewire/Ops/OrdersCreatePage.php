<?php

namespace App\Livewire\Ops;

use App\Enums\SalesOrderStatus;
use App\Enums\StockBatchStatus;
use App\Http\Requests\Ops\StoreSalesOrderRequest;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\StockBatch;
use App\Services\CreditService;
use App\Services\OrderService;
use App\Services\PricingService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('New Sales Order')]
class OrdersCreatePage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'OPS';

    #[Url(as: 'customer')]
    public ?int $customerId = null;

    public string $orderDate = '';

    public string $taxMode = 'cgst_sgst';

    public string $remarks = '';

    public array $lines = [];

    public array $draft = [];

    public string $flash = '';

    public function mount(): void
    {
        $this->authorize('create', SalesOrder::class);
        $this->orderDate = now()->toDateString();
        $this->resetDraft();

        if ($this->customerId) {
            $exists = Customer::query()->ownedBy(auth()->user())->orderable()->whereKey($this->customerId)->exists();
            if (! $exists) {
                $this->customerId = null;
            }
        }
    }

    public function resetDraft(): void
    {
        $this->draft = [
            'category_id' => '',
            'sub_category_id' => '',
            'style_query' => '',
            'product_id' => null,
            'pack_size_id' => '',
            'pack_count' => '',
            'batch_id' => null,
            'batch_no' => '',
            'uom' => '',
            'rate' => '',
            'effective_price' => null,
            'floor_price' => null,
            'gst_rate_pct' => null,
            'source' => null,
        ];
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
    }

    public function updatedDraft($value, string $key): void
    {
        if ($key === 'category_id') {
            $this->draft['sub_category_id'] = '';
            $this->clearDraftProduct();
        }
        if ($key === 'sub_category_id') {
            $this->clearDraftProduct();
        }
        if ($key === 'style_query') {
            $this->matchStyle((string) $value);
        }
    }

    public function pickStyle(int $productId): void
    {
        $product = Product::query()->where('is_active', true)->with('packSizes')->find($productId);
        if (! $product) {
            return;
        }
        $this->draft['product_id'] = $product->id;
        $this->draft['category_id'] = $product->category_id ? (string) $product->category_id : '';
        $this->draft['sub_category_id'] = $product->sub_category_id ? (string) $product->sub_category_id : '';
        $this->draft['style_query'] = $product->item_code.' — '.$product->name;
        $this->selectPackFor($product);
        $this->refreshDraftPricing(true);
    }

    public function choosePack(string $packId): void
    {
        $this->draft['pack_size_id'] = $packId;
        $this->draft['batch_id'] = null;
        $this->draft['batch_no'] = '';
    }

    public function chooseBatch(int $batchId): void
    {
        $batch = StockBatch::query()
            ->where('product_id', $this->draft['product_id'] ?? 0)
            ->where('status', StockBatchStatus::AVAILABLE)
            ->where('qty_available', '>', 0)
            ->find($batchId);
        if (! $batch) {
            return;
        }
        $this->draft['batch_id'] = $batch->id;
        $this->draft['batch_no'] = $batch->batch_no;
    }

    public function addToList(): void
    {
        $product = Product::query()->with('packSizes')->find($this->draft['product_id'] ?? null);
        if (! $product) {
            $this->addError('draft.product_id', 'Choose a style.');

            return;
        }
        $packs = $product->packSizes;
        $pack = null;
        if ($packs->isNotEmpty()) {
            $pack = $packs->firstWhere('id', (int) ($this->draft['pack_size_id'] ?? 0));
            if (! $pack) {
                $this->addError('draft.pack_size_id', 'Choose a packing.');

                return;
            }
        }
        $count = (float) ($this->draft['pack_count'] ?? 0);
        if ($count <= 0) {
            $this->addError('draft.pack_count', 'Enter how many.');

            return;
        }
        $rate = (float) ($this->draft['rate'] ?? 0);
        if ($rate <= 0) {
            $this->addError('draft.rate', 'Enter the rate.');

            return;
        }
        $base = max((float) ($this->draft['floor_price'] ?? 0), (float) ($this->draft['effective_price'] ?? 0));
        if ($base <= 0) {
            $this->addError('draft.rate', 'This product has no base selling price yet.');

            return;
        }
        if ($rate <= $base + 0.0001) {
            $this->addError('draft.rate', 'The rate has to sit above the base price of '.format_inr($base).'.');

            return;
        }
        $lots = $this->saleableLots($product, $pack);
        $batchId = (int) ($this->draft['batch_id'] ?? 0);
        $lot = $lots->firstWhere('id', $batchId);
        if ($lots->isNotEmpty() && ! $lot) {
            $this->addError('draft.batch_id', 'Choose a batch in this packing.');

            return;
        }
        $each = $pack ? (float) $pack->quantity : 1;
        if ($each <= 0) {
            $each = 1;
        }
        $qty = round($count * ($pack ? $each : 1), 3);
        $this->lines[] = [
            'product_id' => $product->id,
            'style' => $product->item_code.' — '.$product->name,
            'pack_label' => $pack ? $pack->label : ($product->uom ?: 'kg'),
            'pack_count' => $count,
            'batch_id' => is_array($lot) ? $lot['id'] : null,
            'batch_no' => is_array($lot) ? $lot['batch_no'] : '',
            'qty' => $qty,
            'uom' => $product->uom ?: 'kg',
            'rate' => $rate,
            'effective_price' => $this->draft['effective_price'],
            'floor_price' => $this->draft['floor_price'],
            'gst_rate_pct' => $this->draft['gst_rate_pct'],
            'source' => $this->draft['source'],
        ];
        $this->resetDraft();
    }

    public function updatedCustomerId(): void
    {
        $this->taxMode = $this->defaultTaxMode();
        foreach (array_keys($this->lines) as $i) {
            $this->refreshLinePricing($i);
        }
        $this->refreshDraftPricing(true);
    }

    public function updatedOrderDate(): void
    {
        foreach (array_keys($this->lines) as $i) {
            $this->refreshLinePricing($i);
        }
        $this->refreshDraftPricing(true);
    }

    private function clearDraftProduct(): void
    {
        $this->draft['product_id'] = null;
        $this->draft['style_query'] = '';
        $this->draft['pack_size_id'] = '';
        $this->draft['pack_count'] = '';
        $this->draft['batch_id'] = null;
        $this->draft['batch_no'] = '';
        $this->draft['rate'] = '';
        $this->draft['uom'] = '';
        $this->draft['effective_price'] = null;
        $this->draft['floor_price'] = null;
        $this->draft['gst_rate_pct'] = null;
        $this->draft['source'] = null;
    }

    private function matchStyle(string $query): void
    {
        $query = trim($query);
        $previous = $this->draft['product_id'] ?? null;
        if ($query === '') {
            $this->draft['product_id'] = null;
            $this->draft['pack_size_id'] = '';

            return;
        }

        $product = Product::query()->where('is_active', true)->with('packSizes')->where('item_code', $query)->first();
        if (! $product && str_contains($query, ' — ')) {
            [$code, $name] = explode(' — ', $query, 2);
            $product = Product::query()
                ->where('is_active', true)
                ->with('packSizes')
                ->where('item_code', trim($code))
                ->where('name', trim($name))
                ->first();
        }

        if (! $product && $previous) {
            $kept = Product::query()->find($previous);
            $label = $kept ? mb_strtolower($kept->item_code.' — '.$kept->name) : '';
            $typed = mb_strtolower($query);
            if ($label !== '' && (str_starts_with($label, $typed) || str_starts_with(mb_strtolower((string) $kept->item_code), $typed))) {
                return;
            }
        }

        $this->draft['product_id'] = $product?->id;
        if ($product) {
            $this->draft['category_id'] = $product->category_id ? (string) $product->category_id : ($this->draft['category_id'] ?? '');
            $this->draft['sub_category_id'] = $product->sub_category_id ? (string) $product->sub_category_id : '';
            $this->selectPackFor($product);
            $this->refreshDraftPricing(true);
        } else {
            $this->draft['pack_size_id'] = '';
        }
    }

    private function selectPackFor(Product $product): void
    {
        $packs = $product->relationLoaded('packSizes') ? $product->packSizes : $product->packSizes()->get();
        $this->draft['pack_size_id'] = $packs->count() === 1 ? (string) $packs->first()->id : '';
        $this->draft['pack_count'] = '';
        $this->draft['batch_id'] = null;
        $this->draft['batch_no'] = '';
    }

    private function refreshDraftPricing(bool $prefillRate = false): void
    {
        if (! $this->customerId || blank($this->draft['product_id'] ?? null)) {
            return;
        }
        $customer = Customer::query()->ownedBy(auth()->user())->find($this->customerId);
        $product = Product::find($this->draft['product_id']);
        if (! $customer || ! $product) {
            return;
        }
        $price = app(PricingService::class)->effectivePrice($customer, $product, $this->orderDate ?: now());
        $this->draft['effective_price'] = $price['effective_price'];
        $this->draft['floor_price'] = $price['floor_price'];
        $this->draft['gst_rate_pct'] = (float) $product->gst_rate_pct;
        $this->draft['uom'] = $product->uom;
        $this->draft['source'] = $price['source'];
        if ($prefillRate) {
            $this->draft['rate'] = '';
        }
    }

    protected function refreshLinePricing(int $index, bool $prefillRate = false): void
    {
        $line = $this->lines[$index] ?? null;
        if (! $line || ! $this->customerId || blank($line['product_id'] ?? null)) {
            return;
        }

        $customer = Customer::query()->ownedBy(auth()->user())->find($this->customerId);
        $product = Product::find($line['product_id']);
        if (! $customer || ! $product) {
            return;
        }

        $price = app(PricingService::class)->effectivePrice($customer, $product, $this->orderDate ?: now());

        $this->lines[$index]['effective_price'] = $price['effective_price'];
        $this->lines[$index]['floor_price'] = $price['floor_price'];
        $this->lines[$index]['gst_rate_pct'] = (float) $product->gst_rate_pct;
        $this->lines[$index]['uom'] = $product->uom;
        $this->lines[$index]['source'] = $price['source'];

        if ($prefillRate) {
            $this->lines[$index]['rate'] = '';
        }
    }

    public function place(OrderService $orders): void
    {
        $this->authorize('create', SalesOrder::class);

        $payload = [
            'customer_id' => $this->customerId,
            'order_date' => $this->orderDate,
            'remarks' => $this->remarks ?: null,
            'tax_mode' => $this->taxMode,
            'lines' => collect($this->lines)->map(fn ($l) => [
                'product_id' => $l['product_id'],
                'batch_id' => $l['batch_id'] ?? null,
                'qty' => $l['qty'],
                'rate' => $l['rate'],
                'uom' => $l['uom'] ?: null,
            ])->all(),
        ];

        $validated = Validator::make($payload, (new StoreSalesOrderRequest)->rules())->validate();
        if ($this->hasBlockedRates()) {
            throw ValidationException::withMessages([
                'lines' => 'A line is at or below the base selling price. Raise the rate or the order cannot be placed.',
            ]);
        }
        $this->assertRatesAboveBase($validated['lines']);

        try {
            $order = $orders->place($validated, auth()->user());
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['customer_id' => $e->getMessage()]);
        }

        session()->flash('status', "Order {$order->so_number} placed — {$order->status->value}.");

        $list = $order->status === SalesOrderStatus::PENDING_APPROVAL ? 'PENDING_APPROVAL' : 'ACTIVE';
        $this->redirect(route('ops.orders', ['status' => $list]), navigate: true);
    }

    public function render(CreditService $credit)
    {
        return view('livewire.ops.orders-create-page', $this->createViewData($credit))->layoutData([
            'workspace' => $this->workspace,
            'title' => 'New order',
        ]);
    }

    protected function createViewData(CreditService $credit): array
    {
        $customers = Customer::query()
            ->ownedBy(auth()->user())
            ->orderable()
            ->with('paymentTerm')
            ->orderBy('name')
            ->get(['id', 'name', 'customer_code', 'state_code', 'credit_limit', 'in_main_book', 'payment_term_id']);

        $products = Product::query()
            ->with('packSizes')
            ->where('is_active', true)
            ->orderBy('item_code')
            ->get(['id', 'name', 'item_code', 'uom', 'gst_rate_pct', 'standard_price', 'floor_price', 'category_id', 'sub_category_id']);

        $categories = Category::query()
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->orderBy('name')])
            ->orderBy('name')
            ->get();

        $customer = $this->customerId
            ? $customers->firstWhere('id', $this->customerId)
            : null;

        $creditInfo = $customer
            ? $credit->outstanding($customer)
            : [
                'outstanding' => 0.0,
                'credit_limit' => 0.0,
                'available_credit' => 0.0,
                'overdue_days' => 0,
            ];

        $companyState = (string) config('garrisol.company.state_code', '33');
        $fallbackIntra = $customer && $customer->state_code === $companyState;
        $taxMode = OrderService::normalizeTaxMode($this->taxMode, $fallbackIntra);

        $runningTaxable = 0.0;
        $runningGst = 0.0;
        $lineHints = [];

        foreach ($this->lines as $i => $line) {
            $qty = (float) ($line['qty'] ?? 0);
            $rate = (float) ($line['rate'] ?? 0);
            $gstPct = (float) ($line['gst_rate_pct'] ?? 0);
            $taxable = round($qty * $rate, 2);
            $tax = OrderService::applyTax($taxable, $gstPct, $taxMode, $fallbackIntra);
            $runningTaxable += $taxable;
            $runningGst += $tax['gst'];

            $effective = $line['effective_price'] !== null ? (float) $line['effective_price'] : null;
            $floor = $line['floor_price'] !== null ? (float) $line['floor_price'] : ($effective ?? null);
            $base = max((float) ($floor ?? 0), (float) ($effective ?? 0));
            $noBase = $base <= 0;
            $belowBase = $rate > 0 && ($noBase || $rate <= $base + 0.0001);

            $lineHints[$i] = [
                'taxable' => $taxable,
                'gst' => $tax['gst'],
                'total' => round($taxable + $tax['gst'], 2),
                'cgst' => $tax['cgst'],
                'sgst' => $tax['sgst'],
                'igst' => $tax['igst'],
                'mode' => $tax['mode'],
                'below_floor' => $belowBase,
                'below_effective' => false,
                'needs_approval' => $belowBase,
                'blocked' => $belowBase,
            ];
        }

        $orderTotal = round($runningTaxable + $runningGst, 2);
        $projected = $creditInfo['outstanding'] + $orderTotal;
        $limit = (float) $creditInfo['credit_limit'];
        $usagePct = $limit > 0 ? round(($projected / $limit) * 100, 1) : ($projected > 0 ? 999 : 0);

        $creditTone = 'ok';
        if ($usagePct >= 100) {
            $creditTone = 'danger';
        } elseif ($usagePct >= 90) {
            $creditTone = 'warn';
        }

        return [
            'customers' => $customers,
            'products' => $products,
            'categories' => $categories,
            'creditInfo' => $creditInfo,
            'orderTotal' => $orderTotal,
            'projected' => $projected,
            'usagePct' => $usagePct,
            'creditTone' => $creditTone,
            'taxMode' => $taxMode,
            'packBatches' => $this->draftLots($products),
            'lineHints' => $lineHints,
            'priceBlocked' => $this->hasBlockedRates(),
            'runningTaxable' => round($runningTaxable, 2),
            'runningGst' => round($runningGst, 2),
        ];
    }

    private function defaultTaxMode(): string
    {
        $customer = $this->customerId
            ? Customer::query()->ownedBy(auth()->user())->find($this->customerId)
            : null;
        $companyState = (string) config('garrisol.company.state_code', '33');

        return $customer && $customer->state_code === $companyState ? 'cgst_sgst' : 'igst';
    }

    private function draftLots($products)
    {
        $product = $products->firstWhere('id', (int) ($this->draft['product_id'] ?? 0));
        if (! $product) {
            return collect();
        }
        $pack = $product->packSizes->firstWhere('id', (int) ($this->draft['pack_size_id'] ?? 0));
        if ($product->packSizes->isNotEmpty() && ! $pack) {
            return collect();
        }

        return $this->saleableLots($product, $pack);
    }

    private function saleableLots(Product $product, $pack)
    {
        $label = $pack ? mb_strtolower(trim((string) $pack->label)) : '';
        $size = $pack ? (float) $pack->quantity : 0.0;

        return StockBatch::query()
            ->with(['packs', 'location.warehouse'])
            ->where('product_id', $product->id)
            ->where('status', StockBatchStatus::AVAILABLE)
            ->where('qty_available', '>', 0)
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->get()
            ->map(function (StockBatch $batch) use ($label, $size, $pack) {
                $match = null;
                if ($pack) {
                    $match = $batch->packs->first(function ($row) use ($label, $size) {
                        return mb_strtolower(trim((string) $row->pack_label)) === $label
                            || ($size > 0 && abs((float) $row->pack_qty - $size) < 0.001);
                    });
                    if (! $match) {
                        return null;
                    }
                }
                $recorded = (float) $batch->packs->sum(fn ($row) => (float) $row->pack_qty * (float) $row->count);
                $available = (float) $batch->qty_available;
                if ($match && $recorded > 0) {
                    $available = (float) $match->pack_qty * (float) $match->count * ($available / $recorded);
                }

                return [
                    'id' => $batch->id,
                    'batch_no' => $batch->batch_no,
                    'expiry' => $batch->expiry_date?->format('d M Y'),
                    'available' => round($available, 3),
                    'bin' => trim(($batch->location?->warehouse?->name ?? '').' / '.($batch->location?->bin_code ?? ''), ' /'),
                ];
            })
            ->filter()
            ->values();
    }

    protected function hasBlockedRates(): bool
    {
        foreach ($this->lines as $line) {
            $rate = (float) ($line['rate'] ?? 0);
            $base = max((float) ($line['floor_price'] ?? 0), (float) ($line['effective_price'] ?? 0));
            if ($rate > 0 && ($base <= 0 || $rate <= $base + 0.0001)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<array{product_id:int,rate:float|string}>  $lines
     */
    protected function assertRatesAboveBase(array $lines): void
    {
        foreach ($lines as $row) {
            $product = Product::query()->find($row['product_id'] ?? null);
            if (! $product) {
                continue;
            }
            $base = max((float) $product->standard_price, (float) $product->floor_price);
            $rate = (float) ($row['rate'] ?? 0);
            if ($base <= 0) {
                throw ValidationException::withMessages([
                    'lines' => $product->item_code.' has no base selling price yet. The order cannot be placed.',
                ]);
            }
            if ($rate <= $base + 0.0001) {
                throw ValidationException::withMessages([
                    'lines' => $product->item_code.' has to sell above the base price of '.format_inr($base).'. The order cannot be placed.',
                ]);
            }
        }
    }
}
