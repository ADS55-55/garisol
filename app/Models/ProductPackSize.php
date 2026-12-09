<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductPackSize extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3'];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
