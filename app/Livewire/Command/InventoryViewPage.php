<?php

namespace App\Livewire\Command;

use App\Services\DashboardService;
use App\Support\Navigation;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Inventory View')]
class InventoryViewPage extends Component
{
    public string $workspace = 'COMMAND';

    public function mount(): void
    {
        abort_if(Navigation::isPortalUser(auth()->user()), 403);
    }

    public function render(DashboardService $dashboard)
    {
        return view('livewire.command.inventory-view-page', [
            'stock' => $dashboard->stockGlance(),
            'flow' => $this->flow(),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Inventory View']);
    }

    private function flow(): array
    {
        $from = now()->startOfMonth()->toDateString();
        $inward = (float) \Illuminate\Support\Facades\DB::table('stock_movements')->where('type', 'INWARD')->whereDate('created_at', '>=', $from)->sum('qty');
        $outward = (float) \Illuminate\Support\Facades\DB::table('stock_movements')->whereIn('type', ['DISPATCH', 'OUTWARD'])->whereDate('created_at', '>=', $from)->sum('qty');
        $movers = \Illuminate\Support\Facades\DB::table('dispatch_lines')
            ->join('stock_batches', 'stock_batches.id', '=', 'dispatch_lines.batch_id')
            ->join('products', 'products.id', '=', 'stock_batches.product_id')
            ->whereNull('dispatch_lines.deleted_at')
            ->groupBy('products.name')
            ->orderByDesc(\Illuminate\Support\Facades\DB::raw('SUM(dispatch_lines.qty)'))
            ->limit(5)
            ->get(['products.name', \Illuminate\Support\Facades\DB::raw('SUM(dispatch_lines.qty) as qty')]);
        $slow = \App\Models\Product::query()->where('is_active', true)->whereDoesntHave('stockBatches', fn ($q) => $q->where('updated_at', '>=', now()->subDays(60)))->limit(5)->pluck('name');

        return [
            'inward' => $inward,
            'outward' => $outward,
            'fast' => $movers,
            'slow' => $slow,
            'samples' => \App\Models\Sample::query()->whereNull('closed_at')->count(),
            'variance' => (float) \Illuminate\Support\Facades\DB::table('stock_movements')->where('type', 'ADJUSTMENT')->sum('qty'),
        ];
    }
}
