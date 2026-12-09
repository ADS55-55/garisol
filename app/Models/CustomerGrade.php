<?php

namespace App\Models;

class CustomerGrade extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'sales_min' => 'decimal:2',
            'sales_max' => 'decimal:2',
            'max_overdue_percent' => 'decimal:2',
            'auto_approve_price_variance_pct' => 'decimal:2',
            'auto_approve_credit_breach_pct' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function customers()
    {
        return $this->hasMany(Customer::class, 'grade_id');
    }
}
