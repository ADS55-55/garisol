<?php

namespace App\Livewire\Ops;

use App\Enums\StockBatchStatus;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\StockMovement;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Stock detail')]
class StockDetailPage extends Component
{
    public string $workspace = 'INVENTORY';

    public Product $product;

    #[Url]
    public ?int $batch = null;

    #[Url(except: 'all')]
    public string $move = 'all';

    #[Url(except: 'all')]
    public string $status = 'all';

    #[Url(except: '')]
    public string $pack = '';

    #[Url(as: 'lot', except: '')]
    public string $lot = '';

    public bool $showThreshold = false;

    public string $threshold = '0';

    public string $flash = '';

    public function mount(Product $product): void
    {
        abort_unless(auth()->user()->can('inventory.view'), 403);
        $this->product = $product->load(['category', 'chemicalGroup', 'unit']);
        $this->threshold = rtrim(rtrim(number_format((float) $product->reorder_level, 3, '.', ''), '0'), '.') ?: '0';
        if (! in_array($this->move, ['all', 'in', 'out'], true)) {
            $this->move = 'all';
        }
        $this->status = 'AVAILABLE';
    }

    public function togglePack(string $label): void
    {
        $this->pack = $this->pack === $label ? '' : $label;
    }

    public function saveThreshold(): void
    {
        abort_unless(auth()->user()->can('inventory.edit') || auth()->user()->can('masters.edit'), 403);
        $this->validate([
            'threshold' => ['required', 'numeric', 'min:0'],
        ], [
            'threshold.required' => 'Enter the minimum quantity.',
            'threshold.min' => 'The minimum cannot be negative.',
        ]);

        $this->product->update(['reorder_level' => $this->threshold]);
        $this->showThreshold = false;
        $this->flash = 'Reorder level saved.';
    }

    public function render()
    {
        $batches = StockBatch::query()
            ->with(['location.warehouse', 'grn', 'packs'])
            ->where('product_id', $this->product->id)
            ->where('status', StockBatchStatus::AVAILABLE)
            ->where('qty_available', '>', 0)
            ->orderBy('expiry_date')
            ->get();

        $movements = StockMovement::query()
            ->with(['batch.location', 'by', 'refEntity'])
            ->where('product_id', $this->product->id)
            ->whereHas('batch', fn ($q) => $q->where('status', StockBatchStatus::AVAILABLE))
            ->when($this->batch, fn ($q) => $q->where('batch_id', $this->batch))
            ->when($this->move === 'in', fn ($q) => $q->where('type', StockMovementType::INWARD))
            ->when($this->move === 'out', fn ($q) => $q->where('type', '!=', StockMovementType::INWARD))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(80)
            ->get();

        $saleable = (float) $batches->where('status', StockBatchStatus::AVAILABLE)->sum('qty_available');
        $level = (float) $this->product->reorder_level;
        $unit = $this->product->unit?->code ?: ($this->product->uom ?: 'kg');

        $scoped = $batches->filter(function (StockBatch $batch) {
            if ($this->lot !== '' && ! str_contains(mb_strtolower($batch->batch_no), mb_strtolower($this->lot))) {
                return false;
            }

            return true;
        })->values();

        $visible = $scoped->filter(function (StockBatch $batch) {
            if ($this->pack === '') {
                return true;
            }

            return $batch->packs->contains(fn ($row) => $row->pack_label === $this->pack)
                || ($this->pack === 'Unpacked' && $batch->packs->isEmpty());
        })->values();

        $packGroups = [];
        foreach ($scoped as $batch) {
            $held = (float) $batch->qty_available;
            if ($held <= 0) {
                continue;
            }
            if ($batch->packs->isEmpty()) {
                $packGroups['Unpacked']['label'] = 'Unpacked';
                $packGroups['Unpacked']['count'] = ($packGroups['Unpacked']['count'] ?? 0) + 1;
                $packGroups['Unpacked']['qty'] = ($packGroups['Unpacked']['qty'] ?? 0) + $held;
                continue;
            }
            $recorded = (float) $batch->packs->sum(fn ($row) => (float) $row->pack_qty * (float) $row->count);
            $scale = $recorded > 0 ? $held / $recorded : 1;
            foreach ($batch->packs as $row) {
                $label = $row->pack_label ?: 'Pack';
                $count = (float) $row->count * $scale;
                $qty = (float) $row->pack_qty * $count;
                $packGroups[$label]['label'] = $label;
                $packGroups[$label]['count'] = ($packGroups[$label]['count'] ?? 0) + $count;
                $packGroups[$label]['qty'] = ($packGroups[$label]['qty'] ?? 0) + $qty;
            }
        }

        return view('livewire.ops.stock-detail-page', [
            'batches' => $batches,
            'visibleBatches' => $visible,
            'packGroups' => array_values($packGroups),
            'movements' => $movements,
            'saleable' => $saleable,
            'unit' => $unit,
            'value' => (float) $batches->where('status', StockBatchStatus::AVAILABLE)->sum(fn (StockBatch $b) => (float) $b->qty_available * (float) $b->unit_cost),
            'low' => $level > 0 && $saleable < $level,
        ])->layoutData(['workspace' => $this->workspace, 'title' => $this->product->item_code]);
    }
}
