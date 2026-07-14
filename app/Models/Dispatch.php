<?php

namespace App\Models;

use App\Enums\DispatchStatus;

class Dispatch extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'dispatch_date' => 'date',
            'status' => DispatchStatus::class,
        ];
    }

    public function salesOrder()
    {
        return $this->belongsTo(SalesOrder::class, 'so_id');
    }

    public function lines()
    {
        return $this->hasMany(DispatchLine::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }
}
