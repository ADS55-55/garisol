<?php

namespace App\Enums;

enum LeadStatus: string
{
    case OPEN = 'OPEN';
    case CONVERTING = 'CONVERTING';
    case CONVERTED = 'CONVERTED';
    case DROPPED = 'DROPPED';
}
