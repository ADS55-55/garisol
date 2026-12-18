<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierPaymentLine extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function payment()
    {
        return $this->belongsTo(SupplierPayment::class, 'supplier_payment_id');
    }

    public function grn()
    {
        return $this->belongsTo(Grn::class);
    }
}
