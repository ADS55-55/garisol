<?php

namespace App\Services;

use App\Enums\ApprovalType;
use App\Models\NumberSeries;
use App\Models\Product;
use App\Models\ProductPackSize;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PurchaseOrderService
{
    public function __construct(
        private readonly NumberSeriesService $numbers,
        private readonly ApprovalService $approvals,
    ) {}

    /**
     * @param  array{supplier_id:int,po_date:string,expected_on?:?string,remarks?:?string,lines:list<array{product_id:int,qty:float|string,rate:float|string}>}  $data
     */
    public function create(array $data, User $by): PurchaseOrder
    {
        $lines = $data['lines'] ?? [];
        if ($lines === []) {
            throw new InvalidArgumentException('A purchase order needs at least one material.');
        }

        $supplier = Supplier::query()->find($data['supplier_id'] ?? null);
        if (! $supplier) {
            throw new InvalidArgumentException('Choose a supplier.');
        }

        return DB::transaction(function () use ($data, $lines, $by, $supplier) {
            $this->ensureSeries();

            $order = PurchaseOrder::create([
                'po_number' => $this->numbers->next('PO'),
                'supplier_id' => $supplier->id,
                'po_date' => $data['po_date'],
                'expected_on' => $data['expected_on'] ?: null,
                'remarks' => $data['remarks'] ?: null,
                'status' => 'pending_approval',
                'created_by' => $by->id,
            ]);

            $snapshot = [];
            foreach ($lines as $row) {
                $product = Product::query()->findOrFail($row['product_id']);
                $qty = round((float) $row['qty'], 3);
                $rate = round((float) $row['rate'], 2);
                if ($qty <= 0 || $rate <= 0) {
                    throw new InvalidArgumentException("Enter a quantity and a rate for {$product->name}.");
                }

                $pack = $this->pack($row);
                $line = PurchaseOrderLine::create([
                    'purchase_order_id' => $order->id,
                    'product_id' => $product->id,
                    'pack_size_id' => $pack['pack_size_id'],
                    'pack_label' => $pack['pack_label'],
                    'pack_each' => $pack['pack_each'],
                    'pack_count' => $pack['pack_count'],
                    'qty' => $qty,
                    'rate' => $rate,
                ]);

                $snapshot[] = [
                    'line_id' => $line->id,
                    'product' => $product->name,
                    'code' => $product->item_code,
                    'qty' => $qty,
                    'rate' => $rate,
                ];
            }

            $this->approvals->create(
                ApprovalType::PURCHASE_ORDER,
                $by,
                [
                    'po_number' => $order->po_number,
                    'supplier' => $supplier->name,
                    'lines' => $snapshot,
                ],
                ['supplier_id' => $supplier->id],
                $order,
            );

            return $order->fresh(['lines.product', 'supplier']);
        });
    }

    /**
     * @param  list<array{purchase_order_line_id?:int|null,product_id:int,qty:float}>  $received
     */
    public function receive(int $purchaseOrderId, int $supplierId, array $received): void
    {
        $order = PurchaseOrder::query()->with('lines')->lockForUpdate()->find($purchaseOrderId);
        if (! $order || $order->status !== 'approved') {
            throw new InvalidArgumentException('Inward only against an approved purchase order.');
        }
        if ((int) $order->supplier_id !== $supplierId) {
            throw new InvalidArgumentException('This purchase order belongs to a different supplier.');
        }

        foreach ($received as $row) {
            $qty = round((float) ($row['qty'] ?? 0), 3);
            if ($qty <= 0) {
                continue;
            }

            $line = null;
            if (! empty($row['purchase_order_line_id'])) {
                $line = $order->lines->firstWhere('id', (int) $row['purchase_order_line_id']);
            }
            if (! $line) {
                $line = $order->lines->first(fn (PurchaseOrderLine $candidate) => (int) $candidate->product_id === (int) $row['product_id'] && $candidate->remaining() + 0.0001 >= $qty);
            }
            if (! $line || (int) $line->product_id !== (int) $row['product_id']) {
                throw new InvalidArgumentException('One of the materials is not on this purchase order.');
            }
            if ($qty > $line->remaining() + 0.0001) {
                throw new InvalidArgumentException('Accepted quantity is more than this purchase order still has open.');
            }

            $line->qty_received = round((float) $line->qty_received + $qty, 3);
            $line->save();
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{pack_size_id:?int,pack_label:?string,pack_each:?float,pack_count:?float}
     */
    private function pack(array $row): array
    {
        $count = round((float) ($row['pack_count'] ?? 0), 3);
        $choice = (string) ($row['pack_size_id'] ?? '');
        if ($choice === 'custom') {
            return [
                'pack_size_id' => null,
                'pack_label' => trim((string) ($row['custom_label'] ?? '')) ?: 'Custom',
                'pack_each' => round((float) ($row['custom_qty'] ?? 0), 3),
                'pack_count' => $count > 0 ? $count : null,
            ];
        }
        if ($choice !== '' && ctype_digit($choice)) {
            $size = ProductPackSize::query()->find((int) $choice);

            return [
                'pack_size_id' => $size?->id,
                'pack_label' => $size?->label,
                'pack_each' => $size?->quantity !== null ? (float) $size->quantity : null,
                'pack_count' => $count > 0 ? $count : null,
            ];
        }

        return ['pack_size_id' => null, 'pack_label' => null, 'pack_each' => null, 'pack_count' => null];
    }

    private function ensureSeries(): void
    {
        if (NumberSeries::query()->where('key', 'PO')->exists()) {
            return;
        }

        $fy = config('garrisol.fy_label', '26-27');
        NumberSeries::query()->create([
            'key' => 'PO',
            'label' => 'Purchase order',
            'prefix' => 'GAR/PO/'.$fy.'/',
            'fy_label' => $fy,
            'next_number' => 1,
            'pad_length' => 4,
            'reset_rule' => 'yearly',
        ]);
    }
}
