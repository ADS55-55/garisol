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

    public function allowanceLine(): string
    {
        $parts = [];
        if ($this->auto_approve_price_variance_pct !== null) {
            $parts[] = 'price up to '.$this->plainNumber($this->auto_approve_price_variance_pct).'% below floor';
        }
        if ($this->auto_approve_credit_breach_pct !== null) {
            $parts[] = 'credit up to '.$this->plainNumber($this->auto_approve_credit_breach_pct).'% over limit';
        }
        if ($this->auto_approve_credit_period_days !== null) {
            $parts[] = 'up to '.(int) $this->auto_approve_credit_period_days.' extra credit days';
        }

        if ($parts === []) {
            return 'Grade '.$this->code.' allows: every exception needs approval.';
        }

        return 'Grade '.$this->code.' allows: '.implode(' and ', $parts).' without approval.';
    }

    private function plainNumber(mixed $value): string
    {
        $number = (float) $value;

        return rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
    }
}
