<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollLine extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'monthly' => 'decimal:2',
            'paid_days' => 'decimal:1',
            'lop_days' => 'decimal:1',
            'heads' => 'array',
            'gross' => 'decimal:2',
            'pf_ee' => 'decimal:2',
            'pf_er' => 'decimal:2',
            'esi_ee' => 'decimal:2',
            'esi_er' => 'decimal:2',
            'pt' => 'decimal:2',
            'net' => 'decimal:2',
            'final_settlement' => 'boolean',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class, 'payroll_run_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
