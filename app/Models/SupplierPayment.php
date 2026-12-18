<?php

namespace App\Models;

class SupplierPayment extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by_id');
    }

    public function expenseHead()
    {
        return $this->belongsTo(ExpenseHead::class);
    }

    public function lines()
    {
        return $this->hasMany(SupplierPaymentLine::class);
    }
}
