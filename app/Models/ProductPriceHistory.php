<?php

namespace App\Models;

class ProductPriceHistory extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'standard_price' => 'decimal:2',
            'floor_price' => 'decimal:2',
            'landed_cost' => 'decimal:2',
            'effective_from' => 'date',
        ];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
