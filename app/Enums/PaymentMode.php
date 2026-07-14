<?php

namespace App\Enums;

enum PaymentMode: string
{
    case CASH = 'CASH';
    case UPI = 'UPI';
    case NEFT = 'NEFT';
    case CHEQUE = 'CHEQUE';
    case PDC = 'PDC';
    case LC = 'LC';
}
