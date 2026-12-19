<?php

namespace App\Services;

use App\Enums\StockBatchStatus;
use App\Enums\StockMovementType;
use App\Models\Grn;
use App\Models\GrnLine;
use App\Models\Product;
use App\Models\StorageLocation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class GrnService
{
    public function __construct(
        private readonly StockService $stock,
        private readonly NumberSeriesService $numbers,
    ) {}

    public function previewNumber(): string
    {
        // Display-only hint; actual number allocated on save.
        $series = \App\Models\NumberSeries::query()->where('key', 'GRN')->first();
        if (! $series) {
            return 'GAR/GRN/…';
        }

        return $series->prefix.str_pad((string) $series->next_number, (int) $series->pad_length, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array{supplier_id:int,po_ref?:?string,supplier_invoice_no:string,supplier_invoice_date:string,inspected_by?:?string,msds_verified?:bool,condition_note?:?string,hazard_override_note?:?string,lines:list<array>}  $header
     */
    public function post(array $header, User $enteredBy): Grn
    {
        $lines = $header['lines'] ?? [];
        if ($lines === []) {
            throw new InvalidArgumentException('GRN requires at least one line.');
        }

        return DB::transaction(function () use ($header, $lines, $enteredBy) {
            $override = $header['hazard_override_note'] ?? null;

            $purchaseOrderId = $header['purchase_order_id'] ?? null;
            $poRef = $header['po_ref'] ?? null;
            if ($purchaseOrderId) {
                $linked = \App\Models\PurchaseOrder::query()->find($purchaseOrderId);
                $poRef = $linked?->po_number ?? $poRef;
            }

            $grn = Grn::create([
                'grn_number' => $this->numbers->next('GRN'),
                'supplier_id' => $header['supplier_id'],
                'purchase_order_id' => $purchaseOrderId,
                'po_ref' => $poRef,
                'supplier_invoice_no' => $header['supplier_invoice_no'],
                'supplier_invoice_date' => $header['supplier_invoice_date'],
                'entered_by_id' => $enteredBy->id,
                'inspected_by' => $header['inspected_by'] ?? $enteredBy->name,
                'msds_verified' => (bool) ($header['msds_verified'] ?? false),
                'condition_note' => $header['condition_note'] ?? null,
                'status' => 'POSTED',
                'inward_type' => $header['inward_type'] ?? 'third_party',
                'return_invoice_id' => ($header['inward_type'] ?? '') === 'customer_return' ? ($header['return_invoice_id'] ?? null) : null,
            ]);

            foreach ($lines as $row) {
                $product = Product::findOrFail($row['product_id']);
                $location = StorageLocation::findOrFail($row['location_id']);

                $this->stock->assertHazardCompatible($product, $location, $override);

                $received = (float) $row['qty_received'];
                $accepted = (float) $row['qty_accepted'];
                $rejected = (float) ($row['qty_rejected'] ?? 0);

                if (abs(($accepted + $rejected) - $received) > 0.0001) {
                    throw new InvalidArgumentException('qty_received must equal qty_accepted + qty_rejected.');
                }

                if ($product->batch_tracked && blank($row['batch_no'] ?? null)) {
                    throw new InvalidArgumentException("Batch number required for {$product->item_code}.");
                }

                if ($product->shelf_life_days && blank($row['expiry_date'] ?? null)) {
                    throw new InvalidArgumentException("Expiry date required for {$product->item_code}.");
                }

                if (! blank($row['expiry_date'] ?? null) && \Illuminate\Support\Carbon::parse($row['expiry_date'])->lt(now()->startOfDay())) {
                    throw new InvalidArgumentException("Expiry date cannot be in the past for {$product->item_code}.");
                }

                $batchNo = $row['batch_no'] ?: ('NB-'.$product->item_code.'-'.now()->format('Ymd'));

                $line = GrnLine::create([
                    'grn_id' => $grn->id,
                    'product_id' => $product->id,
                    'purchase_order_line_id' => $row['purchase_order_line_id'] ?? null,
                    'batch_no' => $batchNo,
                    'mfg_date' => $row['mfg_date'] ?? null,
                    'expiry_date' => $row['expiry_date'] ?? null,
                    'qty_received' => $received,
                    'qty_accepted' => $accepted,
                    'qty_rejected' => $rejected,
                    'rate' => $row['rate'],
                    'location_id' => $location->id,
                ]);

                if ($accepted > 0) {
                    $batch = $this->stock->findOrCreateBatch([
                        'product_id' => $product->id,
                        'batch_no' => $batchNo,
                        'mfg_date' => $row['mfg_date'] ?? null,
                        'expiry_date' => $row['expiry_date'] ?? null,
                        'location_id' => $location->id,
                        'unit_cost' => $row['rate'],
                        'grn_id' => $grn->id,
                        'status' => StockBatchStatus::AVAILABLE,
                    ]);

                    if ($batch->status === StockBatchStatus::QUARANTINE && (float) $batch->qty_quarantine <= 0) {
                        $batch->status = StockBatchStatus::AVAILABLE;
                        $batch->save();
                    }

                    $this->stock->postMovement(
                        $batch,
                        StockMovementType::INWARD,
                        $accepted,
                        $enteredBy,
                        $line,
                        'GRN '.$grn->grn_number.' accepted',
                        'available',
                    );

                    if (! empty($row['packs']) && is_array($row['packs'])) {
                        app(PackService::class)->set($batch, $row['packs']);
                    }
                }

                if ($rejected > 0) {
                    $qBatch = $this->stock->findOrCreateBatch([
                        'product_id' => $product->id,
                        'batch_no' => $batchNo.'-Q',
                        'mfg_date' => $row['mfg_date'] ?? null,
                        'expiry_date' => $row['expiry_date'] ?? null,
                        'location_id' => $location->id,
                        'unit_cost' => $row['rate'],
                        'grn_id' => $grn->id,
                        'status' => StockBatchStatus::QUARANTINE,
                    ]);

                    $qBatch->status = StockBatchStatus::QUARANTINE;
                    $qBatch->save();

                    $this->stock->postMovement(
                        $qBatch,
                        StockMovementType::INWARD,
                        $rejected,
                        $enteredBy,
                        $line,
                        'GRN '.$grn->grn_number.' rejected → quarantine',
                        'quarantine',
                    );
                }
            }

            if ($purchaseOrderId) {
                app(PurchaseOrderService::class)->receive(
                    (int) $purchaseOrderId,
                    (int) $header['supplier_id'],
                    collect($lines)->map(fn (array $row) => [
                        'purchase_order_line_id' => $row['purchase_order_line_id'] ?? null,
                        'product_id' => (int) $row['product_id'],
                        'qty' => (float) $row['qty_accepted'],
                    ])->all(),
                );
            }

            return $grn->fresh(['lines.product', 'lines.location', 'supplier', 'enteredBy']);
        });
    }
}
