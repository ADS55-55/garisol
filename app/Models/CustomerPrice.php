<?php

namespace App\Models;

use App\Enums\CustomerPriceStatus;

class CustomerPrice extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'special_rate' => 'decimal:2',
            'valid_from' => 'date',
            'valid_to' => 'date',
            'status' => CustomerPriceStatus::class,
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by_id');
    }
}
