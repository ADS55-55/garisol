<?php

namespace App\Services;

use App\Enums\ApprovalType;
use App\Enums\StockBatchStatus;
use App\Enums\StockMovementType;
use App\Models\StockBatch;
use App\Models\StockVariance;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AdjustmentService
{
    public function __construct(
        private readonly StockService $stock,
        private readonly ApprovalService $approvals,
    ) {}

    /**
     * Physical count. Posts immediately unless variance exceeds thresholds.
     *
     * @return array{status:string,variance:?StockVariance,approval_id:?int}
     */
    public function countBatch(StockBatch $batch, float $countedQty, string $note, User $by): array
    {
        if (blank($note)) {
            throw new RuntimeException('Variance note is mandatory.');
        }

        return DB::transaction(function () use ($batch, $countedQty, $note, $by) {
            $locked = StockBatch::query()->whereKey($batch->id)->lockForUpdate()->firstOrFail();
            $system = (float) $locked->qty_available;
            $varianceQty = $countedQty - $system;
            $value = abs($varianceQty) * (float) $locked->unit_cost;
            $pct = $system > 0 ? (abs($varianceQty) / $system) * 100 : ($varianceQty == 0 ? 0 : 100);

            $thresholdPct = (float) app(\App\Services\Settings::class)->inventory()['variance_approval_pct'];
            $thresholdValue = (float) config('garrisol.adjustment.variance_value_threshold', 10000);
            $needsApproval = abs($pct) > $thresholdPct || $value > $thresholdValue;

            $variance = StockVariance::create([
                'batch_id' => $locked->id,
                'product_id' => $locked->product_id,
                'system_qty' => $system,
                'counted_qty' => $countedQty,
                'variance_qty' => $varianceQty,
                'variance_value' => $value,
                'variance_pct' => round($pct, 2),
                'note' => $note,
                'counted_by_id' => $by->id,
                'status' => $needsApproval ? 'PENDING_APPROVAL' : 'POSTED',
            ]);

            if ($needsApproval) {
                $approval = $this->approvals->create(
                    ApprovalType::STOCK_ADJUSTMENT,
                    $by,
                    [
                        'stock_variance_id' => $variance->id,
                        'batch_id' => $locked->id,
                        'variance_qty' => $varianceQty,
                        'counted_qty' => $countedQty,
                        'system_qty' => $system,
                        'note' => $note,
                    ],
                    [
                        'risk_summary' => sprintf(
                            'Stock variance %s (%.1f%% / %s) on batch %s',
                            $varianceQty > 0 ? '+'.number_format($varianceQty, 3) : number_format($varianceQty, 3),
                            $pct,
                            format_inr($value),
                            $locked->batch_no,
                        ),
                    ],
                    $variance,
                );

                $variance->update(['approval_request_id' => $approval->id]);

                return [
                    'status' => 'PENDING_APPROVAL',
                    'variance' => $variance->fresh(),
                    'approval_id' => $approval->id,
                ];
            }

            $movement = $this->stock->postMovement(
                $locked,
                StockMovementType::ADJUSTMENT,
                $varianceQty,
                $by,
                $variance,
                $note,
            );

            $variance->update([
                'stock_movement_id' => $movement->id,
                'status' => 'POSTED',
            ]);

            return [
                'status' => 'POSTED',
                'variance' => $variance->fresh(),
                'approval_id' => null,
            ];
        });
    }

    public function requestWriteOff(StockBatch $batch, string $note, User $by): \App\Models\ApprovalRequest
    {
        return $this->approvals->create(
            ApprovalType::STOCK_WRITEOFF,
            $by,
            [
                'batch_id' => $batch->id,
                'qty' => (float) $batch->qty_quarantine > 0 ? (float) $batch->qty_quarantine : (float) $batch->qty_available,
                'bucket' => (float) $batch->qty_quarantine > 0 ? 'quarantine' : 'available',
                'note' => $note,
            ],
            [
                'risk_summary' => 'Write-off batch '.$batch->batch_no.' · '.format_inr(((float) $batch->unit_cost) * max((float) $batch->qty_quarantine, (float) $batch->qty_available)),
                'product' => $batch->product?->name,
            ],
            $batch,
        );
    }
}
