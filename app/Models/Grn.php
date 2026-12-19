<?php

namespace App\Models;

class Grn extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'supplier_invoice_date' => 'date',
            'msds_verified' => 'boolean',
        ];
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function enteredBy()
    {
        return $this->belongsTo(User::class, 'entered_by_id');
    }

    public function lines()
    {
        return $this->hasMany(GrnLine::class);
    }

    public function stockBatches()
    {
        return $this->hasMany(StockBatch::class);
    }
}
