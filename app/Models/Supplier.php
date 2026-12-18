<?php

namespace App\Models;

use App\Enums\SupplierType;

class Supplier extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'type' => SupplierType::class,
            'bank_details' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function paymentTerm()
    {
        return $this->belongsTo(PaymentTerm::class);
    }

    public function documents()
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function grns()
    {
        return $this->hasMany(Grn::class);
    }

    public function payments()
    {
        return $this->hasMany(SupplierPayment::class);
    }
}
