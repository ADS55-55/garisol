<?php

namespace App\Models;

class Category extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function defaultUnit()
    {
        return $this->belongsTo(UnitOfMeasure::class, 'default_uom_id');
    }
}
