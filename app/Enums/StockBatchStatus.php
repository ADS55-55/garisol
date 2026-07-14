<?php

namespace App\Enums;

enum StockBatchStatus: string
{
    case AVAILABLE = 'AVAILABLE';
    case QUARANTINE = 'QUARANTINE';
    case HOLD = 'HOLD';
    case EXPIRED = 'EXPIRED';
}
