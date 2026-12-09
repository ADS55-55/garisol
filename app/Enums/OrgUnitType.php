<?php

namespace App\Enums;

enum OrgUnitType: string
{
    case DEPARTMENT = 'department';
    case DESIGNATION = 'designation';
    case BRANCH = 'branch';

    public function label(): string
    {
        return match ($this) {
            self::DEPARTMENT => 'Department',
            self::DESIGNATION => 'Designation',
            self::BRANCH => 'Branch',
        };
    }
}
