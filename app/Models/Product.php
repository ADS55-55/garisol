<?php

namespace App\Models;

use App\Enums\HazardClass;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Product extends BusinessModel implements HasMedia
{
    use InteractsWithMedia;

    protected function casts(): array
    {
        return [
            'hazard_class' => HazardClass::class,
            'gst_rate_pct' => 'decimal:2',
            'standard_price' => 'decimal:2',
            'floor_price' => 'decimal:2',
            'purchase_cost' => 'decimal:2',
            'reorder_level' => 'decimal:3',
            'batch_tracked' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('msds')->singleFile();
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function priceHistories()
    {
        return $this->hasMany(ProductPriceHistory::class);
    }

    public function customerPrices()
    {
        return $this->hasMany(CustomerPrice::class);
    }

    public function stockBatches()
    {
        return $this->hasMany(StockBatch::class);
    }
}
