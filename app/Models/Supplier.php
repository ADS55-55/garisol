<?php

namespace App\Models;

class Supplier extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'bank_details' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function grns()
    {
        return $this->hasMany(Grn::class);
    }
}
