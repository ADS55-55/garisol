<?php

namespace App\Livewire\Ops;

use App\Enums\StockBatchStatus;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\Warehouse;
use App\Services\AdjustmentService;
use App\Services\StockService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
#[Title('Current Stock')]
class CurrentStockPage extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public string $workspace = 'OPS';

    #[Url]
    public string $tab = 'stock';

    public string $filterCategory = '';

    public string $filterWarehouse = '';

    #[Url]
    public bool $expiring90 = false;

    #[Url]
    public bool $belowReorder = false;

    public string $writeOffNote = '';

    public ?int $writeOffBatchId = null;

    public string $flash = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('inventory.view'), 403);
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

    public function render()
    {
        $lowStockProductIds = Product::query()
            ->where('reorder_level', '>', 0)
            ->where('is_active', true)
            ->get()
            ->filter(function (Product $product) {
                $available = (float) StockBatch::query()
                    ->where('product_id', $product->id)
                    ->where('status', StockBatchStatus::AVAILABLE)
                    ->sum('qty_available');

                return $available < (float) $product->reorder_level;
            })
            ->pluck('id');

        if ($this->tab === 'quarantine') {
            $batches = StockBatch::query()
                ->with(['product.category', 'location.warehouse'])
                ->whereIn('status', [StockBatchStatus::QUARANTINE, StockBatchStatus::HOLD])
                ->when($this->search, function ($q) {
                    $term = '%'.$this->search.'%';
                    $q->where(fn ($inner) => $inner->where('batch_no', 'like', $term)
                        ->orWhereHas('product', fn ($p) => $p->where('name', 'like', $term)->orWhere('item_code', 'like', $term)));
                })
                ->latest('id')
                ->paginate($this->perPage);
        } else {
            $batches = StockBatch::query()
                ->with(['product.category', 'location.warehouse'])
                ->where('status', '!=', StockBatchStatus::EXPIRED)
                ->when($this->filterCategory !== '', fn ($q) => $q->whereHas('product', fn ($p) => $p->where('category_id', $this->filterCategory)))
                ->when($this->filterWarehouse !== '', fn ($q) => $q->whereHas('location', fn ($l) => $l->where('warehouse_id', $this->filterWarehouse)))
                ->when($this->expiring90, fn ($q) => $q->whereNotNull('expiry_date')->whereDate('expiry_date', '<=', now()->addDays(90)))
                ->when($this->belowReorder, fn ($q) => $q->whereIn('product_id', $lowStockProductIds))
                ->when($this->search, function ($q) {
                    $term = '%'.$this->search.'%';
                    $q->where(fn ($inner) => $inner->where('batch_no', 'like', $term)
                        ->orWhereHas('product', fn ($p) => $p->where('name', 'like', $term)->orWhere('item_code', 'like', $term)));
                })
                ->orderBy($this->sortField === 'qty_available' ? 'qty_available' : 'expiry_date', $this->sortDirection)
                ->paginate($this->perPage);
        }

        return view('livewire.ops.current-stock-page', [
            'batches' => $batches,
            'categories' => Category::orderBy('name')->get(),
            'warehouses' => Warehouse::orderBy('name')->get(),
            'lowStockCount' => $lowStockProductIds->count(),
            'lowStockProductIds' => $lowStockProductIds,
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Current Stock']);
    }
}
