<?php

namespace App\Services\ApprovalResolvers;

use App\Enums\ApprovalStatus;
use App\Enums\CustomerPriceStatus;
use App\Models\ApprovalRequest;
use App\Models\CustomerPrice;

class SpecialRateResolver implements ApprovalResolver
{
    public function resolve(ApprovalRequest $request): void
    {
        $price = $request->entity;
        if (! $price instanceof CustomerPrice) {
            $priceId = $request->payload['customer_price_id'] ?? null;
            $price = $priceId ? CustomerPrice::find($priceId) : null;
        }

        if (! $price) {
            return;
        }

        if ($request->status === ApprovalStatus::APPROVED) {
            $resolved = $request->resolved_value ?? [];
            $price->update([
                'special_rate' => $resolved['special_rate'] ?? $price->special_rate,
                'valid_from' => $resolved['valid_from'] ?? $price->valid_from,
                'valid_to' => array_key_exists('valid_to', $resolved) ? $resolved['valid_to'] : $price->valid_to,
                'status' => CustomerPriceStatus::ACTIVE,
                'approved_by_id' => $request->l2_by_id ?? $request->l1_by_id,
            ]);

            return;
        }

        if (in_array($request->status, [ApprovalStatus::REJECTED, ApprovalStatus::SENT_BACK], true)) {
            $price->update(['status' => CustomerPriceStatus::REJECTED]);
        }
    }
}
