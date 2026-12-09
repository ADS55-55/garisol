<?php

namespace App\Services;

use App\Enums\DispatchStatus;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\PaymentMode;
use App\Enums\PaymentReceiptStatus;
use App\Enums\SalesOrderStatus;
use App\Models\Dispatch;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\PaymentAllocation;
use App\Models\PaymentReceipt;
use App\Models\SalesOrder;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InvoiceService
{
    public function __construct(
        private readonly NumberSeriesService $numbers,
    ) {}

    /**
     * Create a TAX_B2B invoice from a posted dispatch.
     *
     * @param  array{invoice_date?:string,remarks?:?string}  $data
     */
    public function fromDispatch(Dispatch $dispatch, array $data, User $by): Invoice
    {
        return $this->buildFromDispatch($dispatch, $data, $by, InvoiceType::TAX_B2B, null);
    }

    /**
     * Cash sale: TAX-style lines on CASH series + immediate full PaymentReceipt → PAID.
     *
     * @param  array{invoice_date?:string,payment_mode:string,reference_no?:?string,bank_name?:?string,cheque_date?:?string,remarks?:?string}  $data
     */
    public function cashSale(Dispatch $dispatch, array $data, User $by): Invoice
    {
        if (empty($data['payment_mode'])) {
            throw new InvalidArgumentException('Cash sale requires a payment mode.');
        }

        return $this->buildFromDispatch(
            $dispatch,
            $data,
            $by,
            InvoiceType::CASH,
            PaymentMode::from($data['payment_mode']),
        );
    }

    /**
     * @param  array{invoice_date?:string,reference_no?:?string,bank_name?:?string,cheque_date?:?string,remarks?:?string}  $data
     */
    protected function buildFromDispatch(
        Dispatch $dispatch,
        array $data,
        User $by,
        InvoiceType $type,
        ?PaymentMode $paymentMode,
    ): Invoice {
        return DB::transaction(function () use ($dispatch, $data, $by, $type, $paymentMode) {
            $dispatch = Dispatch::query()
                ->whereKey($dispatch->id)
                ->lockForUpdate()
                ->with([
                    'salesOrder.customer',
                    'lines.salesOrderLine.product',
                    'invoices',
                ])
                ->firstOrFail();

            if ($dispatch->status !== DispatchStatus::POSTED) {
                throw new InvalidArgumentException('Only posted dispatches can be invoiced.');
            }

            if ($dispatch->invoices->isNotEmpty()) {
                throw new InvalidArgumentException('This dispatch is already invoiced.');
            }

            $order = $dispatch->salesOrder;
            $customer = $order?->customer;
            if (! $order || ! $customer) {
                throw new InvalidArgumentException('Dispatch is missing sales order / customer.');
            }

            if (! in_array($order->status, [
                SalesOrderStatus::DISPATCHED,
                SalesOrderStatus::PARTIALLY_DISPATCHED,
                SalesOrderStatus::APPROVED,
            ], true)) {
                throw new InvalidArgumentException('Order status does not allow invoicing.');
            }

            $invoiceDate = Carbon::parse($data['invoice_date'] ?? now())->toDateString();
            $companyState = (string) config('garrisol.company.state_code', '33');
            $placeOfSupply = (string) ($customer->state_code ?: $companyState);
            $intraState = $placeOfSupply === $companyState;

            $aggregated = $this->aggregateDispatchLines($dispatch);
            if ($aggregated->isEmpty()) {
                throw new InvalidArgumentException('Dispatch has no lines to invoice.');
            }

            $totalTaxable = 0.0;
            $totalCgst = 0.0;
            $totalSgst = 0.0;
            $totalIgst = 0.0;
            $builtLines = [];

            foreach ($aggregated as $row) {
                $qty = (float) $row['qty'];
                $rate = (float) $row['rate'];
                $gstPct = (float) $row['gst_rate_pct'];
                $taxable = round($qty * $rate, 2);
                $gst = round($taxable * $gstPct / 100, 2);

                if ($intraState) {
                    $cgst = round($gst / 2, 2);
                    $sgst = round($gst - $cgst, 2);
                    $igst = 0.0;
                } else {
                    $cgst = 0.0;
                    $sgst = 0.0;
                    $igst = $gst;
                }

                $lineTotal = round($taxable + $cgst + $sgst + $igst, 2);
                $builtLines[] = [
                    'product_id' => $row['product_id'],
                    'hsn_code' => $row['hsn_code'],
                    'qty' => $qty,
                    'uom' => $row['uom'],
                    'rate' => $rate,
                    'taxable' => $taxable,
                    'gst_rate_pct' => $gstPct,
                    'cgst' => $cgst,
                    'sgst' => $sgst,
                    'igst' => $igst,
                    'line_total' => $lineTotal,
                ];

                $totalTaxable += $taxable;
                $totalCgst += $cgst;
                $totalSgst += $sgst;
                $totalIgst += $igst;
            }

            $grandTotal = round($totalTaxable + $totalCgst + $totalSgst + $totalIgst, 2);
            $creditDays = (int) $customer->credit_period_days;
            $dueDate = $type === InvoiceType::CASH
                ? $invoiceDate
                : Carbon::parse($invoiceDate)->addDays($creditDays)->toDateString();

            $seriesKey = $type === InvoiceType::CASH ? 'CASH_INVOICE' : 'INVOICE';

            $invoice = Invoice::create([
                'invoice_number' => $this->numbers->next($seriesKey),
                'type' => $type,
                'so_id' => $order->id,
                'dispatch_id' => $dispatch->id,
                'customer_id' => $customer->id,
                'invoice_date' => $invoiceDate,
                'due_date' => $dueDate,
                'place_of_supply_state_code' => $placeOfSupply,
                'total_taxable' => round($totalTaxable, 2),
                'cgst' => round($totalCgst, 2),
                'sgst' => round($totalSgst, 2),
                'igst' => round($totalIgst, 2),
                'grand_total' => $grandTotal,
                'amount_in_words' => amount_in_words($grandTotal),
                'status' => InvoiceStatus::UNPAID,
            ]);

            foreach ($builtLines as $line) {
                InvoiceLine::create($line + ['invoice_id' => $invoice->id]);
            }

            if ($type === InvoiceType::CASH) {
                $receipt = PaymentReceipt::create([
                    'receipt_number' => $this->numbers->next('RECEIPT'),
                    'customer_id' => $customer->id,
                    'receipt_date' => $invoiceDate,
                    'amount' => $grandTotal,
                    'mode' => $paymentMode,
                    'reference_no' => $data['reference_no'] ?? null,
                    'bank_name' => $data['bank_name'] ?? null,
                    'cheque_date' => $data['cheque_date'] ?? null,
                    'status' => PaymentReceiptStatus::CLEARED,
                    'recorded_by_id' => $by->id,
                    'remarks' => $data['remarks'] ?? 'Cash sale against '.$invoice->invoice_number,
                ]);

                PaymentAllocation::create([
                    'receipt_id' => $receipt->id,
                    'invoice_id' => $invoice->id,
                    'amount' => $grandTotal,
                ]);

                $invoice->update(['status' => InvoiceStatus::PAID]);
            }

            $this->refreshOrderInvoicedStatus($order->fresh(['lines.dispatchLines', 'dispatches.invoices']));

            return $invoice->fresh(['lines.product', 'customer', 'dispatch', 'salesOrder', 'allocations']);
        });
    }

    /**
     * Aggregate dispatch lines by SO line (product + rate), freezing HSN from product now.
     */
    protected function aggregateDispatchLines(Dispatch $dispatch): Collection
    {
        $groups = [];

        foreach ($dispatch->lines as $dl) {
            $soLine = $dl->salesOrderLine;
            $product = $soLine?->product;
            if (! $soLine || ! $product) {
                continue;
            }

            $key = $soLine->id;
            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'product_id' => $product->id,
                    'hsn_code' => (string) $product->hsn_code,
                    'qty' => 0.0,
                    'uom' => $soLine->uom,
                    'rate' => (float) $soLine->rate,
                    'gst_rate_pct' => (float) ($soLine->gst_rate_pct ?: $product->gst_rate_pct),
                ];
            }
            $groups[$key]['qty'] = round($groups[$key]['qty'] + (float) $dl->qty, 3);
        }

        return collect(array_values($groups))->filter(fn ($r) => $r['qty'] > 0.0001);
    }

    public function refreshOrderInvoicedStatus(SalesOrder $order): SalesOrder
    {
        $order->load(['lines.dispatchLines', 'dispatches.invoices']);

        $anyRemaining = $order->lines->contains(function ($line) {
            $dispatched = (float) $line->dispatchLines->sum('qty');

            return ((float) $line->qty - $dispatched) > 0.0001;
        });

        if ($anyRemaining) {
            return $order;
        }

        $dispatches = $order->dispatches;
        if ($dispatches->isEmpty()) {
            return $order;
        }

        $allInvoiced = $dispatches->every(fn (Dispatch $d) => $d->invoices->isNotEmpty());

        if ($allInvoiced) {
            $order->update(['status' => SalesOrderStatus::INVOICED]);
        }

        return $order->fresh();
    }

    public function paidAmount(Invoice $invoice): float
    {
        return $invoice->paidAmount();
    }

    public function balance(Invoice $invoice): float
    {
        return $invoice->balance;
    }

    public function isOverdue(Invoice $invoice): bool
    {
        return $invoice->is_overdue;
    }

    /**
     * Persist OVERDUE status for invoices past due with open balance.
     */
    public function persistOverdueStatuses(): int
    {
        $count = 0;

        Invoice::query()
            ->whereNotIn('status', [InvoiceStatus::PAID, InvoiceStatus::CANCELLED])
            ->whereDate('due_date', '<', now()->toDateString())
            ->with(['allocations.receipt', 'notes'])
            ->chunkById(100, function ($invoices) use (&$count) {
                foreach ($invoices as $invoice) {
                    if ($invoice->balance <= 0.0001) {
                        continue;
                    }
                    if ($invoice->status !== InvoiceStatus::OVERDUE) {
                        $invoice->update(['status' => InvoiceStatus::OVERDUE]);
                        $count++;
                    }
                }
            });

        return $count;
    }

    /**
     * Overdue invoices for Command Overview action inbox.
     *
     * @return list<array{invoice_id:int,invoice_number:string,customer:string,customer_id:int,due_date:string,balance:float,days_overdue:int}>
     */
    public function overdueActionInbox(int $limit = 12): array
    {
        return Invoice::query()
            ->with('customer')
            ->whereNotIn('status', [InvoiceStatus::PAID, InvoiceStatus::CANCELLED])
            ->whereDate('due_date', '<', now()->toDateString())
            ->orderBy('due_date')
            ->limit(80)
            ->get()
            ->filter(fn (Invoice $i) => $i->balance > 0.0001)
            ->take($limit)
            ->map(fn (Invoice $i) => [
                'invoice_id' => $i->id,
                'invoice_number' => $i->invoice_number,
                'customer' => $i->customer?->name ?? '—',
                'customer_id' => $i->customer_id,
                'due_date' => $i->due_date?->toDateString(),
                'balance' => $i->balance,
                'days_overdue' => (int) $i->due_date->startOfDay()->diffInDays(now()->startOfDay()),
            ])
            ->values()
            ->all();
    }

    /**
     * Today's invoices summary for Command Overview.
     *
     * @return array{count:int,taxable:float,gst:float,grand_total:float,paid:float,unpaid:float}
     */
    public function todaysInvoicesSummary(?Carbon $day = null): array
    {
        $day = ($day ?? now())->toDateString();

        $invoices = Invoice::query()
            ->whereDate('invoice_date', $day)
            ->where('status', '!=', InvoiceStatus::CANCELLED)
            ->with('allocations')
            ->get();

        $taxable = (float) $invoices->sum('total_taxable');
        $gst = (float) $invoices->sum(fn (Invoice $i) => (float) $i->cgst + (float) $i->sgst + (float) $i->igst);
        $grand = (float) $invoices->sum('grand_total');
        $paid = (float) $invoices->sum(fn (Invoice $i) => $i->paidAmount());

        return [
            'count' => $invoices->count(),
            'taxable' => round($taxable, 2),
            'gst' => round($gst, 2),
            'grand_total' => round($grand, 2),
            'paid' => round($paid, 2),
            'unpaid' => round(max(0, $grand - $paid), 2),
        ];
    }

    /**
     * Invoice an approved order directly. Quantities may be partial, per line.
     *
     * @param  array<int, float|string>  $qtyByLineId
     */
    public function fromOrder(SalesOrder $order, array $qtyByLineId, User $by, ?string $invoiceDate = null): Invoice
    {
        return DB::transaction(function () use ($order, $qtyByLineId, $by, $invoiceDate) {
            $order = SalesOrder::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->with(['customer', 'lines.product'])
                ->firstOrFail();

            if (! in_array($order->status, [
                SalesOrderStatus::APPROVED,
                SalesOrderStatus::PARTIALLY_DISPATCHED,
                SalesOrderStatus::DISPATCHED,
            ], true)) {
                throw new InvalidArgumentException('Only an approved order can be invoiced from the queue.');
            }

            $customer = $order->customer;
            if (! $customer) {
                throw new InvalidArgumentException('Order has no customer.');
            }

            $invoiceDate = Carbon::parse($invoiceDate ?? now())->toDateString();
            $companyState = (string) config('garrisol.company.state_code', '33');
            $placeOfSupply = (string) ($customer->state_code ?: $companyState);
            $intraState = $placeOfSupply === $companyState;

            $builtLines = [];
            $totalTaxable = $totalCgst = $totalSgst = $totalIgst = 0.0;

            foreach ($order->lines as $line) {
                $want = round((float) ($qtyByLineId[$line->id] ?? 0), 3);
                if ($want <= 0) {
                    continue;
                }
                $pending = $this->pendingInvoiceQty($line);
                if ($want - $pending > 0.0001) {
                    throw new InvalidArgumentException('Invoice quantity is above the pending quantity on '.$line->product?->item_code.'.');
                }
                $product = $line->product;
                $rate = (float) $line->rate;
                $gstPct = (float) $line->gst_rate_pct;
                $taxable = round($want * $rate, 2);
                $gst = round($taxable * $gstPct / 100, 2);
                if ($intraState) {
                    $cgst = round($gst / 2, 2);
                    $sgst = round($gst - $cgst, 2);
                    $igst = 0.0;
                } else {
                    $cgst = 0.0;
                    $sgst = 0.0;
                    $igst = $gst;
                }
                $builtLines[] = [
                    'so_line_id' => $line->id,
                    'product_id' => $line->product_id,
                    'hsn_code' => (string) ($product->hsn_code ?? $line->hsn_code ?? ''),
                    'qty' => $want,
                    'uom' => $line->uom,
                    'rate' => $rate,
                    'taxable' => $taxable,
                    'gst_rate_pct' => $gstPct,
                    'cgst' => $cgst,
                    'sgst' => $sgst,
                    'igst' => $igst,
                    'line_total' => round($taxable + $cgst + $sgst + $igst, 2),
                ];
                $totalTaxable += $taxable;
                $totalCgst += $cgst;
                $totalSgst += $sgst;
                $totalIgst += $igst;
            }

            if ($builtLines === []) {
                throw new InvalidArgumentException('Enter a quantity on at least one line.');
            }

            $grandTotal = round($totalTaxable + $totalCgst + $totalSgst + $totalIgst, 2);
            $dueDate = Carbon::parse($invoiceDate)->addDays((int) $customer->credit_period_days)->toDateString();

            $invoice = Invoice::create([
                'invoice_number' => $this->numbers->next('INVOICE'),
                'type' => InvoiceType::TAX_B2B,
                'so_id' => $order->id,
                'dispatch_id' => null,
                'customer_id' => $customer->id,
                'invoice_date' => $invoiceDate,
                'due_date' => $dueDate,
                'place_of_supply_state_code' => $placeOfSupply,
                'total_taxable' => round($totalTaxable, 2),
                'cgst' => round($totalCgst, 2),
                'sgst' => round($totalSgst, 2),
                'igst' => round($totalIgst, 2),
                'grand_total' => $grandTotal,
                'amount_in_words' => amount_in_words($grandTotal),
                'status' => InvoiceStatus::UNPAID,
            ]);

            foreach ($builtLines as $line) {
                InvoiceLine::create($line + ['invoice_id' => $invoice->id]);
            }

            $order->load('lines');
            $fully = $order->lines->every(fn ($line) => $this->pendingInvoiceQty($line) <= 0.0001);
            if ($fully && $order->status === SalesOrderStatus::APPROVED) {
                $order->update(['status' => SalesOrderStatus::INVOICED]);
            }

            return $invoice->fresh(['lines.product', 'customer', 'salesOrder']);
        });
    }

    public function pendingInvoiceQty($line): float
    {
        $invoiced = (float) InvoiceLine::query()
            ->where('so_line_id', $line->id)
            ->whereHas('invoice', fn ($q) => $q->where('status', '!=', InvoiceStatus::CANCELLED))
            ->sum('qty');

        return round(max(0, (float) $line->qty - $invoiced), 3);
    }

    /**
     * Dispatches ready to invoice (posted, no invoice yet).
     */
    public function uninvoicedDispatchesQuery()
    {
        return Dispatch::query()
            ->where('status', DispatchStatus::POSTED)
            ->whereDoesntHave('invoices')
            ->with(['salesOrder.customer', 'lines']);
    }

    public function companyProfile(): array
    {
        $fromDb = Setting::query()->where('key', 'company_profile')->value('value');

        return array_merge(config('garrisol.company', []), is_array($fromDb) ? $fromDb : []);
    }
}
