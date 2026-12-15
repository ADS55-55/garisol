<?php

namespace App\Livewire\Inventory;

use App\Enums\StockBatchStatus;
use App\Enums\StockMovementType;
use App\Models\StockBatch;
use App\Models\Warehouse;
use App\Services\AdjustmentService;
use App\Services\StockService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Quarantine & Hold')]
class QuarantinePage extends Component
{
    public string $workspace = 'INVENTORY';

    public string $flash = '';

    #[Url(except: '')]
    public string $warehouse = '';

    public ?int $releaseId = null;

    public string $releaseNote = '';

    public ?int $writeOffId = null;

    public string $writeOffNote = '';

    public ?int $returnId = null;

    public string $returnNote = '';

    public function cancel(): void
    {
        $this->releaseId = null;
        $this->writeOffId = null;
        $this->returnId = null;
    }

    public function mount(): void
    {
        abort_unless(auth()->user()->can('inventory.view'), 403);
    }

    public function startRelease(int $id): void
    {
        $this->releaseId = $id;
        $this->releaseNote = '';
        $this->writeOffId = null;
        $this->returnId = null;
    }

    public function confirmRelease(StockService $stock): void
    {
        abort_unless(auth()->user()->can('inventory.edit') || auth()->user()->can('inventory.approve'), 403);
        $this->validate(['releaseNote' => 'required|string|min:3']);
        $batch = StockBatch::findOrFail($this->releaseId);
        if ($batch->status === StockBatchStatus::EXPIRED || ($batch->expiry_date && $batch->expiry_date->isPast())) {
            $this->flash = 'Expired stock cannot be released.';

            return;
        }
        $stock->releaseFromQuarantine($batch, auth()->user(), $this->releaseNote);
        $this->flash = $batch->batch_no.' released to saleable.';
        $this->releaseId = null;
        $this->releaseNote = '';
    }

    public function startWriteOff(int $id): void
    {
        $this->writeOffId = $id;
        $this->writeOffNote = '';
        $this->releaseId = null;
        $this->returnId = null;
    }

    public function confirmWriteOff(AdjustmentService $adjustments): void
    {
        abort_unless(auth()->user()->can('inventory.create') || auth()->user()->can('approvals.create'), 403);
        $this->validate(['writeOffNote' => 'required|string|min:3']);
        $batch = StockBatch::with('product')->findOrFail($this->writeOffId);
        $approval = $adjustments->requestWriteOff($batch, $this->writeOffNote, auth()->user());
        $this->flash = 'Write-off sent for approval #'.$approval->id.'. Stock stays until it is approved.';
        $this->writeOffId = null;
        $this->writeOffNote = '';
    }

    public function startReturn(int $id): void
    {
        $this->returnId = $id;
        $this->returnNote = '';
        $this->releaseId = null;
        $this->writeOffId = null;
    }

    public function confirmReturn(StockService $stock): void
    {
        abort_unless(auth()->user()->can('inventory.edit'), 403);
        $this->validate(['returnNote' => 'required|string|min:3']);
        $batch = StockBatch::findOrFail($this->returnId);
        $qty = (float) $batch->qty_quarantine;
        if ($qty <= 0 || $batch->status === StockBatchStatus::EXPIRED) {
            $this->flash = 'Return to supplier is only for a rejected lot that is still in quarantine.';

            return;
        }
        $stock->postMovement($batch, StockMovementType::ADJUSTMENT, -$qty, auth()->user(), null, 'Return to supplier: '.$this->returnNote, 'quarantine');
        $this->flash = $batch->batch_no.' returned to supplier.';
        $this->returnId = null;
        $this->returnNote = '';
    }

    public function render()
    {
        $rows = StockBatch::query()
            ->with(['product.unit', 'location.warehouse', 'grn'])
            ->where(function ($q) {
                $q->where('qty_quarantine', '>', 0)
                    ->orWhereIn('status', [StockBatchStatus::QUARANTINE, StockBatchStatus::HOLD, StockBatchStatus::EXPIRED]);
            })
            ->when($this->warehouse !== '', fn ($q) => $q->whereHas('location', fn ($location) => $location->where('warehouse_id', $this->warehouse)))
            ->orderBy('expiry_date')
            ->get()
            ->filter(fn (StockBatch $b) => (float) $b->qty_quarantine > 0 || (float) $b->qty_available > 0)
            ->values();

        $held = fn (StockBatch $batch) => (float) $batch->qty_quarantine > 0 ? (float) $batch->qty_quarantine : (float) $batch->qty_available;

        return view('livewire.inventory.quarantine-page', [
            'rows' => $rows,
            'warehouses' => Warehouse::query()->orderBy('name')->get(),
            'lotCount' => $rows->count(),
            'heldQty' => (float) $rows->sum($held),
            'warehouseCount' => $rows->map(fn (StockBatch $batch) => $batch->location?->warehouse_id)->filter()->unique()->count(),
            'expiredCount' => $rows->filter(fn (StockBatch $batch) => $batch->status === StockBatchStatus::EXPIRED || ($batch->expiry_date && $batch->expiry_date->isPast()))->count(),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Quarantine & Hold']);
    }
}
