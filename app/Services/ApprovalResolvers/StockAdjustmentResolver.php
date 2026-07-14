<?php

namespace App\Services\ApprovalResolvers;

use App\Enums\ApprovalStatus;
use App\Enums\StockMovementType;
use App\Models\ApprovalRequest;
use App\Models\StockBatch;
use App\Models\StockVariance;
use App\Services\StockService;

class StockAdjustmentResolver implements ApprovalResolver
{
    public function __construct(private readonly StockService $stock) {}

    public function resolve(ApprovalRequest $request): void
    {
        $variance = $request->entity;
        if (! $variance instanceof StockVariance) {
            $variance = StockVariance::find($request->payload['stock_variance_id'] ?? null);
        }

        if (! $variance) {
            return;
        }

        if ($request->status === ApprovalStatus::REJECTED || $request->status === ApprovalStatus::SENT_BACK) {
            $variance->update(['status' => 'REJECTED']);

            return;
        }

        if ($request->status !== ApprovalStatus::APPROVED) {
            return;
        }

        $batch = StockBatch::findOrFail($variance->batch_id);
        $data = array_merge($request->payload ?? [], $request->resolved_value ?? []);
        $delta = (float) ($data['variance_qty'] ?? $variance->variance_qty);

        $movement = $this->stock->postMovement(
            $batch,
            StockMovementType::ADJUSTMENT,
            $delta,
            $request->l2By ?? $request->l1By ?? $request->requestedBy,
            $variance,
            $variance->note,
        );

        $variance->update([
            'stock_movement_id' => $movement->id,
            'status' => 'POSTED',
        ]);
    }
}
