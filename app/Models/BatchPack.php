<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BatchPack extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'pack_qty' => 'decimal:3',
            'count' => 'decimal:3',
        ];
    }

    public function batch()
    {
        return $this->belongsTo(StockBatch::class, 'stock_batch_id');
    }
}
