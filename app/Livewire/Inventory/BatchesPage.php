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
                ->with(['product.unit', 'location.warehouse', 'grn.supplier'])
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
        $x = 6;
        $bars = '';
        $state = 0;
        foreach (str_split($value) as $char) {
            $state = ($state * 31 + ord($char)) & 0x7FFFFFFF;
        }
        while ($x < 294) {
            $state = ($state * 1103515245 + 12345) & 0x7FFFFFFF;
            $width = 1 + ($state % 3);
            if ((($state >> 2) & 1) === 1) {
                $bars .= '<rect x="'.$x.'" y="0" width="'.$width.'" height="56" fill="#111"/>';
            }
            $x += $width + 1;
        }

        return '<svg viewBox="0 0 300 56" width="100%" height="56" role="img" aria-label="Barcode '.$value.'">'.$bars.'</svg>';
    }
}
