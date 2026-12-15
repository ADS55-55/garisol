<?php

namespace App\Livewire\Ops;

use App\Enums\StockBatchStatus;
use App\Enums\StockMovementType;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Category;
use App\Models\ChemicalGroup;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\AdjustmentService;
use App\Services\Settings;
use App\Services\StockService;
use App\Support\SimpleXlsx;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.garrisol')]
#[Title('Current Stock')]
class CurrentStockPage extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public string $workspace = 'INVENTORY';

    #[Url]
    public string $tab = 'stock';

    public string $filterCategory = '';

    public string $filterWarehouse = '';

    public string $filterGroup = '';

    #[Url]
    public bool $expiring90 = false;

    #[Url]
    public bool $belowReorder = false;

    public string $writeOffNote = '';

    public ?int $writeOffBatchId = null;

    public string $flash = '';

    #[Url]
    public string $segment = 'saleable';

    /** @var string all|healthy|low|out */
    #[Url(except: 'all')]
    public string $stock = 'all';

    public ?int $historyProductId = null;

    public ?int $historyBatchId = null;

    public string $historyType = '';

    public string $historyFrom = '';

    public string $historyTo = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('inventory.view'), 403);
        if ($incoming = request('q')) {
            $this->search = (string) $incoming;
        }
        if ($this->belowReorder) {
            $this->stock = 'low';
        }
        $this->sortField = 'expiry_date';
        $this->sortDirection = 'asc';
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $this->resetPage();
    }

    public function qaRelease(int $batchId, StockService $stock): void
    {
        abort_unless(auth()->user()->can('inventory.edit') || auth()->user()->can('inventory.approve'), 403);
        $batch = StockBatch::findOrFail($batchId);
        $stock->releaseFromQuarantine($batch, auth()->user());
        $this->flash = 'Batch released to AVAILABLE.';
    }

    public function openWriteOff(int $batchId): void
    {
        $this->writeOffBatchId = $batchId;
        $this->writeOffNote = '';
    }

    public function submitWriteOff(AdjustmentService $adjustments): void
    {
        abort_unless(auth()->user()->can('inventory.create') || auth()->user()->can('approvals.create'), 403);
        $batch = StockBatch::findOrFail($this->writeOffBatchId);
        if (blank($this->writeOffNote)) {
            $this->addError('writeOffNote', 'Note is required.');

            return;
        }
        $approval = $adjustments->requestWriteOff($batch, $this->writeOffNote, auth()->user());
        $this->flash = "Write-off submitted for approval #{$approval->id}.";
        $this->writeOffBatchId = null;
    }

    public function runSweep(StockService $stock): void
    {
        abort_unless(auth()->user()->can('inventory.approve') || auth()->user()->hasRole('ADMIN'), 403);
        $count = $stock->sweepExpired();
        $this->flash = "Sweep complete — {$count} batch(es) marked EXPIRED.";
    }

    public function setSegment(string $segment): void
    {
        $this->segment = in_array($segment, ['saleable', 'sample', 'quarantine', 'all'], true) ? $segment : 'saleable';
    }

    public function setStock(string $stock): void
    {
        $this->stock = in_array($stock, ['all', 'healthy', 'low', 'out'], true) ? $stock : 'all';
        $this->belowReorder = $this->stock === 'low';
    }

    public function openHistory(int $productId, ?int $batchId = null): void
    {
        $this->historyProductId = $productId;
        $this->historyBatchId = $batchId ?: null;
    }

    public function closeHistory(): void
    {
        $this->historyProductId = null;
        $this->historyBatchId = null;
    }

    public function exportStock(): StreamedResponse
    {
        $data = $this->stockData();
        $rows = [];
        foreach ($data['groups'] as $group) {
            $product = $group['product'];
            $rows[] = [
                $product?->item_code,
                $product?->name,
                $product?->chemicalGroup?->name,
                $group['saleable'],
                $product?->reorder_level,
                $group['value'],
            ];
            foreach ($group['batches'] as $batch) {
                $rows[] = [
                    $batch->batch_no,
                    $batch->location?->bin_code,
                    $batch->status?->value,
                    (float) $batch->qty_available,
                    (float) $batch->qty_quarantine,
                    $batch->expiry_date?->format('Y-m-d'),
                ];
            }
        }

        $binary = SimpleXlsx::binary(
            ['Code / batch', 'Name / location', 'Group / status', 'Available', 'Reorder / quarantine', 'Value / expiry'],
            $rows,
        );

        return response()->streamDownload(fn () => print ($binary), 'current-stock.xlsx');
    }

    public function exportHistory(): StreamedResponse
    {
        abort_unless($this->historyProductId, 404);
        $history = $this->historyPayload($this->historyProductId, $this->historyBatchId);
        $rows = [];
        foreach ($history['rows'] as $row) {
            $movement = $row['movement'];
            $rows[] = [
                $movement->created_at?->timezone('Asia/Kolkata')->format('Y-m-d H:i'),
                $movement->type?->value,
                $movement->batch?->batch_no,
                $row['in'],
                $row['out'],
                $row['balance'],
                $movement->note,
                $movement->by?->name,
            ];
        }

        $binary = SimpleXlsx::binary(
            ['Date', 'Type', 'Batch', 'In', 'Out', 'Balance', 'Note', 'By'],
            $rows,
        );

        return response()->streamDownload(fn () => print ($binary), 'stock-movements.xlsx');
    }

    public function render()
    {
        $data = $this->stockData();

        return view('livewire.ops.current-stock-page', $data)
            ->layoutData(['workspace' => $this->workspace, 'title' => 'Current Stock']);
    }

    /**
     * @return array<string, mixed>
     */
    private function stockData(): array
    {
        $nearDays = (int) app(Settings::class)->inventory()['near_expiry_days'];
        $today = now()->startOfDay();

        $batches = StockBatch::query()
            ->with(['product.chemicalGroup', 'product.category', 'product.unit', 'location.warehouse', 'packs'])
            ->get();

        $saleable = $batches->filter(fn (StockBatch $b) => $b->status === StockBatchStatus::AVAILABLE);
        $held = $batches->filter(fn (StockBatch $b) => in_array($b->status, [StockBatchStatus::QUARANTINE, StockBatchStatus::HOLD, StockBatchStatus::EXPIRED], true) || (float) $b->qty_quarantine > 0);

        $availableByProduct = $saleable->groupBy('product_id')->map(fn ($rows) => (float) $rows->sum('qty_available'));
        $belowIds = $availableByProduct->filter(function (float $qty, int $productId) use ($batches) {
            $level = (float) ($batches->firstWhere('product_id', $productId)?->product?->reorder_level ?? 0);

            return $level > 0 && $qty < $level;
        })->keys();

        $nearCount = $saleable->filter(function (StockBatch $b) use ($today, $nearDays) {
            if (! $b->expiry_date || (float) $b->qty_available <= 0) {
                return false;
            }
            $days = (int) $today->diffInDays($b->expiry_date->copy()->startOfDay(), false);

            return $days >= 0 && $days <= $nearDays;
        })->count();

        $available = $batches->filter(function (StockBatch $b) use ($today, $nearDays) {
            if ($b->status !== StockBatchStatus::AVAILABLE || (float) $b->qty_available <= 0) {
                return false;
            }
            if ($this->expiring90 && $b->expiry_date) {
                $days = (int) $today->diffInDays($b->expiry_date->copy()->startOfDay(), false);
                if ($days < 0 || $days > $nearDays) {
                    return false;
                }
            }

            return true;
        });

        $productIds = $available->pluck('product_id')->merge(
            Product::query()->where('is_active', true)->pluck('id')
        )->unique()->filter();

        $products = Product::query()
            ->with(['chemicalGroup', 'category', 'unit'])
            ->whereIn('id', $productIds)
            ->get();

        $byProduct = $available->groupBy('product_id');
        $needle = mb_strtolower($this->search);

        $scoped = $products->map(function (Product $product) use ($byProduct) {
            $rows = $byProduct->get($product->id, collect())
                ->sortBy(fn (StockBatch $b) => $b->expiry_date?->timestamp ?? PHP_INT_MAX)
                ->values();
            $saleableQty = (float) $rows->sum('qty_available');

            return [
                'product' => $product,
                'batches' => $rows,
                'saleable' => $saleableQty,
                'value' => (float) $rows->sum(fn (StockBatch $b) => (float) $b->qty_available * (float) $b->unit_cost),
                'status' => $this->stockStatus($saleableQty, (float) ($product->reorder_level ?? 0)),
            ];
        })->filter(function (array $group) use ($needle) {
            $product = $group['product'];
            if ($this->filterGroup !== '' && (string) $product?->chemical_group_id !== $this->filterGroup) {
                return false;
            }
            if ($this->filterCategory !== '' && (string) $product?->category_id !== $this->filterCategory) {
                return false;
            }
            if ($needle === '') {
                return true;
            }
            $hay = mb_strtolower(trim(
                ($product?->name ?? '').' '.($product?->item_code ?? '').' '.
                $group['batches']->pluck('batch_no')->implode(' ')
            ));

            return str_contains($hay, $needle);
        })->values();

        $counts = [
            'all' => $scoped->count(),
            'healthy' => $scoped->where('status', 'healthy')->count(),
            'low' => $scoped->where('status', 'low')->count(),
            'out' => $scoped->where('status', 'out')->count(),
        ];

        $groups = $scoped
            ->when($this->stock !== 'all', fn ($rows) => $rows->where('status', $this->stock))
            ->sortBy(fn (array $g) => $g['product']?->name ?? '')
            ->values();

        $history = null;
        if ($this->historyProductId) {
            $history = $this->historyPayload($this->historyProductId, $this->historyBatchId);
        }

        return [
            'groups' => $groups,
            'counts' => $counts,
            'nearDays' => $nearDays,
            'categories' => Category::orderBy('name')->get(),
            'chemicalGroups' => ChemicalGroup::orderBy('name')->get(),
            'warehouses' => Warehouse::orderBy('name')->get(),
            'kpis' => [
                'value' => (float) $saleable->sum(fn (StockBatch $b) => (float) $b->qty_available * (float) $b->unit_cost),
                'saleable_qty' => (float) $saleable->sum('qty_available'),
                'skus' => $saleable->where('qty_available', '>', 0)->pluck('product_id')->unique()->count(),
                'batches' => $saleable->where('qty_available', '>', 0)->count(),
                'below' => $belowIds->count(),
                'near' => $nearCount,
                'quarantine_qty' => (float) $batches->sum('qty_quarantine'),
                'quarantine_lots' => $held->filter(fn (StockBatch $b) => (float) $b->qty_quarantine > 0 || (float) $b->qty_available > 0)->count(),
                'sample_qty' => (float) $batches->where('status', StockBatchStatus::HOLD)->sum(fn (StockBatch $b) => (float) $b->qty_available + (float) $b->qty_quarantine),
            ],
            'history' => $history,
            'lowStockProductIds' => $belowIds,
        ];
    }

    private function stockStatus(float $qty, float $level): string
    {
        if ($qty <= 0) {
            return 'out';
        }

        if ($level > 0 && $qty < $level) {
            return 'low';
        }

        return 'healthy';
    }

    /**
     * @return array<string, mixed>
     */
    private function historyPayload(int $productId, ?int $batchId): array
    {
        $product = Product::with('unit')->find($productId);
        $query = StockMovement::query()
            ->with(['batch.location', 'by', 'refEntity'])
            ->where('product_id', $productId)
            ->when($batchId, fn ($q) => $q->where('batch_id', $batchId))
            ->when($this->historyType !== '', fn ($q) => $q->where('type', $this->historyType))
            ->when($this->historyFrom !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->historyFrom))
            ->when($this->historyTo !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->historyTo))
            ->orderBy('created_at')
            ->orderBy('id');

        $balance = 0.0;
        $rows = $query->get()->map(function (StockMovement $movement) use (&$balance) {
            $qty = (float) $movement->qty;
            $signed = match ($movement->type) {
                StockMovementType::INWARD => abs($qty),
                StockMovementType::ADJUSTMENT => $qty,
                default => -abs($qty),
            };
            $balance += $signed;

            return [
                'movement' => $movement,
                'in' => $signed > 0 ? $signed : 0,
                'out' => $signed < 0 ? abs($signed) : 0,
                'balance' => $balance,
            ];
        });

        $onHand = (float) StockBatch::query()->where('product_id', $productId)
            ->when($batchId, fn ($q) => $q->whereKey($batchId))
            ->get()
            ->sum(fn (StockBatch $b) => (float) $b->qty_available + (float) $b->qty_quarantine);

        $saleable = (float) StockBatch::query()->where('product_id', $productId)
            ->when($batchId, fn ($q) => $q->whereKey($batchId))
            ->where('status', StockBatchStatus::AVAILABLE)
            ->sum('qty_available');

        return [
            'product' => $product,
            'batch' => $batchId ? StockBatch::find($batchId) : null,
            'rows' => $rows->reverse()->values(),
            'in' => (float) $rows->sum('in'),
            'out' => (float) $rows->sum('out'),
            'on_hand' => $onHand,
            'saleable' => $saleable,
            'batch_count' => StockBatch::query()->where('product_id', $productId)->distinct('batch_no')->count('batch_no'),
            'batches' => StockBatch::query()->where('product_id', $productId)->orderBy('batch_no')->get(['id', 'batch_no']),
        ];
    }
}
