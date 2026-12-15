<?php

namespace App\Livewire\Command;

use App\Enums\UserType;
use App\Services\DashboardService;
use App\Services\PerformanceService;
use App\Services\ReceivablesService;
use App\Support\Navigation;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Overview')]
class OverviewPage extends Component
{
    public string $workspace = 'COMMAND';

    public function mount(): void
    {
        abort_if(Navigation::isPortalUser(auth()->user()), 403);
        abort_unless(
            in_array(auth()->user()?->user_type, [UserType::ADMIN, UserType::SALES_HEAD, UserType::ACCOUNTS], true)
            || auth()->user()?->can('targets.view')
            || auth()->user()?->can('approvals.approve'),
            403
        );
    }

    public string $period = 'mtd';

    public function render(DashboardService $dashboard)
    {
        $figures = $dashboard->figures($this->period);
        $ageing = $dashboard->receivablesAgeing();
        $stock = $dashboard->stockGlance();
        $team = collect(app(PerformanceService::class)->leaderboard(now(), includeAgents: true))
            ->sortByDesc('booked_actual')
            ->take(5)
            ->values();
        $billed = (float) $figures['billed'];
        $sales = $this->salesSlices($figures['from'], $figures['to']);
        $receivables = app(ReceivablesService::class);

        return view('livewire.command.overview-page', [
            'figures' => $figures,
            'trend' => $dashboard->monthlyTrend(),
            'ageing' => $ageing,
            'ageingTotal' => array_sum($ageing['values']),
            'stock' => $stock,
            'team' => $team->values()->map(fn (array $person, int $i) => [
                'name' => $person['name'],
                'booked' => (float) $person['booked_actual'],
                'collected' => (float) $person['collected_actual'],
                'booked_pct' => (float) $person['booked_pct'],
                'collected_pct' => (float) $person['collected_pct'],
                'visits' => (int) $person['visits_logged'],
                'new_customers' => (int) $person['new_customers'],
                'conversion' => (float) $person['conversion_rate'],
                'rank' => $i + 1,
            ])->values(),
            'sales' => collect($sales)->map(fn ($rows) => collect($rows)->map(fn ($row) => [
                'name' => $row->name,
                'value' => (float) $row->value,
            ])->values())->all(),
            'ageCustomers' => $this->ageRows($receivables->ageing('customer')),
            'agePeople' => $this->ageRows($receivables->ageing('salesperson')),
            'flow' => $this->stockFlow(),
            'efficiency' => $billed > 0 ? round(((float) $figures['collected'] / $billed) * 100, 1) : 0,
            'pdc' => (int) DB::table('payment_receipts')
                ->whereNull('deleted_at')
                ->whereNotNull('cheque_date')
                ->whereDate('cheque_date', '>=', now()->toDateString())
                ->whereDate('cheque_date', '<=', now()->addDays(30)->toDateString())
                ->count(),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Overview',
        ]);
    }

    /**
     * @return array{categories: \Illuminate\Support\Collection, customers: \Illuminate\Support\Collection, people: \Illuminate\Support\Collection, territories: \Illuminate\Support\Collection}
     */
    private function salesSlices(string $from, string $to): array
    {
        $open = ['DRAFT', 'CANCELLED'];
        $base = DB::table('sales_orders as so')
            ->whereNull('so.deleted_at')
            ->whereNotIn('so.status', $open)
            ->whereBetween('so.order_date', [$from, $to]);

        return [
            'categories' => DB::table('sales_order_lines as sol')
                ->join('sales_orders as so', 'so.id', '=', 'sol.so_id')
                ->join('products as p', 'p.id', '=', 'sol.product_id')
                ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
                ->whereNull('sol.deleted_at')
                ->whereNull('so.deleted_at')
                ->whereNotIn('so.status', $open)
                ->whereBetween('so.order_date', [$from, $to])
                ->groupBy('c.name')
                ->orderByDesc(DB::raw('SUM(sol.line_total)'))
                ->limit(5)
                ->get([DB::raw("COALESCE(c.name, 'Uncategorised') as name"), DB::raw('ROUND(SUM(sol.line_total), 2) as value')]),
            'customers' => (clone $base)
                ->join('customers as cu', 'cu.id', '=', 'so.customer_id')
                ->groupBy('cu.name')
                ->orderByDesc(DB::raw('SUM(so.grand_total)'))
                ->limit(5)
                ->get(['cu.name', DB::raw('ROUND(SUM(so.grand_total), 2) as value')]),
            'people' => (clone $base)
                ->leftJoin('users as u', 'u.id', '=', 'so.owner_id')
                ->groupBy('u.name')
                ->orderByDesc(DB::raw('SUM(so.grand_total)'))
                ->limit(5)
                ->get([DB::raw("COALESCE(u.name, 'Unassigned') as name"), DB::raw('ROUND(SUM(so.grand_total), 2) as value')]),
            'territories' => (clone $base)
                ->leftJoin('users as u', 'u.id', '=', 'so.owner_id')
                ->groupBy('u.territory')
                ->orderByDesc(DB::raw('SUM(so.grand_total)'))
                ->limit(5)
                ->get([DB::raw("COALESCE(NULLIF(u.territory, ''), 'No territory') as name"), DB::raw('ROUND(SUM(so.grand_total), 2) as value')]),
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function ageRows($rows): array
    {
        return $rows->take(8)->map(fn (array $row) => [
            'name' => $row['label'],
            'b0_15' => (float) $row['b0_15'],
            'b16_30' => (float) $row['b16_30'],
            'b31_60' => (float) $row['b31_60'],
            'b60' => (float) $row['b60'],
        ])->values()->all();
    }

    /**
     * @return array{inward: float, outward: float, variance: float}
     */
    private function stockFlow(): array
    {
        $from = now()->startOfMonth()->toDateString();

        return [
            'inward' => (float) DB::table('stock_movements')->where('type', 'INWARD')->whereDate('created_at', '>=', $from)->sum('qty'),
            'outward' => (float) DB::table('stock_movements')->whereIn('type', ['DISPATCH', 'SAMPLE_ISSUE', 'INTERNAL_ISSUE', 'WRITEOFF'])->whereDate('created_at', '>=', $from)->sum('qty'),
            'variance' => (float) DB::table('stock_movements')->where('type', 'ADJUSTMENT')->whereDate('created_at', '>=', $from)->sum('qty'),
        ];
    }
}
