<?php

namespace App\Models;

class PurchaseOrder extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'po_date' => 'date',
            'expected_on' => 'date',
        ];
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function lines()
    {
        return $this->hasMany(PurchaseOrderLine::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function grns()
    {
        return $this->hasMany(Grn::class);
    }

    public function openAmount(): float
    {
        return (float) $this->lines->sum(function (PurchaseOrderLine $line) {
            $open = max(0, (float) $line->qty - (float) $line->qty_received);

            return $open * (float) $line->rate;
        });
    }

    public function hasRemaining(): bool
    {
        return $this->lines->contains(fn (PurchaseOrderLine $line) => (float) $line->qty_received + 0.0001 < (float) $line->qty);
    }
}
