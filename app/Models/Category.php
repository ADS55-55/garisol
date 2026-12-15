<?php

namespace App\Models;

class Category extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'gst_rate_pct' => 'decimal:2',
            'pack_sizes' => 'array',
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

    public function subProducts()
    {
        return $this->hasMany(Product::class, 'sub_category_id');
    }

    public function defaultUnit()
    {
        return $this->belongsTo(UnitOfMeasure::class, 'default_uom_id');
    }
}
