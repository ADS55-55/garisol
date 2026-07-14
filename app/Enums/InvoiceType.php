<?php

namespace App\Enums;

enum InvoiceType: string
{
    case TAX_B2B = 'TAX_B2B';
    case CASH = 'CASH';
}
