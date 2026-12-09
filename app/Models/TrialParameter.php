<?php

namespace App\Models;

use App\Enums\ScoringType;

class TrialParameter extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'scoring_type' => ScoringType::class,
            'weight_percent' => 'decimal:2',
            'is_mandatory' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
