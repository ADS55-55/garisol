<?php

namespace App\Enums;

enum UserType: string
{
    case ADMIN = 'ADMIN';
    case SALES_HEAD = 'SALES_HEAD';
    case IN_HOUSE_SALES = 'IN_HOUSE_SALES';
    case AGENT = 'AGENT';
    case INVENTORY = 'INVENTORY';
    case ACCOUNTS = 'ACCOUNTS';
}
