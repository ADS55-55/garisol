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
            'landed_cost' => 'decimal:2',
            'reorder_level' => 'decimal:3',
            'batch_tracked' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('msds')->singleFile();
        $this->addMediaCollection('spec_sheet')->singleFile();
    }

    public function documents()
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function subCategory()
    {
        return $this->belongsTo(Category::class, 'sub_category_id');
    }

    public function chemicalGroup()
    {
        return $this->belongsTo(ChemicalGroup::class);
    }

    public function unit()
    {
        return $this->belongsTo(UnitOfMeasure::class, 'uom_id');
    }

    public function packSizes()
    {
        return $this->hasMany(ProductPackSize::class);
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
