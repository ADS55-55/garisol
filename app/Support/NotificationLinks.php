<?php

namespace App\Support;

use App\Enums\UserType;
use App\Models\User;

class NotificationLinks
{
    public static function url(array $data): ?string
    {
        if (! empty($data['url']) && is_string($data['url'])) {
            return $data['url'];
        }

        if (! empty($data['invoice_id'])) {
            return route('ops.invoices.show', $data['invoice_id']);
        }

        if (! empty($data['sales_order_id'])) {
            return route('portal.orders.show', $data['sales_order_id']);
        }

        if (! empty($data['receipt_id']) && ! empty($data['customer_id'])) {
            return route('portal.customers.show', ['customer' => $data['customer_id'], 'tab' => 'invoices']);
        }

        if (! empty($data['customer_id'])) {
            return route('portal.customers.show', $data['customer_id']);
        }

        if (! empty($data['visit_id'])) {
            return route('portal.visits');
        }

        if (! empty($data['lead_id'])) {
            return route('portal.onboarding', $data['lead_id']);
        }

        if (! empty($data['follow_up_type'])) {
            return route('portal.followups', ['type' => $data['follow_up_type']]);
        }

        return null;
    }

    public static function forPortalUser(User $user): bool
    {
        return in_array($user->user_type, [UserType::AGENT, UserType::IN_HOUSE_SALES], true);
    }
}
