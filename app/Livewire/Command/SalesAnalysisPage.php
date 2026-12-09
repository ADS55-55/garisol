<?php

namespace App\Livewire\Command;

use App\Enums\SalesOrderStatus;
use App\Services\DashboardService;
use App\Services\PerformanceService;
use App\Services\PipelineService;
use App\Support\Navigation;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Sales Analysis')]
class SalesAnalysisPage extends Component
{
    public string $workspace = 'COMMAND';

    public string $period = 'mtd';

    public function mount(): void
    {
        abort_if(Navigation::isPortalUser(auth()->user()), 403);
    }

    public function render(DashboardService $dashboard, PerformanceService $performance, PipelineService $pipeline)
    {
        $figures = $dashboard->figures($this->period);
        $from = $figures['from'];
        $to = $figures['to'];
        $open = [SalesOrderStatus::DRAFT->value, SalesOrderStatus::CANCELLED->value];

        $base = DB::table('sales_order_lines as sol')
            ->join('sales_orders as so', 'so.id', '=', 'sol.so_id')
            ->whereNull('sol.deleted_at')
            ->whereNull('so.deleted_at')
            ->whereNotIn('so.status', $open)
            ->whereBetween('so.order_date', [$from, $to]);

        $categories = (clone $base)
            ->join('products as p', 'p.id', '=', 'sol.product_id')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->groupBy('c.name')
            ->orderByDesc(DB::raw('SUM(sol.line_total)'))
            ->limit(6)
            ->get([
                'c.name',
                DB::raw('ROUND(SUM(sol.line_total), 2) as value'),
            ]);

        $products = (clone $base)
            ->join('products as p', 'p.id', '=', 'sol.product_id')
            ->groupBy('p.id', 'p.name')
            ->orderByDesc(DB::raw('SUM(sol.line_total)'))
            ->limit(6)
            ->get([
                'p.name',
                DB::raw('ROUND(SUM(sol.line_total), 2) as value'),
            ]);

        $territories = DB::table('sales_orders as so')
            ->leftJoin('users as u', 'u.id', '=', 'so.owner_id')
            ->whereNull('so.deleted_at')
            ->whereNotIn('so.status', $open)
            ->whereBetween('so.order_date', [$from, $to])
            ->groupBy('u.territory')
            ->orderByDesc(DB::raw('SUM(so.grand_total)'))
            ->limit(6)
            ->get([
                'u.territory as name',
                DB::raw('ROUND(SUM(so.grand_total), 2) as value'),
            ]);

        $team = collect($performance->leaderboard(now(), includeAgents: true))
            ->sortByDesc('booked_actual')
            ->take(6)
            ->values();

        return view('livewire.command.sales-analysis-page', [
            'figures' => $figures,
            'trend' => $dashboard->monthlyTrend(),
            'categories' => $categories,
            'products' => $products,
            'customers' => $dashboard->topCustomers(6, $from, $to),
            'team' => $team,
            'territories' => $territories,
            'funnel' => $pipeline->columns(auth()->user()),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Sales Analysis']);
    }
}
