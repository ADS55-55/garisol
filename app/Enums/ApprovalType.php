<?php

namespace App\Enums;

enum ApprovalType: string
{
    case NEW_CUSTOMER = 'NEW_CUSTOMER';
    case PRICE_VARIANCE = 'PRICE_VARIANCE';
    case CREDIT_BREACH = 'CREDIT_BREACH';
    case CREDIT_PERIOD = 'CREDIT_PERIOD';
    case SPECIAL_RATE = 'SPECIAL_RATE';
    case CREDIT_NOTE = 'CREDIT_NOTE';
    case DEBIT_NOTE = 'DEBIT_NOTE';
    case STOCK_WRITEOFF = 'STOCK_WRITEOFF';
    case STOCK_ADJUSTMENT = 'STOCK_ADJUSTMENT';
}
