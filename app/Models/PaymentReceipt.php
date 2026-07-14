<?php

namespace App\Models;

use App\Enums\PaymentMode;
use App\Enums\PaymentReceiptStatus;

class PaymentReceipt extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'receipt_date' => 'date',
            'amount' => 'decimal:2',
            'mode' => PaymentMode::class,
            'cheque_date' => 'date',
            'status' => PaymentReceiptStatus::class,
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by_id');
    }

    public function allocations()
    {
        return $this->hasMany(PaymentAllocation::class, 'receipt_id');
    }
}
