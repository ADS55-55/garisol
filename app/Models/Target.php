<?php

namespace App\Models;

class Target extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'booked_target' => 'decimal:2',
            'collected_target' => 'decimal:2',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function setBy()
    {
        return $this->belongsTo(User::class, 'set_by_id');
    }
}
