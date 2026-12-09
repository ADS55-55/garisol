<?php

namespace App\Livewire\Inventory;

use App\Enums\StockBatchStatus;
use App\Enums\StockMovementType;
use App\Models\StockBatch;
use App\Services\AdjustmentService;
use App\Services\StockService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Quarantine & Hold')]
class QuarantinePage extends Component
{
    public string $workspace = 'INVENTORY';

    public string $flash = '';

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
            ->orderBy('expiry_date')
            ->get()
            ->filter(fn (StockBatch $b) => (float) $b->qty_quarantine > 0 || (float) $b->qty_available > 0);

        return view('livewire.inventory.quarantine-page', ['rows' => $rows])
            ->layoutData(['workspace' => $this->workspace, 'title' => 'Quarantine & Hold']);
    }
}
