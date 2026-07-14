<?php

namespace App\Enums;

enum VisitType: string
{
    case NEW = 'NEW';
    case RECURRING = 'RECURRING';
    case FOLLOW_UP = 'FOLLOW_UP';
    case CALL = 'CALL';
}
