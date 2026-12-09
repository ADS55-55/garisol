<?php

namespace App\Livewire\Inventory;

use App\Enums\StockBatchStatus;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Sample;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\StockVariance;
use App\Services\Settings;
use App\Services\StockService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Alerts')]
class AlertsPage extends Component
{
    public string $workspace = 'INVENTORY';

    public string $flash = '';

    public string $focus = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('inventory.view'), 403);
    }

    public function sweep(StockService $stock): void
    {
        abort_unless(auth()->user()->can('inventory.approve') || auth()->user()->hasRole('ADMIN'), 403);
        $count = $stock->sweepExpired();
        $this->flash = "Expiry check marked {$count} batch(es) expired. Dispatch will not pick them.";
    }

    public function render()
    {
        $rules = app(Settings::class)->inventory();
        $nearDays = (int) $rules['near_expiry_days'];
        $slowDays = (int) $rules['slow_moving_days'];
        $sampleDays = (int) $rules['sample_no_trial_days'];
        $today = now()->startOfDay();

        $batches = StockBatch::query()->with(['product', 'location'])->get();
        $available = $batches->where('status', StockBatchStatus::AVAILABLE)->groupBy('product_id');

        $below = [];
        foreach ($available as $productId => $rows) {
            $product = $rows->first()->product;
            $qty = (float) $rows->sum('qty_available');
            $level = (float) ($product?->reorder_level ?? 0);
            if ($level > 0 && $qty < $level) {
                $below[] = [
                    'tone' => 'danger',
                    'type' => 'Below reorder',
                    'detail' => ($product?->name ?? 'Product').' — '.$this->qty($qty).' vs reorder '.$this->qty($level),
                    'href' => route('inv.stock', ['belowReorder' => 1]),
                ];
            }
        }

        $near = [];
        $expired = [];
        foreach ($batches as $batch) {
            if (! $batch->expiry_date) {
                continue;
            }
            $days = (int) $today->diffInDays($batch->expiry_date->copy()->startOfDay(), false);
            $qty = (float) $batch->qty_available + (float) $batch->qty_quarantine;
            if ($qty <= 0) {
                continue;
            }
            if ($days < 0 || $batch->status === StockBatchStatus::EXPIRED) {
                $expired[] = [
                    'tone' => 'danger',
                    'type' => 'Expired',
                    'detail' => $batch->batch_no.' '.$batch->product?->name.' — expired '.$batch->expiry_date->format('d M Y').', '.$this->qty($qty),
                    'href' => route('inv.quarantine'),
                ];
            } elseif ($days <= $nearDays) {
                $near[] = [
                    'tone' => 'warn',
                    'type' => 'Near expiry',
                    'detail' => $batch->batch_no.' '.$batch->product?->name.' — expires '.$batch->expiry_date->format('d M Y').' ('.$days.' days)',
                    'href' => route('inv.stock', ['expiring90' => 1]),
                ];
            }
        }

        $held = $batches->filter(fn (StockBatch $b) => (float) $b->qty_quarantine > 0 || in_array($b->status, [StockBatchStatus::QUARANTINE, StockBatchStatus::HOLD], true))
            ->filter(fn (StockBatch $b) => (float) $b->qty_available + (float) $b->qty_quarantine > 0);

        $cutoff = now()->subDays($slowDays);
        $moved = StockMovement::query()
            ->whereIn('type', [StockMovementType::DISPATCH, StockMovementType::SAMPLE_ISSUE, StockMovementType::INTERNAL_ISSUE])
            ->where('created_at', '>=', $cutoff)
            ->pluck('product_id')
            ->unique();
        $slow = Product::query()
            ->where('is_active', true)
            ->whereIn('id', $available->keys())
            ->whereNotIn('id', $moved)
            ->orderBy('name')
            ->limit(20)
            ->get();

        $waitingSamples = Sample::query()
            ->where('status', 'received')
            ->where('created_at', '<=', now()->subDays($sampleDays))
            ->latest()
            ->limit(20)
            ->get();

        $pendingVariances = StockVariance::query()->where('status', 'PENDING_APPROVAL')->count();

        $cards = [
            ['key' => 'below', 'label' => 'Below reorder level', 'hint' => 'Reorder now', 'count' => count($below), 'tone' => 'danger'],
            ['key' => 'near', 'label' => 'Nearing expiry', 'hint' => 'Within '.$nearDays.' days', 'count' => count($near), 'tone' => 'warn'],
            ['key' => 'expired', 'label' => 'Expired — needs action', 'hint' => 'Marked so dispatch skips them', 'count' => count($expired), 'tone' => 'danger'],
            ['key' => 'held', 'label' => 'Quarantine pending', 'hint' => 'Awaiting a decision', 'count' => $held->count(), 'tone' => 'info'],
            ['key' => 'slow', 'label' => 'Slow-moving / obsolete', 'hint' => 'No outward in '.$slowDays.' days', 'count' => $slow->count(), 'tone' => ''],
            ['key' => 'samples', 'label' => 'Sample, no trial yet', 'hint' => 'Over '.$sampleDays.' days', 'count' => $waitingSamples->count(), 'tone' => 'warn'],
            ['key' => 'variance', 'label' => 'Count variance', 'hint' => 'Waiting on approval', 'count' => $pendingVariances, 'tone' => $pendingVariances ? 'warn' : ''],
        ];

        $list = collect($below)->merge($near)->merge($expired);
        foreach ($waitingSamples as $sample) {
            $list->push([
                'tone' => 'warn',
                'type' => 'Sample, no trial',
                'detail' => $sample->sample_no.' '.$sample->product_name.' for '.($sample->customer_name ?: '—').' — received '.$sample->created_at?->diffForHumans(),
                'href' => route('inv.samples'),
            ]);
        }
        if ($pendingVariances > 0) {
            $list->push([
                'tone' => 'warn',
                'type' => 'Count variance',
                'detail' => $pendingVariances.' variance line(s) waiting on approval',
                'href' => route('inv.adjustments'),
            ]);
        }
        foreach ($slow as $product) {
            $list->push([
                'tone' => '',
                'type' => 'Slow-moving',
                'detail' => $product->item_code.' '.$product->name.' — no outward in '.$slowDays.' days',
                'href' => route('inv.stock'),
            ]);
        }

        return view('livewire.inventory.alerts-page', [
            'cards' => $cards,
            'list' => $list,
            'nearDays' => $nearDays,
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Alerts']);
    }

    private function qty(float $n): string
    {
        $text = number_format($n, 3, '.', '');

        return rtrim(rtrim($text, '0'), '.');
    }
}
