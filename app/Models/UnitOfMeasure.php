<?php

namespace App\Models;

class UnitOfMeasure extends BusinessModel
{
    protected $table = 'units_of_measure';

    protected function casts(): array
    {
        return [
            'base_factor' => 'decimal:6',
            'is_active' => 'boolean',
        ];
    }

    public function baseUnit()
    {
        return $this->belongsTo(self::class, 'base_unit_id');
    }
}
