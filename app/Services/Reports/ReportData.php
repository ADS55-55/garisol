<?php

namespace App\Services\Reports;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentReceiptStatus;
use App\Enums\SalesOrderStatus;
use App\Enums\StockBatchStatus;
use App\Enums\StockMovementType;
use App\Enums\UserType;
use App\Models\ApprovalRequest;
use App\Models\AttendanceDay;
use App\Models\Customer;
use App\Models\Dispatch;
use App\Models\Employee;
use App\Models\EmployeeExit;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\PaymentReceipt;
use App\Models\PayrollLine;
use App\Models\PayrollRun;
use App\Models\SalesOrder;
use App\Models\Sample;
use App\Models\SampleVersion;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Visit;
use App\Services\DashboardService;
use App\Services\PerformanceService;
use App\Services\ReceivablesService;
use App\Services\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportData
{
    public function __construct(
        private readonly ReceivablesService $receivables,
        private readonly DashboardService $dashboard,
        private readonly PerformanceService $performance,
        private readonly Settings $settings,
    ) {}

    /**
     * @param  array{from:string,to:string,salesperson?:string,customer?:string}  $filters
     * @return array{rows:list<array<string,mixed>>,totals:?array<string,mixed>}
     */
    public function run(string $key, array $filters): array
    {
        $method = 'report'.strtoupper($key);

        return $this->{$method}($filters);
    }

    /** @param array{from:string,to:string} $f */
    private function reportS1(array $f): array
    {
        $users = $this->people($f);
        $rows = $users->map(function (User $user) use ($f) {
            $visits = Visit::query()->where('by_id', $user->id)->whereBetween('visit_date', [$f['from'], $f['to']])->count();
            $orders = $this->orders($f)->where('owner_id', $user->id);
            $collected = (float) DB::table('payment_allocations as pa')
                ->join('payment_receipts as pr', 'pr.id', '=', 'pa.receipt_id')
                ->join('invoices as i', 'i.id', '=', 'pa.invoice_id')
                ->join('sales_orders as so', 'so.id', '=', 'i.so_id')
                ->where('so.owner_id', $user->id)
                ->where('pr.status', PaymentReceiptStatus::CLEARED->value)
                ->whereBetween('pr.receipt_date', [$f['from'], $f['to']])
                ->whereNull('pa.deleted_at')->whereNull('pr.deleted_at')
                ->sum('pa.amount');

            return [
                'name' => $user->name,
                'visits' => $visits,
                'orders' => (clone $orders)->count(),
                'booked' => round((float) (clone $orders)->sum('grand_total'), 2),
                'collected' => round($collected, 2),
            ];
        })->filter(fn ($row) => $row['visits'] || $row['orders'] || $row['collected'])->values()->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportS2(array $f): array
    {
        $hours = (int) ($this->settings->get('visit_report_hours', 48) ?: 48);
        $rows = $this->people($f)->map(function (User $user) use ($f, $hours) {
            $visits = Visit::query()->where('by_id', $user->id)->whereBetween('visit_date', [$f['from'], $f['to']])->get();
            $late = $visits->filter(fn (Visit $v) => $v->updated_at && $v->visit_date && $v->updated_at->gt($v->visit_date->copy()->addHours($hours)))->count();
            $count = $visits->count();

            return [
                'name' => $user->name,
                'visits' => $count,
                'on_time' => max(0, $count - $late),
                'late' => $late,
                'compliance' => $count ? round((($count - $late) / $count) * 100, 1) : 0,
            ];
        })->filter(fn ($row) => $row['visits'] > 0)->values()->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportS3(array $f): array
    {
        $orders = $this->orders($f)->with(['customer', 'owner'])->orderByDesc('order_date')->limit(500)->get();
        $rows = $orders->map(fn (SalesOrder $order) => [
            'order' => $order->so_number,
            'customer' => $order->customer?->name,
            'salesperson' => $order->owner?->name,
            'value' => (float) $order->grand_total,
            'status' => str_replace('_', ' ', strtolower($order->status?->value ?? '')),
        ])->all();

        return ['rows' => $rows, 'totals' => ['order' => 'Total', 'value' => round((float) $this->orders($f)->sum('grand_total'), 2)]];
    }

    /** @param array{from:string,to:string} $f */
    private function reportS4(array $f): array
    {
        $orders = $this->orders($f)->get(['order_date', 'grand_total']);
        $weeks = [];
        foreach ($orders as $order) {
            $start = $order->order_date?->copy()->startOfWeek()->toDateString() ?? $f['from'];
            $weeks[$start]['orders'] = ($weeks[$start]['orders'] ?? 0) + 1;
            $weeks[$start]['booked'] = ($weeks[$start]['booked'] ?? 0) + (float) $order->grand_total;
        }
        ksort($weeks);
        $rows = [];
        $prev = null;
        foreach ($weeks as $start => $row) {
            $billed = round((float) Invoice::query()->where('status', '!=', InvoiceStatus::CANCELLED)
                ->whereBetween('invoice_date', [$start, Carbon::parse($start)->endOfWeek()->toDateString()])->sum('grand_total'), 2);
            $change = $prev ? round((($row['booked'] - $prev) / max(1, $prev)) * 100, 1) : null;
            $rows[] = ['week' => Carbon::parse($start)->format('d M'), 'orders' => $row['orders'], 'booked' => round($row['booked'], 2), 'billed' => $billed, 'change' => $change];
            $prev = $row['booked'];
        }

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportS5(array $f): array
    {
        $booked = round((float) $this->orders($f)->sum('grand_total'), 2);
        $billed = round((float) Invoice::query()->where('status', '!=', InvoiceStatus::CANCELLED)->whereBetween('invoice_date', [$f['from'], $f['to']])->sum('grand_total'), 2);
        $collected = $this->collected($f['from'], $f['to']);
        $lastFrom = Carbon::parse($f['from'])->subMonth()->toDateString();
        $lastTo = Carbon::parse($f['to'])->subMonth()->toDateString();
        $target = (float) DB::table('targets')->whereNull('deleted_at')->where('month', now()->month)->where('year', now()->year)->sum('booked_target');

        return ['rows' => [
            ['measure' => 'Booked', 'mtd' => $booked, 'last' => round((float) $this->orders(['from' => $lastFrom, 'to' => $lastTo])->sum('grand_total'), 2), 'target' => $target],
            ['measure' => 'Billed', 'mtd' => $billed, 'last' => round((float) Invoice::query()->where('status', '!=', InvoiceStatus::CANCELLED)->whereBetween('invoice_date', [$lastFrom, $lastTo])->sum('grand_total'), 2), 'target' => null],
            ['measure' => 'Collected', 'mtd' => $collected, 'last' => $this->collected($lastFrom, $lastTo), 'target' => null],
        ], 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportS6(array $f): array
    {
        $lines = InvoiceLine::query()->with(['invoice.customer', 'invoice.salesOrder.owner', 'product'])
            ->whereHas('invoice', fn ($q) => $q->where('status', '!=', InvoiceStatus::CANCELLED)->whereBetween('invoice_date', [$f['from'], $f['to']]))
            ->limit(500)->get();
        if (($f['salesperson'] ?? '') !== '') {
            $lines = $lines->filter(fn (InvoiceLine $line) => (string) $line->invoice?->salesOrder?->owner_id === (string) $f['salesperson']);
        }
        $rows = $lines->map(fn (InvoiceLine $line) => [
            'date' => $line->invoice?->invoice_date?->toDateString(),
            'invoice' => $line->invoice?->invoice_number,
            'customer' => $line->invoice?->customer?->name,
            'product' => $line->product?->name,
            'qty' => (float) $line->qty,
            'value' => (float) $line->line_total,
            'salesperson' => $line->invoice?->salesOrder?->owner?->name,
        ])->values()->all();

        return ['rows' => $rows, 'totals' => ['invoice' => 'Total', 'value' => round(collect($rows)->sum('value'), 2)]];
    }

    /** @param array{from:string,to:string} $f */
    private function reportS7(array $f): array
    {
        $orders = SalesOrder::query()->with('customer')
            ->whereNotIn('status', [SalesOrderStatus::CANCELLED, SalesOrderStatus::DRAFT])
            ->when(($f['salesperson'] ?? '') !== '', fn ($q) => $q->where('owner_id', $f['salesperson']))
            ->orderByDesc('order_date')->limit(300)->get();
        $rows = $orders->map(fn (SalesOrder $order) => [
            'order' => $order->so_number,
            'customer' => $order->customer?->name,
            'date' => $order->order_date?->toDateString(),
            'status' => str_replace('_', ' ', strtolower($order->status?->value ?? '')),
            'value' => (float) $order->grand_total,
        ])->all();

        return ['rows' => $rows, 'totals' => ['order' => 'Total', 'value' => round(collect($rows)->sum('value'), 2)]];
    }

    /** @param array{from:string,to:string} $f */
    private function reportS8(array $f): array
    {
        $rows = collect($this->performance->leaderboard(now(), false))
            ->reject(fn ($card) => $card['is_agent'] ?? false)
            ->map(fn ($card) => [
                'name' => $card['name'],
                'booked_target' => $card['booked_target'],
                'booked' => $card['booked_actual'],
                'booked_pct' => $card['booked_pct'],
                'collected_target' => $card['collected_target'],
                'collected' => $card['collected_actual'],
                'collected_pct' => $card['collected_pct'],
            ])->values()->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportS9(array $f): array
    {
        $rows = collect($this->performance->leaderboard(now(), true))->map(fn ($card) => [
            'rank' => $card['rank'],
            'name' => $card['name'],
            'booked' => $card['booked_actual'],
            'collected' => $card['collected_actual'],
            'visits' => $card['visits_logged'],
            'new_customers' => $card['new_customers'],
            'conversion' => $card['conversion_rate'],
        ])->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportC1(array $f): array
    {
        $receipts = PaymentReceipt::query()->with('customer')->where('status', PaymentReceiptStatus::CLEARED)
            ->whereBetween('receipt_date', [$f['from'], $f['to']])->orderByDesc('receipt_date')->get();
        $rows = $receipts->map(fn (PaymentReceipt $r) => [
            'receipt' => $r->receipt_number,
            'customer' => $r->customer?->name,
            'mode' => $r->mode?->value,
            'reference' => $r->reference_no,
            'amount' => (float) $r->amount,
        ])->all();

        return ['rows' => $rows, 'totals' => ['receipt' => 'Total', 'amount' => round(collect($rows)->sum('amount'), 2)]];
    }

    /** @param array{from:string,to:string} $f */
    private function reportC2(array $f): array
    {
        $rows = $this->receivables->ageing('customer')->map(function (array $row) {
            $customer = Customer::query()->find($row['customer_id'] ?? null);
            $limit = (float) ($customer?->credit_limit ?? 0);
            $overdue = round((float) $row['b31_60'] + (float) $row['b60'], 2);

            return [
                'customer' => $row['label'],
                'salesperson' => $customer?->owner?->name,
                'limit' => $limit,
                'outstanding' => (float) $row['total'],
                'overdue' => $overdue,
                'available' => round($limit - (float) $row['total'], 2),
            ];
        })->all();
        $outstanding = $this->receivables->summary()['outstanding'];

        return ['rows' => $rows, 'totals' => ['customer' => 'Accounts outstanding', 'outstanding' => $outstanding, 'overdue' => round(collect($rows)->sum('overdue'), 2)]];
    }

    /** @param array{from:string,to:string} $f */
    private function reportC3(array $f): array
    {
        $rows = $this->receivables->ageing('customer')->map(fn (array $row) => [
            'customer' => $row['label'],
            'b0' => $row['b0_15'],
            'b1' => $row['b16_30'],
            'b2' => $row['b31_60'],
            'b3' => $row['b60'],
            'total' => $row['total'],
        ])->all();

        return ['rows' => $rows, 'totals' => [
            'customer' => 'Total',
            'b0' => round(collect($rows)->sum('b0'), 2),
            'b1' => round(collect($rows)->sum('b1'), 2),
            'b2' => round(collect($rows)->sum('b2'), 2),
            'b3' => round(collect($rows)->sum('b3'), 2),
            'total' => round(collect($rows)->sum('total'), 2),
        ]];
    }

    /** @param array{from:string,to:string,customer?:string} $f */
    private function reportC4(array $f): array
    {
        $customer = Customer::query()->find($f['customer'] ?? 0);
        if (! $customer) {
            return ['rows' => [], 'totals' => null];
        }
        $rows = collect($this->receivables->customerLedger($customer))
            ->map(fn ($line) => [
                'date' => $line['date'] ?? null,
                'type' => $line['type'] ?? '',
                'reference' => $line['ref'] ?? '',
                'debit' => $line['debit'] ?? 0,
                'credit' => $line['credit'] ?? 0,
                'balance' => $line['balance'] ?? 0,
            ])->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportC5(array $f): array
    {
        $ageing = $this->receivables->ageing('salesperson');
        $rows = User::query()->whereIn('user_type', [UserType::IN_HOUSE_SALES, UserType::SALES_HEAD, UserType::AGENT])->orderBy('name')->get()
            ->map(function (User $user) use ($f, $ageing) {
                $billed = round((float) Invoice::query()->where('status', '!=', InvoiceStatus::CANCELLED)
                    ->whereBetween('invoice_date', [$f['from'], $f['to']])
                    ->whereHas('salesOrder', fn ($q) => $q->where('owner_id', $user->id))->sum('grand_total'), 2);
                $collected = (float) DB::table('payment_allocations as pa')
                    ->join('payment_receipts as pr', 'pr.id', '=', 'pa.receipt_id')
                    ->join('invoices as i', 'i.id', '=', 'pa.invoice_id')
                    ->join('sales_orders as so', 'so.id', '=', 'i.so_id')
                    ->where('so.owner_id', $user->id)
                    ->where('pr.status', PaymentReceiptStatus::CLEARED->value)
                    ->whereBetween('pr.receipt_date', [$f['from'], $f['to']])
                    ->whereNull('pa.deleted_at')->sum('pa.amount');
                $book = $ageing->firstWhere('owner_id', $user->id);

                return [
                    'name' => $user->name,
                    'billed' => $billed,
                    'collected' => round($collected, 2),
                    'efficiency' => $billed > 0 ? round($collected / $billed * 100, 1) : 0,
                    'overdue' => round((float) ($book['b31_60'] ?? 0) + (float) ($book['b60'] ?? 0), 2),
                ];
            })->filter(fn ($row) => $row['billed'] || $row['collected'] || $row['overdue'])->values()->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportC6(array $f): array
    {
        $rows = Invoice::query()->with('customer.owner')
            ->whereNotIn('status', [InvoiceStatus::PAID, InvoiceStatus::CANCELLED])
            ->whereDate('due_date', '<', now()->toDateString())
            ->orderBy('due_date')->limit(200)->get()
            ->filter(fn (Invoice $invoice) => $invoice->balance > 0)
            ->groupBy('customer_id')
            ->map(function ($invoices) {
                $oldest = $invoices->sortBy('due_date')->first();

                return [
                    'customer' => $oldest->customer?->name,
                    'invoice' => $oldest->invoice_number,
                    'days' => $oldest->due_date ? (int) $oldest->due_date->diffInDays(now()) : 0,
                    'overdue' => round($invoices->sum(fn (Invoice $i) => $i->balance), 2),
                    'salesperson' => $oldest->customer?->owner?->name,
                ];
            })->sortByDesc('overdue')->values()->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportC7(array $f): array
    {
        $receipts = PaymentReceipt::query()->where('status', PaymentReceiptStatus::CLEARED)->whereBetween('receipt_date', [$f['from'], $f['to']])->get();
        $total = max(0.01, (float) $receipts->sum('amount'));
        $rows = $receipts->groupBy(fn (PaymentReceipt $r) => $r->mode?->value ?? 'OTHER')->map(fn ($group, $mode) => [
            'mode' => $mode,
            'receipts' => $group->count(),
            'amount' => round((float) $group->sum('amount'), 2),
            'share' => round(((float) $group->sum('amount') / $total) * 100, 1),
        ])->values()->all();

        return ['rows' => $rows, 'totals' => ['mode' => 'Total', 'receipts' => collect($rows)->sum('receipts'), 'amount' => round(collect($rows)->sum('amount'), 2), 'share' => 100]];
    }

    /** @param array{from:string,to:string} $f */
    private function reportI1(array $f): array
    {
        $batches = StockBatch::query()->with(['product', 'location.warehouse'])->where('status', StockBatchStatus::AVAILABLE)->where('qty_available', '>', 0)->get();
        $rows = $batches->map(fn (StockBatch $b) => [
            'product' => $b->product?->name,
            'batch' => $b->batch_no,
            'location' => trim(($b->location?->warehouse?->name ?? '').' · '.($b->location?->name ?? ''), ' ·'),
            'qty' => (float) $b->qty_available,
            'value' => round((float) $b->qty_available * (float) $b->unit_cost, 2),
            'expiry' => $b->expiry_date?->toDateString(),
        ])->all();

        return ['rows' => $rows, 'totals' => ['product' => 'Total', 'value' => round(collect($rows)->sum('value'), 2)]];
    }

    /** @param array{from:string,to:string} $f */
    private function reportI2(array $f): array
    {
        $moves = StockMovement::query()->with('product')->whereBetween('created_at', [$f['from'].' 00:00:00', $f['to'].' 23:59:59'])->get();
        $rows = $moves->groupBy('product_id')->map(function ($group) {
            $in = (float) $group->where('type', StockMovementType::INWARD)->sum('qty');
            $out = (float) $group->whereIn('type', [StockMovementType::DISPATCH, StockMovementType::SAMPLE_ISSUE, StockMovementType::INTERNAL_ISSUE])->sum('qty');
            $adj = (float) $group->whereIn('type', [StockMovementType::ADJUSTMENT, StockMovementType::WRITEOFF])->sum('qty');

            return ['product' => $group->first()->product?->name, 'inward' => $in, 'outward' => $out, 'adjust' => $adj, 'closing' => round($in - $out + $adj, 3)];
        })->values()->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportI3(array $f): array
    {
        $rows = StockMovement::query()->with(['product', 'batch'])->orderByDesc('created_at')->limit(300)->get()->map(fn (StockMovement $m) => [
            'date' => $m->created_at?->toDateString(),
            'batch' => $m->batch?->batch_no,
            'product' => $m->product?->name,
            'event' => $m->type?->value,
            'qty' => (float) $m->qty,
        ])->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportI4(array $f): array
    {
        $days = (int) $this->settings->inventory()['near_expiry_days'];
        $rows = StockBatch::query()->with('product')->where('qty_available', '>', 0)->whereNotNull('expiry_date')->get()
            ->filter(function (StockBatch $b) use ($days) {
                $left = (int) now()->startOfDay()->diffInDays($b->expiry_date->copy()->startOfDay(), false);

                return $left <= $days;
            })
            ->map(fn (StockBatch $b) => [
                'product' => $b->product?->name,
                'batch' => $b->batch_no,
                'expiry' => $b->expiry_date?->toDateString(),
                'days' => (int) now()->startOfDay()->diffInDays($b->expiry_date->copy()->startOfDay(), false),
                'qty' => (float) $b->qty_available,
                'value' => round((float) $b->qty_available * (float) $b->unit_cost, 2),
                'status' => $b->expiry_date->lt(now()->startOfDay()) ? 'Expired' : 'Near expiry',
            ])->values()->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportI5(array $f): array
    {
        $glance = $this->dashboard->stockGlance();
        $rows = collect($glance['movers'] ?? [])->filter(fn ($row) => ($row['reorder'] ?? 0) > 0 && $row['qty'] < $row['reorder'])
            ->map(fn ($row) => ['product' => $row['name'], 'available' => $row['qty'], 'reorder' => $row['reorder'], 'short' => round($row['reorder'] - $row['qty'], 3)])
            ->values();
        if ($rows->isEmpty()) {
            $rows = StockBatch::query()->with('product')->where('status', StockBatchStatus::AVAILABLE)->get()
                ->groupBy('product_id')
                ->map(function ($group) {
                    $qty = (float) $group->sum('qty_available');
                    $reorder = (float) ($group->first()->product?->reorder_level ?? 0);

                    return $reorder > 0 && $qty < $reorder
                        ? ['product' => $group->first()->product?->name, 'available' => $qty, 'reorder' => $reorder, 'short' => round($reorder - $qty, 3)]
                        : null;
                })->filter()->values();
        }

        return ['rows' => $rows->all(), 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportI6(array $f): array
    {
        $rows = Sample::query()->where('direction', 'issued')->orWhere('source', 'sample_issue')
            ->latest()->limit(200)->get();
        if ($rows->isEmpty()) {
            $rows = Sample::query()->latest()->limit(200)->get();
        }

        return ['rows' => $rows->map(fn (Sample $s) => [
            'date' => $s->created_at?->toDateString(),
            'sample' => $s->sample_no,
            'product' => $s->product_name,
            'qty' => (float) $s->qty,
            'customer' => $s->customer_name,
            'salesperson' => $s->salesperson_name,
        ])->all(), 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportI7(array $f): array
    {
        $rows = Sample::query()->whereNull('closed_at')->latest()->get()->map(fn (Sample $s) => [
            'sample' => $s->sample_no,
            'product' => $s->product_name,
            'customer' => $s->customer_name,
            'days' => (int) $s->created_at?->diffInDays(now()),
            'salesperson' => $s->salesperson_name,
            'status' => $s->status,
        ])->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportI8(array $f): array
    {
        $rows = SampleVersion::query()->with('sample')->latest()->limit(200)->get()->map(fn (SampleVersion $v) => [
            'sample' => $v->sample?->sample_no,
            'version' => $v->label,
            'party' => $v->party,
            'result' => $v->result,
            'note' => $v->summary,
        ])->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportI9(array $f): array
    {
        $rows = Sample::query()->get()->groupBy('product_name')->map(fn ($group, $name) => [
            'product' => $name,
            'samples' => $group->count(),
            'open' => $group->whereNull('closed_at')->count(),
            'closed' => $group->whereNotNull('closed_at')->count(),
        ])->values()->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportI10(array $f): array
    {
        $rows = Sample::query()->whereNotNull('party')->where('party', '!=', '')->latest()->get()->map(fn (Sample $s) => [
            'sample' => $s->sample_no, 'product' => $s->product_name, 'party' => $s->party, 'status' => $s->status, 'result' => $s->result,
        ])->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportI11(array $f): array
    {
        return $this->reportI7($f);
    }

    /** @param array{from:string,to:string} $f */
    private function reportI12(array $f): array
    {
        $rows = StockMovement::query()->with(['product', 'batch'])
            ->whereIn('type', [StockMovementType::ADJUSTMENT, StockMovementType::WRITEOFF])
            ->latest('created_at')->limit(200)->get()->map(fn (StockMovement $m) => [
                'date' => $m->created_at?->toDateString(),
                'product' => $m->product?->name,
                'batch' => $m->batch?->batch_no,
                'type' => $m->type?->value,
                'qty' => (float) $m->qty,
                'note' => $m->note,
            ])->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportO1(array $f): array
    {
        $invoices = Invoice::query()->with('customer')->where('status', '!=', InvoiceStatus::CANCELLED)
            ->whereBetween('invoice_date', [$f['from'], $f['to']])->orderByDesc('invoice_date')->get();
        $rows = $invoices->map(fn (Invoice $i) => [
            'invoice' => $i->invoice_number,
            'customer' => $i->customer?->name,
            'taxable' => (float) $i->total_taxable,
            'gst' => round((float) $i->cgst + (float) $i->sgst + (float) $i->igst, 2),
            'total' => (float) $i->grand_total,
        ])->all();

        return ['rows' => $rows, 'totals' => [
            'invoice' => 'Total',
            'taxable' => round(collect($rows)->sum('taxable'), 2),
            'gst' => round(collect($rows)->sum('gst'), 2),
            'total' => round(collect($rows)->sum('total'), 2),
        ]];
    }

    /** @param array{from:string,to:string} $f */
    private function reportO2(array $f): array
    {
        $rows = SalesOrder::query()->with('customer')->whereNotIn('status', [SalesOrderStatus::CANCELLED, SalesOrderStatus::DRAFT])
            ->latest('order_date')->limit(200)->get()->map(fn (SalesOrder $o) => [
                'order' => $o->so_number,
                'customer' => $o->customer?->name,
                'ordered' => (float) $o->grand_total,
                'status' => str_replace('_', ' ', strtolower($o->status?->value ?? '')),
                'age' => $o->order_date ? (int) $o->order_date->diffInDays(now()) : 0,
            ])->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportO3(array $f): array
    {
        return ['rows' => $this->dispatches($f, false), 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportO4(array $f): array
    {
        $rows = collect($this->dispatches($f, true))->map(fn ($row) => [
            'challan' => $row['challan'], 'customer' => $row['customer'], 'date' => $row['date'], 'vehicle' => $row['vehicle'], 'driver' => $row['driver'], 'status' => $row['status'],
        ])->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportO5(array $f): array
    {
        $rows = collect($this->dispatches($f, false))->map(fn ($row) => [
            'challan' => $row['challan'], 'customer' => $row['customer'], 'driver' => $row['driver'], 'date' => $row['date'], 'status' => $row['status'], 'vehicle' => $row['vehicle'],
        ])->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportH1(array $f): array
    {
        $employees = Employee::query()->with(['department', 'designation', 'branch'])->orderBy('employee_code')->get();
        $rows = $employees->map(fn (Employee $e) => [
            'code' => $e->employee_code,
            'name' => $e->name,
            'department' => $e->department?->name,
            'designation' => $e->designation?->name,
            'branch' => $e->branch?->name,
            'joined' => $e->date_of_joining?->toDateString(),
            'status' => str_replace('_', ' ', $e->status),
        ])->all();
        $active = $employees->whereIn('status', ['active', 'notice_period'])->count();

        return ['rows' => $rows, 'totals' => ['code' => 'Active headcount', 'name' => $active]];
    }

    /** @param array{from:string,to:string} $f */
    private function reportH2(array $f): array
    {
        $days = AttendanceDay::query()->with('employee')->whereBetween('attendance_date', [$f['from'], $f['to']])->get();
        $rows = $days->groupBy('employee_id')->map(function ($group) {
            return [
                'name' => $group->first()->employee?->name,
                'present' => $group->whereIn('status', ['P', 'LT'])->count() + ($group->where('status', 'H')->count() * 0.5),
                'leave' => $group->where('status', 'L')->count(),
                'absent' => $group->where('status', 'A')->count(),
                'late' => $group->where('status', 'LT')->count(),
                'half' => $group->where('status', 'H')->count(),
            ];
        })->values()->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportH3(array $f): array
    {
        $rows = LeaveBalance::query()->with(['employee', 'type'])->where('year', now()->year)->get()->map(fn (LeaveBalance $b) => [
            'name' => $b->employee?->name,
            'type' => $b->type?->name,
            'entitled' => (float) $b->entitled,
            'used' => (float) $b->used,
            'left' => $b->left(),
        ])->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportH4(array $f): array
    {
        $rows = LeaveRequest::query()->with(['employee', 'type'])->latest()->limit(200)->get()->map(fn (LeaveRequest $r) => [
            'name' => $r->employee?->name,
            'type' => $r->type?->name,
            'from' => $r->from_date?->toDateString(),
            'to' => $r->to_date?->toDateString(),
            'days' => (float) $r->days,
            'status' => $r->status,
        ])->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportH5(array $f): array
    {
        $rows = PayrollRun::query()->withCount('lines')->latest('id')->get()->map(fn (PayrollRun $run) => [
            'month' => Carbon::create($run->year, $run->month, 1)->format('M Y'),
            'employees' => $run->lines_count,
            'status' => $run->status,
            'net' => round((float) PayrollLine::query()->where('payroll_run_id', $run->id)->sum('net'), 2),
        ])->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportH6(array $f): array
    {
        $rows = PayrollRun::query()->with('lines')->latest('id')->get()->map(function (PayrollRun $run) {
            return [
                'month' => Carbon::create($run->year, $run->month, 1)->format('M Y'),
                'pf_members' => $run->lines->where('pf_ee', '>', 0)->count(),
                'pf' => round((float) $run->lines->sum('pf_ee') + (float) $run->lines->sum('pf_er'), 2),
                'esi_members' => $run->lines->where('esi_ee', '>', 0)->count(),
                'esi' => round((float) $run->lines->sum('esi_ee') + (float) $run->lines->sum('esi_er'), 2),
            ];
        })->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportH7(array $f): array
    {
        $rows = Employee::query()->with(['department', 'designation'])->whereBetween('date_of_joining', [$f['from'], $f['to']])->orderBy('date_of_joining')->get()
            ->map(fn (Employee $e) => [
                'code' => $e->employee_code, 'name' => $e->name, 'department' => $e->department?->name, 'designation' => $e->designation?->name, 'joined' => $e->date_of_joining?->toDateString(),
            ])->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportH8(array $f): array
    {
        $exits = EmployeeExit::query()->with('employee.department')->get();
        $rows = $exits->map(fn (EmployeeExit $e) => [
            'name' => $e->employee?->name,
            'department' => $e->employee?->department?->name,
            'last' => ($e->actual_last_day ?? $e->proposed_last_day)?->toDateString(),
            'reason' => $e->attrition_category ?: $e->exit_type,
            'status' => str_replace('_', ' ', $e->status),
        ])->all();
        $active = max(1, Employee::query()->whereIn('status', ['active', 'notice_period'])->count());
        $fy = $exits->where('status', 'exited')->count();

        return ['rows' => $rows, 'totals' => ['name' => 'Attrition', 'reason' => round($fy / $active * 100, 1).'%']];
    }

    /** @param array{from:string,to:string} $f */
    private function reportH9(array $f): array
    {
        $rows = Employee::query()->with('department')->get()->groupBy(fn (Employee $e) => $e->department?->name ?? 'Unassigned')
            ->map(fn ($group, $name) => [
                'department' => $name,
                'active' => $group->where('status', 'active')->count(),
                'notice' => $group->where('status', 'notice_period')->count(),
                'exited' => $group->where('status', 'exited')->count(),
                'closing' => $group->whereIn('status', ['active', 'notice_period'])->count(),
            ])->values()->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportM1(array $f): array
    {
        $booked = round((float) $this->orders($f)->sum('grand_total'), 2);
        $billed = round((float) Invoice::query()->where('status', '!=', InvoiceStatus::CANCELLED)->whereBetween('invoice_date', [$f['from'], $f['to']])->sum('grand_total'), 2);
        $stock = $this->dashboard->stockGlance()['value'];
        $head = Employee::query()->whereIn('status', ['active', 'notice_period'])->count();

        return ['rows' => [
            ['area' => 'Sales', 'measure' => 'Booked', 'value' => $booked],
            ['area' => 'Sales', 'measure' => 'Billed', 'value' => $billed],
            ['area' => 'Collections', 'measure' => 'Collected', 'value' => $this->collected($f['from'], $f['to'])],
            ['area' => 'Receivables', 'measure' => 'Outstanding', 'value' => $this->receivables->summary()['outstanding']],
            ['area' => 'Stock', 'measure' => 'Value', 'value' => $stock],
            ['area' => 'HR', 'measure' => 'Headcount', 'value' => $head],
        ], 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportM2(array $f): array
    {
        $trend = $this->dashboard->monthlyTrend(6);
        $rows = [];
        foreach ($trend['labels'] as $i => $label) {
            $booked = $trend['booked'][$i];
            $billed = $trend['billed'][$i];
            $collected = $trend['collected'][$i];
            $rows[] = [
                'month' => $label,
                'booked' => $booked,
                'billed' => $billed,
                'collected' => $collected,
                'billed_pct' => $booked > 0 ? round($billed / $booked * 100, 1) : 0,
                'collected_pct' => $billed > 0 ? round($collected / $billed * 100, 1) : 0,
            ];
        }

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportM3(array $f): array
    {
        $customers = Customer::query()->with('grade')->get();
        $billed = Invoice::query()->where('status', '!=', InvoiceStatus::CANCELLED)->get()->groupBy('customer_id');
        $rows = $customers->groupBy(fn (Customer $c) => $c->grade?->code ?? 'Ungraded')->map(function ($group, $grade) use ($billed) {
            $sum = $group->sum(fn (Customer $c) => (float) ($billed[$c->id] ?? collect())->sum('grand_total'));

            return ['grade' => $grade, 'customers' => $group->count(), 'billed' => round($sum, 2)];
        })->values()->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportM4(array $f): array
    {
        $days = (int) $this->settings->customers()['dormant_days'];
        $cutoff = now()->subDays($days)->toDateString();
        $rows = Customer::query()->with('owner')->get()->map(function (Customer $c) use ($cutoff) {
            $last = $c->invoices()->where('status', '!=', InvoiceStatus::CANCELLED)->max('invoice_date');
            if ($last && $last >= $cutoff) {
                return null;
            }

            return [
                'customer' => $c->name,
                'last' => $last,
                'days' => $last ? (int) Carbon::parse($last)->diffInDays(now()) : null,
                'owner' => $c->owner?->name,
            ];
        })->filter()->values()->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportM5(array $f): array
    {
        $rows = ApprovalRequest::query()->with('requestedBy')->whereBetween('created_at', [$f['from'].' 00:00:00', $f['to'].' 23:59:59'])
            ->latest()->limit(200)->get()->map(fn (ApprovalRequest $a) => [
                'id' => 'APR-'.$a->id,
                'type' => $a->type?->value,
                'status' => $a->status?->value,
                'by' => $a->requestedBy?->name,
                'when' => $a->updated_at?->timezone('Asia/Kolkata')->format('d M Y H:i'),
            ])->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string} $f */
    private function reportM6(array $f): array
    {
        $samples = Sample::query()->get();
        $rows = $samples->groupBy('status')->map(fn ($group, $status) => ['status' => $status, 'samples' => $group->count()])->values()->all();

        return ['rows' => $rows, 'totals' => ['status' => 'Total', 'samples' => $samples->count()]];
    }

    /** @param array{from:string,to:string} $f */
    private function reportM7(array $f): array
    {
        $hours = (int) ($this->settings->get('visit_report_hours', 48) ?: 48);
        $visits = Visit::query()->with('by')->whereBetween('visit_date', [$f['from'], $f['to']])->get();
        $rows = $visits->groupBy(fn (Visit $v) => $v->by?->user_type === UserType::AGENT ? 'Agents' : 'In-house')
            ->map(function ($group, $team) use ($hours) {
                $late = $group->filter(fn (Visit $v) => $v->updated_at && $v->visit_date && $v->updated_at->gt($v->visit_date->copy()->addHours($hours)))->count();
                $count = $group->count();

                return ['team' => $team, 'visits' => $count, 'on_time' => $count - $late, 'late' => $late, 'compliance' => $count ? round((($count - $late) / $count) * 100, 1) : 0];
            })->values()->all();

        return ['rows' => $rows, 'totals' => null];
    }

    /** @param array{from:string,to:string,salesperson?:string} $f */
    private function orders(array $f)
    {
        return SalesOrder::query()
            ->whereNull('deleted_at')
            ->whereNotIn('status', [SalesOrderStatus::DRAFT, SalesOrderStatus::CANCELLED])
            ->whereBetween('order_date', [$f['from'], $f['to']])
            ->when(($f['salesperson'] ?? '') !== '', fn ($q) => $q->where('owner_id', $f['salesperson']));
    }

    /** @param array{salesperson?:string} $f */
    private function people(array $f)
    {
        return User::query()
            ->whereIn('user_type', [UserType::IN_HOUSE_SALES, UserType::SALES_HEAD, UserType::AGENT, UserType::ADMIN])
            ->when(($f['salesperson'] ?? '') !== '', fn ($q) => $q->where('id', $f['salesperson']))
            ->orderBy('name')->get();
    }

    private function collected(string $from, string $to): float
    {
        return round((float) DB::table('payment_allocations as pa')
            ->join('payment_receipts as pr', 'pr.id', '=', 'pa.receipt_id')
            ->whereNull('pa.deleted_at')->whereNull('pr.deleted_at')
            ->whereNotNull('pa.invoice_id')
            ->where('pr.status', PaymentReceiptStatus::CLEARED->value)
            ->whereBetween('pr.receipt_date', [$from, $to])
            ->sum('pa.amount'), 2);
    }

    /**
     * @param  array{from:string,to:string}  $f
     * @return list<array<string, mixed>>
     */
    private function dispatches(array $f, bool $openOnly): array
    {
        return Dispatch::query()->with(['salesOrder.customer', 'lines', 'assignee'])
            ->whereBetween('dispatch_date', [$f['from'], $f['to']])
            ->when($openOnly, fn ($q) => $q->where('status', '!=', 'CANCELLED'))
            ->latest('dispatch_date')->limit(200)->get()
            ->map(fn (Dispatch $d) => [
                'challan' => $d->dispatch_number,
                'date' => $d->dispatch_date?->toDateString(),
                'customer' => $d->salesOrder?->customer?->name,
                'qty' => round((float) $d->lines->sum('qty'), 3),
                'vehicle' => $d->vehicle_no,
                'driver' => $d->assignee?->name ?: $d->driver_name,
                'status' => $d->delivery_status
                    ? $d->delivery_status->label().($d->receiver_name ? ' · '.$d->receiver_name : '')
                    : ($d->status?->value ?? $d->status),
            ])->all();
    }
}
