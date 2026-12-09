<?php

namespace App\Enums;

enum SupplierType: string
{
    case MANUFACTURER = 'manufacturer';
    case TRADER = 'trader';
    case OWN_UNIT = 'own_unit';

    public function label(): string
    {
        return match ($this) {
            self::MANUFACTURER => 'Manufacturer',
            self::TRADER => 'Trader',
            self::OWN_UNIT => 'Own unit',
        };
    }
}
