<?php

namespace App\Models;

class ExpenseHead extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function payments()
    {
        return $this->hasMany(SupplierPayment::class);
    }
}
