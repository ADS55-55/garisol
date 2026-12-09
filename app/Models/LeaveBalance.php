<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveBalance extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'entitled' => 'decimal:1',
            'opening' => 'decimal:1',
            'accrued' => 'decimal:1',
            'used' => 'decimal:1',
            'adjusted' => 'decimal:1',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id');
    }

    public function left(): float
    {
        return (float) $this->entitled + (float) $this->opening + (float) $this->adjusted - (float) $this->used;
    }
}
