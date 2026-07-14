<?php

namespace App\Models;

class PaymentTerm extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'advance_pct' => 'decimal:2',
        ];
    }

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }
}
