<?php

namespace App\Services\ApprovalResolvers;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Enums\SalesOrderStatus;
use App\Models\ApprovalRequest;
use App\Models\SalesOrder;
use App\Notifications\OrderStatusNotification;
use App\Services\OrderService;

class OrderApprovalResolver implements ApprovalResolver
{
    public function __construct(private readonly OrderService $orders) {}

    public function resolve(ApprovalRequest $request): void
    {
        $order = $request->entity;
        if (! $order instanceof SalesOrder) {
            $order = isset($request->payload['so_number'])
                ? SalesOrder::where('so_number', $request->payload['so_number'])->first()
                : null;
        }

        if (! $order) {
            return;
        }

        if ($order->status === SalesOrderStatus::CANCELLED) {
            return;
        }

        if (in_array($request->status, [ApprovalStatus::REJECTED, ApprovalStatus::SENT_BACK], true)) {
            $order->update(['status' => SalesOrderStatus::DRAFT]);
            $order->owner?->notify(new OrderStatusNotification(
                $order,
                'Order returned to DRAFT',
                "{$request->type->value} was {$request->status->value} for {$order->so_number}. ".($request->l2_note ?: $request->l1_note ?: ''),
            ));

            return;
        }

        if ($request->status !== ApprovalStatus::APPROVED) {
            return;
        }

        if ($request->type === ApprovalType::PRICE_VARIANCE && $request->resolved_value) {
            $this->orders->applyLineRateModifications($order->fresh(['lines']), $request->resolved_value);
        }

        $pending = ApprovalRequest::query()
            ->where('entity_type', $order->getMorphClass())
            ->where('entity_id', $order->id)
            ->whereIn('status', [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2])
            ->exists();

        if ($pending) {
            return;
        }

        $rejected = ApprovalRequest::query()
            ->where('entity_type', $order->getMorphClass())
            ->where('entity_id', $order->id)
            ->whereIn('status', [ApprovalStatus::REJECTED, ApprovalStatus::SENT_BACK])
            ->exists();

        if ($rejected) {
            $order->update(['status' => SalesOrderStatus::DRAFT]);

            return;
        }

        $order->update(['status' => SalesOrderStatus::APPROVED]);
        $order->owner?->notify(new OrderStatusNotification(
            $order,
            'Order approved',
            "{$order->so_number} is now APPROVED and ready for dispatch.",
        ));
    }
}
