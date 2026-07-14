<?php

namespace App\Models;

class SalesOrderLine extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'qty' => 'decimal:3',
            'rate' => 'decimal:2',
            'effective_base_rate' => 'decimal:2',
            'gst_rate_pct' => 'decimal:2',
            'line_taxable' => 'decimal:2',
            'line_gst' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function salesOrder()
    {
        return $this->belongsTo(SalesOrder::class, 'so_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function dispatchLines()
    {
        return $this->hasMany(DispatchLine::class, 'so_line_id');
    }

    public function remainingQty(): float
    {
        $dispatched = (float) $this->dispatchLines()->sum('qty');

        return max(0, round((float) $this->qty - $dispatched, 3));
    }
}
