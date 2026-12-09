<?php

namespace App\Models;

use App\Enums\HazardClass;

class StorageLocation extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'hazard_class' => HazardClass::class,
            'is_active' => 'boolean',
        ];
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function stockBatches()
    {
        return $this->hasMany(StockBatch::class, 'location_id');
    }
}
