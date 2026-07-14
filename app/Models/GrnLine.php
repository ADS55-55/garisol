<?php

namespace App\Models;

class GrnLine extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'mfg_date' => 'date',
            'expiry_date' => 'date',
            'qty_received' => 'decimal:3',
            'qty_accepted' => 'decimal:3',
            'qty_rejected' => 'decimal:3',
            'rate' => 'decimal:2',
        ];
    }

    public function grn()
    {
        return $this->belongsTo(Grn::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function location()
    {
        return $this->belongsTo(StorageLocation::class, 'location_id');
    }
}
