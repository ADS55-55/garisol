<?php

namespace App\Services\ApprovalResolvers;

use App\Enums\ApprovalStatus;
use App\Enums\StockBatchStatus;
use App\Enums\StockMovementType;
use App\Models\ApprovalRequest;
use App\Models\Lead;
use App\Models\Sample;
use App\Models\StockBatch;
use App\Services\StockService;

class SampleIssueResolver implements ApprovalResolver
{
    public function __construct(private readonly StockService $stock) {}

    public function resolve(ApprovalRequest $request): void
    {
        $sample = $request->entity;
        if (! $sample instanceof Sample) {
            $sample = Sample::query()->find($request->payload['sample_id'] ?? null);
        }
        if (! $sample) {
            return;
        }

        if ($request->status === ApprovalStatus::REJECTED || $request->status === ApprovalStatus::SENT_BACK) {
            $sample->update([
                'status' => $request->status === ApprovalStatus::REJECTED ? 'rejected' : 'sent_back',
                'sample_given' => false,
            ]);

            return;
        }

        if ($request->status !== ApprovalStatus::APPROVED) {
            return;
        }

        $batch = StockBatch::with('product.unit')->find($request->resolved_value['batch_id'] ?? $request->payload['batch_id'] ?? $sample->batch_id);
        if (! $batch) {
            return;
        }

        $qty = (float) ($request->resolved_value['qty'] ?? $request->payload['qty'] ?? $sample->qty);
        if ($qty <= 0) {
            return;
        }

        $this->stock->postMovement(
            $batch,
            StockMovementType::SAMPLE_ISSUE,
            $qty,
            $request->l2By ?? $request->l1By ?? $request->requestedBy,
            $sample,
            $request->payload['note'] ?? ('Sample '.$sample->sample_no),
        );

        $unitCost = (float) ($request->resolved_value['unit_cost'] ?? $request->payload['unit_cost'] ?? $sample->unit_cost ?? $batch->unit_cost ?? 0);

        $sample->update([
            'qty' => $qty,
            'unit_cost' => $unitCost,
            'status' => 'issued',
            'sample_given' => true,
            'sample_given_at' => now(),
        ]);

        if ($sample->lead_id) {
            Lead::query()->whereKey($sample->lead_id)->update(['sample_given_at' => now()]);
        }

        $batch->refresh();
        if ((float) $batch->qty_available <= 0 && (float) $batch->qty_quarantine <= 0) {
            $batch->update(['status' => StockBatchStatus::HOLD]);
        }
    }
}
