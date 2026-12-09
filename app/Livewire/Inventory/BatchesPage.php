<?php

namespace App\Livewire\Inventory;

use App\Models\StockBatch;
use App\Models\StockMovement;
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
        $batches = collect();
        $trace = collect();

        if ($term !== '') {
            $batches = StockBatch::query()
                ->with(['product.unit', 'location.warehouse', 'grn.supplier', 'packs'])
                ->where(function ($q) use ($term) {
                    $q->where('batch_no', $term)
                        ->orWhere('batch_no', 'like', '%'.$term.'%');
                })
                ->orderBy('batch_no')
                ->limit(12)
                ->get();

            if ($batches->isNotEmpty()) {
                $exact = $batches->firstWhere('batch_no', $term);
                $focus = $exact ? $batches->where('batch_no', $exact->batch_no)->values() : $batches->take(1);
                $trace = StockMovement::query()
                    ->with(['by', 'refEntity', 'batch.location'])
                    ->whereIn('batch_id', $focus->pluck('id'))
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->get();
                $batches = $focus;
            }
        }

        $primary = $batches->first();
        $copies = max(1, min(40, $this->labelCopies));

        return view('livewire.inventory.batches-page', [
            'batches' => $batches,
            'primary' => $primary,
            'trace' => $trace,
            'nearDays' => $nearDays,
            'copies' => $copies,
            'barcode' => $primary ? $this->barcodeSvg($primary->batch_no) : '',
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Batches & Barcodes']);
    }

    private function barcodeSvg(string $value): string
    {
        $generator = new \Picqer\Barcode\BarcodeGeneratorSVG;
        $svg = $generator->getBarcode($value, $generator::TYPE_CODE_128, 2, 56);

        return str_replace('<svg', '<svg role="img" aria-label="Code 128 '.$value.'"', $svg);
    }
}
