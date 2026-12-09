<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryStructure extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'monthly' => 'decimal:2',
            'heads' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
