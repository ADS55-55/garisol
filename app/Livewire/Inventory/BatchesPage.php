<?php

namespace App\Livewire\Inventory;

use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\Settings;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Batches & Barcodes')]
class BatchesPage extends Component
{
    public string $workspace = 'INVENTORY';

    #[Url]
    public string $query = '';

    #[Url(except: '')]
    public string $warehouse = '';

    #[Url(except: null)]
    public ?int $selected = null;

    public int $labelCopies = 1;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('inventory.view'), 403);
        if ($batch = request('batch')) {
            $this->query = (string) $batch;
        }
    }

    public function render()
    {
        $nearDays = (int) app(Settings::class)->inventory()['near_expiry_days'];
        $term = trim($this->query);
        $batches = StockBatch::query()
            ->with(['product.unit', 'location.warehouse', 'grn.supplier', 'packs'])
            ->when($this->warehouse !== '', fn ($q) => $q->whereHas('location', fn ($location) => $location->where('warehouse_id', $this->warehouse)))
            ->when($term !== '', fn ($q) => $q->where('batch_no', 'like', '%'.$term.'%'))
            ->orderByDesc('id')
            ->limit(80)
            ->get();

        $primary = $this->selected ? $batches->firstWhere('id', $this->selected) : null;
        $trace = $primary
            ? StockMovement::query()
                ->with(['by', 'refEntity', 'batch.location'])
                ->where('batch_id', $primary->id)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get()
            : collect();
        $copies = max(1, min(40, $this->labelCopies));
        $available = (float) $batches->sum('qty_available');
        $quarantine = (float) $batches->sum('qty_quarantine');
        $near = $batches->filter(function (StockBatch $batch) use ($nearDays) {
            if (! $batch->expiry_date) {
                return false;
            }
            $days = (int) now()->startOfDay()->diffInDays($batch->expiry_date->copy()->startOfDay(), false);

            return $days >= 0 && $days <= $nearDays;
        })->count();

        return view('livewire.inventory.batches-page', [
            'batches' => $batches,
            'primary' => $primary,
            'trace' => $trace,
            'nearDays' => $nearDays,
            'copies' => $copies,
            'barcode' => $primary ? $this->barcodeSvg($primary->batch_no) : '',
            'warehouses' => Warehouse::query()->orderBy('name')->get(),
            'availableQty' => $available,
            'quarantineQty' => $quarantine,
            'nearCount' => $near,
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Batches & Barcodes']);
    }

    private function barcodeSvg(string $value): string
    {
        $generator = new \Picqer\Barcode\BarcodeGeneratorSVG;
        $svg = $generator->getBarcode($value, $generator::TYPE_CODE_128, 2, 56);

        return str_replace('<svg', '<svg role="img" aria-label="Code 128 '.$value.'"', $svg);
    }
}
