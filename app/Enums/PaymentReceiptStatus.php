<?php

namespace App\Enums;

enum PaymentReceiptStatus: string
{
    case CLEARED = 'CLEARED';
    case PENDING_PDC = 'PENDING_PDC';
    case BOUNCED = 'BOUNCED';
}
