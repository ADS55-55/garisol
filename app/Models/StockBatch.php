<?php

namespace App\Models;

use App\Enums\StockBatchStatus;

class StockBatch extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'mfg_date' => 'date',
            'expiry_date' => 'date',
            'qty_available' => 'decimal:3',
            'qty_quarantine' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'status' => StockBatchStatus::class,
        ];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function location()
    {
        return $this->belongsTo(StorageLocation::class, 'location_id');
    }

    public function grn()
    {
        return $this->belongsTo(Grn::class);
    }

    public function packs()
    {
        return $this->hasMany(BatchPack::class, 'stock_batch_id');
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class, 'batch_id');
    }
}
