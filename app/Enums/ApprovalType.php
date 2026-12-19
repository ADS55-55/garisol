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
    case SAMPLE_ISSUE = 'SAMPLE_ISSUE';
    case PURCHASE_ORDER = 'PURCHASE_ORDER';
    case LEAVE = 'LEAVE';
    case EXIT_ACK = 'EXIT_ACK';

    public function label(): string
    {
        return match ($this) {
            self::NEW_CUSTOMER => 'New customer',
            self::PRICE_VARIANCE => 'Price variance',
            self::CREDIT_BREACH => 'Credit breach',
            self::CREDIT_PERIOD => 'Credit period',
            self::SPECIAL_RATE => 'Special rate',
            self::CREDIT_NOTE => 'Credit note',
            self::DEBIT_NOTE => 'Debit note',
            self::STOCK_WRITEOFF => 'Stock write-off',
            self::STOCK_ADJUSTMENT => 'Stock adjustment',
            self::SAMPLE_ISSUE => 'Sample request',
            self::PURCHASE_ORDER => 'Purchase order',
            self::LEAVE => 'Leave',
            self::EXIT_ACK => 'Exit acknowledgement',
        };
    }
}
