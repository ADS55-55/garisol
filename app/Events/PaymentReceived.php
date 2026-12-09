<?php

namespace App\Events;

use App\Models\PaymentReceipt;
use Illuminate\Foundation\Events\Dispatchable;

class PaymentReceived
{
    use Dispatchable;

    public function __construct(
        public PaymentReceipt $receipt,
        public string $message,
    ) {}
}
