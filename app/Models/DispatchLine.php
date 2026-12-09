<?php

namespace App\Models;

class DispatchLine extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'qty' => 'decimal:3',
        ];
    }

    public function dispatch()
    {
        return $this->belongsTo(Dispatch::class);
    }

    public function salesOrderLine()
    {
        return $this->belongsTo(SalesOrderLine::class, 'so_line_id');
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function batch()
    {
        return $this->belongsTo(StockBatch::class, 'batch_id');
    }
}
