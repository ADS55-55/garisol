<?php

namespace App\Services;

use App\Enums\DispatchStatus;
use App\Enums\InvoiceStatus;
use App\Models\InvoiceLine;
use App\Enums\SalesOrderStatus;
use App\Enums\StockBatchStatus;
use App\Enums\StockMovementType;
use App\Models\Dispatch;
use App\Models\DispatchLine;
use App\Models\SalesOrder;
use App\Models\SalesOrderLine;
use App\Models\StockBatch;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class DispatchService
{
    public function __construct(
        private readonly StockService $stock,
        private readonly NumberSeriesService $numbers,
    ) {}

    /**
     * FEFO suggestions for a qty (may be less than requested if stock is short).
     *
     * @return list<array{batch_id:int,batch_no:string,qty:float,expiry_date:?string,location:string,fefo:true}>
     */
    public function suggestFefo(int $productId, float $qty, ?int $preferBatchId = null): array
    {
        $qty = max(0, $qty);
        if ($qty <= 0) {
            return [];
        }

        $batches = $this->stock->fefoBatches($productId)->values();
        if ($preferBatchId) {
            $preferred = $batches->first(fn (StockBatch $batch) => (int) $batch->id === $preferBatchId);
            if ($preferred) {
                $batches = collect([$preferred])->concat(
                    $batches->reject(fn (StockBatch $batch) => (int) $batch->id === $preferBatchId)
                );
            }
        }

        $out = [];
        $remaining = $qty;

        foreach ($batches as $batch) {
            if ($remaining <= 0.0001) {
                break;
            }
            $available = (float) $batch->qty_available;
            if ($available <= 0) {
                continue;
            }
            $take = min($available, $remaining);
            $out[] = [
                'batch_id' => $batch->id,
                'batch_no' => $batch->batch_no,
                'qty' => round($take, 3),
                'expiry_date' => $batch->expiry_date?->toDateString(),
                'location' => trim(($batch->location?->warehouse?->name ?? '').' / '.($batch->location?->bin_code ?? ''), ' /'),
                'fefo' => true,
            ];
            $remaining = round($remaining - $take, 3);
        }

        return $out;
    }

    public function availableQty(int $productId): float
    {
        return round((float) $this->stock->fefoBatches($productId)->sum('qty_available'), 3);
    }

    /**
     * Remaining undelivered qty on an SO line.
     */
    public function remainingQty(SalesOrderLine $line): float
    {
        return max(0, round((float) $line->qty - $this->dispatchedQty($line), 3));
    }

    public function dispatchedQty(SalesOrderLine $line): float
    {
        return round((float) $line->dispatchLines()->sum('qty'), 3);
    }

    public function invoicedQty(SalesOrderLine $line): float
    {
        return round((float) InvoiceLine::query()
            ->where('so_line_id', $line->id)
            ->whereHas('invoice', fn ($q) => $q->where('status', '!=', InvoiceStatus::CANCELLED))
            ->sum('qty'), 3);
    }

    /**
     * Quantity that may still be dispatched: invoiced, and not already dispatched.
     */
    public function dispatchableQty(SalesOrderLine $line): float
    {
        return max(0, round($this->invoicedQty($line) - $this->dispatchedQty($line), 3));
    }

    /**
     * @param  array{
     *   dispatch_date:string,
     *   vehicle_no?:?string,
     *   eway_bill_no?:?string,
     *   driver_name?:?string,
     *   lines: list<array{so_line_id:int,batch_id:int,qty:float|string,override_reason?:?string}>
     * }  $data
     */
    public function create(SalesOrder $order, array $data, User $by): Dispatch
    {
        if (! in_array($order->status, [
            SalesOrderStatus::APPROVED,
            SalesOrderStatus::PARTIALLY_DISPATCHED,
            SalesOrderStatus::INVOICED,
        ], true)) {
            throw new InvalidArgumentException('Only approved or invoiced orders can be dispatched.');
        }

        if (empty($data['lines'])) {
            throw new InvalidArgumentException('Dispatch requires at least one allocation line.');
        }

        return DB::transaction(function () use ($order, $data, $by) {
            $order = SalesOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $order->load(['lines.product', 'lines.dispatchLines']);

            $invoiceId = \App\Models\Invoice::query()
                ->where('so_id', $order->id)
                ->where('status', '!=', \App\Enums\InvoiceStatus::CANCELLED)
                ->latest('id')
                ->value('id');

            $dispatch = Dispatch::create([
                'dispatch_number' => $this->numbers->next('DISPATCH'),
                'so_id' => $order->id,
                'invoice_id' => $invoiceId,
                'dispatch_date' => $data['dispatch_date'],
                'vehicle_no' => $data['vehicle_no'] ?? null,
                'eway_bill_no' => $data['eway_bill_no'] ?? null,
                'driver_name' => $data['driver_name'] ?? null,
                'transporter' => $data['transporter'] ?? null,
                'driver_phone' => $data['driver_phone'] ?? null,
                'dispatched_at' => $data['dispatched_at'] ?? null,
                'delivery_priority' => $data['delivery_priority'] ?? null,
                'status' => DispatchStatus::POSTED,
            ]);

            // Group requested qty by SO line for remaining checks
            $bySoLine = [];
            foreach ($data['lines'] as $row) {
                $soLineId = (int) $row['so_line_id'];
                $bySoLine[$soLineId] = ($bySoLine[$soLineId] ?? 0) + (float) $row['qty'];
            }

            foreach ($bySoLine as $soLineId => $requested) {
                $soLine = $order->lines->firstWhere('id', $soLineId);
                if (! $soLine || (int) $soLine->so_id !== (int) $order->id) {
                    throw new InvalidArgumentException("SO line {$soLineId} does not belong to this order.");
                }
                $cap = $this->dispatchableQty($soLine);
                if ($requested > $cap + 0.0001) {
                    throw new InvalidArgumentException(
                        "Qty for {$soLine->product?->item_code} exceeds invoiced quantity still to dispatch ({$cap})."
                    );
                }
            }

            // Mutable FEFO pools for strict override detection (must drain earliest first)
            $fefoPools = [];
            foreach ($order->lines as $soLine) {
                $pid = (int) $soLine->product_id;
                if (isset($fefoPools[$pid])) {
                    continue;
                }
                $fefoPools[$pid] = $this->stock->fefoBatches($pid)->map(fn (StockBatch $b) => [
                    'batch_id' => $b->id,
                    'qty_left' => (float) $b->qty_available,
                ])->values()->all();
            }

            foreach ($data['lines'] as $row) {
                $qty = round((float) $row['qty'], 3);
                if ($qty <= 0) {
                    throw new InvalidArgumentException('Allocation qty must be positive.');
                }

                $soLine = $order->lines->firstWhere('id', (int) $row['so_line_id']);
                $batch = StockBatch::query()->whereKey((int) $row['batch_id'])->lockForUpdate()->firstOrFail();

                $this->assertBatchDispatchable($batch, (int) $soLine->product_id);

                $reason = trim((string) ($row['override_reason'] ?? ''));
                $isFefo = $this->consumeFefoPool(
                    $fefoPools[(int) $soLine->product_id],
                    $batch->id,
                    $qty,
                );

                if (! $isFefo && $reason === '') {
                    throw new InvalidArgumentException(
                        "Batch {$batch->batch_no} is not FEFO for {$soLine->product?->item_code} — enter an override reason."
                    );
                }

                if ((float) $batch->qty_available + 0.0001 < $qty) {
                    throw new RuntimeException(
                        "Insufficient stock on batch {$batch->batch_no} (available {$batch->qty_available})."
                    );
                }

                $invoiceId = InvoiceLine::query()
                    ->where('so_line_id', $soLine->id)
                    ->whereHas('invoice', fn ($q) => $q->where('status', '!=', InvoiceStatus::CANCELLED))
                    ->latest('id')
                    ->value('invoice_id');

                DispatchLine::create([
                    'dispatch_id' => $dispatch->id,
                    'so_line_id' => $soLine->id,
                    'invoice_id' => $invoiceId,
                    'batch_id' => $batch->id,
                    'qty' => $qty,
                ]);

                $note = $isFefo
                    ? 'FEFO'
                    : 'FEFO override: '.$reason;

                $this->stock->postMovement(
                    $batch,
                    StockMovementType::DISPATCH,
                    $qty,
                    $by,
                    $dispatch,
                    $note,
                );
                app(PackService::class)->consume($batch, $qty);
            }

            $this->refreshOrderStatus($order);

            return $dispatch->fresh(['lines.batch', 'lines.salesOrderLine.product', 'salesOrder.customer']);
        });
    }

    /**
     * Drain FEFO pool for this batch/qty. Returns true if this matched FEFO order.
     *
     * @param  list<array{batch_id:int,qty_left:float}>  $pool
     */
    protected function consumeFefoPool(array &$pool, int $batchId, float $qty): bool
    {
        $remaining = $qty;
        $working = $pool;

        while ($remaining > 0.0001) {
            $idx = null;
            foreach ($working as $i => $slot) {
                if ($slot['qty_left'] > 0.0001) {
                    $idx = $i;
                    break;
                }
            }

            if ($idx === null || (int) $working[$idx]['batch_id'] !== $batchId) {
                // Non-FEFO: still debit this batch if present so later checks stay consistent
                foreach ($pool as $i => $slot) {
                    if ((int) $slot['batch_id'] === $batchId) {
                        $pool[$i]['qty_left'] = max(0, round($slot['qty_left'] - $qty, 3));
                        break;
                    }
                }

                return false;
            }

            $take = min($working[$idx]['qty_left'], $remaining);
            $working[$idx]['qty_left'] = round($working[$idx]['qty_left'] - $take, 3);
            $remaining = round($remaining - $take, 3);
        }

        $pool = $working;

        return true;
    }

    public function refreshOrderStatus(SalesOrder $order): SalesOrder
    {
        $order->load('lines.dispatchLines');
        $anyRemaining = false;
        $anyDispatched = false;

        foreach ($order->lines as $line) {
            $remaining = $this->remainingQty($line);
            $dispatched = (float) $line->qty - $remaining;
            if ($dispatched > 0.0001) {
                $anyDispatched = true;
            }
            if ($remaining > 0.0001) {
                $anyRemaining = true;
            }
        }

        if (! $anyDispatched) {
            return $order;
        }

        $order->update([
            'status' => $anyRemaining
                ? SalesOrderStatus::PARTIALLY_DISPATCHED
                : SalesOrderStatus::DISPATCHED,
        ]);

        return $order->fresh();
    }

    /**
     * Queue rows: APPROVED / PARTIALLY_DISPATCHED with remaining + backorder flags.
     */
    public function queueQuery()
    {
        return SalesOrder::query()
            ->whereIn('status', [
                SalesOrderStatus::APPROVED,
                SalesOrderStatus::PARTIALLY_DISPATCHED,
                SalesOrderStatus::INVOICED,
                SalesOrderStatus::DISPATCHED,
            ])
            ->whereDate('order_date', '<=', now()->toDateString())
            ->whereHas('lines', function ($query) {
                $query->whereRaw(
                    '(SELECT COALESCE(SUM(il.qty), 0) FROM invoice_lines il INNER JOIN invoices i ON i.id = il.invoice_id AND i.deleted_at IS NULL WHERE il.so_line_id = sales_order_lines.id AND il.deleted_at IS NULL AND i.status != ?) > (SELECT COALESCE(SUM(dl.qty), 0) FROM dispatch_lines dl WHERE dl.so_line_id = sales_order_lines.id AND dl.deleted_at IS NULL)',
                    [InvoiceStatus::CANCELLED->value]
                );
            })
            ->with(['customer', 'owner', 'lines.product', 'lines.dispatchLines']);
    }

    /**
     * @return array{remaining:float,available:float,backorder:float,lines:Collection}
     */
    public function orderFulfillment(SalesOrder $order): array
    {
        $lines = collect();
        $remainingTotal = 0.0;
        $backorderTotal = 0.0;

        foreach ($order->lines as $line) {
            $remaining = $this->dispatchableQty($line);
            if ($remaining <= 0.0001) {
                continue;
            }
            $available = $this->availableQty((int) $line->product_id);
            $backorder = max(0, round($remaining - $available, 3));
            $remainingTotal += $remaining;
            $backorderTotal += $backorder;
            $lines->push([
                'so_line' => $line,
                'remaining' => $remaining,
                'available' => $available,
                'backorder' => $backorder,
                'invoice' => \App\Models\Invoice::query()
                    ->where('status', '!=', InvoiceStatus::CANCELLED)
                    ->whereHas('lines', fn ($q) => $q->where('so_line_id', $line->id))
                    ->latest('id')
                    ->first(['id', 'invoice_number']),
            ]);
        }

        return [
            'remaining' => round($remainingTotal, 3),
            'available' => round($remainingTotal - $backorderTotal, 3),
            'backorder' => round($backorderTotal, 3),
            'lines' => $lines,
        ];
    }

    protected function assertBatchDispatchable(StockBatch $batch, int $productId): void
    {
        if ((int) $batch->product_id !== $productId) {
            throw new InvalidArgumentException("Batch {$batch->batch_no} does not match the product.");
        }

        if ($batch->status !== StockBatchStatus::AVAILABLE) {
            throw new InvalidArgumentException(
                "Batch {$batch->batch_no} is {$batch->status?->value} and cannot be dispatched."
            );
        }

        if ($batch->expiry_date && $batch->expiry_date->lt(now()->startOfDay())) {
            throw new InvalidArgumentException("Batch {$batch->batch_no} is expired.");
        }
    }
}
