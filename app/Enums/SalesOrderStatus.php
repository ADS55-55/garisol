<?php

namespace App\Enums;

enum SalesOrderStatus: string
{
    case DRAFT = 'DRAFT';
    case PENDING_APPROVAL = 'PENDING_APPROVAL';
    case APPROVED = 'APPROVED';
    case PARTIALLY_DISPATCHED = 'PARTIALLY_DISPATCHED';
    case DISPATCHED = 'DISPATCHED';
    case INVOICED = 'INVOICED';
    case CLOSED = 'CLOSED';
    case CANCELLED = 'CANCELLED';
}
