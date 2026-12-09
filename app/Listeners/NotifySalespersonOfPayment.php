<?php

namespace App\Listeners;

use App\Events\PaymentReceived;
use App\Notifications\PaymentReceivedNotification;

class NotifySalespersonOfPayment
{
    public function handle(PaymentReceived $event): void
    {
        $receipt = $event->receipt->loadMissing(['customer.owner', 'allocations.invoice']);
        $owner = $receipt->customer?->owner;
        if (! $owner) {
            return;
        }

        $invoiceId = $receipt->allocations
            ->first(fn ($allocation) => $allocation->invoice_id)?->invoice_id;

        $owner->notify(new PaymentReceivedNotification(
            'Payment received',
            $event->message,
            $receipt,
            array_filter([
                'customer_id' => $receipt->customer_id,
                'invoice_id' => $invoiceId ? (int) $invoiceId : null,
            ]),
        ));
    }
}
