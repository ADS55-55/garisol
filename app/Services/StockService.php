<?php

namespace App\Services;

use App\Enums\HazardClass;
use App\Enums\StockBatchStatus;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\StorageLocation;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class StockService
{
    /**
     * Post a stock movement and update batch quantities in the same transaction.
     * Qty is always positive; direction is inferred from movement type
     * (except ADJUSTMENT, which uses signed $qty).
     */
    public function postMovement(
        StockBatch $batch,
        StockMovementType $type,
        float|string $qty,
        User $by,
        ?Model $ref = null,
        ?string $note = null,
        string $bucket = 'available', // available | quarantine
    ): StockMovement {
        return DB::transaction(function () use ($batch, $type, $qty, $by, $ref, $note, $bucket) {
            /** @var StockBatch $locked */
            $locked = StockBatch::query()->whereKey($batch->id)->lockForUpdate()->firstOrFail();

            $amount = (float) $qty;

            if ($type === StockMovementType::ADJUSTMENT) {
                $delta = $amount;
            } elseif (in_array($type, [StockMovementType::INWARD], true)) {
                $delta = abs($amount);
            } else {
                $delta = -abs($amount);
            }

            if ($bucket === 'quarantine') {
                $newQty = (float) $locked->qty_quarantine + $delta;
                if ($newQty < -0.0001) {
                    throw new RuntimeException('Insufficient quarantine quantity.');
                }
                $locked->qty_quarantine = max(0, $newQty);
            } else {
                $newQty = (float) $locked->qty_available + $delta;
                if ($newQty < -0.0001) {
                    throw new RuntimeException('Insufficient available quantity on batch '.$locked->batch_no.'.');
                }
                $locked->qty_available = max(0, $newQty);
            }

            $locked->save();

            $movement = new StockMovement([
                'product_id' => $locked->product_id,
                'batch_id' => $locked->id,
                'type' => $type,
                'qty' => $type === StockMovementType::ADJUSTMENT ? $amount : abs($amount),
                'by_id' => $by->id,
                'note' => $note,
                'created_at' => now(),
            ]);

            if ($ref) {
                $movement->refEntity()->associate($ref);
            }

            $movement->save();

            return $movement->fresh();
        });
    }

    public function findOrCreateBatch(array $attrs): StockBatch
    {
        $existing = StockBatch::query()
            ->where('product_id', $attrs['product_id'])
            ->where('batch_no', $attrs['batch_no'])
            ->where('location_id', $attrs['location_id'])
            ->first();

        if ($existing) {
            return $existing;
        }

        return StockBatch::create([
            'product_id' => $attrs['product_id'],
            'batch_no' => $attrs['batch_no'],
            'mfg_date' => $attrs['mfg_date'] ?? null,
            'expiry_date' => $attrs['expiry_date'] ?? null,
            'location_id' => $attrs['location_id'],
            'qty_available' => 0,
            'qty_quarantine' => 0,
            'unit_cost' => $attrs['unit_cost'] ?? 0,
            'grn_id' => $attrs['grn_id'] ?? null,
            'status' => $attrs['status'] ?? StockBatchStatus::AVAILABLE,
        ]);
    }

    public function assertHazardCompatible(Product $product, StorageLocation $location, ?string $overrideNote = null): void
    {
        $productHazard = $product->hazard_class?->value ?? HazardClass::NONE->value;
        $locationHazard = $location->hazard_class?->value ?? HazardClass::NONE->value;

        $map = config('garrisol.hazard_incompatibilities', []);
        $forbidden = $map[$productHazard] ?? [];

        if (in_array($locationHazard, $forbidden, true) || in_array($productHazard, $map[$locationHazard] ?? [], true)) {
            if (blank($overrideNote)) {
                throw new InvalidArgumentException(
                    "Hazard conflict: product {$productHazard} vs location {$locationHazard}. Enter an override note to proceed."
                );
            }
        }
    }

    /**
     * FEFO batches with available qty for a product.
     */
    public function fefoBatches(int $productId)
    {
        return StockBatch::query()
            ->where('product_id', $productId)
            ->where('status', StockBatchStatus::AVAILABLE)
            ->where('qty_available', '>', 0)
            ->where(function ($q) {
                $q->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', now()->toDateString());
            })
            ->when(app(\App\Services\Settings::class)->inventory()['picking_rule'] === 'FIFO', fn ($q) => $q->orderBy('id'))
            ->when(app(\App\Services\Settings::class)->inventory()['picking_rule'] !== 'FIFO', function ($q) {
                $q->orderByRaw('expiry_date IS NULL')->orderBy('expiry_date');
            })
            ->with('location.warehouse')
            ->get();
    }

    public function releaseFromQuarantine(StockBatch $batch, User $by, ?string $note = null): StockBatch
    {
        return DB::transaction(function () use ($batch, $by, $note) {
            $locked = StockBatch::query()->whereKey($batch->id)->lockForUpdate()->firstOrFail();
            $qty = (float) $locked->qty_quarantine;
            if ($qty <= 0) {
                throw new RuntimeException('No quarantine quantity to release.');
            }

            $locked->qty_available = (float) $locked->qty_available + $qty;
            $locked->qty_quarantine = 0;
            $locked->status = StockBatchStatus::AVAILABLE;
            $locked->save();

            StockMovement::create([
                'product_id' => $locked->product_id,
                'batch_id' => $locked->id,
                'type' => StockMovementType::ADJUSTMENT,
                'qty' => $qty,
                'by_id' => $by->id,
                'note' => $note ?: 'QA release from quarantine',
                'created_at' => now(),
            ]);

            return $locked->fresh();
        });
    }

    public function sweepExpired(): int
    {
        return StockBatch::query()
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', now()->toDateString())
            ->where('status', '!=', StockBatchStatus::EXPIRED)
            ->update(['status' => StockBatchStatus::EXPIRED]);
    }
}
