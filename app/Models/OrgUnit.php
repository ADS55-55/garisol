<?php

namespace App\Models;

use App\Enums\OrgUnitType;

class OrgUnit extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'type' => OrgUnitType::class,
            'is_active' => 'boolean',
        ];
    }
}
