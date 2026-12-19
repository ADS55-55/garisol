<?php

namespace App\Services\ApprovalResolvers;

use App\Enums\ApprovalStatus;
use App\Models\ApprovalRequest;
use App\Models\PurchaseOrder;

class PurchaseOrderResolver implements ApprovalResolver
{
    public function resolve(ApprovalRequest $request): void
    {
        $order = $request->entity;
        if (! $order instanceof PurchaseOrder) {
            $order = PurchaseOrder::query()->find($request->entity_id);
        }
        if (! $order) {
            return;
        }

        if ($request->status === ApprovalStatus::REJECTED || $request->status === ApprovalStatus::SENT_BACK) {
            $order->update([
                'status' => $request->status === ApprovalStatus::REJECTED ? 'rejected' : 'pending_approval',
            ]);

            return;
        }

        if ($request->status === ApprovalStatus::APPROVED) {
            $order->update(['status' => 'approved']);
        }
    }
}
