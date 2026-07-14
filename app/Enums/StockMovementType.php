<?php

namespace App\Enums;

enum StockMovementType: string
{
    case INWARD = 'INWARD';
    case DISPATCH = 'DISPATCH';
    case SAMPLE_ISSUE = 'SAMPLE_ISSUE';
    case INTERNAL_ISSUE = 'INTERNAL_ISSUE';
    case ADJUSTMENT = 'ADJUSTMENT';
    case WRITEOFF = 'WRITEOFF';
}
