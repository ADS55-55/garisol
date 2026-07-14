<?php

namespace App\Models;

class PaymentAllocation extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function receipt()
    {
        return $this->belongsTo(PaymentReceipt::class, 'receipt_id');
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
