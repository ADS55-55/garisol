<?php

namespace App\Enums;

enum CustomerPriceStatus: string
{
    case PENDING = 'PENDING';
    case ACTIVE = 'ACTIVE';
    case EXPIRED = 'EXPIRED';
    case REJECTED = 'REJECTED';
}
