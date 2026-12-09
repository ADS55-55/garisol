<?php

namespace App\Enums;

enum BalanceRule: string
{
    case NONE = 'none';
    case ON_DELIVERY = 'on_delivery';
    case FIXED_DAYS = 'fixed_days';

    public function label(): string
    {
        return match ($this) {
            self::NONE => 'None',
            self::ON_DELIVERY => 'On delivery',
            self::FIXED_DAYS => 'Fixed days',
        };
    }
}
