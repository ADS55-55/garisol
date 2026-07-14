<?php

namespace App\Services\ApprovalResolvers;

use App\Enums\ApprovalStatus;
use App\Models\ApprovalRequest;
use App\Models\Customer;

class CreditPeriodResolver implements ApprovalResolver
{
    public function resolve(ApprovalRequest $request): void
    {
        if ($request->status !== ApprovalStatus::APPROVED) {
            return;
        }

        $customer = $request->entity;
        if (! $customer instanceof Customer) {
            $customerId = $request->payload['customer_id'] ?? null;
            $customer = $customerId ? Customer::find($customerId) : null;
        }

        if (! $customer) {
            return;
        }

        $data = array_merge($request->payload ?? [], $request->resolved_value ?? []);

        $customer->update([
            'credit_limit' => $data['credit_limit'] ?? $customer->credit_limit,
            'credit_period_days' => $data['credit_period_days'] ?? $customer->credit_period_days,
            'payment_term_id' => $data['payment_term_id'] ?? $customer->payment_term_id,
        ]);
    }
}
