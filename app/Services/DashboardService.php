<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\CustomerStatus;
use App\Enums\InvoiceStatus;
use App\Enums\NoteStatus;
use App\Enums\NoteType;
use App\Enums\PaymentReceiptStatus;
use App\Enums\SalesOrderStatus;
use App\Enums\StockBatchStatus;
use App\Models\Customer;
use App\Models\StockBatch;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    private const TTL = 60;

    /**
     * Six KPI cards with MoM delta + 90-day sparkline + deep-link.
     *
     * @return list<array<string, mixed>>
     */
    public function kpiCards(): array
    {
        return Cache::remember($this->key('kpi_cards'), self::TTL, function () {
            $now = now();
            $mtdStart = $now->copy()->startOfMonth()->toDateString();
            $mtdEnd = $now->copy()->endOfMonth()->toDateString();
            $prevStart = $now->copy()->subMonthNoOverflow()->startOfMonth()->toDateString();
            $prevEnd = $now->copy()->subMonthNoOverflow()->endOfMonth()->toDateString();
            $sparkFrom = $now->copy()->subDays(89)->toDateString();

            $booked = $this->sumBooked($mtdStart, $mtdEnd);
            $bookedPrev = $this->sumBooked($prevStart, $prevEnd);
            $billed = $this->sumBilled($mtdStart, $mtdEnd);
            $billedPrev = $this->sumBilled($prevStart, $prevEnd);
            $collected = $this->sumCollected($mtdStart, $mtdEnd);
            $collectedPrev = $this->sumCollected($prevStart, $prevEnd);
            $outstanding = $this->outstandingTotal();
            $outstandingPrev = $this->outstandingTotalAsOf($prevEnd);
            $pending = $this->pendingApprovalsCount();
            $pendingPrev = $this->pendingApprovalsCountAsOf($prevEnd);
            $target = $this->targetAchievement($now->month, $now->year);
            $targetPrev = $this->targetAchievement(
                (int) $now->copy()->subMonthNoOverflow()->month,
                (int) $now->copy()->subMonthNoOverflow()->year
            );

            $bookedSpark = $this->dailySeries('booked', $sparkFrom, $now->toDateString());
            $billedSpark = $this->dailySeries('billed', $sparkFrom, $now->toDateString());
            $collectedSpark = $this->dailySeries('collected', $sparkFrom, $now->toDateString());

            return [
                $this->kpi('booked', 'Booked MTD', $booked, $bookedPrev, $bookedSpark, route('ops.orders'), 'money'),
                $this->kpi('billed', 'Billed MTD', $billed, $billedPrev, $billedSpark, route('ops.invoices'), 'money'),
                $this->kpi('collected', 'Collected MTD', $collected, $collectedPrev, $collectedSpark, route('accounts.receipts'), 'money', glow: true),
                $this->kpi('outstanding', 'Outstanding', $outstanding, $outstandingPrev, $this->dailyOutstandingSpark($sparkFrom, $now->toDateString()), route('accounts.receivables'), 'money'),
                $this->kpi('approvals', 'Pending Approvals', (float) $pending, (float) $pendingPrev, $this->dailyApprovalsSpark($sparkFrom, $now->toDateString()), route('command.approvals'), 'count'),
                $this->kpi('target', 'Target Achievement', $target, $targetPrev, $this->dailyTargetSpark($sparkFrom, $now->toDateString()), route('command.performance'), 'pct'),
            ];
        });
    }

    /**
     * Hero: Booked vs Billed vs Collected daily, last 90 days.
     *
     * @return array{labels:list<string>,booked:list<float>,billed:list<float>,collected:list<float>}
     */
    public function heroTrend(): array
    {
        return Cache::remember($this->key('hero_trend'), self::TTL, function () {
            $from = now()->subDays(89)->toDateString();
            $to = now()->toDateString();
            $booked = $this->dailySeries('booked', $from, $to);
            $billed = $this->dailySeries('billed', $from, $to);
            $collected = $this->dailySeries('collected', $from, $to);

            return [
                'labels' => $booked['labels'],
                'booked' => $booked['values'],
                'billed' => $billed['values'],
                'collected' => $collected['values'],
            ];
        });
    }

    /**
     * Receivables ageing stacked totals (company-wide).
     *
     * @return array{labels:list<string>,values:list<float>}
     */
    public function receivablesAgeing(): array
    {
        return Cache::remember($this->key('receivables_ageing'), self::TTL, function () {
            $rows = app(ReceivablesService::class)->ageing('customer');
            $buckets = [
                '0–15' => 0.0,
                '16–30' => 0.0,
                '31–60' => 0.0,
                '60+' => 0.0,
            ];

            foreach ($rows as $row) {
                $buckets['0–15'] += (float) $row['b0_15'];
                $buckets['16–30'] += (float) $row['b16_30'];
                $buckets['31–60'] += (float) $row['b31_60'];
                $buckets['60+'] += (float) $row['b60'];
            }

            return [
                'labels' => array_keys($buckets),
                'values' => array_map(fn ($v) => round($v, 2), array_values($buckets)),
            ];
        });
    }

    /**
     * Action inbox rows with deep-links.
     *
     * @return list<array{type:string,label:string,detail:string,tone:string,url:string}>
     */
    public function actionInbox(int $limit = 20): array
    {
        return Cache::remember($this->key('action_inbox_'.$limit), self::TTL, function () use ($limit) {
            $items = collect();

            // Overdue follow-ups
            $followUps = DB::table('visits')
                ->leftJoin('customers', 'customers.id', '=', 'visits.customer_id')
                ->leftJoin('leads', 'leads.id', '=', 'visits.lead_id')
                ->whereNull('visits.deleted_at')
                ->whereNotNull('visits.next_action_date')
                ->whereDate('visits.next_action_date', '<', now()->toDateString())
                ->orderBy('visits.next_action_date')
                ->limit(8)
                ->get([
                    'visits.id',
                    'visits.next_action_date',
                    'visits.next_action',
                    'customers.name as customer_name',
                    'leads.company_name as lead_name',
                ]);

            foreach ($followUps as $v) {
                $who = $v->customer_name ?: ($v->lead_name ?: 'Follow-up');
                $items->push([
                    'type' => 'follow_up',
                    'label' => 'Overdue follow-up · '.$who,
                    'detail' => ($v->next_action ?: 'Follow up').' · due '.$v->next_action_date,
                    'tone' => 'danger',
                    'url' => route('crm.followups'),
                    'permission' => 'visits.view',
                    'sort' => Carbon::parse($v->next_action_date)->timestamp,
                ]);
            }

            // Overdue invoices
            foreach (app(InvoiceService::class)->overdueActionInbox(8) as $inv) {
                $items->push([
                    'type' => 'invoice',
                    'label' => 'Overdue invoice · '.$inv['invoice_number'],
                    'detail' => $inv['customer'].' · '.$inv['days_overdue'].'d · '.format_inr($inv['balance']),
                    'tone' => 'danger',
                    'url' => route('ops.invoices.show', $inv['invoice_id']),
                    'permission' => 'invoices.view',
                    'sort' => now()->timestamp - $inv['days_overdue'],
                ]);
            }

            // Approvals past escalation
            $hours = app(\App\Services\Settings::class)->approval()['escalation_hours'];
            $cutoff = now()->subHours($hours);
            $escalated = DB::table('approval_requests')
                ->whereNull('deleted_at')
                ->whereIn('status', [ApprovalStatus::PENDING_L1->value, ApprovalStatus::PENDING_L2->value])
                ->where('created_at', '<=', $cutoff)
                ->orderBy('created_at')
                ->limit(8)
                ->get(['id', 'type', 'status', 'created_at']);

            foreach ($escalated as $a) {
                $ageH = (int) Carbon::parse($a->created_at)->diffInHours(now());
                $items->push([
                    'type' => 'approval',
                    'label' => 'Approval escalated · '.$a->type,
                    'detail' => $a->status.' · '.$ageH.'h waiting',
                    'tone' => 'warn',
                    'url' => route('command.approvals'),
                    'permission' => 'approvals.view',
                    'sort' => Carbon::parse($a->created_at)->timestamp,
                ]);
            }

            $expiryDays = app(\App\Services\Settings::class)->inventory()['near_expiry_days'];
            $expiring = DB::table('stock_batches')
                ->join('products', 'products.id', '=', 'stock_batches.product_id')
                ->whereNull('stock_batches.deleted_at')
                ->where('stock_batches.qty_available', '>', 0)
                ->where('stock_batches.status', StockBatchStatus::AVAILABLE->value)
                ->whereNotNull('stock_batches.expiry_date')
                ->whereBetween('stock_batches.expiry_date', [now()->toDateString(), now()->addDays($expiryDays)->toDateString()])
                ->orderBy('stock_batches.expiry_date')
                ->limit(8)
                ->get([
                    'stock_batches.id',
                    'stock_batches.batch_no',
                    'stock_batches.expiry_date',
                    'stock_batches.qty_available',
                    'products.item_code',
                    'products.name as product_name',
                ]);

            foreach ($expiring as $b) {
                $items->push([
                    'type' => 'expiry',
                    'label' => 'Expiring stock · '.$b->item_code,
                    'detail' => $b->product_name.' · batch '.$b->batch_no.' · '.$b->expiry_date.' · qty '.$b->qty_available,
                    'tone' => 'warn',
                    'url' => route('inv.stock'),
                    'permission' => 'inventory.view',
                    'sort' => Carbon::parse($b->expiry_date)->timestamp,
                ]);
            }

            // Below reorder
            $below = DB::table('products')
                ->leftJoin('stock_batches', function ($join) {
                    $join->on('stock_batches.product_id', '=', 'products.id')
                        ->whereNull('stock_batches.deleted_at')
                        ->where('stock_batches.status', '=', StockBatchStatus::AVAILABLE->value);
                })
                ->whereNull('products.deleted_at')
                ->where('products.is_active', true)
                ->where('products.reorder_level', '>', 0)
                ->groupBy('products.id', 'products.item_code', 'products.name', 'products.reorder_level')
                ->havingRaw('COALESCE(SUM(stock_batches.qty_available), 0) < products.reorder_level')
                ->orderBy('products.item_code')
                ->limit(8)
                ->get([
                    'products.id',
                    'products.item_code',
                    'products.name',
                    'products.reorder_level',
                    DB::raw('COALESCE(SUM(stock_batches.qty_available), 0) as available'),
                ]);

            foreach ($below as $p) {
                $items->push([
                    'type' => 'reorder',
                    'label' => 'Below reorder · '.$p->item_code,
                    'detail' => $p->name.' · avail '.$p->available.' / reorder '.$p->reorder_level,
                    'tone' => 'warn',
                    'url' => route('inv.stock', ['belowReorder' => 1]),
                    'permission' => 'inventory.view',
                    'sort' => now()->timestamp,
                ]);
            }

            $reports = \App\Models\VisitReport::query()
                ->whereIn('status', ['open', 'overdue'])
                ->where('deadline_at', '<=', now()->addHours(48))
                ->with('visit.customer')
                ->limit(8)
                ->get();
            foreach ($reports as $report) {
                $items->push([
                    'type' => 'visit_report',
                    'label' => 'Visit report '.($report->status === 'overdue' ? 'past 48h' : 'near 48h'),
                    'detail' => $report->visit?->customer?->name ?: 'Visit #'.$report->visit_id,
                    'tone' => $report->status === 'overdue' ? 'danger' : 'warn',
                    'url' => route('crm.visit-reports'),
                    'permission' => 'visits.view',
                    'sort' => $report->deadline_at?->timestamp ?? now()->timestamp,
                ]);
            }

            $blocked = \App\Models\SalesOrder::query()->where('status', \App\Enums\SalesOrderStatus::PENDING_APPROVAL)->limit(8)->get();
            foreach ($blocked as $order) {
                $items->push([
                    'type' => 'order',
                    'label' => 'Order blocked on approval · '.$order->so_number,
                    'detail' => $order->customer?->name,
                    'tone' => 'warn',
                    'url' => route('command.approvals'),
                    'permission' => 'approvals.view',
                    'sort' => $order->created_at?->timestamp ?? now()->timestamp,
                ]);
            }

            $trials = \App\Models\Sample::query()->whereNull('closed_at')->limit(8)->get();
            foreach ($trials as $sample) {
                $items->push([
                    'type' => 'trial',
                    'label' => 'Trial pending',
                    'detail' => $sample->product?->name ?: 'Sample #'.$sample->id,
                    'tone' => 'warn',
                    'url' => route('inv.samples'),
                    'permission' => 'inventory.view',
                    'sort' => now()->timestamp,
                ]);
            }

            return $items
                ->sortBy('sort')
                ->take($limit)
                ->values()
                ->map(fn ($row) => collect($row)->except('sort')->all())
                ->all();
        });
    }

    /**
     * Team leaderboard snippet (top by collected).
     *
     * @return list<array<string, mixed>>
     */
    public function teamLeaderboard(int $limit = 5): array
    {
        return Cache::remember($this->key('team_leaderboard_'.$limit), self::TTL, function () use ($limit) {
            return array_slice(app(PerformanceService::class)->leaderboard(now(), includeAgents: false), 0, $limit);
        });
    }

    /**
     * Top 10 customers by billed MTD.
     *
     * @return list<array{customer_id:int,customer_code:?string,name:string,billed:float}>
     */
    public function topCustomers(int $limit = 10, ?string $from = null, ?string $to = null): array
    {
        $start = $from ?: now()->startOfMonth()->toDateString();
        $end = $to ?: now()->endOfMonth()->toDateString();

        return Cache::remember($this->key('top_customers_'.$limit.'_'.$start.'_'.$end), self::TTL, function () use ($limit, $start, $end) {

            return DB::table('invoices')
                ->join('customers', 'customers.id', '=', 'invoices.customer_id')
                ->whereNull('invoices.deleted_at')
                ->where('invoices.status', '!=', InvoiceStatus::CANCELLED->value)
                ->whereBetween('invoices.invoice_date', [$start, $end])
                ->groupBy('customers.id', 'customers.customer_code', 'customers.name')
                ->orderByDesc(DB::raw('SUM(invoices.grand_total)'))
                ->limit($limit)
                ->get([
                    'customers.id as customer_id',
                    'customers.customer_code',
                    'customers.name',
                    DB::raw('ROUND(SUM(invoices.grand_total), 2) as billed'),
                ])
                ->map(fn ($r) => [
                    'customer_id' => (int) $r->customer_id,
                    'customer_code' => $r->customer_code,
                    'name' => $r->name,
                    'billed' => (float) $r->billed,
                ])
                ->all();
        });
    }

    /**
     * Top 10 products by qty MTD (from sales orders).
     *
     * @return list<array{product_id:int,item_code:string,name:string,qty:float}>
     */
    public function topProducts(int $limit = 10): array
    {
        return Cache::remember($this->key('top_products_'.$limit), self::TTL, function () use ($limit) {
            $start = now()->startOfMonth()->toDateString();
            $end = now()->endOfMonth()->toDateString();

            return DB::table('sales_order_lines as sol')
                ->join('sales_orders as so', 'so.id', '=', 'sol.so_id')
                ->join('products as p', 'p.id', '=', 'sol.product_id')
                ->whereNull('sol.deleted_at')
                ->whereNull('so.deleted_at')
                ->whereNotIn('so.status', [SalesOrderStatus::DRAFT->value, SalesOrderStatus::CANCELLED->value])
                ->whereBetween('so.order_date', [$start, $end])
                ->groupBy('p.id', 'p.item_code', 'p.name')
                ->orderByDesc(DB::raw('SUM(sol.qty)'))
                ->limit($limit)
                ->get([
                    'p.id as product_id',
                    'p.item_code',
                    'p.name',
                    DB::raw('ROUND(SUM(sol.qty), 3) as qty'),
                ])
                ->map(fn ($r) => [
                    'product_id' => (int) $r->product_id,
                    'item_code' => $r->item_code,
                    'name' => $r->name,
                    'qty' => (float) $r->qty,
                ])
                ->all();
        });
    }

    /**
     * Headline figures for a dashboard period. Booked, billed and collected
     * use the same sums as the overview cards. Stock and outstanding are
     * point-in-time, matching Inventory and Accounts.
     *
     * @return array<string, mixed>
     */
    public function figures(string $period = 'mtd'): array
    {
        [$from, $to, $label] = $this->periodRange($period);

        return Cache::remember($this->key('figures_'.$period.'_'.$from.'_'.$to), self::TTL, function () use ($from, $to, $label) {
            $ageing = $this->receivablesAgeing();
            $overdue = (float) ($ageing['values'][3] ?? 0);
            $stock = $this->stockGlance();
            $hours = app(Settings::class)->approval()['escalation_hours'];
            $reportHours = app(Settings::class)->get('visit_report_hours', 48);
            $reportHours = is_numeric($reportHours) ? (int) $reportHours : 48;

            $lateReports = DB::table('visits')
                ->whereNull('deleted_at')
                ->whereBetween('visit_date', [$from.' 00:00:00', $to.' 23:59:59'])
                ->get(['visit_date', 'updated_at'])
                ->filter(function ($visit) use ($reportHours) {
                    if (! $visit->visit_date || ! $visit->updated_at) {
                        return false;
                    }

                    return Carbon::parse($visit->updated_at)->gt(Carbon::parse($visit->visit_date)->addHours($reportHours));
                })
                ->count();

            return [
                'label' => $label,
                'from' => $from,
                'to' => $to,
                'booked' => $this->sumBooked($from, $to),
                'billed' => $this->sumBilled($from, $to),
                'collected' => $this->sumCollected($from, $to),
                'outstanding' => $this->outstandingTotal(),
                'overdue60' => $overdue,
                'pending' => $this->pendingApprovalsCount(),
                'escalated' => (int) DB::table('approval_requests')
                    ->whereNull('deleted_at')
                    ->whereIn('status', [ApprovalStatus::PENDING_L1->value, ApprovalStatus::PENDING_L2->value])
                    ->where('created_at', '<=', now()->subHours($hours))
                    ->count(),
                'stock_value' => $stock['value'],
                'low_stock' => $stock['low'],
                'near_expiry' => $stock['near'],
                'new_customers' => Customer::query()
                    ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])
                    ->count(),
                'target' => $this->targetAchievement((int) now()->month, (int) now()->year),
                'reports_late' => $lateReports,
            ];
        });
    }

    /**
     * Booked, billed and collected for the last six calendar months.
     *
     * @return array{labels:list<string>,booked:list<float>,billed:list<float>,collected:list<float>}
     */
    public function monthlyTrend(int $months = 6): array
    {
        return Cache::remember($this->key('monthly_trend_'.$months), self::TTL, function () use ($months) {
            $labels = [];
            $booked = [];
            $billed = [];
            $collected = [];
            $cursor = now()->startOfMonth()->subMonths($months - 1);

            for ($i = 0; $i < $months; $i++) {
                $from = $cursor->copy()->startOfMonth()->toDateString();
                $to = $cursor->isSameMonth(now())
                    ? now()->toDateString()
                    : $cursor->copy()->endOfMonth()->toDateString();
                $labels[] = $cursor->format('M');
                $booked[] = $this->sumBooked($from, $to);
                $billed[] = $this->sumBilled($from, $to);
                $collected[] = $this->sumCollected($from, $to);
                $cursor->addMonth();
            }

            return compact('labels', 'booked', 'billed', 'collected');
        });
    }

    /**
     * Saleable stock value, using available quantity × unit cost — the same
     * basis as the Inventory current-stock page.
     *
     * @return array<string, mixed>
     */
    public function stockGlance(): array
    {
        return Cache::remember($this->key('stock_glance'), self::TTL, function () {
            $nearDays = app(Settings::class)->inventory()['near_expiry_days'];
            $batches = StockBatch::query()->with(['product.category', 'product.chemicalGroup'])->get();
            $saleable = $batches->filter(fn (StockBatch $b) => $b->status === StockBatchStatus::AVAILABLE);
            $valueOf = fn (StockBatch $b) => (float) $b->qty_available * (float) $b->unit_cost;

            $byCategory = $saleable
                ->groupBy(fn (StockBatch $b) => $b->product?->category?->name ?? 'Uncategorised')
                ->map(fn ($rows, $name) => ['name' => $name, 'value' => round($rows->sum($valueOf), 2)])
                ->sortByDesc('value')
                ->values()
                ->take(6)
                ->all();

            $byGroup = $saleable
                ->groupBy(fn (StockBatch $b) => $b->product?->chemicalGroup?->name ?? 'Ungrouped')
                ->map(fn ($rows, $name) => ['name' => $name, 'value' => round($rows->sum($valueOf), 2)])
                ->sortByDesc('value')
                ->values()
                ->take(6)
                ->all();

            $byProduct = $saleable->groupBy('product_id')->map(function ($rows) use ($valueOf) {
                $product = $rows->first()->product;

                return [
                    'name' => $product?->name ?? 'Product',
                    'qty' => round((float) $rows->sum('qty_available'), 3),
                    'reorder' => (float) ($product?->reorder_level ?? 0),
                    'value' => round($rows->sum($valueOf), 2),
                ];
            });

            $low = $byProduct->filter(fn ($row) => $row['reorder'] > 0 && $row['qty'] < $row['reorder'])->count();
            $today = now()->startOfDay();
            $near = $saleable->filter(function (StockBatch $b) use ($today, $nearDays) {
                if (! $b->expiry_date || (float) $b->qty_available <= 0) {
                    return false;
                }
                $days = (int) $today->diffInDays($b->expiry_date->copy()->startOfDay(), false);

                return $days >= 0 && $days <= $nearDays;
            })->count();
            $expired = $saleable->filter(fn (StockBatch $b) => $b->expiry_date && $b->expiry_date->lt($today) && (float) $b->qty_available > 0)->count();

            return [
                'value' => round($saleable->sum($valueOf), 2),
                'low' => $low,
                'near' => $near,
                'expired' => $expired,
                'quarantine' => $batches->filter(fn (StockBatch $b) => (float) $b->qty_quarantine > 0)->count(),
                'samples' => $batches->filter(fn (StockBatch $b) => $b->status === StockBatchStatus::HOLD && ((float) $b->qty_available + (float) $b->qty_quarantine) > 0)->count(),
                'by_category' => $byCategory,
                'by_group' => $byGroup,
                'movers' => $byProduct->sortByDesc('qty')->take(5)->values()->all(),
            ];
        });
    }

    /**
     * Grade, status, and dormant customers. Top billing uses the same
     * invoice sum as the overview's top-customer list.
     *
     * @return array<string, mixed>
     */
    public function customerGlance(string $from, string $to): array
    {
        return Cache::remember($this->key('customers_'.$from.'_'.$to), self::TTL, function () use ($from, $to) {
            $customers = Customer::query()->with('grade')->get();
            $grades = $customers->groupBy(fn (Customer $c) => $c->grade?->code ?? '—')
                ->map(fn ($rows, $code) => ['code' => $code, 'count' => $rows->count()])
                ->sortBy('code')
                ->values()
                ->all();
            $statuses = [
                'Active' => $customers->where('status', CustomerStatus::ACTIVE)->count(),
                'On hold' => $customers->where('status', CustomerStatus::ON_HOLD)->count(),
                'Blacklisted' => $customers->where('status', CustomerStatus::BLACKLISTED)->count(),
            ];

            $days = app(Settings::class)->customers()['dormant_days'];
            $cutoff = now()->subDays($days)->toDateString();
            $latest = DB::table('invoices')
                ->select('customer_id', DB::raw('MAX(invoice_date) as last_invoice'))
                ->whereNull('deleted_at')
                ->where('status', '!=', InvoiceStatus::CANCELLED->value)
                ->groupBy('customer_id');

            $dormant = Customer::query()
                ->with('owner')
                ->leftJoinSub($latest, 'lasts', 'lasts.customer_id', '=', 'customers.id')
                ->where(function ($q) use ($cutoff) {
                    $q->whereNull('lasts.last_invoice')->orWhereDate('lasts.last_invoice', '<', $cutoff);
                })
                ->orderBy('lasts.last_invoice')
                ->limit(8)
                ->get(['customers.*', 'lasts.last_invoice'])
                ->map(fn (Customer $customer) => [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'last_invoice' => $customer->last_invoice,
                    'owner' => $customer->owner?->name,
                ])
                ->all();

            $newIds = Customer::query()
                ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])
                ->pluck('id');
            $billedNew = (float) DB::table('invoices')
                ->whereNull('deleted_at')
                ->where('status', '!=', InvoiceStatus::CANCELLED->value)
                ->whereBetween('invoice_date', [$from, $to])
                ->whereIn('customer_id', $newIds->all() ?: [0])
                ->sum('grand_total');
            $billedAll = $this->sumBilled($from, $to);

            return [
                'total' => $customers->count(),
                'grades' => $grades,
                'statuses' => $statuses,
                'dormant_days' => $days,
                'dormant' => $dormant,
                'new_billed' => round($billedNew, 2),
                'repeat_billed' => round(max(0, $billedAll - $billedNew), 2),
                'top' => $this->topCustomers(5, $from, $to),
            ];
        });
    }

    /**
     * @return array{0:string,1:string,2:string}
     */
    public function periodRange(string $period): array
    {
        $now = now();

        return match ($period) {
            'today' => [$now->toDateString(), $now->toDateString(), 'Today'],
            'qtd' => [$now->copy()->firstOfQuarter()->toDateString(), $now->toDateString(), 'Quarter to date'],
            'fy' => [
                ($now->month >= 4
                    ? $now->copy()->month(4)->startOfMonth()
                    : $now->copy()->subYear()->month(4)->startOfMonth()
                )->toDateString(),
                $now->toDateString(),
                'Financial year',
            ],
            default => [$now->copy()->startOfMonth()->toDateString(), $now->toDateString(), 'Month to date'],
        };
    }

    protected function sumBooked(string $from, string $to): float
    {
        return round((float) DB::table('sales_orders')
            ->whereNull('deleted_at')
            ->whereNotIn('status', [SalesOrderStatus::DRAFT->value, SalesOrderStatus::CANCELLED->value])
            ->whereBetween('order_date', [$from, $to])
            ->sum('grand_total'), 2);
    }

    protected function sumBilled(string $from, string $to): float
    {
        return round((float) DB::table('invoices')
            ->whereNull('deleted_at')
            ->where('status', '!=', InvoiceStatus::CANCELLED->value)
            ->whereBetween('invoice_date', [$from, $to])
            ->sum('grand_total'), 2);
    }

    protected function sumCollected(string $from, string $to): float
    {
        return round((float) DB::table('payment_allocations as pa')
            ->join('payment_receipts as pr', 'pr.id', '=', 'pa.receipt_id')
            ->whereNull('pa.deleted_at')
            ->whereNull('pr.deleted_at')
            ->whereNotNull('pa.invoice_id')
            ->where('pr.status', PaymentReceiptStatus::CLEARED->value)
            ->whereBetween('pr.receipt_date', [$from, $to])
            ->sum('pa.amount'), 2);
    }

    protected function outstandingTotal(): float
    {
        return app(ReceivablesService::class)->summary()['outstanding'];
    }

    /**
     * Approximate outstanding as-of a past month-end using same summary formula scoped by date.
     * Uses invoices/receipts/notes up to that date (good enough for MoM delta).
     */
    protected function outstandingTotalAsOf(string $asOf): float
    {
        $billed = (float) DB::table('invoices')
            ->whereNull('deleted_at')
            ->where('status', '!=', InvoiceStatus::CANCELLED->value)
            ->whereDate('invoice_date', '<=', $asOf)
            ->sum('grand_total');

        $collected = (float) DB::table('payment_allocations as pa')
            ->join('payment_receipts as pr', 'pr.id', '=', 'pa.receipt_id')
            ->whereNull('pa.deleted_at')
            ->whereNull('pr.deleted_at')
            ->whereNotNull('pa.invoice_id')
            ->where('pr.status', PaymentReceiptStatus::CLEARED->value)
            ->whereDate('pr.receipt_date', '<=', $asOf)
            ->sum('pa.amount');

        $credits = (float) DB::table('credit_debit_notes')
            ->whereNull('deleted_at')
            ->where('type', NoteType::CREDIT->value)
            ->where('status', NoteStatus::APPROVED->value)
            ->whereDate('created_at', '<=', $asOf)
            ->selectRaw('COALESCE(SUM(amount + gst_amount), 0) as t')
            ->value('t');

        $debits = (float) DB::table('credit_debit_notes')
            ->whereNull('deleted_at')
            ->where('type', NoteType::DEBIT->value)
            ->where('status', NoteStatus::APPROVED->value)
            ->whereDate('created_at', '<=', $asOf)
            ->selectRaw('COALESCE(SUM(amount + gst_amount), 0) as t')
            ->value('t');

        return round(max(0, $billed - $credits + $debits - $collected), 2);
    }

    protected function pendingApprovalsCount(): int
    {
        return (int) DB::table('approval_requests')
            ->whereNull('deleted_at')
            ->whereIn('status', [ApprovalStatus::PENDING_L1->value, ApprovalStatus::PENDING_L2->value])
            ->count();
    }

    protected function pendingApprovalsCountAsOf(string $asOf): int
    {
        // Snapshot approximation: pending created on/before asOf that were still open then
        // (simplified: count of requests created that month still pending OR created before)
        return (int) DB::table('approval_requests')
            ->whereNull('deleted_at')
            ->whereIn('status', [ApprovalStatus::PENDING_L1->value, ApprovalStatus::PENDING_L2->value])
            ->whereDate('created_at', '<=', $asOf)
            ->count();
    }

    protected function targetAchievement(int $month, int $year): float
    {
        $target = (float) DB::table('targets')
            ->whereNull('deleted_at')
            ->where('month', $month)
            ->where('year', $year)
            ->sum('booked_target');

        if ($target <= 0) {
            return 0.0;
        }

        $start = Carbon::create($year, $month, 1)->startOfMonth()->toDateString();
        $end = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

        $userIds = DB::table('targets')
            ->whereNull('deleted_at')
            ->where('month', $month)
            ->where('year', $year)
            ->pluck('user_id');

        $actual = (float) DB::table('sales_orders')
            ->whereNull('deleted_at')
            ->whereIn('owner_id', $userIds)
            ->whereNotIn('status', [SalesOrderStatus::DRAFT->value, SalesOrderStatus::CANCELLED->value])
            ->whereBetween('order_date', [$start, $end])
            ->sum('grand_total');

        return round(($actual / $target) * 100, 1);
    }

    /**
     * @return array{labels:list<string>,values:list<float>}
     */
    protected function dailySeries(string $metric, string $from, string $to): array
    {
        $map = match ($metric) {
            'booked' => DB::table('sales_orders')
                ->whereNull('deleted_at')
                ->whereNotIn('status', [SalesOrderStatus::DRAFT->value, SalesOrderStatus::CANCELLED->value])
                ->whereBetween('order_date', [$from, $to])
                ->groupBy('order_date')
                ->orderBy('order_date')
                ->selectRaw('order_date as d, SUM(grand_total) as total')
                ->pluck('total', 'd'),
            'billed' => DB::table('invoices')
                ->whereNull('deleted_at')
                ->where('status', '!=', InvoiceStatus::CANCELLED->value)
                ->whereBetween('invoice_date', [$from, $to])
                ->groupBy('invoice_date')
                ->orderBy('invoice_date')
                ->selectRaw('invoice_date as d, SUM(grand_total) as total')
                ->pluck('total', 'd'),
            'collected' => DB::table('payment_allocations as pa')
                ->join('payment_receipts as pr', 'pr.id', '=', 'pa.receipt_id')
                ->whereNull('pa.deleted_at')
                ->whereNull('pr.deleted_at')
                ->whereNotNull('pa.invoice_id')
                ->where('pr.status', PaymentReceiptStatus::CLEARED->value)
                ->whereBetween('pr.receipt_date', [$from, $to])
                ->groupBy('pr.receipt_date')
                ->orderBy('pr.receipt_date')
                ->selectRaw('pr.receipt_date as d, SUM(pa.amount) as total')
                ->pluck('total', 'd'),
            default => collect(),
        };

        return $this->fillDaily($from, $to, $map);
    }

    /**
     * @param  \Illuminate\Support\Collection<string, mixed>  $map
     * @return array{labels:list<string>,values:list<float>}
     */
    protected function fillDaily(string $from, string $to, $map): array
    {
        $labels = [];
        $values = [];
        $cursor = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->startOfDay();

        while ($cursor->lte($end)) {
            $key = $cursor->toDateString();
            $labels[] = $cursor->format('d M');
            $values[] = round((float) ($map[$key] ?? 0), 2);
            $cursor->addDay();
        }

        return compact('labels', 'values');
    }

    /**
     * Lightweight daily spark for outstanding (running approx using billed−collected delta).
     *
     * @return array{labels:list<string>,values:list<float>}
     */
    protected function dailyOutstandingSpark(string $from, string $to): array
    {
        $billed = $this->dailySeries('billed', $from, $to);
        $collected = $this->dailySeries('collected', $from, $to);
        $running = $this->outstandingTotalAsOf(Carbon::parse($from)->subDay()->toDateString());
        $values = [];

        foreach ($billed['values'] as $i => $b) {
            $running = max(0, $running + $b - ($collected['values'][$i] ?? 0));
            $values[] = round($running, 2);
        }

        return ['labels' => $billed['labels'], 'values' => $values];
    }

    /**
     * @return array{labels:list<string>,values:list<float>}
     */
    protected function dailyApprovalsSpark(string $from, string $to): array
    {
        $map = DB::table('approval_requests')
            ->whereNull('deleted_at')
            ->whereBetween(DB::raw('DATE(created_at)'), [$from, $to])
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy(DB::raw('DATE(created_at)'))
            ->selectRaw('DATE(created_at) as d, COUNT(*) as total')
            ->pluck('total', 'd');

        return $this->fillDaily($from, $to, $map);
    }

    /**
     * @return array{labels:list<string>,values:list<float>}
     */
    protected function dailyTargetSpark(string $from, string $to): array
    {
        // Proxy: daily booked / (monthly target / days) as % — or just daily booked series scaled.
        $booked = $this->dailySeries('booked', $from, $to);
        $monthTarget = (float) DB::table('targets')
            ->whereNull('deleted_at')
            ->where('month', now()->month)
            ->where('year', now()->year)
            ->sum('booked_target');
        $days = max(1, now()->daysInMonth);
        $dailyTarget = $monthTarget > 0 ? $monthTarget / $days : 0;
        $cum = 0.0;
        $values = [];

        foreach ($booked['values'] as $v) {
            $cum += $v;
            $elapsed = max(1, count($values) + 1);
            $expected = $dailyTarget * $elapsed;
            $values[] = $expected > 0 ? round(min(200, ($cum / $expected) * 100), 1) : 0.0;
        }

        return ['labels' => $booked['labels'], 'values' => $values];
    }

    /**
     * @param  array{labels:list<string>,values:list<float>}  $spark
     * @return array<string, mixed>
     */
    protected function kpi(
        string $id,
        string $label,
        float $value,
        float $prev,
        array $spark,
        string $url,
        string $format,
        bool $glow = false,
    ): array {
        $deltaPct = null;
        if ($prev > 0.0001) {
            $deltaPct = round((($value - $prev) / $prev) * 100, 1);
        } elseif ($value > 0) {
            $deltaPct = 100.0;
        } else {
            $deltaPct = 0.0;
        }

        return [
            'id' => $id,
            'label' => $label,
            'value' => $value,
            'prev' => $prev,
            'delta_pct' => $deltaPct,
            'delta_positive' => $id === 'outstanding' || $id === 'approvals'
                ? $deltaPct <= 0
                : $deltaPct >= 0,
            'spark' => $spark,
            'url' => $url,
            'format' => $format,
            'glow' => $glow,
        ];
    }

    protected function key(string $suffix): string
    {
        return 'dashboard:v1:'.$suffix;
    }
}
