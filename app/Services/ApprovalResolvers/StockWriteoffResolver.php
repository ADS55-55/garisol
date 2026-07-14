<?php

namespace App\Services\ApprovalResolvers;

use App\Enums\ApprovalStatus;
use App\Enums\StockBatchStatus;
use App\Enums\StockMovementType;
use App\Models\ApprovalRequest;
use App\Models\StockBatch;
use App\Services\StockService;

class StockWriteoffResolver implements ApprovalResolver
{
    public function __construct(private readonly StockService $stock) {}

    public function resolve(ApprovalRequest $request): void
    {
        if ($request->status !== ApprovalStatus::APPROVED) {
            return;
        }

        $batch = $request->entity;
        if (! $batch instanceof StockBatch) {
            $batch = StockBatch::find($request->payload['batch_id'] ?? null);
        }
        if (! $batch) {
            return;
        }

        $bucket = $request->payload['bucket'] ?? 'quarantine';
        $qty = (float) ($request->resolved_value['qty'] ?? $request->payload['qty'] ?? 0);
        if ($qty <= 0) {
            $qty = $bucket === 'quarantine' ? (float) $batch->qty_quarantine : (float) $batch->qty_available;
        }

        if ($qty <= 0) {
            return;
        }

        $this->stock->postMovement(
            $batch,
            StockMovementType::WRITEOFF,
            $qty,
            $request->l2By ?? $request->l1By ?? $request->requestedBy,
            $request,
            $request->payload['note'] ?? 'Stock write-off',
            $bucket,
        );

        $batch->refresh();
        if ((float) $batch->qty_available <= 0 && (float) $batch->qty_quarantine <= 0) {
            $batch->update(['status' => StockBatchStatus::HOLD]);
        }
    }
}
