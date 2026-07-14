<?php

namespace App\Enums;

enum HazardClass: string
{
    case NONE = 'NONE';
    case FLAMMABLE = 'FLAMMABLE';
    case CORROSIVE = 'CORROSIVE';
    case OXIDIZER = 'OXIDIZER';
    case TOXIC = 'TOXIC';
}
