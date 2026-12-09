<?php

namespace App\Models;

class PaymentTerm extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'advance_pct' => 'decimal:2',
            'is_default' => 'boolean',
        ];
    }

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }
}
