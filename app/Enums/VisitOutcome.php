<?php

namespace App\Enums;

enum VisitOutcome: string
{
    case INTERESTED = 'INTERESTED';
    case NEEDS_QUOTE = 'NEEDS_QUOTE';
    case NEGOTIATING = 'NEGOTIATING';
    case ORDER_PLACED = 'ORDER_PLACED';
    case NOT_INTERESTED = 'NOT_INTERESTED';
    case DEFERRED = 'DEFERRED';
}
