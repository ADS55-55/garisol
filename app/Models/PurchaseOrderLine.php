<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderLine extends Model
{
    protected $guarded = [];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function packSize()
    {
        return $this->belongsTo(ProductPackSize::class, 'pack_size_id');
    }

    public function remaining(): float
    {
        return max(0, round((float) $this->qty - (float) $this->qty_received, 3));
    }
}
